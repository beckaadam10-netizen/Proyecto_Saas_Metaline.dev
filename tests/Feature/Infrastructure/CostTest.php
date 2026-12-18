<?php

namespace Tests\Feature\Infrastructure;

use App\Enums\Role;
use App\Models\Client;
use App\Models\InfrastructureCost;
use App\Models\InfrastructureProvider;
use App\Models\Installation;
use App\Models\Payment;
use App\Models\SaasProduct;
use App\Models\Server;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Costos de infraestructura: estimado y pagado (Paso 10, entrega 8).
 */
class CostTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $billing;

    private InfrastructureProvider $provider;

    private Server $server;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 10:00:00');
        $this->admin = User::factory()->role(Role::Admin)->create();
        $this->billing = User::factory()->role(Role::Billing)->create();
        $this->actingAs($this->admin)->post(route('infrastructure.providers.store'), ['name' => 'Hetzner', 'type' => 'vps', 'currency' => 'USD'])->assertSessionHasNoErrors();
        $this->provider = InfrastructureProvider::query()->firstOrFail();
        $this->post(route('infrastructure.servers.store'), ['name' => 'vps-1', 'type' => 'vps', 'mode' => 'compartido', 'provider_id' => $this->provider->id])->assertSessionHasNoErrors();
        $this->server = Server::query()->firstOrFail();
        $this->actingAs($this->billing);
    }

    private function cost(array $overrides = []): InfrastructureCost
    {
        $this->post(route('infrastructure.costs.store'), [
            'name' => 'VPS', 'category' => 'servidor', 'cycle' => 'mensual', 'amount' => '20', 'currency' => 'USD', 'next_due_on' => '2026-03-12', ...$overrides,
        ])->assertSessionHasNoErrors();

        return InfrastructureCost::query()->latest('id')->firstOrFail();
    }

    private function pay(InfrastructureCost $cost, array $overrides = [])
    {
        return $this->post(route('infrastructure.costs.pay', $cost), ['amount' => '21.50', 'currency' => 'USD', 'paid_on' => '2026-03-10', ...$overrides]);
    }

    public function test_billing_and_admin_manage_costs_and_support_never_sees_them()
    {
        $cost = $this->cost(['server_id' => $this->server->id]);
        $this->pay($cost)->assertSessionHasNoErrors();
        $this->get(route('infrastructure.index'))->assertRedirect(route('infrastructure.costs.index'));
        $this->actingAs($this->admin)->get(route('infrastructure.costs.show', $cost))->assertOk();
        $this->get(route('infrastructure.servers.show', $this->server))->assertInertia(fn (Assert $page) => $page->where('server.monthlyCosts', [['currency' => 'USD', 'amount' => 20]]));

        $this->actingAs(User::factory()->role(Role::Support)->create());
        $this->get(route('infrastructure.servers.show', $this->server))->assertInertia(fn (Assert $page) => $page->where('server.monthlyCosts', null));
        $this->get(route('infrastructure.costs.index'))->assertForbidden();
        $this->get(route('infrastructure.costs.show', $cost))->assertForbidden();
        $this->post(route('infrastructure.costs.store'), [])->assertForbidden();
        $this->put(route('infrastructure.costs.update', $cost), [])->assertForbidden();
        $this->pay($cost)->assertForbidden();
        $this->post(route('infrastructure.costs.status', $cost), [])->assertForbidden();
        $this->post(route('infrastructure.costs.payments.void', [$cost, $cost->payments()->first()]), [])->assertForbidden();
        $this->delete(route('infrastructure.costs.destroy', $cost))->assertForbidden();
    }

    public function test_the_server_and_installation_fill_what_is_known()
    {
        $this->assertSame($this->provider->id, $this->cost(['server_id' => $this->server->id])->provider_id);

        $product = SaasProduct::factory()->create();
        $this->actingAs($this->admin)->post(route('infrastructure.installations.store'), [
            'kind' => 'saas', 'client_id' => Client::factory()->create()->id, 'product_id' => $product->id, 'environment' => 'produccion', 'status' => 'pendiente',
        ])->assertSessionHasNoErrors();
        $installation = Installation::query()->firstOrFail();
        $this->assertSame($product->id, $this->cost(['installation_id' => $installation->id, 'product_id' => SaasProduct::factory()->create()->id])->product_id);

        $this->post(route('infrastructure.costs.store'), ['name' => 'x', 'category' => 'nube', 'cycle' => 'diario', 'amount' => '0', 'currency' => 'EUR', 'notes' => 'password: secreto1', 'server_id' => 99])
            ->assertSessionHasErrors(['category', 'cycle', 'amount', 'currency', 'notes', 'server_id']);

        foreach ([$this->server, $this->provider, $installation] as $owner) {
            $this->assertFalse($owner->canBeDeleted());
        }
    }

    public function test_a_payment_moves_the_due_date_and_can_be_voided()
    {
        $cost = $this->cost(['next_due_on' => '2026-01-31']);
        $this->pay($cost)->assertSessionHasNoErrors();
        $this->assertSame('2026-02-28', $cost->refresh()->next_due_on->toDateString());
        $this->pay($cost);
        // El día de cobro no se corre por pasar por febrero.
        $this->assertSame('2026-03-31', $cost->refresh()->next_due_on->toDateString());
        $this->pay($cost, ['paid_on' => '2026-03-11', 'amount' => '-1'])->assertSessionHasErrors(['paid_on', 'amount']);

        $last = $cost->payments()->latest('id')->firstOrFail();
        $url = route('infrastructure.costs.payments.void', [$cost, $last]);
        $this->post($url, ['reason' => 'Duplicado', 'password' => 'otra'])->assertSessionHasErrors('password');
        $this->post(route('infrastructure.costs.payments.void', [$this->cost(), $last]), ['reason' => 'x', 'password' => 'password'])->assertNotFound();
        $this->post($url, ['reason' => 'Duplicado', 'password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSame('2026-02-28', $cost->refresh()->next_due_on->toDateString());
        $this->post($url, ['reason' => 'Duplicado', 'password' => 'password'])->assertSessionHasErrors('record');

        $this->assertSame(2, $cost->payments()->count());
        $this->delete(route('infrastructure.costs.destroy', $cost))->assertForbidden();
        // Son gastos: nunca aparecen entre los cobros a clientes.
        $this->assertSame(0, Payment::query()->count());
    }

    public function test_a_single_payment_ends_the_cost()
    {
        $cost = $this->cost(['cycle' => 'unico']);
        $this->pay($cost);
        $this->assertSame(['finalizado', null], [$cost->refresh()->status->value, $cost->next_due_on]);
        $this->pay($cost)->assertSessionHasErrors('record');

        $this->post(route('infrastructure.costs.payments.void', [$cost, $cost->payments()->first()]), ['reason' => 'Error', 'password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSame(['activo', '2026-03-12'], [$cost->refresh()->status->value, $cost->next_due_on->toDateString()]);
    }

    public function test_totals_keep_estimates_payments_and_currencies_apart()
    {
        $server = $this->cost(['server_id' => $this->server->id]);
        $this->cost(['name' => 'Dominio', 'category' => 'dominio', 'cycle' => 'anual', 'amount' => '120', 'next_due_on' => null]);
        $this->cost(['name' => 'Soporte', 'amount' => '70', 'currency' => 'BOB', 'next_due_on' => null]);
        $this->cost(['name' => 'Migración', 'cycle' => 'unico', 'amount' => '500', 'next_due_on' => null]);
        $paused = $this->cost(['name' => 'Pausado', 'amount' => '999']);
        $this->post(route('infrastructure.costs.status', $paused), ['status' => 'pausado'])->assertSessionHasNoErrors();

        $this->pay($server);
        $this->pay($server, ['amount' => '150', 'currency' => 'BOB', 'paid_on' => '2026-01-05']);
        $this->pay($server, ['amount' => '19', 'paid_on' => '2025-12-31']);

        $this->get(route('infrastructure.costs.index'))->assertInertia(fn (Assert $page) => $page
            ->component('infrastructure/costs/index')
            ->where('report.estimatedMonthly', [['currency' => 'BOB', 'amount' => 70], ['currency' => 'USD', 'amount' => 30]])
            ->where('report.estimatedAnnual', [['currency' => 'BOB', 'amount' => 840], ['currency' => 'USD', 'amount' => 360]])
            ->where('report.paidThisMonth', [['currency' => 'USD', 'amount' => 21.5]])
            ->where('report.paidYear', [['currency' => 'BOB', 'amount' => 150], ['currency' => 'USD', 'amount' => 21.5]])
            ->where('report.months.0.paid', [['currency' => 'BOB', 'amount' => 150]])
            ->where('report.breakdowns.1.rows.0.name', 'vps-1')
            ->where('report.breakdowns.1.rows.1.name', null)
            ->where('years', [2026, 2025])
            ->where('statusCounts.pausado', 1));

        $this->get(route('infrastructure.costs.index', ['anio' => 2025, 'q' => 'hetz']))->assertInertia(fn (Assert $page) => $page
            ->where('report.paidYear', [['currency' => 'USD', 'amount' => 19]])->has('costs.data', 1));
    }

    public function test_due_costs_are_announced()
    {
        $this->cost();
        $this->cost(['name' => 'Lejano', 'next_due_on' => '2026-04-30']);
        $this->cost(['name' => 'Atrasado', 'next_due_on' => '2026-02-01']);

        $this->get(route('infrastructure.costs.index', ['vencen' => '1']))->assertInertia(fn (Assert $page) => $page
            ->where('dueSoon', 2)->has('costs.data', 2)->where('costs.data.0.dueState', 'vencido')->where('costs.data.1.dueState', 'por_vencer'));
    }

    public function test_the_server_cost_moves_to_costs()
    {
        $steps = DB::table('migrations')->where('migration', '>=', '2026_12_19_000008')->count();
        $this->artisan('migrate:rollback', ['--step' => $steps])->assertSuccessful();
        DB::table('servers')->where('id', $this->server->id)->update(['monthly_cost' => 15.9, 'currency' => 'USD']);
        $this->artisan('migrate')->assertSuccessful();

        $cost = InfrastructureCost::query()->sole();
        $this->assertSame([$this->server->id, $this->provider->id, '15.90', 'USD', 'mensual'], [$cost->server_id, $cost->provider_id, $cost->amount, $cost->currency->value, $cost->cycle->value]);
    }
}
