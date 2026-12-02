<?php

namespace Tests\Feature\Admin;

use App\Models\AdminGroup;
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
}
