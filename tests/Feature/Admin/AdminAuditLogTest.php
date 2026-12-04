<?php

namespace Tests\Feature\Admin;

use App\Models\AdminGroup;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\ContactMessage;
use App\Models\Users;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Audit log (admin_menus id 6): who did what and when in the back office.
 */
class AdminAuditLogTest extends TestCase
{
    use DatabaseTransactions;

    protected Users $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Users::where('superuser', 1)->firstOrFail();
        $this->withSession(['session_token' => $this->admin->_token])->actingAs($this->admin);
        AuditLog::query()->delete();
    }

    /**
     * @return array<string, mixed>
     */
    protected function business(array $override = []): array
    {
        return array_replace_recursive([
            'slug' => 'audit-wind', 'theme' => 'sun', 'code' => 'vn', 'short' => 'AUDIT WIND', 'value' => '120', 'is_active' => '1',
            'translations' => [
                'th' => ['name' => 'ลมทดสอบ', 'country' => 'เวียดนาม', 'type' => 'ลม', 'unit' => 'MW', 'copy' => 'ข้อความ'],
                'en' => ['name' => 'Audit Wind', 'country' => 'Vietnam', 'type' => 'Wind', 'unit' => 'MW', 'copy' => 'Text'],
            ],
        ], $override);
    }

    public function test_sign_in_failed_sign_in_and_sign_out_are_logged(): void
    {
        event(new Login('web', $this->admin, false));

        $this->app['auth']->forgetGuards(); // a visitor on the sign in page
        $this->post(route('login.attempt'), ['email' => 'nobody@example.com', 'password' => 'a-wrong-password-1'])->assertSessionHasErrors('email');

        $this->withSession(['session_token' => $this->admin->_token])->actingAs($this->admin);
        $this->post(route('logout'))->assertRedirect();

        $this->assertSame(['login', 'login_failed', 'logout'], AuditLog::orderBy('id')->pluck('action')->all());
        $this->assertSame($this->admin->username, AuditLog::where('action', 'login')->value('user_name'));
        $failed = AuditLog::where('action', 'login_failed')->sole();
        $this->assertNull($failed->user_id);
        $this->assertSame('nobody@example.com', $failed->subject_label);
        $this->assertStringNotContainsString('a-wrong-password-1', json_encode($failed->getAttributes()));
    }

    public function test_create_update_and_delete_of_a_record_are_logged_as_one_line_each(): void
    {
        $this->post(route('admin.business.store'), $this->business())->assertRedirect();
        $business = Business::where('slug', 'audit-wind')->firstOrFail();

        // the record and its two translations are saved in one request: one line
        $created = AuditLog::where('action', 'create')->sole();
        $this->assertSame('business', $created->menu);
        $this->assertSame('Business', $created->subject_type);
        $this->assertSame((string) $business->id, $created->subject_id);
        $this->assertSame('audit-wind', $created->subject_label);
        $this->assertSame($this->admin->id, $created->user_id);
        $this->assertSame(1, AuditLog::count());

        $this->put(route('admin.business.update', $business), array_diff_key($this->business(['value' => '300', 'translations' => ['th' => ['name' => 'ลมใหม่', 'copy' => str_repeat('ข', 500)]]]), ['slug' => 1]))->assertRedirect();

        $updated = AuditLog::where('action', 'update')->sole();
        $this->assertSame(['120', '300'], $updated->changes['value']);
        $this->assertSame(['ลมทดสอบ', 'ลมใหม่'], $updated->changes['th.name']);
        $this->assertNull($updated->changes['th.copy']); // long text: the field name only

        $this->delete(route('admin.business.destroy', $business))->assertRedirect();
        $this->assertSame(['create', 'update', 'delete'], AuditLog::orderBy('id')->pluck('action')->all());
    }

    public function test_permissions_of_a_group_are_logged_by_menu(): void
    {
        $group = AdminGroup::create(['group_name' => 'Audit group', 'active' => 'y', 'is_superuser' => 0]);

        $this->put(route('admin.permission.group.permission.update', $group), ['admin_menu_ids' => [2, 8]])->assertRedirect();

        $log = AuditLog::where('menu', 'permission')->sole();
        $this->assertSame('update', $log->action);
        $this->assertSame('Audit group', $log->subject_label);
        $this->assertSame([null, 'y'], $log->changes['menu 2']);
        $this->assertSame([null, 'y'], $log->changes['menu 8']);
    }

    public function test_export_and_opened_messages_are_logged_without_their_content(): void
    {
        $this->get(route('admin.procurement.plan.export', ['year' => 2026]))->assertOk();
        $this->assertSame('procurement-plan-2026-year.xlsx', AuditLog::where('action', 'export')->sole()->subject_label);

        $message = ContactMessage::create(['name' => 'Somchai', 'email' => 's@example.com', 'topic' => 'general', 'message' => 'secret words here']);
        $this->get(route('admin.contact.messages.show', $message))->assertOk();
        $this->delete(route('admin.contact.messages.destroy', $message))->assertRedirect();

        $this->assertSame(['view', 'delete'], AuditLog::where('menu', 'contact')->orderBy('id')->pluck('action')->all());
        $this->assertStringNotContainsString('secret words', json_encode(AuditLog::all()->map->getAttributes()));
    }

    public function test_nothing_is_logged_outside_the_back_office(): void
    {
        Business::create(['slug' => 'no-log', 'theme' => 'sun', 'code' => 'XX', 'short' => 'NO LOG', 'value' => '1']);
        ContactMessage::create(['name' => 'A', 'email' => 'a@example.com', 'topic' => 'general', 'message' => 'Hi']);
        $this->get('/th/contact')->assertOk();

        $this->assertSame(0, AuditLog::count());
    }

    public function test_the_list_filters_and_the_detail_page_work(): void
    {
        $this->post(route('admin.business.store'), $this->business());
        $log = AuditLog::where('action', 'create')->firstOrFail();
        AuditLog::create(['user_name' => 'someone', 'action' => 'login', 'menu' => 'auth', 'subject_label' => 'old-login-row', 'created_at' => now()->subDays(40)]);

        $this->get(route('admin.audit.index'))->assertOk()->assertSee('audit-wind')->assertSee('old-login-row');
        $this->get(route('admin.audit.index', ['menu' => 'business']))->assertOk()->assertSee('audit-wind')->assertDontSee('old-login-row');
        $this->get(route('admin.audit.index', ['action' => 'login']))->assertOk()->assertSee('old-login-row')->assertDontSee('audit-wind');
        $this->get(route('admin.audit.index', ['user' => 'someone']))->assertOk()->assertSee('old-login-row')->assertDontSee('audit-wind');
        $this->get(route('admin.audit.index', ['from' => now()->subDays(5)->format('Y-m-d')]))->assertOk()->assertSee('audit-wind')->assertDontSee('old-login-row');
        $this->get(route('admin.audit.index', ['from' => '2030-02-01', 'to' => '2030-01-01']))->assertSessionHasErrors('to');
        $this->get(route('admin.audit.index', ['q' => 'AUDIT-WIND']))->assertOk()->assertSee('audit-wind');

        $this->get(route('admin.audit.show', $log))->assertOk()->assertSee('audit-wind')->assertSee('+BusinessTranslation');
    }

    public function test_old_lines_are_pruned(): void
    {
        $old = AuditLog::create(['action' => 'login', 'menu' => 'auth', 'created_at' => now()->subDays(400)]);
        $recent = AuditLog::create(['action' => 'login', 'menu' => 'auth', 'created_at' => now()->subDays(10)]);

        $this->artisan('audit:prune')->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
    }

    public function test_a_user_without_the_menu_is_refused(): void
    {
        $this->actingAs((new Users)->forceFill(['id' => 999999, 'superuser' => 0, 'group_id' => null, '_token' => $this->admin->_token]));

        $this->get(route('admin.audit.index'))->assertForbidden();
    }
}
