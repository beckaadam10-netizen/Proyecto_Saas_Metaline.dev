<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\SecurityEventType;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Services\Dashboard\DashboardPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Dashboard principal (Paso 3).
 */
class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('dashboard')
                ->where('dashboard.period.preset', '30d')
                ->where('dashboard.currency', 'BOB')
            );
    }

    public function test_a_module_without_provider_is_shown_as_unavailable()
    {
        config(['dashboard.providers' => []]);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('dashboard.stats.monthly_revenue.value', 0)
                ->where('dashboard.stats.monthly_revenue.available', false)
                ->where('dashboard.stats.monthly_revenue.module', 'Pagos y facturación')
            );
    }

    public function test_superadmin_receives_every_section_with_zeros_when_there_are_no_records()
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('dashboard.stats', 6)
                // Sin registros: cero pero disponible.
                ->where('dashboard.stats.monthly_revenue.value', 0)
                ->where('dashboard.stats.monthly_revenue.available', true)
                ->has('dashboard.charts.revenue.points', 30)
                ->where('dashboard.charts.revenue.points.0.value', 0)
                ->where('dashboard.tables.recent_payments.rows', [])
                ->where('dashboard.charts.subscriptions_by_status.segments', [])
                ->where('dashboard.stats.clients.value', 0)
                ->where('dashboard.stats.clients.available', true)
                ->where('dashboard.tables.recent_clients.rows', [])
                ->where('dashboard.tables.recent_activity.available', true)
                ->where('dashboard.alerts', [])
            );
    }

    public function test_each_role_only_receives_the_sections_it_is_allowed_to_see()
    {
        $support = User::factory()->role(Role::Support)->create();

        $this->actingAs($support)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('dashboard.stats.clients')
                ->missing('dashboard.stats.monthly_revenue')
                ->missing('dashboard.charts.revenue')
                ->missing('dashboard.tables.recent_payments')
                ->has('dashboard.tables.recent_activity')
            );

        $billing = User::factory()->role(Role::Billing)->create();

        $this->actingAs($billing)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('dashboard.stats.monthly_revenue')
                ->has('dashboard.charts.revenue')
                ->has('dashboard.tables.recent_payments')
            );
    }

    public function test_security_alerts_and_global_activity_are_only_for_security_viewers()
    {
        $support = User::factory()->role(Role::Support)->create();
        $other = User::factory()->create();

        SecurityEvent::create(['user_id' => $other->id, 'event' => SecurityEventType::Lockout, 'email' => $other->email]);
        SecurityEvent::create(['user_id' => $support->id, 'event' => SecurityEventType::Login]);

        // Soporte: sin seguridad.ver → sin alerta y solo su actividad.
        $this->actingAs($support)->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('dashboard.alerts', [])
                ->has('dashboard.tables.recent_activity.rows', 1)
                ->where('dashboard.tables.recent_activity.rows.0.label', 'Inicio de sesión')
            );

        // Superadministrador: ve la alerta y la actividad de todas las cuentas.
        $this->actingAs(User::factory()->superAdmin()->create())->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('dashboard.alerts', 1)
                ->where('dashboard.alerts.0.key', 'security')
                ->where('dashboard.alerts.0.count', 1)
                ->where('dashboard.alerts.0.severity', 'danger')
                ->has('dashboard.tables.recent_activity.rows', 2)
                ->has('notifications', 1)
            );
    }

    public function test_events_outside_the_period_are_excluded()
    {
        $old = SecurityEvent::create(['event' => SecurityEventType::Lockout]);
        SecurityEvent::query()->whereKey($old->id)->update(['created_at' => now()->subDays(20)]);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('dashboard', ['periodo' => '7d']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('dashboard.period.preset', '7d')
                ->has('dashboard.charts.revenue.points', 7)
                ->where('dashboard.alerts', [])
            );
    }

    public function test_custom_period_is_accepted()
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('dashboard', ['periodo' => 'personalizado', 'desde' => '2026-01-01', 'hasta' => '2026-06-30']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('dashboard.period.preset', 'personalizado')
                ->where('dashboard.period.granularity', 'month')
                ->has('dashboard.charts.revenue.points', 6)
            );
    }

    /**
     * @return array<string, array{0: array<string, string>, 1: string}>
     */
    public static function invalidFilters(): array
    {
        return [
            'período desconocido' => [['periodo' => '5y'], 'periodo'],
            'personalizado sin fechas' => [['periodo' => 'personalizado'], 'desde'],
            'formato inválido' => [['periodo' => 'personalizado', 'desde' => '01/01/2026', 'hasta' => '2026-02-01'], 'desde'],
            'fecha futura' => [['periodo' => 'personalizado', 'desde' => '2026-01-01', 'hasta' => '2099-01-01'], 'hasta'],
            'rango invertido' => [['periodo' => 'personalizado', 'desde' => '2026-06-01', 'hasta' => '2026-01-01'], 'hasta'],
            'rango mayor a 2 años' => [['periodo' => 'personalizado', 'desde' => '2020-01-01', 'hasta' => '2026-01-01'], 'hasta'],
        ];
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_filters_are_rejected(array $query, string $field)
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard', $query))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors($field);
    }

    public function test_dashboard_queries_do_not_grow_with_the_amount_of_activity()
    {
        $user = User::factory()->superAdmin()->create();
        $this->actingAs($user);

        $countQueries = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('dashboard'))->assertOk();

            return count(DB::getQueryLog());
        };

        SecurityEvent::create(['user_id' => $user->id, 'event' => SecurityEventType::Login]);
        $few = $countQueries();

        User::factory()->count(5)->create()->each(fn (User $other) => SecurityEvent::create([
            'user_id' => $other->id,
            'event' => SecurityEventType::LoginFailed,
        ]));
        $many = $countQueries();

        // Sin N+1: más eventos (y más usuarios distintos) no añaden consultas.
        $this->assertSame($few, $many);
    }

    public function test_period_buckets_are_complete_and_in_order()
    {
        $period = DashboardPeriod::preset('12m', now()->toImmutable()->setDate(2026, 12, 14));

        $keys = array_column($period->buckets(), 'key');

        $this->assertCount(12, $keys);
        $this->assertSame('2026-01', $keys[0]);
        $this->assertSame('2026-12', $keys[11]);
    }
}
