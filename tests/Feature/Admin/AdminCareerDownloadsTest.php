<?php

namespace Tests\Feature\Admin;

use App\Helpers\PermissionHelper;
use App\Models\AuditLog;
use App\Models\CareerCategory;
use App\Models\CareerDocumentDownload;
use App\Models\CareerJob;
use App\Models\CareerJobDocument;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use ReflectionProperty;
use Tests\TestCase;

/**
 * How many times visitors opened the recruitment documents (admin menu id 14): totals, reset and the Excel report
 * (real PostgreSQL connection, every row is rolled back).
 */
class AdminCareerDownloadsTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $admin = Users::where('superuser', 1)->firstOrFail();
        $this->withSession(['session_token' => $admin->_token])->actingAs($admin);
    }

    protected function tearDown(): void
    {
        (new ReflectionProperty(PermissionHelper::class, 'allowedMenuIds'))->setValue(null, null);
        parent::tearDown();
    }

    private function makeJob(string $title): CareerJob
    {
        $job = CareerJob::create(['slug' => 'dl-'.uniqid(), 'category_id' => CareerCategory::firstOrFail()->id, 'vacancies' => 1, 'start_on' => '2026-11-01', 'deadline_on' => '2026-12-01', 'updated_on' => '2026-11-01']);
        $job->translations()->create(['locale' => 'th', 'title' => $title]);
        $job->translations()->create(['locale' => 'en', 'title' => $title]);

        return $job;
    }

    private function makeDocument(CareerJob $job, string $label): CareerJobDocument
    {
        return $job->documents()->create(['labels' => ['th' => $label, 'en' => $label], 'external_url' => 'https://example.com/'.uniqid().'.pdf', 'sort_order' => (int) $job->documents()->max('sort_order') + 1]);
    }

    private function open(CareerJobDocument $document, int $times, string $at = '2031-03-10 03:00:00'): void
    {
        for ($i = 0; $i < $times; $i++) {
            CareerDocumentDownload::create(['document_id' => $document->id, 'created_at' => $at]);
        }
    }

    private function opens(CareerJobDocument $document): int
    {
        return CareerDocumentDownload::where('document_id', $document->id)->count();
    }

    /**
     * The rows of a sheet as lists of cell texts / numbers, keyed by column letter.
     *
     * @return list<array<string, string>>
     */
    private function rows(string $sheetXml): array
    {
        preg_match_all('#<row r="\d+"[^>]*>(.*?)</row>#s', $sheetXml, $rows);
        $result = [];
        foreach ($rows[1] as $row) {
            preg_match_all('#<c r="([A-Z]+)\d+"[^>]*?(?:/>|>(.*?)</c>)#s', $row, $cells, PREG_SET_ORDER);
            $values = [];
            foreach ($cells as $cell) {
                $inner = $cell[2] ?? '';
                $values[$cell[1]] = preg_match('#<t[^>]*>(.*?)</t>#s', $inner, $text) ? html_entity_decode($text[1]) : (preg_match('#<v>(.*?)</v>#', $inner, $number) ? $number[1] : '');
            }
            $result[] = $values;
        }

        return $result;
    }

    /**
     * The two sheets of the downloaded report.
     *
     * @return array{0: list<array<string, string>>, 1: list<array<string, string>>}
     */
    private function sheetsOf($response): array
    {
        $response->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($response->baseResponse->getFile()->getPathname()) === true);

        return [$this->rows((string) $zip->getFromName('xl/worksheets/sheet1.xml')), $this->rows((string) $zip->getFromName('xl/worksheets/sheet2.xml'))];
    }

    public function test_the_list_and_the_edit_page_show_the_counts_with_a_reset_only_where_there_are_openings(): void
    {
        $job = $this->makeJob('Count job');
        $first = $this->makeDocument($job, 'File one');
        $second = $this->makeDocument($job, 'File two');
        $unopened = $this->makeDocument($job, 'File three');
        $this->open($first, 3);
        $this->open($second, 2);
        $other = $this->makeJob('Other job');
        $this->open($this->makeDocument($other, 'Other file'), 4);

        $jobs = $this->get(route('admin.careers.jobs.index'))->assertOk()->assertSee(__('admin/careers.col_downloads'))->viewData('jobs');
        $this->assertSame(5, $jobs->firstWhere('id', $job->id)->downloads_count);
        $this->assertSame(4, $jobs->firstWhere('id', $other->id)->downloads_count);

        $page = $this->get(route('admin.careers.jobs.edit', $job))->assertOk();
        $this->assertSame([$first->id => 3, $second->id => 2, $unopened->id => 0], $page->viewData('job')->documents->pluck('downloads_count', 'id')->all());
        $page->assertSee('action="'.route('admin.careers.documents.reset_downloads', $first).'"', false)
            ->assertSee('action="'.route('admin.careers.jobs.reset_downloads', $job).'"', false)
            ->assertDontSee('action="'.route('admin.careers.documents.reset_downloads', $unopened).'"', false)
            ->assertSee(__('admin/careers.downloads_total', ['count' => 5]));
    }

    public function test_one_file_can_be_reset_and_the_reset_is_logged(): void
    {
        $job = $this->makeJob('Reset job');
        $first = $this->makeDocument($job, 'Reset one');
        $second = $this->makeDocument($job, 'Reset two');
        $this->open($first, 3);
        $this->open($second, 2);

        $this->post(route('admin.careers.documents.reset_downloads', $first))
            ->assertRedirect(route('admin.careers.jobs.edit', $job).'#documents')
            ->assertSessionHas('success', __('admin/careers.downloads_reset'));

        $this->assertSame(0, $this->opens($first));
        $this->assertSame(2, $this->opens($second));
        $log = AuditLog::where('action', 'reset')->where('menu', 'careers')->latest('id')->firstOrFail();
        $this->assertStringContainsString('(3)', (string) $log->subject_label);
    }

    public function test_a_whole_position_can_be_reset_without_touching_another(): void
    {
        $job = $this->makeJob('Reset whole');
        $first = $this->makeDocument($job, 'Whole one');
        $second = $this->makeDocument($job, 'Whole two');
        $other = $this->makeDocument($this->makeJob('Untouched'), 'Untouched file');
        $this->open($first, 3);
        $this->open($second, 2);
        $this->open($other, 4);

        $this->post(route('admin.careers.jobs.reset_downloads', $job))->assertRedirect(route('admin.careers.jobs.edit', $job).'#documents');

        $this->assertSame(0, $this->opens($first) + $this->opens($second));
        $this->assertSame(4, $this->opens($other));
        $this->assertStringContainsString('(5)', (string) AuditLog::where('action', 'reset')->latest('id')->firstOrFail()->subject_label);
    }

    public function test_deleting_a_file_takes_its_openings_out_of_the_total(): void
    {
        $job = $this->makeJob('Delete job');
        $first = $this->makeDocument($job, 'Delete one');
        $second = $this->makeDocument($job, 'Delete two');
        $this->open($first, 3);
        $this->open($second, 2);

        $this->delete(route('admin.careers.documents.destroy', $first))->assertRedirect();

        $this->assertSame(0, $this->opens($first));
        $this->assertSame(2, CareerJob::withCount('downloads')->findOrFail($job->id)->downloads_count);
    }

    public function test_the_report_counts_by_position_and_by_file_for_a_range_of_thai_days(): void
    {
        $job = $this->makeJob('Report job');
        $first = $this->makeDocument($job, 'Report one');
        $second = $this->makeDocument($job, 'Report two');
        $this->open($first, 2, '2031-03-10 03:00:00');      // 10 March 10:00 in Thailand
        $this->open($first, 1, '2031-04-20 03:00:00');      // April
        $this->open($second, 1, '2031-03-10 04:00:00');     // 10 March
        $this->open($second, 1, '2031-03-31 18:00:00');     // 1 April 01:00 in Thailand: not March

        $march = $this->get(route('admin.careers.report', ['from' => '2031-03-01', 'to' => '2031-03-31']));
        $march->assertHeader('content-disposition');
        $this->assertStringContainsString('careers-document-opens-20310301-20310331.xlsx', (string) $march->headers->get('content-disposition'));
        [$jobs, $files] = $this->sheetsOf($march);
        $this->assertSame('3', collect($jobs)->firstWhere('B', 'Report job')['G']);
        $this->assertSame('2', collect($files)->firstWhere('C', 'Report one')['E']);
        $this->assertSame('1', collect($files)->firstWhere('C', 'Report two')['E']);

        $all = $this->get(route('admin.careers.report'));
        $this->assertStringContainsString('careers-document-opens-all.xlsx', (string) $all->headers->get('content-disposition'));
        [$jobs, $files] = $this->sheetsOf($all);
        $this->assertSame('5', collect($jobs)->firstWhere('B', 'Report job')['G']);
        $this->assertSame('3', collect($files)->firstWhere('C', 'Report one')['E']);
        $this->assertSame('2', collect($files)->firstWhere('C', 'Report two')['E']);

        $this->assertNotNull(AuditLog::where('action', 'export')->where('menu', 'careers')->latest('id')->first());
    }

    public function test_the_report_dates_are_checked(): void
    {
        $this->get(route('admin.careers.report', ['from' => 'abc']))->assertSessionHasErrors('from');
        $this->get(route('admin.careers.report', ['from' => '2031-03-10', 'to' => '2031-03-01']))->assertSessionHasErrors('to');
        $this->get(route('admin.careers.report', ['to' => '31/03/2031']))->assertSessionHasErrors('to');
    }

    public function test_a_user_without_the_careers_menu_can_neither_reset_nor_export(): void
    {
        $job = $this->makeJob('Closed job');
        $document = $this->makeDocument($job, 'Closed file');
        $this->open($document, 2);

        $admin = Users::where('superuser', 1)->firstOrFail();
        $user = (new Users)->forceFill(['id' => 999999, 'superuser' => 0, 'group_id' => 2, '_token' => $admin->_token]);
        (new ReflectionProperty(PermissionHelper::class, 'allowedMenuIds'))->setValue(null, []);
        $this->withSession(['session_token' => $user->_token])->actingAs($user);

        $this->post(route('admin.careers.documents.reset_downloads', $document))->assertForbidden();
        $this->post(route('admin.careers.jobs.reset_downloads', $job))->assertForbidden();
        $this->get(route('admin.careers.report'))->assertForbidden();
        $this->assertSame(2, $this->opens($document));
    }
}
