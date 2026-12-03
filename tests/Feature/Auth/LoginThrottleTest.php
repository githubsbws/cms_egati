<?php

namespace Tests\Feature\Auth;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Sign in: a wrong password shows one message; after 5 failures the wait is shown in seconds.
 */
class LoginThrottleTest extends TestCase
{
    private const EMAIL = 'throttle-test@example.com';

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear(Str::transliterate(self::EMAIL.'|127.0.0.1'));
    }

    protected function tearDown(): void
    {
        RateLimiter::clear(Str::transliterate(self::EMAIL.'|127.0.0.1'));
        parent::tearDown();
    }

    public function test_a_wrong_password_shows_the_failed_message(): void
    {
        $this->post(route('login.attempt'), ['email' => self::EMAIL, 'password' => 'wrong-password'])
            ->assertSessionHasErrors(['email' => __('auth.failed')]);
    }

    public function test_too_many_attempts_show_the_wait_in_seconds(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.attempt'), ['email' => self::EMAIL, 'password' => 'wrong-password']);
        }

        $response = $this->post(route('login.attempt'), ['email' => self::EMAIL, 'password' => 'wrong-password'])->assertStatus(429);
        $content = (string) $response->getContent();

        $this->assertMatchesRegularExpression('/\d+ (วินาที|seconds)/u', $content);
        $this->assertStringNotContainsString(':seconds', $content);
    }
}
