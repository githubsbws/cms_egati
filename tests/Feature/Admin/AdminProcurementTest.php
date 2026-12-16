<?php

namespace Tests\Feature\Admin;

use App\Helpers\PermissionHelper;
use App\Models\ProcurementAgency;
use App\Models\ProcurementMethod;
use App\Models\ProcurementRecord;
use App\Models\ProcurementVendor;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Runs on the real PostgreSQL connection and rolls back every test (see AdminNewsTest).
 */
class AdminProcurementTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $admin = Users::where('superuser', 1)->firstOrFail();
        $this->withSession(['session_token' => $admin->_token])->actingAs($admin);
    }

    public function test_every_list_and_form_page_loads(): void
    {
        foreach (['plan', 'price', 'notice', 'winner_in', 'winner_out'] as $type) {
            $this->get(route("admin.procurement.{$type}.index"))->assertOk();
            $this->get(route("admin.procurement.{$type}.create"))->assertOk();
        }
        foreach (['agency', 'work_type', 'method'] as $kind) {
            $this->get(route("admin.procurement.{$kind}.index"))->assertOk();
        }
    }

    public function test_the_price_form_offers_the_two_price_methods_and_the_other_forms_every_active_method(): void
    {
        $specific = ProcurementMethod::where('name', ProcurementMethod::PRICE_METHODS[0])->firstOrFail();
        $competitive = ProcurementMethod::firstOrCreate(['name' => ProcurementMethod::PRICE_METHODS[1]], ['name_en' => 'Competitive method', 'sort_order' => 99, 'is_active' => 'y']);
        $options = function (string $type): array {
            preg_match('#<select id="method_id".*?</select>#s', $this->get(route("admin.procurement.{$type}.create"))->assertOk()->getContent(), $select);
            preg_match_all('#<option value="(\d+)"#', $select[0] ?? '', $ids);

            return array_map('intval', $ids[1]);
        };

        $this->assertEqualsCanonicalizing([$specific->id, $competitive->id], $options('price'));
        $this->assertEqualsCanonicalizing(ProcurementMethod::active()->pluck('id')->all(), $options('notice'));
    }

    public function test_a_winner_is_saved_with_its_vendor_and_file_and_the_vendor_is_reused(): void
    {
        $payload = [
            'fiscal_year' => 2026, 'title' => 'Test purchase', 'status' => 'published',
            'vendor_name' => '  Test   Vendor Co.,Ltd. ',
            'amount' => '1,250,000.50', 'published_on' => '2026-05-01', 'reference_no' => 'PO 1/2026', 'reason' => '1',
            'files' => ['general' => [UploadedFile::fake()->create('award.pdf', 50, 'application/pdf')]],
        ];

        $this->post(route('admin.procurement.winner_in.store'), $payload)->assertRedirect(route('admin.procurement.winner_in.index'));
        $this->post(route('admin.procurement.winner_in.store'), array_replace($payload, ['title' => 'Second purchase', 'files' => []]))->assertRedirect();

        $vendor = ProcurementVendor::where('name', 'Test Vendor Co.,Ltd.')->sole();
        $record = ProcurementRecord::where('title', 'Test purchase')->sole();
        $this->assertSame($vendor->id, $record->vendor_id);
        $this->assertSame('1250000.50', $record->amount);
        $this->assertSame(2, $vendor->records()->count());
        $this->assertStringStartsWith('procurement/winner_in/', $record->attachments->sole()->file_path);
    }

    public function test_fields_that_a_type_does_not_use_are_refused(): void
    {
        $this->post(route('admin.procurement.plan.store'), ['fiscal_year' => 2026, 'title' => 'Plan', 'status' => 'published', 'vendor_name' => 'X'])
            ->assertSessionHasErrors('vendor_name');
        $this->post(route('admin.procurement.winner_in.store'), ['fiscal_year' => 2026, 'title' => 'W', 'status' => 'published', 'published_on' => '2026-01-01'])
            ->assertSessionHasErrors('vendor_name');
    }

    public function test_a_plan_takes_several_files_per_group_newest_first_and_they_can_be_removed(): void
    {
        $pdf = fn (string $name) => UploadedFile::fake()->create($name, 20, 'application/pdf');
        $this->post(route('admin.procurement.plan.store'), [
            'fiscal_year' => 2026, 'title' => 'Plan A', 'status' => 'draft', 'amount' => '6,642,000.00',
            'files' => ['plan' => [$pdf('plan-1.pdf'), $pdf('plan-2.pdf')]],
            'urls' => ['amendment' => 'https://drive.example.com/file/1'],
        ])->assertRedirect();
        $record = ProcurementRecord::where('title', 'Plan A')->sole();
        $this->assertSame(3, $record->attachments()->count());
        $this->assertSame('draft', $record->status);
        $this->assertSame(['plan-2.pdf', 'plan-1.pdf'], $record->attachments->where('kind', 'plan')->pluck('original_name')->values()->all());

        // a later upload goes on top of the group
        $this->put(route('admin.procurement.plan.update', $record), [
            'fiscal_year' => 2026, 'title' => 'Plan A', 'status' => 'published',
            'files' => ['plan' => [$pdf('plan-3.pdf')], 'cancellation' => [$pdf('cancel.pdf')]],
        ])->assertRedirect();
        $record->refresh()->load('attachments');
        $this->assertSame('plan-3.pdf', $record->attachments->where('kind', 'plan')->first()->original_name);
        $this->assertSame(1, $record->attachments->where('kind', 'cancellation')->count());

        $remove = $record->attachments->where('kind', 'plan')->pluck('id')->take(2)->all();
        $this->put(route('admin.procurement.plan.update', $record), [
            'fiscal_year' => 2026, 'title' => 'Plan A', 'status' => 'published', 'remove_attachments' => $remove,
        ])->assertRedirect();
        $this->assertSame(3, $record->attachments()->count());
        $this->assertSame(0, $record->attachments()->whereIn('id', $remove)->count());
    }

    public function test_the_commercial_reference_price_keeps_a_single_file_that_a_new_one_replaces(): void
    {
        $pdf = fn (string $name) => UploadedFile::fake()->create($name, 20, 'application/pdf');
        $this->post(route('admin.procurement.price.store'), [
            'fiscal_year' => 2026, 'title' => 'Price', 'status' => 'published', 'published_on' => '2026-02-02',
            'files' => ['price' => [$pdf('one.pdf'), $pdf('two.pdf')]],
        ])->assertRedirect();
        $record = ProcurementRecord::where('title', 'Price')->sole();
        $this->assertSame(['one.pdf'], $record->attachments->pluck('original_name')->all());
        $this->publicDisk()->assertExists($record->attachments->sole()->file_path);
        $first = $record->attachments->sole()->file_path;

        $this->put(route('admin.procurement.price.update', $record), [
            'fiscal_year' => 2026, 'title' => 'Price', 'status' => 'published', 'published_on' => '2026-02-02',
            'urls' => ['price' => 'https://drive.example.com/price'],
        ])->assertRedirect();
        $record->refresh()->load('attachments');
        $this->assertSame('https://drive.example.com/price', $record->attachments->sole()->external_url);
        $this->publicDisk()->assertMissing($first);
    }

    public function test_a_notice_takes_files_in_its_three_groups_and_an_unsafe_upload_is_refused(): void
    {
        $this->post(route('admin.procurement.notice.store'), [
            'fiscal_year' => 2026, 'title' => 'Notice', 'status' => 'published', 'published_on' => '2026-02-02',
            'files' => ['focal' => [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')], 'announcement' => [UploadedFile::fake()->create('b.pdf', 10, 'application/pdf'), UploadedFile::fake()->create('c.pdf', 10, 'application/pdf')]],
        ])->assertRedirect();
        $record = ProcurementRecord::where('title', 'Notice')->sole();
        $this->assertSame(3, $record->attachments()->count());
        $this->assertSame(2, $record->attachments()->where('kind', 'announcement')->count());

        $this->post(route('admin.procurement.notice.store'), [
            'fiscal_year' => 2026, 'title' => 'Bad', 'status' => 'published', 'published_on' => '2026-02-02',
            'files' => ['announcement' => [UploadedFile::fake()->create('evil.php', 1)]],
        ])->assertSessionHasErrors('files.announcement.0');
    }

    public function test_each_menu_form_shows_its_document_groups_and_only_pdf_is_accepted(): void
    {
        $groups = ['plan' => ['plan', 'amendment', 'cancellation'], 'price' => ['price'], 'notice' => ['focal', 'draft', 'announcement'], 'winner_in' => ['general'], 'winner_out' => ['general']];
        foreach ($groups as $type => $kinds) {
            $page = $this->get(route("admin.procurement.{$type}.create"))->assertOk();
            foreach ($kinds as $kind) {
                $page->assertSee("name=\"files[{$kind}][]\"", false)->assertSee("name=\"urls[{$kind}]\"", false);
            }
            $page->assertSee('application/pdf', false);
        }
        $this->get(route('admin.procurement.winner_in.create'))->assertSee(__('admin/procurement.tax_id_note'));

        foreach (['b.docx', 'b.xlsx', 'b.zip'] as $name) {
            $this->post(route('admin.procurement.notice.store'), [
                'fiscal_year' => 2026, 'title' => 'Not a pdf', 'status' => 'published', 'published_on' => '2026-02-02',
                'files' => ['announcement' => [UploadedFile::fake()->create($name, 10)]],
            ])->assertSessionHasErrors('files.announcement.0');
        }
    }

    public function test_delete_is_soft_and_a_record_cannot_be_opened_under_another_type(): void
    {
        $record = ProcurementRecord::create(['type' => 'price', 'fiscal_year' => 2026, 'title' => 'P', 'status' => 'published', 'published_on' => '2026-01-01']);

        $this->get(route('admin.procurement.plan.edit', $record))->assertNotFound();
        $this->delete(route('admin.procurement.price.destroy', $record))->assertRedirect();
        $this->assertSoftDeleted('procurement_records', ['id' => $record->id]);
    }

    public function test_list_filters_by_year_and_search(): void
    {
        ProcurementRecord::create(['type' => 'price', 'fiscal_year' => 2031, 'title' => 'Unique Marker Alpha', 'status' => 'published', 'published_on' => '2031-01-01']);
        ProcurementRecord::create(['type' => 'price', 'fiscal_year' => 2032, 'title' => 'Unique Marker Beta', 'status' => 'published', 'published_on' => '2032-01-01']);

        $this->get(route('admin.procurement.price.index', ['year' => 2031, 'q' => 'Unique Marker']))
            ->assertOk()->assertSee('Unique Marker Alpha')->assertDontSee('Unique Marker Beta');
    }

    public function test_choices_can_be_added_renamed_switched_off_and_only_unused_ones_deleted(): void
    {
        $this->post(route('admin.procurement.agency.store'), ['name' => 'Agency One'])->assertRedirect(route('admin.procurement.agency.index'));
        $this->post(route('admin.procurement.agency.store'), ['name' => 'Agency One'])->assertSessionHasErrors('name');
        $one = ProcurementAgency::where('name', 'Agency One')->sole();
        $this->assertSame('y', $one->is_active);

        $this->put(route('admin.procurement.agency.update', $one->id), ['name' => 'Agency 1'])->assertRedirect();
        $one->refresh();
        $this->assertSame('Agency 1', $one->name);
        $this->assertNull($one->full_name);
        $this->assertSame('n', $one->is_active);

        // Agencies also have a full name (the name is the short name); the other lists do not
        $this->put(route('admin.procurement.agency.update', $one->id), ['name' => 'Agency 1', 'full_name' => '  Agency   One Company Limited ', 'is_active' => 1])->assertRedirect();
        $this->assertSame('Agency One Company Limited', $one->fresh()->full_name);
        $this->get(route('admin.procurement.agency.index'))->assertOk()->assertSee('Agency One Company Limited');
        $this->put(route('admin.procurement.agency.update', $one->id), ['name' => 'Agency 1', 'full_name' => ''])->assertRedirect();
        $this->assertNull($one->fresh()->full_name);
        $this->put(route('admin.procurement.agency.update', $one->id), ['name' => 'Agency 1', 'is_active' => 0])->assertRedirect();
        $this->get(route('admin.procurement.method.index'))->assertOk()->assertDontSee(__('admin/procurement.col_full_name'));

        $record = ProcurementRecord::create(['type' => 'price', 'fiscal_year' => 2026, 'title' => 'P', 'status' => 'published', 'published_on' => '2026-01-01', 'agency_id' => $one->id]);
        $this->delete(route('admin.procurement.agency.destroy', $one->id))->assertSessionHasErrors();
        $this->assertNotNull(ProcurementAgency::find($one->id));

        $spare = ProcurementMethod::create(['name' => 'Spare']);
        $this->delete(route('admin.procurement.method.destroy', $spare->id))->assertRedirect();
        $this->assertNull(ProcurementMethod::find($spare->id));

        // A switched-off choice is hidden from new records but still shown on the record that uses it
        $this->get(route('admin.procurement.price.create'))->assertDontSee('Agency 1');
        $this->get(route('admin.procurement.price.edit', $record))->assertSee('Agency 1');
    }

    public function test_the_same_vendor_name_is_stored_once(): void
    {
        $first = ProcurementVendor::findOrCreateByName('  Same   Co. ');
        $second = ProcurementVendor::findOrCreateByName('same co.');

        $this->assertSame($first->id, $second->id);
        $this->assertSame('Same Co.', $first->name);
    }

    public function test_winner_out_is_visible_only_to_its_creator_and_the_admin(): void
    {
        $mine = ProcurementRecord::create(['type' => 'winner_out', 'fiscal_year' => 2031, 'title' => 'Mine', 'status' => 'published', 'created_by' => 999999, 'reason' => 'R-mine']);
        $other = ProcurementRecord::create(['type' => 'winner_out', 'fiscal_year' => 2031, 'title' => 'Other', 'status' => 'published', 'created_by' => 888888]);
        $user = (new Users)->forceFill(['id' => 999999, 'superuser' => 0, 'group_id' => 2, '_token' => Users::where('superuser', 1)->firstOrFail()->_token]);
        (new \ReflectionProperty(PermissionHelper::class, 'allowedMenuIds'))->setValue(null, [7]);

        $this->actingAs($user)->get(route('admin.procurement.winner_out.index'))->assertSee('Mine')->assertSee('R-mine')->assertDontSee('Other');
        $this->actingAs($user)->get(route('admin.procurement.winner_out.edit', $other))->assertNotFound();

        (new \ReflectionProperty(PermissionHelper::class, 'allowedMenuIds'))->setValue(null, null);
        $admin = Users::where('superuser', 1)->firstOrFail();
        $this->actingAs($admin)->get(route('admin.procurement.winner_out.index'))->assertSee('Mine')->assertSee('Other');
        $this->get(route('admin.procurement.winner_out.create'))->assertDontSee('vendor_tax_id');
    }
}
