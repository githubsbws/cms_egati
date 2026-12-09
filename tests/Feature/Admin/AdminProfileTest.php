<?php

namespace Tests\Feature\Admin;

use App\Models\Profiles;
use App\Models\Users;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Profile of the signed-in user (FR-AUTH-05): own name and phone, and a password change that needs the current password.
 * Runs on the real PostgreSQL connection and is rolled back after each test.
 */
class AdminProfileTest extends TestCase
{
    use DatabaseTransactions;

    private const OLD_PASSWORD = 'Old-Passw0rd-123!';

    private const NEW_PASSWORD = 'New-Passw0rd-456!';

    protected Users $user;

    protected function setUp(): void
    {
        parent::setUp();

        // A normal account without any menu permission: the profile must still open
        $this->user = UserFactory::new()->create(['password' => self::OLD_PASSWORD]);
        Profiles::create(['user_id' => $this->user->id, 'firstname' => 'Old', 'lastname' => 'Name', 'phone' => '021112222']);
        $this->withSession(['session_token' => $this->user->_token])->actingAs($this->user);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        auth()->logout();

        $this->get(route('admin.profile.edit'))->assertRedirect();
        $this->put(route('admin.profile.update'), [])->assertRedirect();
        $this->put(route('admin.profile.password.update'), [])->assertRedirect();
    }

    public function test_any_signed_in_user_can_open_the_profile_and_the_header_links_to_it(): void
    {
        $this->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertSee('name="firstname"', false)
            ->assertSee('value="Old"', false)
            ->assertSee($this->user->email)
            ->assertSee('href="'.route('admin.profile.edit').'"', false);
    }

    public function test_the_user_can_change_their_name_and_phone(): void
    {
        $this->put(route('admin.profile.update'), ['firstname' => 'Somchai', 'lastname' => 'Jaidee', 'phone' => '0812345678'])
            ->assertRedirect(route('admin.profile.edit'))
            ->assertSessionHas('success');

        $profile = Profiles::findOrFail($this->user->id);
        $this->assertSame(['Somchai', 'Jaidee', '0812345678'], [$profile->firstname, $profile->lastname, $profile->phone]);
    }

    public function test_a_user_without_a_profile_row_gets_one(): void
    {
        Profiles::where('user_id', $this->user->id)->delete();

        $this->put(route('admin.profile.update'), ['firstname' => 'New', 'lastname' => 'Person'])->assertSessionHasNoErrors();

        $this->assertSame('New', Profiles::findOrFail($this->user->id)->firstname);
    }

    public function test_the_profile_form_cannot_change_login_details_or_rights(): void
    {
        $this->put(route('admin.profile.update'), [
            'firstname' => 'A', 'lastname' => 'B',
            'username' => 'hacker', 'email' => 'hacker@example.com',
            'superuser' => 1, 'group_id' => 1, 'del_status' => 1,
        ])->assertSessionHasNoErrors();

        $fresh = Users::findOrFail($this->user->id);
        $this->assertSame($this->user->username, $fresh->username);
        $this->assertSame($this->user->email, $fresh->email);
        $this->assertSame(0, (int) $fresh->superuser);
        $this->assertNull($fresh->group_id);
        $this->assertSame(0, (int) $fresh->del_status);
    }

    public function test_the_profile_form_rejects_missing_or_too_long_values(): void
    {
        $this->put(route('admin.profile.update'), ['firstname' => '', 'lastname' => str_repeat('ก', 256), 'phone' => str_repeat('1', 51)])
            ->assertSessionHasErrors(['firstname', 'lastname', 'phone']);

        $this->assertSame('Old', Profiles::findOrFail($this->user->id)->firstname);
    }

    public function test_the_password_changes_with_the_right_current_password(): void
    {
        $this->put(route('admin.profile.password.update'), [
            'current_password' => self::OLD_PASSWORD,
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertRedirect(route('admin.profile.edit'))->assertSessionHas('success');

        $hash = Users::findOrFail($this->user->id)->password;
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $hash));
        $this->assertNotSame(self::NEW_PASSWORD, $hash);

        // Still signed in on this device
        $this->get(route('admin.profile.edit'))->assertOk();
    }

    public function test_a_wrong_current_password_changes_nothing(): void
    {
        $this->put(route('admin.profile.password.update'), [
            'current_password' => 'not-my-password',
            'password' => self::NEW_PASSWORD,
            'password_confirmation' => self::NEW_PASSWORD,
        ])->assertSessionHasErrorsIn('password', 'current_password');

        $this->assertTrue(Hash::check(self::OLD_PASSWORD, Users::findOrFail($this->user->id)->password));
    }

    public function test_a_weak_unconfirmed_or_unchanged_password_is_rejected(): void
    {
        $send = fn (array $data) => $this->put(route('admin.profile.password.update'), ['current_password' => self::OLD_PASSWORD] + $data);

        $send(['password' => 'short1', 'password_confirmation' => 'short1'])->assertSessionHasErrorsIn('password', 'password');
        $send(['password' => self::NEW_PASSWORD, 'password_confirmation' => 'something-else'])->assertSessionHasErrorsIn('password', 'password');
        $send(['password' => self::OLD_PASSWORD, 'password_confirmation' => self::OLD_PASSWORD])->assertSessionHasErrorsIn('password', 'password');

        $this->assertTrue(Hash::check(self::OLD_PASSWORD, Users::findOrFail($this->user->id)->password));
    }
}
