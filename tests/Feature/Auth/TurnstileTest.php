<?php

namespace Tests\Feature\Auth;

use App\Events\TurnstileFailed;
use App\Models\User;
use App\Services\TurnstileVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Cloudflare Turnstile validado en el servidor (Paso 2.5).
 */
class TurnstileTest extends TestCase
{
    use RefreshDatabase;

    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    private const SECRET = 'secreto-de-prueba';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.turnstile.enabled' => true,
            'services.turnstile.site_key' => 'clave-publica',
            'services.turnstile.secret_key' => self::SECRET,
        ]);
    }

    private function fakeCloudflare(bool $success): void
    {
        Http::fake([
            self::VERIFY_URL => Http::response([
                'success' => $success,
                'error-codes' => $success ? [] : ['invalid-input-response'],
            ]),
        ]);
    }

    public function test_login_without_token_is_rejected_before_checking_credentials()
    {
        Http::fake();
        Event::fake([TurnstileFailed::class]);
        $user = User::factory()->withoutTwoFactor()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertSessionHasErrors('captcha');

        $this->assertGuest();
        Http::assertNothingSent();
        Event::assertDispatched(TurnstileFailed::class);
    }

    public function test_login_with_a_rejected_token_fails()
    {
        $this->fakeCloudflare(false);
        $user = User::factory()->withoutTwoFactor()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            'cf-turnstile-response' => 'token-invalido',
        ])->assertSessionHasErrors('captcha');

        $this->assertGuest();
    }

    public function test_login_with_a_valid_token_continues_and_sends_the_secret_only_to_cloudflare()
    {
        $this->fakeCloudflare(true);
        $user = User::factory()->withoutTwoFactor()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            'cf-turnstile-response' => 'token-valido',
        ])->assertSessionHasNoErrors();

        $this->assertAuthenticatedAs($user);

        Http::assertSent(fn (Request $request) => $request->url() === self::VERIFY_URL
            && $request['secret'] === self::SECRET
            && $request['response'] === 'token-valido'
            && $request['remoteip'] === '127.0.0.1');
    }

    public function test_it_fails_closed_when_cloudflare_is_unreachable()
    {
        Http::fake(fn () => throw new ConnectionException('sin conexión'));
        $user = User::factory()->withoutTwoFactor()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            'cf-turnstile-response' => 'token',
        ])->assertSessionHasErrors('captcha');

        $this->assertGuest();
    }

    public function test_oversized_tokens_are_rejected_without_calling_cloudflare()
    {
        Http::fake();

        $this->assertFalse(app(TurnstileVerifier::class)->verify(str_repeat('a', 2049)));

        Http::assertNothingSent();
    }

    public function test_missing_secret_key_rejects_access()
    {
        Http::fake();
        config(['services.turnstile.secret_key' => null]);

        $this->assertFalse(app(TurnstileVerifier::class)->verify('token'));

        Http::assertNothingSent();
    }

    public function test_password_reset_request_is_also_protected()
    {
        $this->fakeCloudflare(false);
        Notification::fake();
        $user = User::factory()->create();

        $this->post(route('password.email'), [
            'email' => $user->email,
            'cf-turnstile-response' => 'token-invalido',
        ])->assertSessionHasErrors('captcha');

        Notification::assertNothingSent();
    }

    public function test_turnstile_cannot_be_disabled_in_production()
    {
        config(['services.turnstile.enabled' => false]);
        $this->app['env'] = 'production';

        $this->assertTrue(app(TurnstileVerifier::class)->enabled());
    }

    public function test_only_the_public_site_key_reaches_the_browser()
    {
        $this->get(route('login'))
            ->assertInertia(fn (Assert $page) => $page
                ->component('auth/login')
                ->where('turnstile.enabled', true)
                ->where('turnstile.siteKey', 'clave-publica')
                ->missing('turnstile.secretKey')
            )
            ->assertDontSee(self::SECRET);
    }
}
