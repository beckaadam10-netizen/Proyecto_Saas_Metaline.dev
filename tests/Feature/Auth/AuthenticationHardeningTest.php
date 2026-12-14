<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Features;
use Tests\TestCase;

/**
 * Endurecimiento de la autenticación (Paso 2.1).
 */
class AuthenticationHardeningTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC_RESET_MESSAGE = 'Si el correo está registrado, recibirás un enlace para restablecer tu contraseña.';

    public function test_remember_me_is_ignored_even_if_sent_directly()
    {
        $user = User::factory()->withoutTwoFactor()->create();
        $tokenBefore = $user->remember_token;

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => 'on',
        ]);

        $this->assertAuthenticatedAs($user);
        // Con "Recordarme" activo, Laravel generaría un token nuevo y una cookie.
        $this->assertSame($tokenBefore, $user->fresh()->remember_token);
        $response->assertCookieMissing(Auth::guard('web')->getRecallerName());
    }

    public function test_login_is_limited_per_ip_across_different_emails()
    {
        Event::fake([Lockout::class]);

        RateLimiter::increment(md5('login'.'login-ip|127.0.0.1'), amount: 20);

        $response = $this->post(route('login.store'), [
            'email' => 'otro-correo@example.com',
            'password' => 'cualquiera',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        Event::assertDispatched(Lockout::class);
    }

    public function test_password_reset_request_does_not_reveal_unknown_emails()
    {
        Notification::fake();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'no-existe@example.com'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', self::GENERIC_RESET_MESSAGE);

        Notification::assertNothingSent();
    }

    public function test_known_and_unknown_emails_receive_the_same_message()
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status', self::GENERIC_RESET_MESSAGE);

        Notification::assertSentTo($user, ResetPassword::class);

        // Segunda solicitud inmediata: Laravel la frena, pero el mensaje no cambia.
        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', self::GENERIC_RESET_MESSAGE);
    }

    public function test_password_reset_requests_are_rate_limited_by_ip()
    {
        Notification::fake();

        foreach (range(1, 3) as $attempt) {
            $this->post(route('password.email'), ['email' => "persona{$attempt}@example.com"])
                ->assertSessionHasNoErrors();
        }

        $this->post(route('password.email'), ['email' => 'persona4@example.com'])
            ->assertSessionHasErrors('email');
    }

    public function test_weak_passwords_are_rejected()
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('security.edit'))
            ->put(route('user-password.update'), [
                'current_password' => 'password',
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_passkeys_are_disabled()
    {
        $this->assertFalse(Features::enabled(Features::passkeys()));

        $this->get('/passkeys/login/options')->assertNotFound();
        $this->post('/passkeys/login')->assertNotFound();
    }
}
