<?php

namespace Tests\Feature\Infrastructure;

use App\Enums\BillingPeriod;
use App\Enums\InstallationStatus;
use App\Enums\PlanStatus;
use App\Enums\Role;
use App\Enums\ServerStatus;
use App\Models\Client;
use App\Models\CustomProject;
use App\Models\Installation;
use App\Models\InstallationDeployment;
use App\Models\Plan;
use App\Models\Server;
use App\Models\User;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;
use Tests\TestCase;

/**
 * Instalaciones y despliegues (Paso 10, entrega 3).
 */
class InstallationTest extends TestCase
{
    use RefreshDatabase;

    private User $support;

    private Client $client;

    private Plan $plan;

    private Server $shared;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 10:00:00');
        $this->support = User::factory()->role(Role::Support)->create();
        $this->client = Client::factory()->create();
        $this->plan = Plan::factory()->status(PlanStatus::Active)->withPrice('100.00')->create(['is_public' => true]);
        $this->shared = $this->server('vps-compartido');
    }

    private function server(string $name, ?Client $client = null): Server
    {
        $this->actingAs($this->support)->post(route('infrastructure.servers.store'), [
            'name' => $name, 'type' => 'vps', 'mode' => $client ? 'exclusivo' : 'compartido', 'client_id' => $client?->id,
        ])->assertSessionHasNoErrors();

        return Server::query()->latest('id')->firstOrFail();
    }

    private function project(Client $client): CustomProject
    {
        $this->actingAs(User::factory()->role(Role::Admin)->create())->post(route('projects.store'), [
            'client_id' => $client->id, 'name' => 'Ventas', 'system_type' => 'sistema_web', 'priority' => 'media', 'requested_on' => '2026-03-01', 'currency' => 'BOB',
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->support);

        return CustomProject::query()->latest('id')->firstOrFail();
    }

    private function payload(array $overrides = []): array
    {
        return [
            'kind' => 'saas', 'client_id' => $this->client->id, 'product_id' => $this->plan->product_id, 'server_id' => $this->shared->id,
            'environment' => 'produccion', 'domain' => 'vidal.metaline.dev', 'database_name' => 'juridico_vidal', 'status' => 'pendiente', ...$overrides,
        ];
    }

    private function installation(array $overrides = []): Installation
    {
        $this->actingAs($this->support)->post(route('infrastructure.installations.store'), $this->payload($overrides))->assertSessionHasNoErrors();

        return Installation::query()->latest('id')->firstOrFail();
    }

    private function deploy(Installation $installation, array $overrides = [])
    {
        return $this->post(route('infrastructure.installations.deploy', $installation), [
            'kind' => 'actualizacion', 'version' => '1.0.0', 'deployed_on' => '2026-03-10', 'result' => 'exitoso', ...$overrides,
        ]);
    }

    public function test_an_installation_belongs_to_its_client_product_and_server()
    {
        $subscription = app(SubscriptionService::class)->create($this->client, $this->plan, BillingPeriod::Monthly, [
            'tenant_name' => 'Estudio Vidal', 'price' => '100', 'contracted_on' => '2026-03-01', 'grace_days' => 7,
        ], $this->support);

        $installation = $this->installation(['subscription_id' => $subscription->id]);
        $this->assertSame('INS-000001', $installation->code);
        $this->assertSame(InstallationStatus::Pending, $installation->status);

        $this->get(route('infrastructure.installations.show', $installation))->assertInertia(fn (Assert $page) => $page
            ->component('infrastructure/installations/show')
            ->where('installation.subscription.code', $subscription->code)
            ->where('installation.server.modeLabel', 'Compartido'));
        $this->get(route('infrastructure.servers.show', $this->shared))->assertInertia(fn (Assert $page) => $page
            ->where('server.installationsCount', 1)->has('installations', 1));

        // Otro cliente: la suscripción, el proyecto y el servidor exclusivo deben ser suyos.
        $other = Client::factory()->create();
        $project = $this->project($other);
        $exclusive = $this->server('dedicado-otro', $other);

        $this->post(route('infrastructure.installations.store'), $this->payload(['domain' => 'a.metaline.dev', 'database_name' => 'a', 'subscription_id' => $subscription->id, 'client_id' => $other->id]))
            ->assertSessionHasErrors('subscription_id');
        $this->post(route('infrastructure.installations.store'), $this->payload(['kind' => 'a_medida', 'project_id' => $project->id, 'domain' => 'b.metaline.dev', 'database_name' => 'b']))
            ->assertSessionHasErrors('project_id');
        $this->post(route('infrastructure.installations.store'), $this->payload(['server_id' => $exclusive->id, 'domain' => 'c.metaline.dev', 'database_name' => 'c']))
            ->assertSessionHasErrors('server_id');
        $this->post(route('infrastructure.installations.store'), $this->payload(['client_id' => $other->id, 'kind' => 'a_medida', 'project_id' => $project->id, 'server_id' => $exclusive->id, 'domain' => 'd.metaline.dev', 'database_name' => 'd']))
            ->assertSessionHasNoErrors();

        // Un servidor retirado no recibe instalaciones nuevas.
        $this->shared->forceFill(['status' => ServerStatus::Retired])->save();
        $this->post(route('infrastructure.installations.store'), $this->payload(['domain' => 'e.metaline.dev', 'database_name' => 'e']))->assertSessionHasErrors('server_id');
        // La que ya estaba se sigue editando.
        $this->put(route('infrastructure.installations.update', $installation), $this->payload(['notes' => 'Revisada']))->assertSessionHasNoErrors();
    }

    public function test_domains_and_databases_are_never_shared()
    {
        $first = $this->installation();
        $second = $this->server('vps-2');

        $this->post(route('infrastructure.installations.store'), $this->payload(['domain' => 'VIDAL.metaline.dev', 'database_name' => 'otra']))->assertSessionHasErrors('domain');
        $this->post(route('infrastructure.installations.store'), $this->payload(['domain' => 'otro.metaline.dev', 'database_name' => 'JURIDICO_VIDAL']))->assertSessionHasErrors('database_name');
        $this->post(route('infrastructure.installations.store'), $this->payload(['domain' => 'https://x.com/login', 'database_name' => 'x; drop']))->assertSessionHasErrors(['domain', 'database_name']);

        // El mismo nombre de base en otro servidor es otra base.
        $this->installation(['domain' => 'otro.metaline.dev', 'server_id' => $second->id]);

        // Una instalación retirada libera su dominio y su base.
        $this->post(route('infrastructure.installations.status', $first), ['status' => 'retirada', 'note' => 'Migrada'])->assertSessionHasNoErrors();
        $this->installation(['domain' => 'vidal.metaline.dev']);
    }

    public function test_deployments_drive_the_version_and_status()
    {
        $installation = $this->installation();

        $this->deploy($installation, ['kind' => 'instalacion', 'result' => 'fallido', 'version' => null, 'notes' => 'Faltaba la extensión intl'])->assertSessionHasNoErrors();
        $this->assertSame(InstallationStatus::Failed, $installation->refresh()->status);

        $this->deploy($installation, ['kind' => 'instalacion', 'result' => 'exitoso', 'version' => null])->assertSessionHasErrors('version');
        $this->deploy($installation, ['kind' => 'instalacion', 'deployed_on' => '2026-03-11'])->assertSessionHasErrors('deployed_on');
        $this->deploy($installation, ['kind' => 'instalacion', 'version' => '1.0.0', 'deployed_on' => '2026-03-09'])->assertSessionHasNoErrors();
        $installation->refresh();
        $this->assertSame([InstallationStatus::Active, '1.0.0', '2026-03-09'], [$installation->status, $installation->version, $installation->installed_on->toDateString()]);

        // Un despliegue anterior registrado tarde no pisa la versión actual.
        $this->deploy($installation, ['version' => '1.1.0', 'deployed_on' => '2026-03-10'])->assertSessionHasNoErrors();
        $this->deploy($installation, ['kind' => 'reversion', 'version' => '0.9.0', 'deployed_on' => '2026-03-01'])->assertSessionHasNoErrors();
        $this->assertSame('1.1.0', $installation->refresh()->version);

        $this->get(route('infrastructure.installations.show', $installation))->assertInertia(fn (Assert $page) => $page
            ->has('installation.deployments', 4)
            ->where('installation.deployments.0.version', '1.1.0')
            ->where('history.0.event', 'deployed'));

        // El historial no se toca, y una retirada no admite despliegues.
        $this->assertThrows(fn () => InstallationDeployment::first()->update(['version' => 'x']), LogicException::class);
        $this->post(route('infrastructure.installations.status', $installation), ['status' => 'retirada'])->assertSessionHasNoErrors();
        $this->deploy($installation, ['version' => '2.0.0'])->assertSessionHasErrors('record');
    }

    public function test_an_existing_installation_is_registered_with_its_version()
    {
        $installation = $this->installation(['status' => 'activa', 'version' => '2.3.1', 'installed_on' => '2025-11-20']);

        $this->assertSame([InstallationStatus::Active, '2.3.1'], [$installation->status, $installation->refresh()->version]);
        $this->assertSame('instalacion', $installation->deployments()->sole()->kind->value);

        $this->post(route('infrastructure.installations.store'), $this->payload(['domain' => 'x.metaline.dev', 'database_name' => 'x', 'version' => '1.0', 'status' => 'retirada']))
            ->assertSessionHasErrors(['installed_on', 'status']);
    }

    public function test_permissions_and_deletion()
    {
        $installation = $this->installation();

        $billing = User::factory()->role(Role::Billing)->create();
        $this->actingAs($billing)->get(route('infrastructure.installations.index'))->assertForbidden();
        $this->post(route('infrastructure.installations.store'), $this->payload(['domain' => 'z.metaline.dev']))->assertForbidden();
        $this->get(route('infrastructure.index'))->assertRedirect(route('infrastructure.providers.index'));

        $this->actingAs($this->support)->get(route('infrastructure.index'))->assertRedirect(route('infrastructure.installations.index'));
        $this->get(route('infrastructure.installations.index', ['estado' => 'pendiente']))->assertInertia(fn (Assert $page) => $page
            ->has('installations.data', 1)->where('statusCounts.pendiente', 1)->where('statusCounts.activa', 0));

        // Un servidor con instalaciones no se elimina.
        $this->delete(route('infrastructure.servers.destroy', $this->shared))->assertForbidden();

        $this->deploy($installation, ['result' => 'fallido', 'version' => null]);
        $this->delete(route('infrastructure.installations.destroy', $installation))->assertForbidden();

        $typo = $this->installation(['domain' => 'error.metaline.dev', 'database_name' => 'error']);
        $this->delete(route('infrastructure.installations.destroy', $typo))->assertRedirect(route('infrastructure.installations.index'));
        $this->assertModelMissing($typo);
    }

    public function test_the_old_project_installations_are_moved()
    {
        // Hasta la migración de instalaciones, aunque después haya otras.
        $steps = DB::table('migrations')->where('migration', '>=', '2026_12_19_000003')->count();
        $this->artisan('migrate:rollback', ['--step' => $steps])->assertSuccessful();
        $this->assertTrue(Schema::hasTable('project_deployments'));

        $project = $this->project($this->client);
        $row = fn (array $values) => DB::table('project_deployments')->insert([
            'project_id' => $project->id, 'environment' => 'produccion', 'domain' => 'ventas.cliente.com', 'deployed_on' => '2026-01-01',
            'created_at' => now(), 'updated_at' => now(), ...$values,
        ]);
        $row(['version' => '1.0', 'status' => 'reemplazado', 'server' => 'vps-01', 'provider' => 'Hetzner']);
        $row(['version' => '1.1', 'status' => 'activo', 'deployed_on' => '2026-02-01', 'database_name' => 'ventas']);
        $row(['version' => '1.2', 'status' => 'fallido', 'deployed_on' => '2026-02-15']);
        $row(['environment' => 'pruebas', 'version' => '2.0', 'status' => 'activo', 'domain' => null]);

        $this->artisan('migrate')->assertSuccessful();

        $this->assertFalse(Schema::hasTable('project_deployments'));
        $moved = Installation::query()->where('environment', 'produccion')->sole();
        $this->assertSame(
            ['a_medida', $this->client->id, '1.1', 'error', '2026-01-01', '2026-02-01', 'ventas'],
            [$moved->kind->value, $moved->client_id, $moved->version, $moved->status->value, $moved->installed_on->toDateString(), $moved->last_deployed_on->toDateString(), $moved->database_name],
        );
        $this->assertStringContainsString('servidor vps-01, proveedor Hetzner', $moved->notes);
        $this->assertSame(['instalacion:exitoso', 'actualizacion:exitoso', 'actualizacion:fallido'], $moved->deployments()->orderBy('id')->get()->map(fn ($deployment) => "{$deployment->kind->value}:{$deployment->result->value}")->all());
        $this->assertSame(2, Installation::count());
    }
}
