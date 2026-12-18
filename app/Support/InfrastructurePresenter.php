<?php

namespace App\Support;

use App\Enums\ProviderStatus;
use App\Enums\ProviderType;
use App\Models\AuditLog;
use App\Models\InfrastructureProvider;
use App\Services\Infrastructure\Integrations\IntegrationRegistry;
use Illuminate\Support\Collection;

/**
 * Datos del módulo de infraestructura que recibe React.
 */
final class InfrastructurePresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function provider(InfrastructureProvider $provider): array
    {
        return [
            'id' => $provider->id,
            'code' => $provider->code,
            'name' => $provider->name,
            'type' => $provider->type->value,
            'typeLabel' => $provider->type->label(),
            'website' => $provider->website,
            'currency' => $provider->currency->value,
            'status' => $provider->status->value,
            'statusLabel' => $provider->status->label(),
            'integrationLabel' => app(IntegrationRegistry::class)->for($provider->integration)->label(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function providerDetail(InfrastructureProvider $provider): array
    {
        return [
            ...self::provider($provider),
            'contactName' => $provider->contact_name,
            'contactEmail' => $provider->contact_email,
            'contactPhone' => $provider->contact_phone,
            'accountReference' => $provider->account_reference,
            'services' => $provider->services,
            'notes' => $provider->notes,
            'createdBy' => $provider->creator?->name,
            'createdAt' => $provider->created_at?->toIso8601String(),
        ];
    }

    /**
     * @param  Collection<int, AuditLog>  $logs
     * @return list<array<string, mixed>>
     */
    public static function history(Collection $logs): array
    {
        $display = fn (string $field, mixed $value) => match ($field) {
            'type' => ProviderType::tryFrom($value)?->label() ?? $value,
            'status' => ProviderStatus::tryFrom($value)?->label() ?? $value,
            default => $value,
        };

        return $logs->map(fn (AuditLog $log) => AuditLogPresenter::entry($log, self::FIELD_LABELS, $display))->values()->all();
    }

    private const FIELD_LABELS = [
        'name' => 'Nombre',
        'type' => 'Tipo',
        'website' => 'Página web',
        'contact_name' => 'Contacto',
        'contact_email' => 'Correo',
        'contact_phone' => 'Teléfono',
        'account_reference' => 'Referencia de la cuenta',
        'services' => 'Servicios contratados',
        'currency' => 'Moneda',
        'status' => 'Estado',
        'notes' => 'Observaciones',
    ];
}
