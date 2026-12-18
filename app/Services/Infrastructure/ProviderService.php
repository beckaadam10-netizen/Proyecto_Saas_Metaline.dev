<?php

namespace App\Services\Infrastructure;

use App\Enums\ProviderStatus;
use App\Models\InfrastructureProvider;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Catálogo de proveedores. Uno en uso no se elimina: se desactiva.
 */
class ProviderService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): InfrastructureProvider
    {
        return DB::transaction(function () use ($data, $actor) {
            $provider = new InfrastructureProvider($data);
            $provider->forceFill(['status' => ProviderStatus::Active, 'integration' => 'manual', 'created_by' => $actor->id])->save();
            $provider->forceFill(['code' => InfrastructureProvider::codeFor($provider->id)])->save();

            $this->audit->record($provider, 'created', "Proveedor {$provider->code}: {$provider->name}", new: $provider->only(['name', 'type', 'currency']));

            return $provider;
        });
    }

    /**
     * Agrega los proveedores habituales que todavía no estén.
     */
    public function createCommon(User $actor): int
    {
        return DB::transaction(function () use ($actor) {
            $existing = InfrastructureProvider::query()->lockForUpdate()->pluck('name')->map(fn (string $name) => mb_strtolower($name))->all();
            $created = 0;

            foreach (config('infrastructure.common_providers') as $provider) {
                if (! in_array(mb_strtolower($provider['name']), $existing, true)) {
                    $this->create([...$provider, 'currency' => 'USD'], $actor);
                    $created++;
                }
            }

            return $created;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(InfrastructureProvider $provider, array $data): void
    {
        DB::transaction(function () use ($provider, $data) {
            $provider->fill($data);

            if (! $provider->isDirty()) {
                return;
            }

            $changes = array_keys($provider->getDirty());
            $old = Arr::only($provider->getOriginal(), $changes);
            $provider->save();

            $this->audit->record($provider, 'updated', null, $old, $provider->only($changes));
        });
    }

    public function setStatus(InfrastructureProvider $provider, ProviderStatus $status): void
    {
        DB::transaction(function () use ($provider, $status) {
            if ($provider->status === $status) {
                return;
            }

            $old = $provider->status;
            $provider->forceFill(['status' => $status])->save();

            $this->audit->record($provider, 'status_changed', null, ['status' => $old], ['status' => $status]);
        });
    }

    public function delete(InfrastructureProvider $provider): void
    {
        DB::transaction(function () use ($provider) {
            if (! $provider->canBeDeleted()) {
                throw ValidationException::withMessages(['record' => 'El proveedor tiene servidores, dominios o costos registrados: desactívalo en lugar de eliminarlo.']);
            }

            // El historial queda: el registro de auditoría conserva sus datos.
            $this->audit->record($provider, 'deleted', "Proveedor {$provider->code} eliminado: {$provider->name}", $provider->only(['name', 'type', 'website', 'account_reference']));
            $provider->delete();
        });
    }
}
