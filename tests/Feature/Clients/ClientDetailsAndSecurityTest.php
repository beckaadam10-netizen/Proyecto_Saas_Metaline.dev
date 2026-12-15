<?php

namespace Tests\Feature\Clients;

use App\Enums\Role;
use App\Models\Client;
use App\Models\ClientAddress;
use App\Models\ClientContact;
use App\Models\ClientNote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Contactos, direcciones, observaciones, permisos por rol y dashboard (Paso 4).
 */
class ClientDetailsAndSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->role(Role::Admin)->create();
    }

    // ── Permisos por rol ─────────────────────────────────────────────

    public function test_support_can_view_but_not_modify_clients()
    {
        $support = User::factory()->role(Role::Support)->create();
        $client = Client::factory()->create();

        $this->actingAs($support)->get(route('clients.index'))->assertOk();
        $this->actingAs($support)->get(route('clients.show', $client))->assertOk();

        $this->actingAs($support)->get(route('clients.create'))->assertForbidden();
        $this->actingAs($support)->post(route('clients.store'), [])->assertForbidden();
        $this->actingAs($support)->get(route('clients.edit', $client))->assertForbidden();
        $this->actingAs($support)->patch(route('clients.status', $client), ['status' => 'inactivo', 'reason' => 'x'])->assertForbidden();
        $this->actingAs($support)->post(route('clients.contacts.store', $client), ['full_name' => 'X'])->assertForbidden();
        $this->actingAs($support)->post(route('clients.notes.store', $client), ['body' => 'Hola'])->assertForbidden();
    }

    public function test_billing_can_manage_clients()
    {
        $billing = User::factory()->role(Role::Billing)->create();

        $this->actingAs($billing)->get(route('clients.create'))->assertOk();
    }

    public function test_users_without_client_permission_or_2fa_are_blocked()
    {
        $noRole = User::factory()->withoutRole()->create();
        $this->actingAs($noRole)->get(route('clients.index'))->assertForbidden();

        $no2fa = User::factory()->withoutTwoFactor()->create();
        $this->actingAs($no2fa)->get(route('clients.index'))->assertRedirect(route('two-factor.setup'));

        auth()->logout();
        $this->get(route('clients.index'))->assertRedirect(route('login'));
    }

    // ── Contactos ────────────────────────────────────────────────────

    public function test_contacts_keep_a_single_primary()
    {
        $client = Client::factory()->create();
        $first = ClientContact::factory()->for($client)->primary()->create();

        $this->actingAs($this->admin)
            ->post(route('clients.contacts.store', $client), ['full_name' => 'Nuevo Principal', 'email' => 'np@x.bo', 'is_primary' => true])
            ->assertSessionHasNoErrors();

        $this->assertFalse($first->fresh()->is_primary);
        $this->assertSame(1, $client->contacts()->where('is_primary', true)->count());
        $this->assertSame('Nuevo Principal', $client->primaryContact()->first()->full_name);

        $this->actingAs($this->admin)->patch(route('clients.contacts.primary', [$client, $first]));
        $this->assertTrue($first->fresh()->is_primary);
        $this->assertSame(1, $client->contacts()->where('is_primary', true)->count());
    }

    public function test_removing_the_primary_contact_promotes_another()
    {
        $client = Client::factory()->create();
        $primary = ClientContact::factory()->for($client)->primary()->create();
        $other = ClientContact::factory()->for($client)->create();

        $this->actingAs($this->admin)->delete(route('clients.contacts.destroy', [$client, $primary]))->assertSessionHasNoErrors();

        $this->assertModelMissing($primary);
        $this->assertTrue($other->fresh()->is_primary);
    }

    public function test_contacts_of_another_client_cannot_be_touched()
    {
        $client = Client::factory()->create();
        $foreign = ClientContact::factory()->create();

        $this->actingAs($this->admin)->put(route('clients.contacts.update', [$client, $foreign]), ['full_name' => 'Hack'])->assertNotFound();
        $this->actingAs($this->admin)->delete(route('clients.contacts.destroy', [$client, $foreign]))->assertNotFound();

        $this->assertNotSame('Hack', $foreign->fresh()->full_name);
    }

    // ── Direcciones ──────────────────────────────────────────────────

    public function test_addresses_are_validated_and_keep_a_single_primary()
    {
        $client = Client::factory()->create();

        $this->actingAs($this->admin)
            ->post(route('clients.addresses.store', $client), ['type' => 'oficina', 'country_code' => 'BO', 'department' => 'Cusco', 'line' => 'Calle 1'])
            ->assertSessionHasErrors('department');

        $this->actingAs($this->admin)
            ->post(route('clients.addresses.store', $client), ['type' => 'oficina', 'country_code' => 'BO', 'department' => 'Santa Cruz', 'city' => 'Santa Cruz de la Sierra', 'line' => 'Av. Monseñor Rivero 123'])
            ->assertSessionHasNoErrors();

        // La primera dirección queda como principal automáticamente.
        $this->assertTrue($client->addresses()->first()->is_primary);

        $second = ClientAddress::factory()->for($client)->create();
        $this->actingAs($this->admin)->patch(route('clients.addresses.primary', [$client, $second]));

        $this->assertSame(1, $client->addresses()->where('is_primary', true)->count());
        $this->assertTrue($second->fresh()->is_primary);
    }

    // ── Observaciones ────────────────────────────────────────────────

    public function test_notes_can_only_be_deleted_by_their_author_or_a_superadmin()
    {
        $client = Client::factory()->create();
        $billing = User::factory()->role(Role::Billing)->create();

        $this->actingAs($billing)->post(route('clients.notes.store', $client), ['body' => 'Interesado en el plan anual.'])->assertSessionHasNoErrors();
        $note = ClientNote::firstOrFail();
        $this->assertSame($billing->id, $note->user_id);

        // Otro administrador no puede borrarla…
        $this->actingAs($this->admin)->delete(route('clients.notes.destroy', [$client, $note]))->assertForbidden();
        $this->assertModelExists($note);

        // …su autor sí.
        $this->actingAs($billing)->delete(route('clients.notes.destroy', [$client, $note]))->assertSessionHasNoErrors();
        $this->assertModelMissing($note);

        // Y un superadministrador también.
        $this->actingAs($billing)->post(route('clients.notes.store', $client), ['body' => 'Segunda nota']);
        $this->actingAs(User::factory()->superAdmin()->create())
            ->delete(route('clients.notes.destroy', [$client, ClientNote::firstOrFail()]))
            ->assertSessionHasNoErrors();
    }

    // ── Dashboard ────────────────────────────────────────────────────

    public function test_dashboard_shows_real_client_metrics()
    {
        Client::factory()->count(3)->create(['registered_at' => now()->toDateString()]);
        Client::factory()->create(['registered_at' => now()->subMonths(6)->toDateString()]);

        $this->actingAs(User::factory()->superAdmin()->create())
            ->get(route('dashboard', ['periodo' => '30d']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('dashboard.stats.clients.available', true)
                ->where('dashboard.stats.clients.value', 4)
                ->where('dashboard.charts.new_clients.available', true)
                ->where('dashboard.charts.new_clients.points.29.value', 3)
                ->has('dashboard.tables.recent_clients.rows', 3)
            );
    }
}
