<?php

namespace Tests\Feature\Admin;

use App\Helpers\ThaiBahtText;
use App\Models\ProcurementRecord;
use App\Models\ProcurementVendor;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use ZipArchive;

/**
 * Excel reports of the procurement menus, on the real PostgreSQL connection (rows are rolled back).
 * Year 2031 is used so that no real record is mixed in.
 */
class AdminProcurementExportTest extends TestCase
{
    use DatabaseTransactions;

    protected Users $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Users::where('superuser', 1)->firstOrFail();
        $this->withSession(['session_token' => $this->admin->_token])->actingAs($this->admin);
    }

    /**
     * Thai written with tokens for characters that are easy to lose when typing: ^k ็  ^g ์  ^U ู  ^e ึ
     */
    protected function thai(string $text): string
    {
        return strtr($text, ['^k' => '็', '^g' => '์', '^U' => 'ู', '^e' => 'ึ']);
    }

    /**
     * The sheets of the downloaded workbook as XML text.
     *
     * @return list<string>
     */
    protected function sheets($response): array
    {
        $response->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($response->baseResponse->getFile()->getPathname()) === true);
        foreach (['[Content_Types].xml', 'xl/workbook.xml', 'xl/styles.xml'] as $part) {
            $this->assertNotFalse($zip->getFromName($part), "{$part} is missing");
        }
        $sheets = [];
        for ($i = 1; ($xml = $zip->getFromName("xl/worksheets/sheet{$i}.xml")) !== false; $i++) {
            $this->assertNotFalse(simplexml_load_string($xml), "sheet {$i} is not well formed");
            $sheets[] = $xml;
        }

        return $sheets;
    }

    protected function winner(string $type, string $vendor, string $date, float $amount, string $title = 'Item'): ProcurementRecord
    {
        return ProcurementRecord::create([
            'type' => $type, 'fiscal_year' => 2031, 'title' => $title, 'status' => 'published', 'published_on' => $date, 'amount' => $amount,
            'vendor_id' => ProcurementVendor::findOrCreateByName($vendor)->id, 'reference_no' => 'PO '.$vendor, 'reason' => '1',
        ]);
    }

    public function test_the_winner_report_of_a_quarter_follows_the_official_form(): void
    {
        $this->winner('winner_in', 'Vendor Q3 Alpha', '2031-08-12', 70000, 'Printer service');
        $this->winner('winner_out', 'Vendor Q3 Beta', '2031-09-30', 3470.5);
        $this->winner('winner_in', 'Vendor Q1 Gamma', '2031-02-01', 999);
        ProcurementRecord::create(['type' => 'winner_in', 'fiscal_year' => 2031, 'title' => 'Draft', 'status' => 'draft', 'published_on' => '2031-08-13', 'amount' => 5, 'vendor_id' => ProcurementVendor::findOrCreateByName('Vendor Draft Delta')->id]);

        // the same report is available from both winner menus and holds both award types
        $first = $this->sheets($this->get(route('admin.procurement.winner_in.export', ['year' => 2031, 'quarter' => 3])));
        $second = $this->sheets($this->get(route('admin.procurement.winner_out.export', ['year' => 2031, 'quarter' => 3])));

        foreach ([$first, $second] as $sheets) {
            $this->assertCount(2, $sheets);
            $this->assertStringContainsString('Vendor Q3 Alpha', $sheets[0]);
            $this->assertStringContainsString('Vendor Q3 Beta', $sheets[0]);
            $this->assertStringNotContainsString('Vendor Q1 Gamma', $sheets[0]);
            $this->assertStringNotContainsString('Vendor Draft Delta', $sheets[0]);
            $this->assertStringContainsString('<v>73470.5</v>', $sheets[0]);
            $this->assertStringContainsString('12/8/2574', $sheets[0]);
            $this->assertStringContainsString('(5)', $sheets[0]);
        }
        // the summary covers the whole year: three published records of 2031
        $this->assertStringContainsString('<v>74469.5</v>', $first[1]);
    }

    public function test_the_whole_year_includes_every_quarter(): void
    {
        $this->winner('winner_in', 'Vendor Q3 Alpha', '2031-08-12', 10);
        $this->winner('winner_out', 'Vendor Q1 Gamma', '2031-02-01', 20);

        [$list] = $this->sheets($this->get(route('admin.procurement.winner_out.export', ['year' => 2031])));

        $this->assertStringContainsString('Vendor Q3 Alpha', $list);
        $this->assertStringContainsString('Vendor Q1 Gamma', $list);
        $this->assertStringContainsString('<v>30</v>', $list);
    }

    public function test_the_plan_report_marks_changes_and_leaves_cancelled_plans_out_of_the_budget(): void
    {
        ProcurementRecord::create(['type' => 'plan', 'fiscal_year' => 2031, 'title' => 'Plan normal', 'status' => 'published', 'amount' => 100]);
        $changed = ProcurementRecord::create(['type' => 'plan', 'fiscal_year' => 2031, 'title' => 'Plan changed', 'status' => 'published', 'amount' => 1000]);
        $changed->attachments()->create(['kind' => 'amendment', 'external_url' => 'https://example.com/a.pdf']);
        $cancelled = ProcurementRecord::create(['type' => 'plan', 'fiscal_year' => 2031, 'title' => 'Plan cancelled', 'status' => 'published', 'amount' => 50]);
        $cancelled->attachments()->create(['kind' => 'cancellation', 'external_url' => 'https://example.com/c.pdf']);
        ProcurementRecord::create(['type' => 'plan', 'fiscal_year' => 2030, 'title' => 'Plan other year', 'status' => 'published', 'amount' => 7]);

        [$list, $summary] = $this->sheets($this->get(route('admin.procurement.plan.export', ['year' => 2031])));

        foreach (['Plan normal', 'Plan changed', 'Plan cancelled'] as $title) {
            $this->assertStringContainsString($title, $list);
        }
        $this->assertStringNotContainsString('Plan other year', $list);
        $this->assertStringContainsString('<v>1100</v>', $list);
        $this->assertStringNotContainsString('<v>1150</v>', $list);
        $this->assertStringContainsString('<v>3</v>', $summary);
    }

    public function test_the_price_report_lists_commercial_reference_prices_of_the_quarter(): void
    {
        ProcurementRecord::create(['type' => 'price', 'fiscal_year' => 2031, 'title' => 'Price in Q2', 'status' => 'published', 'published_on' => '2031-05-05']);
        ProcurementRecord::create(['type' => 'price', 'fiscal_year' => 2031, 'title' => 'Price in Q4', 'status' => 'published', 'published_on' => '2031-11-05']);

        [$list] = $this->sheets($this->get(route('admin.procurement.price.export', ['year' => 2031, 'quarter' => 2])));

        $this->assertStringContainsString('Price in Q2', $list);
        $this->assertStringNotContainsString('Price in Q4', $list);
    }

    public function test_menus_without_a_report_and_bad_input_are_refused(): void
    {
        $this->assertContains($this->get('/admin/procurement/notice/export?year=2031')->status(), [404, 405]);
        $this->get(route('admin.procurement.plan.export'))->assertSessionHasErrors('year');
        $this->get(route('admin.procurement.plan.export', ['year' => 'abc']))->assertSessionHasErrors('year');
        $this->get(route('admin.procurement.plan.export', ['year' => 2031, 'quarter' => 5]))->assertSessionHasErrors('quarter');
    }

    public function test_a_user_without_permission_on_the_procurement_menu_is_denied(): void
    {
        $user = (new Users)->forceFill(['id' => 999999, 'superuser' => 0, 'group_id' => null, '_token' => $this->admin->_token]);
        $this->actingAs($user);

        $this->get(route('admin.procurement.winner_in.export', ['year' => 2031]))->assertForbidden();
    }

    public function test_every_export_button_is_shown_on_its_list_page(): void
    {
        foreach (['plan', 'price', 'winner_in', 'winner_out'] as $type) {
            $this->get(route("admin.procurement.{$type}.index"))->assertOk()->assertSee(route("admin.procurement.{$type}.export"), false);
        }
        $this->get(route('admin.procurement.notice.index'))->assertOk()->assertDontSee('/export', false);
    }

    public function test_baht_in_thai_words(): void
    {
        $cases = [
            '73470' => 'เจ^kดหมื่นสามพันสี่ร้อยเจ^kดสิบบาทถ้วน',
            '121' => 'หน^e่งร้อยยี่สิบเอ^kดบาทถ้วน',
            '11' => 'สิบเอ^kดบาทถ้วน',
            '21' => 'ยี่สิบเอ^kดบาทถ้วน',
            '1000000' => 'หน^e่งล้านบาทถ้วน',
            '0.50' => 'ศ^Uนย^gบาทห้าสิบสตางค^g',
        ];

        foreach ($cases as $amount => $expected) {
            $this->assertSame($this->thai($expected), ThaiBahtText::make($amount), "amount {$amount}");
        }
    }
}
