<?php

namespace Tests\Feature\Admin;

use App\Models\CareerCategory;
use App\Models\CareerJob;
use App\Models\CareerJobDocument;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Recruitment notices (admin menu id 14) on the real PostgreSQL connection, rolled back after each test.
 */
class AdminCareersTest extends TestCase
{
    use DatabaseTransactions;

    protected Users $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = Users::where('superuser', 1)->firstOrFail();
        $this->withSession(['session_token' => $this->admin->_token])->actingAs($this->admin);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function jobPayload(array $overrides = []): array
    {
        return array_replace_recursive([
            'translations' => [
                'th' => ['title' => 'Test position TH', 'department' => 'Dept TH', 'qualifications' => "First\n\nSecond <b>line</b>"],
                'en' => ['title' => 'Test position EN', 'department' => 'Dept EN', 'qualifications' => ''],
            ],
            'category_id' => CareerCategory::where('is_active', true)->firstOrFail()->id,
            'vacancies' => 2,
            'start_on' => '2026-11-01',
            'deadline_on' => '2026-12-01',
            'updated_on' => '2026-11-01',
            'stage' => 'application',
            'is_published' => 1,
        ], $overrides);
    }

    public function test_user_without_permission_on_menu_14_is_denied(): void
    {
        $user = (new Users)->forceFill(['id' => 999999, 'superuser' => 0, 'group_id' => null, '_token' => $this->admin->_token]);
        $this->actingAs($user);

        $this->get(route('admin.careers.jobs.index'))->assertForbidden();
        $this->get(route('admin.careers.categories.index'))->assertForbidden();
        $this->post(route('admin.careers.jobs.store'), [])->assertForbidden();
    }

    public function test_pages_open(): void
    {
        $job = CareerJob::firstOrFail();

        $this->get(route('admin.careers.jobs.index'))->assertOk()
            ->assertSee(route('admin.careers.jobs.index'), false)->assertSee(route('admin.careers.categories.index'), false);
        $this->get(route('admin.careers.jobs.create'))->assertOk()->assertSee('translations[th][title]', false);
        $this->get(route('admin.careers.jobs.edit', $job))->assertOk()->assertSee('id="documents"', false);
        $this->get(route('admin.careers.categories.index'))->assertOk();
    }

    public function test_position_is_created_updated_and_deleted(): void
    {
        $response = $this->post(route('admin.careers.jobs.store'), $this->jobPayload());
        $job = CareerJob::with('translations')->where('vacancies', 2)->latest('id')->firstOrFail();
        $response->assertRedirect(route('admin.careers.jobs.edit', $job));

        $this->assertMatchesRegularExpression('/^test-position-en-[a-z0-9]{4}$/', $job->slug);
        $this->assertSame(['First', 'Second line'], $job->translation('th')->qualifications);
        $this->assertSame('Test position EN', $job->translation('en')->title);

        $this->put(route('admin.careers.jobs.update', $job), $this->jobPayload(['translations' => ['en' => ['title' => ''], 'th' => ['title' => 'Renamed']], 'stage' => 'results']))
            ->assertSessionHasNoErrors();
        $job->refresh()->load('translations');
        $this->assertSame('Renamed', $job->translation('th')->title);
        $this->assertNull($job->translation('en'));
        $this->assertSame('results', $job->stage);

        $this->delete(route('admin.careers.jobs.destroy', $job))->assertRedirect(route('admin.careers.jobs.index'));
        $this->assertSoftDeleted('career_jobs', ['id' => $job->id]);
    }

    public function test_position_validation(): void
    {
        $this->post(route('admin.careers.jobs.store'), $this->jobPayload(['translations' => ['th' => ['title' => '']]]))->assertSessionHasErrors('translations.th.title');
        $this->post(route('admin.careers.jobs.store'), $this->jobPayload(['deadline_on' => '2026-10-01']))->assertSessionHasErrors('deadline_on');
        $this->post(route('admin.careers.jobs.store'), $this->jobPayload(['stage' => 'nope']))->assertSessionHasErrors('stage');
        $this->post(route('admin.careers.jobs.store'), $this->jobPayload(['category_id' => 0]))->assertSessionHasErrors('category_id');

        $inactive = CareerCategory::create(['name' => 'Off family', 'sort_order' => 99, 'is_active' => false]);
        $this->post(route('admin.careers.jobs.store'), $this->jobPayload(['category_id' => $inactive->id]))->assertSessionHasErrors('category_id');
    }

    public function test_documents_can_be_uploaded_linked_ordered_and_deleted(): void
    {
        $job = CareerJob::create(['slug' => 'doc-test', 'category_id' => CareerCategory::firstOrFail()->id, 'start_on' => '2026-11-01', 'deadline_on' => '2026-12-01', 'updated_on' => '2026-11-01']);

        $this->post(route('admin.careers.jobs.documents.store', $job), [
            'labels' => ['th' => 'Notice TH', 'en' => 'Notice EN'],
            'file' => UploadedFile::fake()->create('notice.pdf', 300, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertSessionHas('success', __('admin/careers.document_added'));
        $this->post(route('admin.careers.jobs.documents.store', $job), [
            'labels' => ['th' => 'Form TH'],
            'external_url' => 'https://example.com/form.pdf',
        ])->assertSessionHasNoErrors();

        // The file added last is at the top: the notice, added first, is at the bottom
        [$form, $notice] = $job->documents()->get()->all();
        $this->assertSame('Form TH', $form->labelFor('th', 'th'));
        $this->assertSame([1, 2], $job->documents()->pluck('sort_order')->all());
        $this->publicDisk()->assertExists($notice->file_path);
        $this->assertGreaterThan(0, $notice->size_bytes);
        $this->assertFalse($notice->is_notice);
        $this->get(route('admin.careers.jobs.edit', $job))->assertOk()->assertDontSee('name="is_notice"', false)->assertSee(__('admin/careers.doc_order_hint'));
        $this->assertSame('https://example.com/form.pdf', $form->url);
        $this->assertSame('Form TH', $form->labelFor('en', 'th'));

        // A third file goes to the top and the others move down one place; the arrows still reorder
        $this->post(route('admin.careers.jobs.documents.store', $job), ['labels' => ['th' => 'Latest TH'], 'external_url' => 'https://example.com/latest.pdf'])->assertSessionHasNoErrors();
        $latest = $job->documents()->first();
        $this->assertSame('Latest TH', $latest->labelFor('th', 'th'));
        $this->assertSame([$latest->id, $form->id, $notice->id], $job->documents()->pluck('id')->all());
        $this->assertSame([1, 2, 3], $job->documents()->pluck('sort_order')->all());

        $this->post(route('admin.careers.documents.move', $notice), ['direction' => 'up']);
        $this->assertSame([$latest->id, $notice->id, $form->id], $job->documents()->pluck('id')->all());

        $this->delete(route('admin.careers.documents.destroy', $notice));
        $this->publicDisk()->assertMissing($notice->file_path);
        $this->assertSame(2, CareerJobDocument::where('job_id', $job->id)->count());
    }

    public function test_the_list_can_be_filtered_by_word_year_job_family_status_and_display(): void
    {
        $family = CareerCategory::create(['name' => 'Filter family', 'name_en' => 'Filter family EN', 'sort_order' => 99, 'is_active' => true]);
        $other = CareerCategory::where('id', '!=', $family->id)->firstOrFail();
        $make = function (string $slug, array $attributes = [], ?CareerCategory $category = null) use ($other): CareerJob {
            $job = CareerJob::create(array_merge(['slug' => $slug, 'category_id' => ($category ?? $other)->id, 'vacancies' => 1, 'start_on' => today()->subDay(), 'deadline_on' => today()->addWeek(), 'updated_on' => today(), 'is_published' => true], $attributes));
            $job->translations()->create(['locale' => 'th', 'title' => 'Filter '.$slug]);

            return $job;
        };
        $open = $make('f-open', [], $family);                                                                          // open now, in the family
        $upcoming = $make('f-upcoming', ['start_on' => today()->addMonth(), 'deadline_on' => today()->addMonths(2)]);
        $closed = $make('f-closed', ['start_on' => '2020-01-01', 'deadline_on' => '2020-02-01', 'is_published' => false]);
        $assessment = $make('f-assessment', ['start_on' => '2020-01-01', 'deadline_on' => '2020-02-01', 'stage' => 'assessment']);
        $results = $make('f-results', ['start_on' => '2019-05-01', 'deadline_on' => '2019-06-01', 'stage' => 'results']);
        $mine = collect([$open, $upcoming, $closed, $assessment, $results])->pluck('id');

        $found = fn (array $filters): array => $this->get(route('admin.careers.jobs.index', $filters))->assertOk()->assertSessionHasNoErrors()->viewData('jobs')->pluck('id')->intersect($mine)->sort()->values()->all();
        $ids = fn (CareerJob ...$jobs): array => collect($jobs)->pluck('id')->sort()->values()->all();

        $this->assertSame($ids($open, $upcoming, $closed, $assessment, $results), $found([]));
        $this->assertSame($ids($open), $found(['status' => 'open']));
        $this->assertSame($ids($upcoming), $found(['status' => 'upcoming']));
        $this->assertSame($ids($closed), $found(['status' => 'closed']));
        $this->assertSame($ids($assessment), $found(['status' => 'assessment']));
        $this->assertSame($ids($results), $found(['status' => 'results']));
        $this->assertSame($ids($open), $found(['category' => $family->id]));
        $this->assertSame($ids($closed), $found(['display' => 'hidden']));
        $this->assertSame($ids($open, $upcoming, $assessment, $results), $found(['display' => 'shown']));
        $this->assertSame($ids($closed, $assessment), $found(['year' => 2020]));
        $this->assertSame($ids($results), $found(['year' => 2019]));
        $this->assertSame($ids($open), $found(['year' => today()->year, 'category' => $family->id, 'status' => 'open', 'display' => 'shown']));
        $this->assertSame([], $found(['category' => $family->id, 'status' => 'closed']));

        // The years offered are the years applications open
        $years = $this->get(route('admin.careers.jobs.index'))->viewData('years')->all();
        $this->assertContains(2019, $years);
        $this->assertContains(2020, $years);

        foreach ([['status' => 'bogus'], ['display' => 'maybe'], ['year' => 'abc'], ['category' => 'abc']] as $bad) {
            $this->get(route('admin.careers.jobs.index', $bad))->assertSessionHasErrors(array_key_first($bad));
        }
    }

    public function test_the_list_can_be_searched_by_title_department_and_web_address(): void
    {
        $make = function (string $slug, string $title, ?string $department = null, ?string $titleEn = null): CareerJob {
            $job = CareerJob::create(['slug' => $slug, 'category_id' => CareerCategory::firstOrFail()->id, 'vacancies' => 1, 'start_on' => '2026-11-01', 'deadline_on' => '2026-12-01', 'updated_on' => '2026-11-01']);
            $job->translations()->create(['locale' => 'th', 'title' => $title, 'department' => $department]);
            $job->translations()->create(['locale' => 'en', 'title' => $titleEn ?? $title]);

            return $job;
        };
        $byTitle = $make('find-a', 'Zebra wrangler');
        $byEnglishTitle = $make('find-b', 'Other TH', null, 'Quokka keeper');
        $byDepartment = $make('find-c', 'Another TH', 'Meerkat unit');
        $bySlug = $make('unique-slug-xyz', 'Plain TH');
        $all = [$byTitle, $byEnglishTitle, $byDepartment, $bySlug];

        $found = fn (string $q): array => $this->get(route('admin.careers.jobs.index', ['q' => $q]))->assertOk()->viewData('jobs')->pluck('id')->intersect(collect($all)->pluck('id'))->values()->all();

        $this->assertSame([$byTitle->id], $found('wrangler'));
        $this->assertSame([$byTitle->id], $found('ZEBRA WRANG'));
        $this->assertSame([$byEnglishTitle->id], $found('quokka'));
        $this->assertSame([$byDepartment->id], $found('meerkat'));
        $this->assertSame([$bySlug->id], $found('unique-slug'));
        $this->assertEqualsCanonicalizing(collect($all)->pluck('id')->all(), $found(''));

        // % and _ are plain characters, not wildcards
        $this->assertSame([], $found('%'));
        $this->assertSame([], $found('_'));

        $page = $this->get(route('admin.careers.jobs.index', ['q' => 'nothing-qwerty-zzz']))->assertOk();
        $this->assertCount(0, $page->viewData('jobs'));
        $page->assertSee(__('admin/common.no_data'))->assertSee('value="nothing-qwerty-zzz"', false);

        $this->get(route('admin.careers.jobs.index', ['q' => str_repeat('x', 101)]))->assertSessionHasErrors('q');
    }

    public function test_document_validation(): void
    {
        $job = CareerJob::firstOrFail();

        $this->post(route('admin.careers.jobs.documents.store', $job), ['labels' => ['th' => 'No file']])->assertSessionHasErrors('file');
        $this->post(route('admin.careers.jobs.documents.store', $job), ['labels' => ['th' => ''], 'external_url' => 'https://example.com/a.pdf'])->assertSessionHasErrors('labels.th');
        $this->post(route('admin.careers.jobs.documents.store', $job), ['labels' => ['th' => 'X'], 'file' => UploadedFile::fake()->create('a.exe', 10, 'application/octet-stream')])->assertSessionHasErrors('file');
        $this->post(route('admin.careers.jobs.documents.store', $job), ['labels' => ['th' => 'X'], 'external_url' => 'javascript:alert(1)'])->assertSessionHasErrors('external_url');
    }

    public function test_job_families_are_added_edited_and_protected_when_used(): void
    {
        $this->post(route('admin.careers.categories.store'), ['name' => 'Family TH', 'name_en' => 'Family EN'])->assertRedirect(route('admin.careers.categories.index'));
        $category = CareerCategory::where('name', 'Family TH')->firstOrFail();
        $this->assertTrue($category->is_active);

        $this->post(route('admin.careers.categories.store'), ['name' => 'Family TH'])->assertSessionHasErrors('name');

        $this->put(route('admin.careers.categories.update', $category), ['name' => 'Family TH 2', 'name_en' => ''])->assertSessionHasNoErrors();
        $category->refresh();
        $this->assertSame('Family TH 2', $category->name);
        $this->assertFalse($category->is_active);

        $this->delete(route('admin.careers.categories.destroy', $category));
        $this->assertDatabaseMissing('career_categories', ['id' => $category->id]);

        $used = CareerJob::firstOrFail()->category;
        $this->delete(route('admin.careers.categories.destroy', $used))->assertSessionHasErrors();
        $this->assertDatabaseHas('career_categories', ['id' => $used->id]);
    }
}
