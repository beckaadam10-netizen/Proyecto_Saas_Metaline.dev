<?php

namespace Tests\Feature\Infrastructure;

use App\Enums\Role;
use App\Models\Client;
use App\Models\DatabaseInstance;
use App\Models\Installation;
use App\Models\SaasProduct;
use App\Models\Server;
use App\Models\User;
use App\Services\Infrastructure\Monitoring\AlertService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Panel de Infraestructura Cloud (Paso 10, entrega 9).
 */
class OverviewTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-31 10:00:00');
        $this->admin = User::factory()->role(Role::Admin)->create();
        $this->actingAs($this->admin);
    }

    private function server(string $name, array $attributes = []): Server
    {
        $server = new Server;
        $server->forceFill(['name' => $name, 'type' => 'vps', 'mode' => 'compartido', 'status' => 'activo', ...$attributes])->save();

        return $server;
    }

    private function installation(?Server $server, SaasProduct $product, array $force = []): Installation
    {
        $this->post(route('infrastructure.installations.store'), [
            'kind' => 'saas', 'client_id' => Client::factory()->create()->id, 'product_id' => $product->id, 'server_id' => $server?->id, 'environment' => 'produccion', 'status' => 'pendiente',
        ])->assertSessionHasNoErrors();
        $installation = Installation::query()->latest('id')->firstOrFail();
        $installation->forceFill($force)->save();

        return $installation;
    }

    public function test_without_records_everything_is_zero()
    {
        $this->get(route('infrastructure.index'))->assertInertia(fn (Assert $page) => $page
            ->component('infrastructure/overview')
            ->where('totals.servers', ['total' => 0, 'active' => 0, 'inactive' => 0])
            ->where('totals.alerts', 0)
            ->where('charts.byServer', [])->where('charts.byStatus', [])->where('charts.storage', [])
            ->has('charts.evolution', 12)->where('charts.evolution.11.value', 0)
            ->where('estimatedMonthly', []));
    }

    public function test_totals_and_charts_count_what_is_registered()
    {
        $product = SaasProduct::factory()->create();
        $first = $this->server('vps-1', ['storage_gb' => 160]);
        $second = $this->server('vps-2', ['storage_gb' => 80, 'status' => 'activo']);
        $this->server('viejo', ['storage_gb' => 999, 'status' => 'retirado']);

        $this->installation($first, $product, ['status' => 'activa', 'installed_on' => '2025-12-15']);
        $this->installation($first, $product);
        $this->installation($second, SaasProduct::factory()->create());
        $this->installation(null, $product);
        $this->installation($second, $product, ['status' => 'retirada', 'installed_on' => '2024-01-01']);
        $second->forceFill(['status' => 'mantenimiento'])->save();

        $this->post(route('infrastructure.databases.store'), ['name' => 'ventas', 'engine' => 'mysql'])->assertSessionHasNoErrors();
        $this->post(route('infrastructure.databases.sizes.store', DatabaseInstance::query()->first()), ['size' => '2', 'unit' => 'GB', 'measured_on' => '2026-03-01'])->assertSessionHasNoErrors();
        $this->post(route('infrastructure.costs.store'), ['name' => 'VPS', 'category' => 'servidor', 'cycle' => 'anual', 'amount' => '120', 'currency' => 'USD'])->assertSessionHasNoErrors();

        $this->get(route('infrastructure.index'))->assertInertia(fn (Assert $page) => $page
            ->where('totals.servers', ['total' => 2, 'active' => 1, 'inactive' => 1])
            ->where('totals.installations', ['total' => 4, 'active' => 1])
            ->where('totals.products', 2)->where('totals.systems', 0)
            ->where('totals.databases', ['total' => 1, 'sizeMb' => 2048, 'measured' => 1])
            ->where('charts.byServer.0.label', 'vps-1')->where('charts.byServer.0.value', 2)->has('charts.byServer', 3)
            ->where('charts.byProvider.0.label', 'Servidor propio')->where('charts.byProvider.0.value', 3)
            ->has('charts.byStatus', 2)
            ->where('charts.storage.0.value', 160)->has('charts.storage', 2)
            ->where('charts.evolution.8.value', 1)->where('charts.evolution.11.value', 3)
            ->where('estimatedMonthly', [['currency' => 'USD', 'amount' => 10]]));
    }

    public function test_long_lists_are_grouped()
    {
        foreach (range(1, 10) as $number) {
            $this->server("vps-{$number}", ['storage_gb' => 100 - $number]);
        }

        $this->get(route('infrastructure.index'))->assertInertia(fn (Assert $page) => $page
            ->has('charts.storage', 8)->where('charts.storage.7.label', 'Otros (3)')->where('charts.storage.7.value', 92 + 91 + 90));
    }

    public function test_support_sees_the_panel_without_costs_and_the_alerts_reach_the_dashboard()
    {
        $server = $this->server('vps-1');
        $this->post(route('infrastructure.servers.incidents.store', $server), ['title' => 'No responde', 'severity' => 'alta', 'occurred_at' => '2026-03-31 09:00'])->assertSessionHasNoErrors();
        app(AlertService::class)->sync();

        $this->actingAs(User::factory()->role(Role::Support)->create());
        $this->get(route('infrastructure.index'))->assertInertia(fn (Assert $page) => $page->where('estimatedMonthly', null)->has('alerts', 1));
        $this->get(route('dashboard'))->assertOk()->assertSee('1 alerta de infraestructura');

        $this->actingAs(User::factory()->role(Role::Billing)->create());
        $this->get(route('infrastructure.index'))->assertRedirect(route('infrastructure.costs.index'));
        $this->get(route('dashboard'))->assertOk()->assertDontSee('alerta de infraestructura');
    }
}
