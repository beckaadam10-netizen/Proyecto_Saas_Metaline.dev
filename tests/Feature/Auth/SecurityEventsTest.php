<?php

namespace Tests\Feature\Auth;

use App\Enums\SecurityEventType;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Tests\TestCase;

/**
 * Bitácora de eventos de seguridad (Paso 2.6).
 */
class SecurityEventsTest extends TestCase
{
    use RefreshDatabase;

    private function assertLogged(SecurityEventType $type, array $attributes = []): SecurityEvent
    {
        $event = SecurityEvent::where('event', $type->value)->where($attributes)->latest('id')->first();

        $this->assertNotNull($event, "No se registró el evento {$type->value}.");

        return $event;
    }

    public function test_successful_login_is_logged_with_ip_and_user_agent()
    {
        $user = User::factory()->withoutTwoFactor()->create();

        $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0) Chrome/130.0')
            ->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);

        $event = $this->assertLogged(SecurityEventType::Login, ['user_id' => $user->id]);
        $this->assertSame('127.0.0.1', $event->ip_address);
        $this->assertStringContainsString('Chrome', $event->user_agent);
    }

    public function test_failed_login_is_logged_without_storing_the_password()
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'Contraseña-Secreta-Incorrecta']);

        $event = $this->assertLogged(SecurityEventType::LoginFailed, ['email' => $user->email]);
        $this->assertSame($user->id, $event->user_id);

        $raw = json_encode(SecurityEvent::all()->toArray());
        $this->assertStringNotContainsString('Contraseña-Secreta-Incorrecta', $raw);
    }

    public function test_failed_login_for_unknown_email_is_logged()
    {
        $this->post(route('login.store'), ['email' => 'Intruso@Example.com', 'password' => 'x']);

        $event = $this->assertLogged(SecurityEventType::LoginFailed, ['email' => 'intruso@example.com']);
        $this->assertNull($event->user_id);
    }

    public function test_lockout_is_logged()
    {
        $user = User::factory()->create();
        RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'x']);

        $this->assertLogged(SecurityEventType::Lockout, ['email' => $user->email]);
    }

    public function test_two_factor_challenge_and_failure_are_logged()
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
        $this->assertLogged(SecurityEventType::TwoFactorChallenged, ['user_id' => $user->id]);

        $this->post(route('two-factor.login.store'), ['code' => '000000']);
        $this->assertLogged(SecurityEventType::TwoFactorFailed, ['user_id' => $user->id]);
    }

    public function test_recovery_code_use_is_logged_without_the_code()
    {
        $user = User::factory()->create();

        event(new RecoveryCodeReplaced($user, 'codigo-super-secreto'));

        $event = $this->assertLogged(SecurityEventType::RecoveryCodeUsed, ['user_id' => $user->id]);
        $this->assertStringNotContainsString('codigo-super-secreto', json_encode($event->toArray()));
    }

    public function test_password_change_and_logout_are_logged()
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put(route('user-password.update'), [
            'current_password' => 'password',
            'password' => 'Metaline#Segura2026',
            'password_confirmation' => 'Metaline#Segura2026',
        ]);
        $this->assertLogged(SecurityEventType::PasswordChanged, ['user_id' => $user->id]);

        $this->actingAs($user)->post(route('logout'));
        $this->assertLogged(SecurityEventType::Logout, ['user_id' => $user->id]);
    }

    public function test_security_page_shows_only_the_users_own_activity()
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        SecurityEvent::create(['user_id' => $user->id, 'event' => SecurityEventType::Login, 'ip_address' => '10.0.0.1']);
        SecurityEvent::create(['user_id' => $other->id, 'event' => SecurityEventType::Login, 'ip_address' => '10.0.0.2']);

        $this->actingAs($user)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('security.edit'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('recentActivity', 1)
                ->where('recentActivity.0.label', 'Inicio de sesión')
                ->where('recentActivity.0.ip', '10.0.0.1')
            );
    }

    public function test_events_older_than_the_retention_period_are_pruned()
    {
        $old = SecurityEvent::create(['event' => SecurityEventType::Login]);
        SecurityEvent::query()->whereKey($old->id)->update(['created_at' => now()->subMonths(SecurityEvent::RETENTION_MONTHS + 1)]);
        $recent = SecurityEvent::create(['event' => SecurityEventType::Login]);

        $this->artisan('model:prune', ['--model' => [SecurityEvent::class]])->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelExists($recent);
    }
}
