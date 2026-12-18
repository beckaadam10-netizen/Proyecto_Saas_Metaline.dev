<?php

namespace Tests\Feature\Infrastructure;

use App\Enums\Permission;
use App\Enums\ProviderStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\InfrastructureProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Proveedores de infraestructura (Paso 10, entrega 1).
 */
class ProviderTest extends TestCase
{
    use RefreshDatabase;

    private User $support;

    protected function setUp(): void
    {
        parent::setUp();

        $this->support = User::factory()->role(Role::Support)->create();
    }

    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'DigitalOcean', 'type' => 'nube', 'website' => 'https://www.digitalocean.com', 'currency' => 'USD',
            'account_reference' => 'Equipo 4821', 'services' => 'Droplets y espacios', ...$overrides,
        ];
    }

    private function provider(array $overrides = []): InfrastructureProvider
    {
        $this->actingAs($this->support)->post(route('infrastructure.providers.store'), $this->payload($overrides))->assertSessionHasNoErrors();

        return InfrastructureProvider::query()->latest('id')->firstOrFail();
    }

    public function test_each_role_sees_what_it_should()
    {
        $provider = $this->provider();
        $billing = User::factory()->role(Role::Billing)->create();

        // Facturación entra por los costos: ve el catálogo, pero no lo cambia.
        $this->assertTrue($billing->can(Permission::InfrastructureCosts->value));
        $this->assertFalse($this->support->can(Permission::InfrastructureCosts->value));
        $this->actingAs($billing)->get(route('infrastructure.providers.index'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('can.manage', false));
        $this->get(route('infrastructure.providers.show', $provider))->assertInertia(fn (Assert $page) => $page->where('can.update', false));
        $this->post(route('infrastructure.providers.store'), $this->payload(['name' => 'Otro']))->assertForbidden();
        $this->put(route('infrastructure.providers.update', $provider), $this->payload())->assertForbidden();
        $this->patch(route('infrastructure.providers.status', $provider), ['status' => 'inactivo'])->assertForbidden();
        $this->delete(route('infrastructure.providers.destroy', $provider))->assertForbidden();
        $this->post(route('infrastructure.providers.common'))->assertForbidden();

        $this->get(route('infrastructure.index'))->assertRedirect('/infraestructura/proveedores');

        auth()->logout();
        $this->get(route('infrastructure.providers.index'))->assertRedirect(route('login'));
    }

    public function test_a_provider_is_registered_with_its_code_and_history()
    {
        $provider = $this->provider();

        $this->assertSame('PRV-000001', $provider->code);
        $this->assertSame(ProviderStatus::Active, $provider->status);
        $this->assertSame('manual', $provider->integration);

        $this->put(route('infrastructure.providers.update', $provider), $this->payload(['services' => 'Droplets']))->assertSessionHasNoErrors();
        $this->get(route('infrastructure.providers.show', $provider))->assertInertia(fn (Assert $page) => $page
            ->component('infrastructure/providers/show')
            ->where('provider.integrationLabel', 'Registro manual')
            ->has('history', 2)
            ->where('history.0.changes.0.field', 'Servicios contratados'));

        // Nombres repetidos, datos inválidos y estados que no existen.
        $this->post(route('infrastructure.providers.store'), $this->payload(['name' => ' digitalocean ']))->assertSessionHasErrors('name');
        $this->post(route('infrastructure.providers.store'), $this->payload(['name' => 'X', 'website' => 'ftp://x.com', 'type' => 'satelite', 'currency' => 'EUR', 'contact_phone' => 'llamar']))
            ->assertSessionHasErrors(['website', 'type', 'currency', 'contact_phone']);
        $this->patch(route('infrastructure.providers.status', $provider), ['status' => 'borrado'])->assertSessionHasErrors('status');
    }

    public function test_secrets_are_never_stored()
    {
        $this->actingAs($this->support);

        foreach (['account_reference' => 'token: abc123', 'notes' => "-----BEGIN RSA PRIVATE KEY-----\nMIIE", 'services' => 'AKIAABCDEFGHIJKLMNOP'] as $field => $value) {
            $this->post(route('infrastructure.providers.store'), $this->payload(['name' => "Prueba {$field}", $field => $value]))->assertSessionHasErrors($field);
        }

        $this->assertSame(0, InfrastructureProvider::count());
    }

    public function test_common_providers_are_added_once()
    {
        $this->provider(['name' => 'hetzner', 'type' => 'vps']);

        $this->post(route('infrastructure.providers.common'))->assertSessionHasNoErrors();
        $this->assertSame(5, InfrastructureProvider::count());
        $this->get(route('infrastructure.providers.index'))->assertInertia(fn (Assert $page) => $page->where('can.addCommon', false)->has('providers.data', 5));

        $this->post(route('infrastructure.providers.common'));
        $this->assertSame(5, InfrastructureProvider::count());
    }

    public function test_deactivating_and_deleting_are_recorded()
    {
        $provider = $this->provider();

        $this->patch(route('infrastructure.providers.status', $provider), ['status' => 'inactivo'])->assertSessionHasNoErrors();
        $this->assertSame(ProviderStatus::Inactive, $provider->refresh()->status);
        $this->get(route('infrastructure.providers.index', ['estado' => 'activo']))->assertInertia(fn (Assert $page) => $page->has('providers.data', 0));

        $this->delete(route('infrastructure.providers.destroy', $provider))->assertRedirect(route('infrastructure.providers.index'));
        $this->assertModelMissing($provider);
        $this->assertSame(['created', 'status_changed', 'deleted'], AuditLog::query()->where('auditable_type', $provider->getMorphClass())->orderBy('id')->pluck('event')->all());
    }
}
