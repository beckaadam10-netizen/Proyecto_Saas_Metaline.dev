<?php

namespace App\Support;

use App\Enums\AddressType;
use App\Enums\ClientSource;
use App\Enums\ClientStatus;
use App\Enums\ClientType;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\ClientAddress;
use App\Models\ClientContact;
use App\Models\ClientNote;
use App\Models\User;

/**
 * Convierte los modelos del módulo de clientes en los datos que recibe
 * React. Solo se envían los campos necesarios para cada pantalla.
 */
final class ClientPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function listItem(Client $client): array
    {
        return [
            'id' => $client->id,
            'code' => $client->code,
            'type' => $client->type->value,
            'typeLabel' => $client->type->label(),
            'tradeName' => $client->trade_name,
            'legalName' => $client->legal_name,
            'taxId' => $client->tax_id,
            'status' => $client->status->value,
            'statusLabel' => $client->status->label(),
            'contact' => $client->primaryContact ? [
                'name' => $client->primaryContact->full_name,
                'email' => $client->primaryContact->email,
                'phone' => $client->primaryContact->phone,
            ] : null,
            'location' => $client->primaryAddress
                ? collect([$client->primaryAddress->city, $client->primaryAddress->department])->filter()->implode(', ')
                : null,
            'registeredAt' => $client->registered_at->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(Client $client): array
    {
        return [
            ...self::listItem($client),
            'taxCountry' => $client->tax_country,
            'taxCountryName' => Geography::countryName($client->tax_country),
            'website' => $client->website,
            'source' => $client->source?->value,
            'sourceLabel' => $client->source?->label(),
            'createdBy' => $client->creator?->name,
            'createdAt' => $client->created_at?->toIso8601String(),
            'updatedAt' => $client->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Datos para el formulario de edición.
     *
     * @return array<string, mixed>
     */
    public static function form(Client $client): array
    {
        return [
            'id' => $client->id,
            'code' => $client->code,
            'type' => $client->type->value,
            'trade_name' => $client->trade_name,
            'legal_name' => $client->legal_name ?? '',
            'tax_country' => $client->tax_country,
            'tax_id' => $client->tax_id ?? '',
            'website' => $client->website ?? '',
            'source' => $client->source?->value ?? '',
            'registered_at' => $client->registered_at->toDateString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function contact(ClientContact $contact): array
    {
        return [
            'id' => $contact->id,
            'fullName' => $contact->full_name,
            'position' => $contact->position,
            'email' => $contact->email,
            'phone' => $contact->phone,
            'whatsapp' => $contact->whatsapp,
            'isPrimary' => $contact->is_primary,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function address(ClientAddress $address): array
    {
        return [
            'id' => $address->id,
            'type' => $address->type->value,
            'typeLabel' => $address->type->label(),
            'countryCode' => $address->country_code,
            'countryName' => Geography::countryName($address->country_code),
            'department' => $address->department,
            'city' => $address->city,
            'line' => $address->line,
            'reference' => $address->reference,
            'isPrimary' => $address->is_primary,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function note(ClientNote $note, User $viewer): array
    {
        return [
            'id' => $note->id,
            'body' => $note->body,
            'author' => $note->author?->name ?? 'Usuario eliminado',
            'createdAt' => $note->created_at->toIso8601String(),
            'createdAgo' => $note->created_at->diffForHumans(),
            'canDelete' => $viewer->can('deleteNote', [$note->client, $note]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function history(AuditLog $log): array
    {
        return [
            'id' => $log->id,
            'event' => $log->event,
            'description' => $log->description,
            'user' => $log->user?->name ?? 'Sistema',
            'changes' => self::changes($log->old_values ?? [], $log->new_values ?? []),
            'createdAt' => $log->created_at->toIso8601String(),
            'createdAgo' => $log->created_at->diffForHumans(),
        ];
    }

    /**
     * Cambios campo a campo con etiquetas legibles.
     *
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     * @return list<array{field: string, old: string|null, new: string|null}>
     */
    private static function changes(array $old, array $new): array
    {
        $fields = array_unique([...array_keys($old), ...array_keys($new)]);

        return array_values(array_map(fn (string $field) => [
            'field' => self::FIELD_LABELS[$field] ?? $field,
            'old' => self::displayValue($field, $old[$field] ?? null),
            'new' => self::displayValue($field, $new[$field] ?? null),
        ], $fields));
    }

    private static function displayValue(string $field, mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return match ($field) {
            'status' => ClientStatus::tryFrom($value)?->label() ?? $value,
            'type' => ClientType::tryFrom($value)?->label() ?? AddressType::tryFrom($value)?->label() ?? $value,
            'source' => ClientSource::tryFrom($value)?->label() ?? $value,
            'tax_country', 'country_code' => Geography::countryName($value),
            'is_primary' => $value ? 'Sí' : 'No',
            default => is_scalar($value) ? (string) $value : json_encode($value),
        };
    }

    private const FIELD_LABELS = [
        'type' => 'Tipo',
        'trade_name' => 'Nombre comercial',
        'legal_name' => 'Razón social',
        'tax_country' => 'País del NIT',
        'tax_id' => 'NIT',
        'website' => 'Sitio web',
        'source' => 'Origen',
        'registered_at' => 'Fecha de registro',
        'status' => 'Estado',
        'full_name' => 'Nombre',
        'position' => 'Cargo',
        'email' => 'Correo',
        'phone' => 'Teléfono',
        'whatsapp' => 'WhatsApp',
        'is_primary' => 'Principal',
        'country_code' => 'País',
        'department' => 'Departamento',
        'city' => 'Ciudad',
        'line' => 'Dirección',
        'reference' => 'Referencia',
        'body' => 'Observación',
    ];

    /**
     * Catálogos para los formularios.
     *
     * @return array<string, mixed>
     */
    public static function options(): array
    {
        return [
            'types' => ClientType::options(),
            'statuses' => ClientStatus::options(),
            'sources' => ClientSource::options(),
            'addressTypes' => AddressType::options(),
            'countries' => Geography::countryOptions(),
            'departments' => Geography::BOLIVIA_DEPARTMENTS,
        ];
    }
}
