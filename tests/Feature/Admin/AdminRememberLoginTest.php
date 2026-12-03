<?php

namespace Tests\Feature\Admin;

use App\Http\Middleware\EnsureSingleSession;
use App\Models\AuditLog;
use App\Models\Users;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * "Remember me" of the back office sign in. A remembered browser starts a new session without the password,
 * but only while it is still the latest sign in of that user (one device at a time).
 */
class AdminRememberLoginTest extends TestCase
{
    use DatabaseTransactions;

    private const PASSWORD = 'Str0ng-Passw0rd!';

    protected Users $user;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auth.remember_me' => true]); // off by default, switched on here
        $this->user = Users::create(['username' => 'remember_user', 'email' => 'remember@example.com', 'password' => self::PASSWORD]);
        $this->user->forceFill(['group_id' => 1, 'superuser' => 1, 'del_status' => 0])->save();
    }

    private function signIn(bool $remember): TestResponse
    {
        // a browser with no session: the test client keeps the session of the previous request unless it is flushed
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        return $this->post(route('login.attempt'), ['email' => 'remember@example.com', 'password' => self::PASSWORD] + ($remember ? ['remember' => '1'] : []));
    }

    /**
     * The cookies a sign in left in the browser: name => encrypted value (cookies that were deleted are left out).
     *
     * @return array<string, string>
     */
    private function rememberCookies(TestResponse $response): array
    {
        $cookies = [];
        foreach ($response->headers->getCookies() as $cookie) {
            if ((Str::startsWith($cookie->getName(), 'remember_web_') || $cookie->getName() === EnsureSingleSession::RESUME_COOKIE) && $cookie->getExpiresTime() > time()) {
                $cookies[$cookie->getName()] = $cookie->getValue();
            }
        }

        return $cookies;
    }

    /**
     * A browser that comes back with these cookies after its session ended: no session, no password.
     *
     * @param  array<string, string>  $cookies
     */
    private function comeBack(array $cookies): TestResponse
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        return $this->withUnencryptedCookies($cookies)->get('/admin');
    }

    public function test_signing_in_with_remember_me_leaves_cookies_for_30_days(): void
    {
        $response = $this->signIn(true)->assertRedirect('/admin');
        $cookies = $this->rememberCookies($response);

        $this->assertCount(2, $cookies);
        $this->assertNotEmpty($this->user->refresh()->remember_token);
        foreach ($response->headers->getCookies() as $cookie) {
            if (array_key_exists($cookie->getName(), $cookies)) {
                $this->assertGreaterThan(time() + 29 * 86400, $cookie->getExpiresTime());
                $this->assertLessThan(time() + 31 * 86400, $cookie->getExpiresTime());
            }
        }
    }

    public function test_signing_in_without_remember_me_leaves_no_remember_cookie(): void
    {
        $this->assertSame([], $this->rememberCookies($this->signIn(false)->assertRedirect('/admin')));
    }

    public function test_a_remembered_browser_signs_in_again_after_its_session_ended(): void
    {
        $cookies = $this->rememberCookies($this->signIn(true));

        $this->comeBack($cookies)->assertOk();
        $this->assertAuthenticatedAs($this->user);
        $this->assertSame(1, AuditLog::where('action', 'login')->where('subject_label', 'remember')->where('user_id', $this->user->id)->count());
    }

    public function test_without_the_remember_cookie_the_browser_must_sign_in(): void
    {
        $this->signIn(false);

        $this->comeBack([])->assertRedirect(route('login'));
    }

    public function test_the_remember_cookie_alone_is_not_enough(): void
    {
        $cookies = $this->rememberCookies($this->signIn(true));
        unset($cookies[EnsureSingleSession::RESUME_COOKIE]);

        $this->comeBack($cookies)->assertRedirect(route('login'));
    }

    public function test_a_later_sign_in_on_another_device_ends_the_remembered_one(): void
    {
        $remembered = $this->rememberCookies($this->signIn(true));

        $this->signIn(false)->assertRedirect('/admin'); // another device signs in: users._token is replaced

        $this->comeBack($remembered)->assertRedirect(route('login'));
    }

    public function test_signing_out_ends_the_remembered_sign_in(): void
    {
        $remembered = $this->rememberCookies($this->signIn(true));

        $this->app['auth']->forgetGuards();
        $this->withSession(['session_token' => $this->user->refresh()->_token])->actingAs($this->user)->post(route('logout'))->assertRedirect(route('login'));

        $this->comeBack($remembered)->assertRedirect(route('login'));
    }

    public function test_remember_me_is_off_by_default_and_ignored_when_off(): void
    {
        config(['auth.remember_me' => false]);

        $this->get(route('login'))->assertOk()->assertDontSee('name="remember"', false)->assertDontSee('จดจำฉันไว้');

        // a request that still sends the box does not leave a remember cookie
        $this->assertSame([], $this->rememberCookies($this->signIn(true)->assertRedirect('/admin')));
        $this->assertEmpty($this->user->refresh()->remember_token);
    }

    public function test_the_box_shows_when_remember_me_is_on(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('name="remember"', false)->assertSee('จดจำฉันไว้');
    }

    public function test_cookies_from_before_it_was_switched_off_stop_working(): void
    {
        $cookies = $this->rememberCookies($this->signIn(true));
        config(['auth.remember_me' => false]);

        $this->comeBack($cookies)->assertRedirect(route('login'));
    }
}
