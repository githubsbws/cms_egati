<?php

namespace Tests\Feature\Admin;

use App\Helpers\PermissionHelper;
use App\Models\AdminGroup;
use App\Models\Permission;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Admin users (admin_menus id 10): a user of the top group (id 1) is a superuser, because that group has no menu rights
 * saved and passes every menu check through users.superuser.
 */
class AdminPermissionUserTest extends TestCase
{
    use DatabaseTransactions;

    protected Users $admin;

    protected AdminGroup $otherGroup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Users::where('superuser', 1)->firstOrFail();
        $this->withSession(['session_token' => $this->admin->_token])->actingAs($this->admin);
        $this->assertNotNull(AdminGroup::find(1), 'The top administrator group (id 1) must exist.');
        $this->otherGroup = AdminGroup::create(['group_name' => 'Editors', 'active' => 'y', 'is_superuser' => 0]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function form(int $group, string $name = 'perm_user'): array
    {
        return [
            'username' => $name, 'email' => "{$name}@example.com", 'password' => 'Str0ng-Passw0rd!', 'password_confirmation' => 'Str0ng-Passw0rd!',
            'firstname' => 'Test', 'lastname' => 'User', 'group_id' => $group,
        ];
    }

    public function test_a_new_user_of_group_1_is_a_superuser_and_one_of_another_group_is_not(): void
    {
        $this->post(route('admin.permission.user.store'), $this->form(1, 'top_user'))->assertRedirect();
        $this->post(route('admin.permission.user.store'), $this->form($this->otherGroup->id, 'editor_user'))->assertRedirect();

        $this->assertSame(1, (int) Users::where('username', 'top_user')->value('superuser'));
        $this->assertSame(0, (int) Users::where('username', 'editor_user')->value('superuser'));
    }

    public function test_moving_a_user_into_group_1_makes_a_superuser_and_out_of_it_removes_it(): void
    {
        $this->post(route('admin.permission.user.store'), $this->form($this->otherGroup->id));
        $user = Users::where('username', 'perm_user')->firstOrFail();
        $update = fn (int $group) => $this->put(route('admin.permission.user.update', $user), ['username' => 'perm_user'] + $this->form($group) + ['phone' => null])->assertRedirect(route('admin.permission.user'));

        $update(1);
        $this->assertSame(1, (int) $user->refresh()->superuser);
        $this->assertSame(1, (int) $user->group_id);

        $update($this->otherGroup->id);
        $this->assertSame(0, (int) $user->refresh()->superuser);
        $this->assertSame($this->otherGroup->id, (int) $user->group_id);
    }

    public function test_saving_a_user_who_stays_in_another_group_keeps_the_flag_he_has(): void
    {
        $this->post(route('admin.permission.user.store'), $this->form($this->otherGroup->id));
        $user = Users::where('username', 'perm_user')->firstOrFail();
        $user->forceFill(['superuser' => 1])->save(); // set by hand before: not changed by saving in the same group

        $this->put(route('admin.permission.user.update', $user), $this->form($this->otherGroup->id))->assertRedirect();

        $this->assertSame(1, (int) $user->refresh()->superuser);
    }

    public function test_an_administrator_can_change_the_email_of_a_user(): void
    {
        $this->post(route('admin.permission.user.store'), $this->form($this->otherGroup->id));
        $user = Users::where('username', 'perm_user')->firstOrFail();

        $this->get(route('admin.permission.user.edit', $user))->assertOk()->assertSee('name="email"', false)->assertSee('value="perm_user@example.com"', false);

        $this->put(route('admin.permission.user.update', $user), ['email' => '  New.Mail@Example.com '] + $this->form($this->otherGroup->id))
            ->assertRedirect(route('admin.permission.user'));

        $this->assertSame('new.mail@example.com', $user->refresh()->email);
    }

    public function test_the_email_must_be_valid_and_not_used_by_another_user(): void
    {
        $this->post(route('admin.permission.user.store'), $this->form($this->otherGroup->id));
        $this->post(route('admin.permission.user.store'), $this->form($this->otherGroup->id, 'second_user'));
        $user = Users::where('username', 'perm_user')->firstOrFail();

        $update = fn (string $email) => $this->put(route('admin.permission.user.update', $user), ['email' => $email] + $this->form($this->otherGroup->id));

        $update('second_user@example.com')->assertSessionHasErrors('email');
        $update('SECOND_USER@example.com')->assertSessionHasErrors('email');
        $update('not-an-email')->assertSessionHasErrors('email');
        $update('')->assertSessionHasErrors('email');
        $this->assertSame('perm_user@example.com', $user->refresh()->email);

        $update('perm_user@example.com')->assertSessionHasNoErrors(); // keeping his own e-mail is fine
    }

    /**
     * Signs in a user who may open the permission menu (id 10) but is not a superuser.
     */
    protected function signInAsPermissionEditor(): Users
    {
        Permission::create(['group_id' => $this->otherGroup->id, 'admin_menu_id' => 10, 'active' => 'y']);
        $editor = Users::create(['username' => 'perm_editor', 'email' => 'perm_editor@example.com', 'password' => 'Str0ng-Passw0rd!']);
        $editor->forceFill(['group_id' => $this->otherGroup->id, 'superuser' => 0, 'del_status' => 0, '_token' => 'editor-session-token'])->save();
        (new \ReflectionProperty(PermissionHelper::class, 'allowedMenuIds'))->setValue(null, null);
        $this->app['auth']->forgetGuards();
        $this->withSession(['session_token' => 'editor-session-token'])->actingAs($editor);

        return $editor;
    }

    public function test_a_non_superuser_cannot_put_anyone_in_group_1(): void
    {
        $editor = $this->signInAsPermissionEditor();

        $this->get(route('admin.permission.user'))->assertOk();
        $this->post(route('admin.permission.user.store'), $this->form(1, 'sneaky_top'))->assertSessionHasErrors('group_id');
        $this->assertNull(Users::where('username', 'sneaky_top')->first());

        // not even themselves
        $this->put(route('admin.permission.user.update', $editor), ['username' => 'perm_editor'] + $this->form(1, 'perm_editor'))->assertSessionHasErrors('group_id');
        $this->assertSame(0, (int) $editor->refresh()->superuser);
        $this->assertSame($this->otherGroup->id, (int) $editor->group_id);

        // other groups still work
        $this->post(route('admin.permission.user.store'), $this->form($this->otherGroup->id, 'new_editor'))->assertRedirect();
        $this->assertSame(0, (int) Users::where('username', 'new_editor')->value('superuser'));
    }

    public function test_a_non_superuser_cannot_change_or_disable_a_superuser(): void
    {
        $this->signInAsPermissionEditor();
        $superuser = $this->admin;
        $password = $superuser->getAuthPassword();

        $this->get(route('admin.permission.user.edit', $superuser))->assertForbidden();
        $this->put(route('admin.permission.user.update', $superuser), ['username' => $superuser->username] + $this->form($this->otherGroup->id, (string) $superuser->username))->assertForbidden();
        $this->put(route('admin.permission.user.cancel', $superuser))->assertForbidden();

        $superuser->refresh();
        $this->assertSame(1, (int) $superuser->superuser);
        $this->assertSame($password, $superuser->getAuthPassword());
    }

    public function test_a_non_superuser_cannot_change_or_remove_group_1(): void
    {
        $this->signInAsPermissionEditor();
        $top = AdminGroup::findOrFail(1);

        $this->put(route('admin.permission.group.permission.update', $top), ['admin_menu_ids' => [7]])->assertForbidden();
        $this->put(route('admin.permission.group.update', $top), ['group_name' => 'Hacked'])->assertForbidden();
        $this->delete(route('admin.permission.group.destroy', $top))->assertForbidden();
        $this->assertNotSame('Hacked', $top->refresh()->group_name);
        $this->assertSame('y', $top->active);
    }

    public function test_group_1_is_never_removed_even_by_a_superuser(): void
    {
        $this->delete(route('admin.permission.group.destroy', AdminGroup::findOrFail(1)))->assertForbidden();
        $this->assertSame('y', AdminGroup::findOrFail(1)->active);
    }

    public function test_rights_and_session_fields_cannot_be_mass_assigned(): void
    {
        $user = new Users(['username' => 'mass', 'email' => 'mass@example.com', 'password' => 'x', 'superuser' => 1, 'group_id' => 1, 'del_status' => 0, '_token' => 't', 'remember_token' => 'r']);

        $this->assertNull($user->superuser);
        $this->assertNull($user->group_id);
        $this->assertNull($user->del_status);
        $this->assertNull($user->_token);
        $this->assertNull($user->remember_token);
        $this->assertSame('mass', $user->username);
    }
}
