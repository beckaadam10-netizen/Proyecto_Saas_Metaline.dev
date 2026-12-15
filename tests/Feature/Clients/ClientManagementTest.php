<?php

namespace Tests\Feature\Clients;

use App\Enums\ClientStatus;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\ClientAddress;
use App\Models\ClientContact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Módulo de clientes: CRUD, búsqueda, filtros, estados e historial (Paso 4).
 */
class ClientManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->role(Role::Admin)->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_replace_recursive([
            'type' => 'empresa',
            'trade_name' => 'Andes Software',
            'legal_name' => 'Andes Software S.R.L.',
            'tax_country' => 'BO',
            'tax_id' => '1020304025',
            'website' => 'https://andes.bo',
            'source' => 'referido',
            'status' => 'activo',
            'registered_at' => now()->toDateString(),
            'contact' => [
                'full_name' => 'María Quispe',
                'position' => 'Gerente General',
                'email' => 'maria@andes.bo',
                'phone' => '+591 2 2440000',
                'whatsapp' => '+591 70000000',
            ],
            'address' => [
                'type' => 'fiscal',
                'country_code' => 'BO',
                'department' => 'La Paz',
                'city' => 'La Paz',
                'line' => 'Av. 6 de Agosto 2040',
            ],
        ], $overrides);
    }

    // ── Alta ─────────────────────────────────────────────────────────

    public function test_a_client_is_created_with_code_primary_contact_address_and_history()
    {
        $this->actingAs($this->admin)
            ->post(route('clients.store'), $this->validPayload())
            ->assertSessionHasNoErrors();

        $client = Client::firstOrFail();

        $this->assertSame('CLI-'.str_pad((string) $client->id, 6, '0', STR_PAD_LEFT), $client->code);
        $this->assertSame(ClientStatus::Active, $client->status);
        $this->assertSame($this->admin->id, $client->created_by);
        $this->assertSame('María Quispe', $client->primaryContact->full_name);
        $this->assertSame('La Paz', $client->primaryAddress->department);

        $log = AuditLog::where('event', 'created')->firstOrFail();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertSame('Andes Software', $log->new_values['trade_name']);
    }

    public function test_the_address_is_optional_on_creation()
    {
        $payload = $this->validPayload();
        unset($payload['address']);

        $this->actingAs($this->admin)->post(route('clients.store'), $payload)->assertSessionHasNoErrors();

        $this->assertSame(0, ClientAddress::count());
    }

    /**
     * @return array<string, array{0: array<string, mixed>, 1: string}>
     */
    public static function invalidPayloads(): array
    {
        return [
            'sin nombre comercial' => [['trade_name' => ''], 'trade_name'],
            'tipo inválido' => [['type' => 'gobierno'], 'type'],
            'NIT con símbolos' => [['tax_id' => '12#45$'], 'tax_id'],
            'sitio web inválido' => [['website' => 'no-es-url'], 'website'],
            'estado no permitido al crear' => [['status' => 'suspendido'], 'status'],
            'fecha futura' => [['registered_at' => '2099-01-01'], 'registered_at'],
            'contacto sin nombre' => [['contact' => ['full_name' => '']], 'contact.full_name'],
            'correo inválido' => [['contact' => ['email' => 'no-es-correo']], 'contact.email'],
            'teléfono inválido' => [['contact' => ['phone' => 'abc']], 'contact.phone'],
            'departamento inexistente en Bolivia' => [['address' => ['department' => 'Lima']], 'address.department'],
        ];
    }

    #[DataProvider('invalidPayloads')]
    public function test_invalid_data_is_rejected(array $overrides, string $field)
    {
        $this->actingAs($this->admin)
            ->post(route('clients.store'), $this->validPayload($overrides))
            ->assertSessionHasErrors($field);

        $this->assertSame(0, Client::count());
    }

    public function test_nit_is_unique_per_country_among_active_records()
    {
        Client::factory()->create(['tax_id' => '1020304025', 'tax_country' => 'BO']);

        $this->actingAs($this->admin)
            ->post(route('clients.store'), $this->validPayload())
            ->assertSessionHasErrors(['tax_id' => 'Ya existe un cliente con ese NIT en el mismo país.']);

        // El mismo número en otro país sí se permite.
        $this->actingAs($this->admin)
            ->post(route('clients.store'), $this->validPayload(['tax_country' => 'PE', 'address' => ['country_code' => 'PE', 'department' => 'Lima']]))
            ->assertSessionHasNoErrors();
    }

    // ── Listado, búsqueda, filtros y paginación ──────────────────────

    public function test_listing_supports_search_by_name_legal_name_nit_and_email()
    {
        $target = Client::factory()->create(['trade_name' => 'Altiplano Tech', 'legal_name' => 'Servicios Illimani S.A.', 'tax_id' => '777888999']);
        ClientContact::factory()->for($target)->primary()->create(['email' => 'contacto@altiplano.bo']);
        Client::factory()->count(3)->create();

        foreach (['Altiplano', 'Illimani', '777888', 'contacto@altiplano'] as $term) {
            $this->actingAs($this->admin)->get(route('clients.index', ['q' => $term]))
                ->assertInertia(fn (Assert $page) => $page
                    ->component('clients/index')
                    ->has('clients.data', 1)
                    ->where('clients.data.0.id', $target->id)
                );
        }
    }

    public function test_listing_filters_by_type_and_status_and_paginates()
    {
        Client::factory()->count(16)->create();
        Client::factory()->person()->prospect()->create(['trade_name' => 'Juan Mamani']);

        $this->actingAs($this->admin)->get(route('clients.index', ['tipo' => 'persona', 'estado' => 'prospecto']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('clients.data', 1)
                ->where('clients.data.0.tradeName', 'Juan Mamani')
                ->where('statusCounts.prospecto', 1)
                ->where('statusCounts.activo', 16)
            );

        $this->actingAs($this->admin)->get(route('clients.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('clients.data', 15)
                ->where('clients.total', 17)
                ->where('clients.last_page', 2)
            );
    }

    public function test_invalid_filters_return_to_the_clean_listing()
    {
        $this->actingAs($this->admin)
            ->get(route('clients.index', ['estado' => 'borrado']))
            ->assertRedirect(route('clients.index'))
            ->assertSessionHasErrors('estado');
    }

    public function test_listing_has_no_n_plus_one_queries()
    {
        $count = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($this->admin)->get(route('clients.index'))->assertOk();

            return count(DB::getQueryLog());
        };

        Client::factory()->has(ClientContact::factory()->primary(), 'contacts')->create();
        $few = $count();

        Client::factory()->count(10)->has(ClientContact::factory()->primary(), 'contacts')->has(ClientAddress::factory()->primary(), 'addresses')->create();
        $many = $count();

        $this->assertSame($few, $many);
    }

    // ── Edición, estado e historial ──────────────────────────────────

    public function test_update_records_old_and_new_values()
    {
        $client = Client::factory()->create(['trade_name' => 'Nombre Viejo']);

        $this->actingAs($this->admin)
            ->put(route('clients.update', $client), [
                'type' => 'empresa',
                'trade_name' => 'Nombre Nuevo',
                'tax_country' => 'BO',
                'tax_id' => $client->tax_id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('clients.show', $client));

        $log = AuditLog::where('event', 'updated')->firstOrFail();
        $this->assertSame('Nombre Viejo', $log->old_values['trade_name']);
        $this->assertSame('Nombre Nuevo', $log->new_values['trade_name']);
        $this->assertSame($this->admin->id, $client->fresh()->updated_by);
    }

    public function test_status_cannot_be_changed_through_the_edit_form()
    {
        $client = Client::factory()->create();

        $this->actingAs($this->admin)->put(route('clients.update', $client), [
            'type' => 'empresa',
            'trade_name' => $client->trade_name,
            'tax_country' => 'BO',
            'status' => 'inactivo',
        ]);

        $this->assertSame(ClientStatus::Active, $client->fresh()->status);
    }

    public function test_inactivating_requires_a_reason_and_is_logged()
    {
        $client = Client::factory()->create();

        $this->actingAs($this->admin)
            ->patch(route('clients.status', $client), ['status' => 'inactivo'])
            ->assertSessionHasErrors('reason');

        $this->actingAs($this->admin)
            ->patch(route('clients.status', $client), ['status' => 'inactivo', 'reason' => 'Dejó de operar'])
            ->assertSessionHasNoErrors();

        $this->assertSame(ClientStatus::Inactive, $client->fresh()->status);

        $log = AuditLog::where('event', 'status_changed')->firstOrFail();
        $this->assertSame(['status' => 'activo'], $log->old_values);
        $this->assertSame(['status' => 'inactivo'], $log->new_values);
        $this->assertSame('Motivo: Dejó de operar', $log->description);
    }

    public function test_detail_page_shows_tabs_data_and_history()
    {
        $client = Client::factory()->create();
        ClientContact::factory()->for($client)->primary()->create();
        ClientAddress::factory()->for($client)->primary()->create();

        $this->actingAs($this->admin)->patch(route('clients.status', $client), ['status' => 'suspendido', 'reason' => 'Mora']);

        $this->actingAs($this->admin)->get(route('clients.show', $client))
            ->assertInertia(fn (Assert $page) => $page
                ->component('clients/show')
                ->where('client.code', $client->code)
                ->has('contacts', 1)
                ->has('addresses', 1)
                ->has('history', 1)
                ->where('history.0.event', 'status_changed')
                ->where('history.0.changes.0.old', 'Activo')
                ->where('history.0.changes.0.new', 'Suspendido')
                ->where('can.delete', false)
            );
    }

    // ── Eliminación ──────────────────────────────────────────────────

    public function test_prospects_can_be_soft_deleted_with_password_confirmation()
    {
        $client = Client::factory()->prospect()->create();

        $this->actingAs($this->admin)
            ->delete(route('clients.destroy', $client), ['password' => 'incorrecta'])
            ->assertSessionHasErrors('password');
        $this->assertNotSoftDeleted($client);

        $this->actingAs($this->admin)
            ->delete(route('clients.destroy', $client), ['password' => 'password'])
            ->assertRedirect(route('clients.index'));

        $this->assertSoftDeleted($client);
        $this->assertTrue(AuditLog::where('event', 'deleted')->exists());
        $this->actingAs($this->admin)->get(route('clients.show', $client))->assertNotFound();
    }

    public function test_non_prospect_clients_cannot_be_deleted()
    {
        foreach ([ClientStatus::Active, ClientStatus::Suspended, ClientStatus::Inactive] as $status) {
            $client = Client::factory()->status($status)->create();

            $this->actingAs($this->admin)
                ->delete(route('clients.destroy', $client), ['password' => 'password'])
                ->assertForbidden();

            $this->assertNotSoftDeleted($client);
        }
    }

    public function test_deleted_clients_do_not_appear_in_listing_and_free_their_nit()
    {
        $client = Client::factory()->prospect()->create(['tax_id' => '5556667']);
        $this->actingAs($this->admin)->delete(route('clients.destroy', $client), ['password' => 'password']);

        $this->actingAs($this->admin)->get(route('clients.index'))
            ->assertInertia(fn (Assert $page) => $page->has('clients.data', 0));

        $this->actingAs($this->admin)
            ->post(route('clients.store'), $this->validPayload(['tax_id' => '5556667']))
            ->assertSessionHasNoErrors();
    }
}
