<?php

namespace Tests\Feature\Security;

use App\Enums\Permission;
use App\Enums\Role;
use App\Enums\SecurityEventType;
use App\Models\AuditLog;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Notifications\EmailAddressChanged;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use LogicException;
use Tests\TestCase;

/**
 * Riesgos corregidos en la auditoría (Paso 11, entrega 1).
 */
class HardeningTest extends TestCase
{
    use RefreshDatabase;

    private function openSession(User $user, string $id): void
    {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'ip_address' => '203.0.113.5', 'user_agent' => 'x', 'payload' => '', 'last_activity' => now()->timestamp]);
    }

    private function events(SecurityEventType $type): int
    {
        return SecurityEvent::query()->where('event', $type->value)->count();
    }

    public function test_changing_the_password_closes_the_other_sessions()
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->openSession($user, 'robada');
        $this->openSession($other, 'ajena');

        $this->actingAs($user)->put(route('user-password.update'), [
            'current_password' => 'password', 'password' => 'Nueva-Clave-2026!', 'password_confirmation' => 'Nueva-Clave-2026!',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'robada']);
        $this->assertDatabaseHas('sessions', ['id' => 'ajena']);
        $this->assertSame(1, $this->events(SecurityEventType::OtherSessionsTerminated));
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_resetting_the_password_closes_every_session()
    {
        $user = User::factory()->create();
        $this->openSession($user, 'robada');

        $this->post(route('password.update'), [
            'token' => Password::createToken($user), 'email' => $user->email, 'password' => 'Nueva-Clave-2026!', 'password_confirmation' => 'Nueva-Clave-2026!',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('sessions', ['id' => 'robada']);
    }

    public function test_changing_the_email_needs_the_password_and_warns_the_old_address()
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'antes@metaline.test']);
        $data = ['name' => 'Nombre', 'email' => 'nuevo@metaline.test'];

        $this->actingAs($user)->patch(route('profile.update'), $data)->assertSessionHasErrors('current_password');
        $this->patch(route('profile.update'), [...$data, 'current_password' => 'otra'])->assertSessionHasErrors('current_password');
        $this->assertSame('antes@metaline.test', $user->refresh()->email);

        $this->patch(route('profile.update'), [...$data, 'current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSame('nuevo@metaline.test', $user->refresh()->email);
        $this->assertSame(1, $this->events(SecurityEventType::EmailChanged));
        Notification::assertSentOnDemand(EmailAddressChanged::class, fn ($notification, $channels, AnonymousNotifiable $to) => $to->routes['mail'] === 'antes@metaline.test');
    }

    public function test_a_deactivated_account_cannot_enter_nor_stay()
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $user->forceFill(['deactivated_at' => now()])->save();
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        // Se responde igual que a una contraseña incorrecta.
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertSame(1, $this->events(SecurityEventType::LoginFailed));

        $user->forceFill(['deactivated_at' => null])->save();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('two-factor.login'));
    }

    public function test_an_attack_from_many_addresses_is_stopped_per_account()
    {
        $user = User::factory()->create();

        foreach (range(1, 30) as $number) {
            $this->withServerVariables(['REMOTE_ADDR' => "198.51.100.{$number}"])->post(route('login.store'), ['email' => $user->email, 'password' => 'mala']);
        }

        $this->assertSame(0, $this->events(SecurityEventType::Lockout));
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.200'])->post(route('login.store'), ['email' => $user->email, 'password' => 'mala'])->assertSessionHasErrors('email');
        $this->assertSame(1, $this->events(SecurityEventType::Lockout));
    }

    public function test_forbidden_requests_are_recorded_once_per_minute()
    {
        $support = User::factory()->role(Role::Support)->create();
        $this->actingAs($support);

        $this->get(route('billing.index'))->assertForbidden();
        $this->get(route('billing.index'))->assertForbidden();
        $this->assertSame(1, $this->events(SecurityEventType::AccessDenied));
        $event = SecurityEvent::query()->where('event', SecurityEventType::AccessDenied->value)->sole();
        $this->assertSame([$support->id, 'billing.index'], [$event->user_id, $event->metadata['ruta']]);

        $this->travel(2)->minutes();
        $this->get(route('billing.index'));
        $this->assertSame(2, $this->events(SecurityEventType::AccessDenied));
    }

    public function test_pages_carry_the_protection_headers()
    {
        $response = $this->get(route('login'))
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        $response->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_the_logs_cannot_be_changed_or_deleted()
    {
        $user = User::factory()->create();
        $log = app(AuditLogger::class)->record($user, 'updated', 'Prueba');
        $event = SecurityEvent::query()->create(['event' => SecurityEventType::Login, 'user_id' => $user->id]);

        foreach ([fn () => $log->update(['description' => 'otro']), fn () => $log->delete(), fn () => $event->update(['ip_address' => '1.1.1.1']), fn () => $event->delete()] as $attempt) {
            try {
                $attempt();
                $this->fail('La bitácora se dejó modificar.');
            } catch (LogicException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame('Prueba', AuditLog::query()->sole()->description);
    }

    public function test_the_admin_consults_security_but_does_not_control_access()
    {
        $admin = User::factory()->role(Role::Admin)->create();

        foreach ([Permission::SecurityView, Permission::AuditView, Permission::SecurityUsersView, Permission::SecuritySessionsView, Permission::SecurityIncidentsManage, Permission::SecurityApiView, Permission::SecurityPoliciesView] as $permission) {
            $this->assertTrue($admin->can($permission->value), $permission->value);
        }

        foreach ([Permission::UsersManage, Permission::SecuritySessionsRevoke, Permission::SecurityApiManage, Permission::SecurityConfigure] as $permission) {
            $this->assertFalse($admin->can($permission->value), $permission->value);
        }

        foreach ([Role::Support, Role::Billing] as $role) {
            $names = User::factory()->role($role)->create()->permissionNames();
            $this->assertSame([], array_filter($names, fn (string $name) => str_starts_with($name, 'seguridad.') || str_starts_with($name, 'usuarios.') || str_starts_with($name, 'auditoria.')));
        }
    }
}
