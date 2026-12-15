<?php

namespace App\Services;

use App\Enums\ClientStatus;
use App\Models\Client;
use App\Models\ClientAddress;
use App\Models\ClientContact;
use App\Models\ClientNote;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Operaciones del módulo de clientes.
 *
 * Centraliza las reglas de negocio (código automático, contacto/dirección
 * principal únicos, política de eliminación) y registra cada operación en
 * el historial. Todas las escrituras van en transacción.
 */
class ClientService
{
    /** Campos de la ficha que se registran en el historial. */
    private const TRACKED = [
        'type', 'trade_name', 'legal_name', 'tax_country', 'tax_id',
        'website', 'source', 'registered_at',
    ];

    public function __construct(private AuditLogger $audit) {}

    /**
     * Alta de cliente con su contacto y dirección principales.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Client
    {
        return DB::transaction(function () use ($data, $actor) {
            $client = new Client(Arr::only($data, self::TRACKED));
            $client->registered_at = $data['registered_at'] ?? now()->toDateString();
            $client->status = ClientStatus::from($data['status'] ?? ClientStatus::Prospect->value);
            $client->created_by = $actor->id;
            $client->updated_by = $actor->id;
            $client->save();

            // El código se deriva del ID dentro de la misma transacción: sin
            // contadores aparte ni riesgo de duplicados por concurrencia.
            $client->forceFill(['code' => Client::codeFor($client->id)])->save();

            if (filled($data['contact']['full_name'] ?? null)) {
                $contact = new ClientContact(Arr::only($data['contact'], ['full_name', 'position', 'email', 'phone', 'whatsapp']));
                $contact->is_primary = true;
                $client->contacts()->save($contact);
            }

            if (filled($data['address']['line'] ?? null)) {
                $address = new ClientAddress(Arr::only($data['address'], ['type', 'country_code', 'department', 'city', 'line', 'reference']));
                $address->is_primary = true;
                $client->addresses()->save($address);
            }

            $this->audit->record($client, 'created', "Alta del cliente {$client->code}", new: [
                ...Arr::only($client->getAttributes(), self::TRACKED),
                'status' => $client->status,
            ]);

            return $client;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Client $client, array $data, User $actor): Client
    {
        return DB::transaction(function () use ($client, $data, $actor) {
            $client->fill(Arr::only($data, self::TRACKED));

            if (! $client->isDirty()) {
                return $client;
            }

            $changes = array_keys($client->getDirty());
            $old = Arr::only($client->getOriginal(), $changes);
            $new = Arr::only($client->getAttributes(), $changes);

            $client->updated_by = $actor->id;
            $client->save();

            $this->audit->record($client, 'updated', 'Datos generales actualizados', $old, $new);

            return $client;
        });
    }

    public function changeStatus(Client $client, ClientStatus $status, ?string $reason, User $actor): Client
    {
        if ($client->status === $status) {
            return $client;
        }

        return DB::transaction(function () use ($client, $status, $reason, $actor) {
            $previous = $client->status;

            $client->status = $status;
            $client->updated_by = $actor->id;
            $client->save();

            $this->audit->record(
                $client,
                'status_changed',
                $reason ? "Motivo: {$reason}" : null,
                ['status' => $previous],
                ['status' => $status],
            );

            return $client;
        });
    }

    /**
     * Eliminación lógica: solo prospectos sin servicios contratados.
     * Al resto se le inactiva (la regla también está en ClientPolicy).
     */
    public function delete(Client $client, User $actor): void
    {
        if ($client->status !== ClientStatus::Prospect || $client->hasContractedServices()) {
            throw ValidationException::withMessages([
                'client' => 'Solo se pueden eliminar prospectos sin servicios contratados. Para los demás, cambia su estado a Inactivo.',
            ]);
        }

        DB::transaction(function () use ($client, $actor) {
            $client->updated_by = $actor->id;
            $client->save();

            $this->audit->record($client, 'deleted', "Cliente {$client->code} eliminado (recuperable)");

            $client->delete();
        });
    }

    // ── Contactos ────────────────────────────────────────────────────

    /**
     * @param  array<string, mixed>  $data
     */
    public function addContact(Client $client, array $data, bool $primary): ClientContact
    {
        return DB::transaction(function () use ($client, $data, $primary) {
            $makePrimary = $primary || ! $client->contacts()->exists();

            if ($makePrimary) {
                $client->contacts()->update(['is_primary' => false]);
            }

            $contact = new ClientContact($data);
            $contact->is_primary = $makePrimary;
            $client->contacts()->save($contact);

            $this->audit->record($client, 'contact_added', "Contacto agregado: {$contact->full_name}", new: $contact->only(['full_name', 'position', 'email', 'phone', 'whatsapp', 'is_primary']));

            return $contact;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateContact(ClientContact $contact, array $data): ClientContact
    {
        return DB::transaction(function () use ($contact, $data) {
            $contact->fill($data);

            if ($contact->isDirty()) {
                $changes = array_keys($contact->getDirty());
                $old = Arr::only($contact->getOriginal(), $changes);
                $contact->save();

                $this->audit->record($contact->client, 'contact_updated', "Contacto actualizado: {$contact->full_name}", $old, Arr::only($contact->getAttributes(), $changes));
            }

            return $contact;
        });
    }

    public function setPrimaryContact(ClientContact $contact): void
    {
        DB::transaction(function () use ($contact) {
            $contact->client->contacts()->update(['is_primary' => false]);
            $contact->forceFill(['is_primary' => true])->save();

            $this->audit->record($contact->client, 'contact_primary', "Contacto principal: {$contact->full_name}");
        });
    }

    public function removeContact(ClientContact $contact): void
    {
        DB::transaction(function () use ($contact) {
            $client = $contact->client;
            $wasPrimary = $contact->is_primary;

            $contact->delete();

            // Si era el principal, el contacto más antiguo pasa a serlo.
            if ($wasPrimary) {
                $client->contacts()->oldest('id')->first()?->forceFill(['is_primary' => true])->save();
            }

            $this->audit->record($client, 'contact_removed', "Contacto eliminado: {$contact->full_name}", $contact->only(['full_name', 'email', 'phone']));
        });
    }

    // ── Direcciones ──────────────────────────────────────────────────

    /**
     * @param  array<string, mixed>  $data
     */
    public function addAddress(Client $client, array $data, bool $primary): ClientAddress
    {
        return DB::transaction(function () use ($client, $data, $primary) {
            $makePrimary = $primary || ! $client->addresses()->exists();

            if ($makePrimary) {
                $client->addresses()->update(['is_primary' => false]);
            }

            $address = new ClientAddress($data);
            $address->is_primary = $makePrimary;
            $client->addresses()->save($address);

            $this->audit->record($client, 'address_added', "Dirección agregada: {$address->line}", new: $address->only(['type', 'country_code', 'department', 'city', 'line', 'is_primary']));

            return $address;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateAddress(ClientAddress $address, array $data): ClientAddress
    {
        return DB::transaction(function () use ($address, $data) {
            $address->fill($data);

            if ($address->isDirty()) {
                $changes = array_keys($address->getDirty());
                $old = Arr::only($address->getOriginal(), $changes);
                $address->save();

                $this->audit->record($address->client, 'address_updated', "Dirección actualizada: {$address->line}", $old, Arr::only($address->getAttributes(), $changes));
            }

            return $address;
        });
    }

    public function setPrimaryAddress(ClientAddress $address): void
    {
        DB::transaction(function () use ($address) {
            $address->client->addresses()->update(['is_primary' => false]);
            $address->forceFill(['is_primary' => true])->save();

            $this->audit->record($address->client, 'address_primary', "Dirección principal: {$address->line}");
        });
    }

    public function removeAddress(ClientAddress $address): void
    {
        DB::transaction(function () use ($address) {
            $client = $address->client;
            $wasPrimary = $address->is_primary;

            $address->delete();

            if ($wasPrimary) {
                $client->addresses()->oldest('id')->first()?->forceFill(['is_primary' => true])->save();
            }

            $this->audit->record($client, 'address_removed', "Dirección eliminada: {$address->line}", $address->only(['type', 'city', 'line']));
        });
    }

    // ── Observaciones ────────────────────────────────────────────────

    public function addNote(Client $client, string $body, User $author): ClientNote
    {
        return DB::transaction(function () use ($client, $body, $author) {
            $note = new ClientNote(['body' => $body]);
            $note->user_id = $author->id;
            $client->notes()->save($note);

            $this->audit->record($client, 'note_added', 'Observación comercial agregada');

            return $note;
        });
    }

    public function removeNote(ClientNote $note): void
    {
        DB::transaction(function () use ($note) {
            $client = $note->client;
            $note->delete();

            $this->audit->record($client, 'note_removed', 'Observación comercial eliminada', ['body' => $note->body]);
        });
    }
}
