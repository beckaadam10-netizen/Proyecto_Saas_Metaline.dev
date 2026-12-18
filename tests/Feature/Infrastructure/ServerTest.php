<?php

namespace Tests\Feature\Infrastructure;

use App\Enums\ProviderStatus;
use App\Enums\Role;
use App\Enums\ServerStatus;
use App\Models\Client;
use App\Models\InfrastructureProvider;
use App\Models\Server;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Inventario de servidores (Paso 10, entrega 2).
 */
class ServerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $support;

    private InfrastructureProvider $provider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 10:00:00');
        $this->admin = User::factory()->role(Role::Admin)->create();
        $this->support = User::factory()->role(Role::Support)->create();
        $this->actingAs($this->admin)->post(route('infrastructure.providers.store'), ['name' => 'Hetzner', 'type' => 'vps', 'currency' => 'USD']);
        $this->provider = InfrastructureProvider::sole();
    }

    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'vps-produccion-01', 'provider_id' => $this->provider->id, 'type' => 'vps', 'mode' => 'compartido',
            'operating_system' => 'Ubuntu 24.04', 'public_ip' => '203.0.113.10', 'region' => 'fsn1', 'cpu_cores' => 4,
            'ram_gb' => '8', 'storage_gb' => 160, 'storage_type' => 'nvme', 'contracted_on' => '2026-01-01', 'renews_on' => '2026-04-01',
            'monthly_cost' => '15.90', 'currency' => 'USD', 'secret_reference' => 'Bitwarden > Servidores > vps-01', ...$overrides,
        ];
    }

    private function server(array $overrides = [], ?User $as = null): Server
    {
        $this->actingAs($as ?? $this->admin)->post(route('infrastructure.servers.store'), $this->payload($overrides))->assertSessionHasNoErrors();

        return Server::query()->latest('id')->firstOrFail();
    }

    public function test_support_manages_servers_without_seeing_costs()
    {
        // Soporte registra: el costo que envíe se ignora.
        $server = $this->server(as: $this->support);
        $this->assertSame('SRV-000001', $server->code);
        $this->assertNull($server->monthly_cost);

        $this->get(route('infrastructure.servers.index'))->assertInertia(fn (Assert $page) => $page
            ->where('withCost', false)->where('servers.data.0.monthlyCost', null)->where('renewingSoon', 1));

        // Administración ve y registra el costo; Soporte sigue sin verlo, ni en el historial.
        $this->actingAs($this->admin)->put(route('infrastructure.servers.update', $server), $this->payload())->assertSessionHasNoErrors();
        $this->assertSame('15.90', $server->refresh()->monthly_cost);
        $this->get(route('infrastructure.servers.show', $server))->assertInertia(fn (Assert $page) => $page->where('server.monthlyCost', 15.9));
        $this->actingAs($this->support)->get(route('infrastructure.servers.show', $server))->assertInertia(fn (Assert $page) => $page
            ->where('server.monthlyCost', null)
            ->where('history.0.changes', []));

        // Facturación no ve el inventario técnico.
        $billing = User::factory()->role(Role::Billing)->create();
        $this->actingAs($billing)->get(route('infrastructure.servers.index'))->assertForbidden();
        $this->get(route('infrastructure.servers.show', $server))->assertForbidden();
        $this->get(route('infrastructure.providers.show', $this->provider))->assertInertia(fn (Assert $page) => $page->where('servers', null));
    }

    public function test_the_mode_decides_whether_there_is_a_client()
    {
        $this->actingAs($this->admin);
        $this->post(route('infrastructure.servers.store'), $this->payload(['mode' => 'exclusivo']))->assertSessionHasErrors('client_id');

        $client = Client::factory()->create();
        $exclusive = $this->server(['name' => 'dedicado-vidal', 'public_ip' => null, 'mode' => 'exclusivo', 'client_id' => $client->id]);
        $this->assertSame($client->id, $exclusive->client_id);

        // Al pasar a compartido deja de ser de un cliente.
        $this->put(route('infrastructure.servers.update', $exclusive), $this->payload(['name' => 'dedicado-vidal', 'public_ip' => null, 'mode' => 'compartido', 'client_id' => $client->id]))->assertSessionHasNoErrors();
        $this->assertNull($exclusive->refresh()->client_id);
    }

    public function test_invalid_data_is_rejected()
    {
        $server = $this->server();
        $this->actingAs($this->admin);

        $this->post(route('infrastructure.servers.store'), $this->payload(['name' => 'VPS-PRODUCCION-01', 'public_ip' => '203.0.113.10']))->assertSessionHasErrors(['name', 'public_ip']);
        $this->post(route('infrastructure.servers.store'), $this->payload([
            'name' => 'otro; rm -rf', 'public_ip' => '999.1.1.1', 'cpu_cores' => 0, 'renews_on' => '2025-01-01', 'type' => 'nube', 'monthly_cost' => '-1',
        ]))->assertSessionHasErrors(['name', 'public_ip', 'cpu_cores', 'renews_on', 'type', 'monthly_cost']);
        $this->post(route('infrastructure.servers.store'), $this->payload(['name' => 'x', 'public_ip' => null, 'secret_reference' => 'password: Abc123!']))->assertSessionHasErrors('secret_reference');

        // Un proveedor inactivo no se elige para otro servidor, pero el actual se conserva.
        $other = (new InfrastructureProvider(['name' => 'Vultr', 'type' => 'nube', 'currency' => 'USD']))->forceFill(['status' => ProviderStatus::Inactive]);
        $other->save();
        $this->provider->forceFill(['status' => ProviderStatus::Inactive])->save();
        $this->put(route('infrastructure.servers.update', $server), $this->payload(['notes' => 'Sin cambios de proveedor']))->assertSessionHasNoErrors();
        $this->put(route('infrastructure.servers.update', $server), $this->payload(['provider_id' => $other->id]))->assertSessionHasErrors('provider_id');
    }

    public function test_status_incidents_and_deletion_keep_their_history()
    {
        $server = $this->server();
        $this->actingAs($this->support);

        $this->post(route('infrastructure.servers.status', $server), ['status' => 'mantenimiento', 'note' => 'Ampliación de disco'])->assertSessionHasNoErrors();
        $this->post(route('infrastructure.servers.status', $server), ['status' => 'mantenimiento'])->assertSessionHasErrors('status');
        $this->assertSame(ServerStatus::Maintenance, $server->refresh()->status);

        $this->post(route('infrastructure.servers.incidents.store', $server), ['title' => 'Disco al 95 %', 'severity' => 'alta', 'occurred_at' => '2026-03-10 08:00'])->assertSessionHasNoErrors();
        $this->post(route('infrastructure.servers.incidents.store', $server), ['title' => 'Futuro', 'severity' => 'alta', 'occurred_at' => '2026-03-11 08:00'])->assertSessionHasErrors('occurred_at');
        $incident = $server->incidents()->sole();

        $this->get(route('infrastructure.servers.index'))->assertInertia(fn (Assert $page) => $page->where('servers.data.0.openIncidents', 1));
        $this->post(route('infrastructure.servers.incidents.resolve', [$server, $incident]), [])->assertSessionHasErrors('resolution');
        $this->post(route('infrastructure.servers.incidents.resolve', [$server, $incident]), ['resolution' => 'Se amplió a 320 GB'])->assertSessionHasNoErrors();
        $this->post(route('infrastructure.servers.incidents.resolve', [$server, $incident]), ['resolution' => 'Otra vez'])->assertSessionHasErrors('record');
        $this->assertFalse($incident->refresh()->isOpen());

        $this->get(route('infrastructure.servers.show', $server))->assertInertia(fn (Assert $page) => $page
            ->where('server.openIncidents', 0)
            ->where('history.0.event', 'incident_resolved')
            ->where('can.delete', false));

        // Con incidencias ya no se elimina; el proveedor con servidores, tampoco.
        $this->delete(route('infrastructure.servers.destroy', $server))->assertForbidden();
        $this->actingAs($this->admin)->delete(route('infrastructure.providers.destroy', $this->provider))->assertForbidden();

        $typo = $this->server(['name' => 'error', 'public_ip' => null]);
        $this->delete(route('infrastructure.servers.destroy', $typo))->assertRedirect(route('infrastructure.servers.index'));
        $this->assertModelMissing($typo);
    }
}
