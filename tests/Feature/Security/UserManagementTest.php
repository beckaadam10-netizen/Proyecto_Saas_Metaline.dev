<?php

namespace Tests\Feature\Security;

use App\Enums\Role;
use App\Enums\SecurityEventType;
use App\Models\AuditLog;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\Security\UserAccountService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Usuarios y accesos (Paso 11, entrega 2).
 */
class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $boss;

    protected function setUp(): void
    {
        parent::setUp();

        $this->boss = User::factory()->superAdmin()->create();
        $this->actingAs($this->boss);
    }

    private function payload(array $overrides = []): array
    {
        return ['name' => 'Ana Pérez', 'email' => ' Ana@Metaline.test ', 'role' => 'soporte', 'password' => 'password', ...$overrides];
    }

    private function act(string $action, User $user, array $data = [])
    {
        return $this->post(route("security.users.{$action}", $user), ['reason' => 'Motivo de prueba', 'password' => 'password', ...$data]);
    }

    public function test_the_admin_only_consults_and_the_rest_do_not_enter()
    {
        $target = User::factory()->role(Role::Support)->create();

        $this->actingAs(User::factory()->role(Role::Admin)->create());
        $this->get(route('security.users.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('canCreate', false));
        $this->get(route('security.users.show', $target))->assertInertia(fn (Assert $page) => $page
            ->where('can', ['update' => false, 'control' => false, 'revokeSessions' => false]));
        $this->post(route('security.users.store'), $this->payload())->assertForbidden();
        $this->put(route('security.users.update', $target), $this->payload())->assertForbidden();
        foreach (['deactivate', 'reactivate', 'access-link', 'reset-two-factor', 'close-sessions'] as $action) {
            $this->act($action, $target)->assertForbidden();
        }

        foreach ([Role::Support, Role::Billing] as $role) {
            $this->actingAs(User::factory()->role($role)->create());
            $this->get(route('security.index'))->assertForbidden();
            $this->get(route('security.users.index'))->assertForbidden();
            $this->get(route('security.users.show', $target))->assertForbidden();
        }
    }

    public function test_a_new_person_chooses_their_own_password_with_a_single_use_link()
    {
        config(['mail.default' => 'log']);
        $response = $this->post(route('security.users.store'), $this->payload())->assertSessionHasNoErrors();
        $user = User::query()->where('email', 'ana@metaline.test')->firstOrFail();
        $response->assertRedirect(route('security.users.show', $user));
        $this->assertSame([Role::Support, null], [$user->role, $user->two_factor_confirmed_at]);

        $link = $this->get(route('security.users.show', $user))->inertiaPage()['flash']['accessLink'];
        $this->assertStringContainsString('/reset-password/', $link);
        // No se vuelve a mostrar, ni queda en las bitácoras.
        $this->assertArrayNotHasKey('accessLink', $this->get(route('security.users.show', $user))->inertiaPage()['flash'] ?? []);
        $token = basename(parse_url($link, PHP_URL_PATH));
        $this->assertStringNotContainsString($token, AuditLog::query()->get()->toJson().SecurityEvent::query()->get()->toJson());

        $this->post(route('logout'));
        $reset = ['token' => $token, 'email' => $user->email, 'password' => 'Nueva-Clave-2026!', 'password_confirmation' => 'Nueva-Clave-2026!'];
        $this->post(route('password.update'), $reset)->assertSessionHasNoErrors();
        $this->post(route('password.update'), $reset)->assertSessionHasErrors('email');

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'Nueva-Clave-2026!']);
        $this->assertAuthenticatedAs($user);
        $this->get(route('dashboard'))->assertRedirect(route('two-factor.setup'));
    }

    public function test_with_mail_configured_the_link_is_only_sent_by_mail()
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);
        $user = User::factory()->role(Role::Support)->create();

        $this->act('access-link', $user)->assertSessionHasNoErrors();
        Notification::assertSentTo($user, ResetPassword::class);
        $this->assertArrayNotHasKey('accessLink', $this->get(route('security.users.show', $user))->inertiaPage()['flash'] ?? []);
    }

    public function test_accounts_are_validated()
    {
        $this->post(route('security.users.store'), $this->payload(['email' => $this->boss->email, 'role' => 'jefe', 'password' => 'mala', 'name' => '']))
            ->assertSessionHasErrors(['email', 'role', 'password', 'name']);
        $this->assertSame(1, User::query()->count());
    }

    public function test_role_changes_are_recorded_with_who_made_them()
    {
        $user = User::factory()->role(Role::Support)->create(['name' => 'Ana']);
        $this->put(route('security.users.update', $user), $this->payload(['name' => 'Ana', 'email' => $user->email, 'role' => 'admin']))->assertSessionHasNoErrors();

        $this->assertSame(Role::Admin, $user->refresh()->role);
        $log = AuditLog::query()->latest('id')->firstOrFail();
        $this->assertSame([$this->boss->id, ['role' => 'soporte'], ['role' => 'admin']], [$log->user_id, $log->old_values, $log->new_values]);
        $event = SecurityEvent::query()->where('event', SecurityEventType::RoleChanged->value)->sole();
        $this->assertSame([$user->id, $this->boss->email], [$event->user_id, $event->metadata['responsable']]);
    }

    public function test_the_panel_never_loses_its_last_superadmin()
    {
        // A uno mismo no se le cambia el rol ni se le quita el acceso.
        $this->put(route('security.users.update', $this->boss), $this->payload(['email' => $this->boss->email, 'role' => 'soporte']))->assertSessionHasNoErrors();
        $this->assertTrue($this->boss->refresh()->isSuperAdmin());
        $this->act('deactivate', $this->boss)->assertForbidden();

        $second = User::factory()->superAdmin()->create();
        $this->act('deactivate', $second)->assertSessionHasNoErrors();
        $this->act('reactivate', $second)->assertSessionHasNoErrors();

        // Aunque la petición llegue de una cuenta ya desactivada en otra ventana.
        $this->boss->forceFill(['deactivated_at' => now()])->save();
        $this->expectExceptionMessage('único superadministrador');
        app(UserAccountService::class)->deactivate($second->refresh(), 'x', $this->boss);
    }

    public function test_deactivating_closes_sessions_and_blocks_the_access()
    {
        $user = User::factory()->role(Role::Support)->create();
        DB::table('sessions')->insert(['id' => 's1', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->timestamp]);

        $this->act('deactivate', $user, ['password' => 'mala'])->assertSessionHasErrors('password');
        $this->act('deactivate', $user, ['reason' => ''])->assertSessionHasErrors('reason');
        $this->act('deactivate', $user)->assertSessionHasNoErrors();
        $this->assertTrue($user->refresh()->isDeactivated());
        $this->assertDatabaseMissing('sessions', ['id' => 's1']);
        $this->act('deactivate', $user)->assertSessionHasErrors('record');
        $this->act('access-link', $user)->assertSessionHasErrors('record');

        $this->get(route('security.users.index', ['estado' => 'desactivada']))->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)->where('users.data.0.status', 'desactivada')->where('statusCounts.activa', 1));
        $this->get(route('security.users.show', $user))->assertInertia(fn (Assert $page) => $page->has('history', 1)->where('history.0.description', 'Motivo de prueba'));
    }

    public function test_a_lost_phone_is_solved_by_configuring_the_second_step_again()
    {
        $user = User::factory()->role(Role::Support)->create();
        $this->act('reset-two-factor', $user)->assertSessionHasNoErrors();
        $this->assertFalse($user->refresh()->hasEnabledTwoFactorAuthentication());
        $this->assertNull($user->two_factor_secret);
        $this->act('reset-two-factor', $this->boss)->assertForbidden();
    }

    public function test_the_list_shows_the_real_last_access_and_no_secrets()
    {
        $user = User::factory()->role(Role::Support)->create(['name' => 'Zoe']);
        $this->travelTo('2026-03-01 08:00:00');
        SecurityEvent::query()->create(['event' => SecurityEventType::Login, 'user_id' => $user->id]);
        SecurityEvent::query()->create(['event' => SecurityEventType::LoginFailed, 'user_id' => $user->id, 'created_at' => '2026-03-02 08:00:00']);

        $response = $this->get(route('security.users.index', ['q' => 'zoe', 'rol' => 'soporte']))->assertInertia(fn (Assert $page) => $page
            ->has('users.data', 1)->where('users.data.0.lastLoginAt', fn (string $date) => str_starts_with($date, '2026-03-01T08:00:00')));
        $this->assertStringNotContainsString('two_factor', json_encode($response->inertiaPage()['props']['users']));
    }
}
