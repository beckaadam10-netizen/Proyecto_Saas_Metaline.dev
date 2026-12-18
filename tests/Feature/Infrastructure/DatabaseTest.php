<?php

namespace Tests\Feature\Infrastructure;

use App\Enums\Role;
use App\Models\Client;
use App\Models\DatabaseInstance;
use App\Models\Installation;
use App\Models\SaasProduct;
use App\Models\Server;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Inventario de bases de datos (Paso 10, entrega 5).
 */
class DatabaseTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 10:00:00');
        $this->client = Client::factory()->create();
        $this->actingAs(User::factory()->role(Role::Support)->create());
    }

    private function server(array $attributes = []): Server
    {
        $server = new Server;
        $server->forceFill([
            'name' => 'vps-'.(Server::query()->count() + 1), 'type' => 'vps', 'mode' => 'compartido', 'status' => 'activo', ...$attributes,
        ])->save();

        return $server;
    }

    private function installation(?Server $server = null): Installation
    {
        $this->post(route('infrastructure.installations.store'), [
            'kind' => 'saas', 'client_id' => $this->client->id, 'product_id' => SaasProduct::factory()->create()->id,
            'server_id' => $server?->id, 'environment' => 'produccion', 'status' => 'pendiente',
        ])->assertSessionHasNoErrors();

        return Installation::query()->latest('id')->firstOrFail();
    }

    private function database(array $overrides = []): DatabaseInstance
    {
        $this->post(route('infrastructure.databases.store'), ['name' => 'juridico_vidal', 'engine' => 'mariadb', 'version' => '10.11', ...$overrides])
            ->assertSessionHasNoErrors();

        return DatabaseInstance::query()->latest('id')->firstOrFail();
    }

    public function test_only_the_technical_team_works_with_databases()
    {
        $database = $this->database();
        $this->get(route('infrastructure.databases.index'))->assertOk();

        $this->actingAs(User::factory()->role(Role::Billing)->create());
        $this->get(route('infrastructure.databases.index'))->assertForbidden();
        $this->get(route('infrastructure.databases.show', $database))->assertForbidden();
        $this->post(route('infrastructure.databases.store'), [])->assertForbidden();
        $this->put(route('infrastructure.databases.update', $database), [])->assertForbidden();
        foreach (['status', 'configuration', 'sizes.store'] as $action) {
            $this->post(route("infrastructure.databases.{$action}", $database), [])->assertForbidden();
        }
        $this->delete(route('infrastructure.databases.destroy', $database))->assertForbidden();
    }

    public function test_the_installation_decides_client_and_server()
    {
        $server = $this->server();
        $installation = $this->installation($server);
        $database = $this->database(['installation_id' => $installation->id]);

        $this->assertSame([$this->client->id, $server->id], [$database->client_id, $database->server_id]);
        $this->get(route('infrastructure.installations.show', $installation))
            ->assertInertia(fn (Assert $page) => $page->has('databases', 1)->where('databases.0.name', 'juridico_vidal'));

        $this->post(route('infrastructure.databases.store'), [
            'name' => 'otra', 'engine' => 'mysql', 'installation_id' => $installation->id, 'client_id' => Client::factory()->create()->id,
        ])->assertSessionHasErrors('installation_id');

        $this->assertTrue($this->client->hasContractedServices());
        $this->assertFalse($server->canBeDeleted());
    }

    public function test_a_server_never_repeats_a_database_in_use()
    {
        $server = $this->server();
        $first = $this->database(['server_id' => $server->id]);
        $repeated = ['name' => 'JURIDICO_vidal', 'engine' => 'mysql', 'server_id' => $server->id];

        $this->post(route('infrastructure.databases.store'), $repeated)->assertSessionHasErrors('name');
        $this->database(['server_id' => $this->server()->id]);

        // Al retirarla deja libre el nombre, y no puede volver si otra lo ocupó.
        $this->post(route('infrastructure.databases.status', $first), ['status' => 'retirada'])->assertSessionHasNoErrors();
        $this->database($repeated);
        $this->post(route('infrastructure.databases.status', $first), ['status' => 'activa'])->assertSessionHasErrors('status');
    }

    public function test_exclusive_and_retired_servers_are_respected()
    {
        $exclusive = $this->server(['mode' => 'exclusivo', 'client_id' => Client::factory()->create()->id]);
        $retired = $this->server(['status' => 'retirado']);

        foreach ([$exclusive, $retired] as $server) {
            $this->post(route('infrastructure.databases.store'), ['name' => 'x', 'engine' => 'mysql', 'client_id' => $this->client->id, 'server_id' => $server->id])
                ->assertSessionHasErrors('server_id');
        }
    }

    public function test_connections_and_passwords_are_rejected()
    {
        $this->post(route('infrastructure.databases.store'), [
            'name' => 'a; drop', 'engine' => 'oracle', 'notes' => 'password: Abc12345!', 'secret_reference' => 'password=Abc12345!',
        ])->assertSessionHasErrors(['name', 'engine', 'notes', 'secret_reference']);
    }

    public function test_the_latest_measurement_is_the_current_size()
    {
        $database = $this->database();
        $measure = fn (array $data) => $this->post(route('infrastructure.databases.sizes.store', $database), $data);

        $measure(['size' => '1.5', 'unit' => 'GB', 'measured_on' => '2026-03-01'])->assertSessionHasNoErrors();
        // Una medición antigua cargada después no cambia el tamaño actual.
        $measure(['size' => '900', 'unit' => 'MB', 'measured_on' => '2026-01-01'])->assertSessionHasNoErrors();
        $measure(['size' => '0', 'unit' => 'TB', 'measured_on' => '2026-03-11'])->assertSessionHasErrors(['size', 'unit', 'measured_on']);
        $this->assertSame('1536.00', $database->refresh()->size_mb);

        $this->delete(route('infrastructure.databases.destroy', $database))->assertForbidden();

        $other = $this->database(['name' => 'otra']);
        $latest = $database->sizes()->latest('measured_on')->first();
        $this->delete(route('infrastructure.databases.sizes.destroy', [$other, $latest]))->assertNotFound();
        $this->delete(route('infrastructure.databases.sizes.destroy', [$database, $latest]))->assertSessionHasNoErrors();
        $this->assertSame(['900.00', '2026-01-01'], [$database->refresh()->size_mb, $database->size_measured_on->toDateString()]);

        $this->post(route('infrastructure.databases.status', $database), ['status' => 'retirada']);
        $measure(['size' => '1', 'unit' => 'GB', 'measured_on' => '2026-03-02'])->assertSessionHasErrors('record');
    }

    public function test_changes_stay_in_the_history()
    {
        $database = $this->database();
        $this->put(route('infrastructure.databases.update', $database), ['name' => 'juridico_vidal', 'engine' => 'mariadb', 'version' => '11.4'])->assertSessionHasNoErrors();
        $this->post(route('infrastructure.databases.configuration', $database), ['changed_on' => '2026-03-09', 'description' => 'Se subió max_connections a 200'])->assertSessionHasNoErrors();

        $this->get(route('infrastructure.databases.show', $database))->assertInertia(fn (Assert $page) => $page
            ->component('infrastructure/databases/show')->has('history', 3)->where('database.version', '11.4')->where('database.sizeMb', null));

        $this->delete(route('infrastructure.databases.destroy', $database))->assertRedirect(route('infrastructure.databases.index'));
        $this->assertModelMissing($database);
        $this->assertDatabaseHas('audit_logs', ['event' => 'deleted', 'auditable_id' => $database->id]);
    }

    public function test_the_list_is_filtered()
    {
        $server = $this->server();
        $this->database(['server_id' => $server->id, 'client_id' => $this->client->id]);
        $this->database(['name' => 'ventas', 'engine' => 'postgresql']);

        foreach ([['q' => 'ventas'], ['motor' => 'mariadb'], ['servidor' => $server->id], ['q' => $this->client->trade_name]] as $query) {
            $this->get(route('infrastructure.databases.index', $query))->assertInertia(fn (Assert $page) => $page->has('databases.data', 1)->where('statusCounts.activa', 1));
        }
    }
}
