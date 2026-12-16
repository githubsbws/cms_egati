<?php

namespace Tests\Feature\Admin;

use App\Helpers\MenuLabel;
use App\Helpers\PermissionHelper;
use App\Models\AdminGroup;
use App\Models\ProcurementRecord;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use ReflectionProperty;
use Tests\TestCase;

/**
 * The award notices of the requesting units (Procurement, M07-05) are open to every group member: a group without the
 * permission of menu 7 sees that one sub menu, can work with the records it created, and gets a 403 on the rest.
 */
class WinnerOutAccessTest extends TestCase
{
    use DatabaseTransactions;

    private const SUB_MENU_CODES = ['M07-01', 'M07-02', 'M07-03', 'M07-04', 'M07-05', 'M07-06', 'M07-07', 'M07-08'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        $this->setAllowedMenus(null);
        parent::tearDown();
    }

    /**
     * Fix the menus the group of the signed-in user may see (PermissionHelper keeps them for the request), null to forget.
     *
     * @param  array<int, int>|null  $menuIds
     */
    private function setAllowedMenus(?array $menuIds): void
    {
        (new ReflectionProperty(PermissionHelper::class, 'allowedMenuIds'))->setValue(null, $menuIds);
    }

    /**
     * A signed-in member of group 2 whose group may see the given menus, or a user with no group at all.
     *
     * @param  array<int, int>  $menuIds
     */
    private function memberWith(array $menuIds, ?int $groupId = 2, int $id = 999999): Users
    {
        $user = (new Users)->forceFill(['id' => $id, 'superuser' => 0, 'group_id' => $groupId, '_token' => Users::where('superuser', 1)->firstOrFail()->_token]);
        $this->setAllowedMenus($menuIds);
        $this->withSession(['session_token' => $user->_token])->actingAs($user);

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $title = 'Own award'): array
    {
        return ['fiscal_year' => 2031, 'title' => $title, 'status' => 'published', 'vendor_name' => 'Vendor Own Co.', 'published_on' => '2031-05-05'];
    }

    public function test_a_group_without_menu_7_sees_the_procurement_menu_with_the_winner_out_item_only(): void
    {
        $this->memberWith([]);

        $page = $this->get(route('admin.procurement.winner_out.index'))->assertOk();
        $page->assertSee('<span class="badge text-bg-warning font-monospace me-1">M07</span>', false);
        $page->assertSee('<span class="badge text-bg-info font-monospace me-1">M07-05</span>', false);
        foreach (array_diff(self::SUB_MENU_CODES, ['M07-05']) as $code) {
            $page->assertDontSee('<span class="badge text-bg-info font-monospace me-1">'.$code.'</span>', false);
        }
        // The other main menus stay hidden
        $page->assertDontSee('<span class="badge text-bg-warning font-monospace me-1">M08</span>', false);
        $page->assertDontSee('<span class="badge text-bg-warning font-monospace me-1">M03</span>', false);
    }

    public function test_the_menu_shows_on_the_home_page_too(): void
    {
        $this->memberWith([]);

        $this->get(route('admin.home'))->assertOk()
            ->assertSee('<span class="badge text-bg-info font-monospace me-1">M07-05</span>', false)
            ->assertDontSee('<span class="badge text-bg-info font-monospace me-1">M07-01</span>', false);
    }

    public function test_a_group_with_menu_7_still_sees_every_sub_menu(): void
    {
        $this->memberWith([7]);

        $page = $this->get(route('admin.procurement.price.index'))->assertOk();
        foreach (self::SUB_MENU_CODES as $code) {
            $page->assertSee('<span class="badge text-bg-info font-monospace me-1">'.$code.'</span>', false);
        }
    }

    public function test_a_user_who_is_in_no_group_gets_no_menu_and_no_page(): void
    {
        $this->memberWith([], null);

        $this->get(route('admin.home'))->assertOk()->assertDontSee('<span class="badge text-bg-warning font-monospace me-1">M07</span>', false);
        $this->get(route('admin.procurement.winner_out.index'))->assertForbidden();
        $this->get(route('admin.procurement.winner_out.create'))->assertForbidden();
        $this->post(route('admin.procurement.winner_out.store'), $this->payload())->assertForbidden();
        $this->assertDatabaseMissing('procurement_records', ['title' => 'Own award']);
    }

    public function test_the_other_procurement_pages_stay_closed_to_a_group_without_menu_7(): void
    {
        $this->memberWith([]);

        foreach (['plan', 'price', 'notice', 'winner_in'] as $type) {
            $this->get(route("admin.procurement.{$type}.index"))->assertForbidden();
            $this->get(route("admin.procurement.{$type}.create"))->assertForbidden();
        }
        foreach (['agency', 'work_type', 'method'] as $kind) {
            $this->get(route("admin.procurement.{$kind}.index"))->assertForbidden();
        }
        $this->post(route('admin.procurement.winner_in.store'), $this->payload())->assertForbidden();
        $this->get(route('admin.procurement.winner_in.export', ['year' => 2031]))->assertForbidden();
        $this->assertDatabaseMissing('procurement_records', ['title' => 'Own award']);
    }

    public function test_a_group_without_menu_7_works_with_its_own_winner_out_records(): void
    {
        $user = $this->memberWith([]);

        $this->get(route('admin.procurement.winner_out.create'))->assertOk();
        $this->post(route('admin.procurement.winner_out.store'), $this->payload())->assertRedirect(route('admin.procurement.winner_out.index'));

        $record = ProcurementRecord::where('title', 'Own award')->firstOrFail();
        $this->assertSame('winner_out', $record->type);
        $this->assertSame($user->id, (int) $record->created_by);

        $this->get(route('admin.procurement.winner_out.index'))->assertOk()->assertSee('Own award');
        $this->get(route('admin.procurement.winner_out.edit', $record))->assertOk();
        $this->put(route('admin.procurement.winner_out.update', $record), $this->payload('Own award edited'))->assertRedirect();
        $this->assertSame('Own award edited', $record->fresh()->title);
        $this->get(route('admin.procurement.winner_out.export', ['year' => 2031]))->assertOk();

        $this->delete(route('admin.procurement.winner_out.destroy', $record))->assertRedirect();
        $this->assertSoftDeleted($record);
    }

    public function test_a_group_without_menu_7_cannot_reach_the_records_of_others(): void
    {
        $other = ProcurementRecord::create(['type' => 'winner_out', 'fiscal_year' => 2031, 'title' => 'Someone else award', 'status' => 'published', 'created_by' => 888888]);
        $mine = ProcurementRecord::create(['type' => 'winner_out', 'fiscal_year' => 2031, 'title' => 'My own award', 'status' => 'published', 'created_by' => 999999]);
        $this->memberWith([]);

        $this->get(route('admin.procurement.winner_out.index'))->assertOk()->assertSee('My own award')->assertDontSee('Someone else award');
        $this->get(route('admin.procurement.winner_out.edit', $mine))->assertOk();
        $this->get(route('admin.procurement.winner_out.edit', $other))->assertNotFound();
        $this->put(route('admin.procurement.winner_out.update', $other), $this->payload('Hijacked'))->assertNotFound();
        $this->delete(route('admin.procurement.winner_out.destroy', $other))->assertNotFound();
        $this->assertNull($other->fresh()->deleted_at);
        $this->assertSame('Someone else award', $other->fresh()->title);
    }

    public function test_the_other_record_types_cannot_be_reached_through_the_winner_out_url(): void
    {
        $plan = ProcurementRecord::create(['type' => 'plan', 'fiscal_year' => 2031, 'title' => 'A plan', 'status' => 'published']);
        $this->memberWith([]);

        $this->get(route('admin.procurement.winner_out.edit', $plan))->assertNotFound();
        $this->delete(route('admin.procurement.winner_out.destroy', $plan))->assertNotFound();
        $this->assertNull($plan->fresh()->deleted_at);
    }

    public function test_the_group_permission_form_tells_what_a_group_still_sees_without_menu_7(): void
    {
        $admin = Users::where('superuser', 1)->firstOrFail();
        $this->withSession(['session_token' => $admin->_token])->actingAs($admin);
        $group = AdminGroup::create(['group_name' => 'Note group', 'active' => 'y', 'is_superuser' => 0]);

        $page = $this->get(route('admin.permission.group.edit', $group))->assertOk();

        $page->assertSee(__('admin/permission.open_child_note', ['menu' => 'M07-05 '.MenuLabel::for('procurement_winner_out')]), false);
        $this->assertSame(1, substr_count($page->getContent(), 'text-muted ms-2'), 'Only the procurement menu carries the note.');
    }

    public function test_a_superuser_is_not_affected(): void
    {
        $admin = Users::where('superuser', 1)->firstOrFail();
        $this->withSession(['session_token' => $admin->_token])->actingAs($admin);

        foreach (['plan', 'price', 'notice', 'winner_in', 'winner_out'] as $type) {
            $this->get(route("admin.procurement.{$type}.index"))->assertOk();
        }
        $this->get(route('admin.procurement.agency.index'))->assertOk();
    }
}
