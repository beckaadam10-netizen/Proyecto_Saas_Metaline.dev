<?php

namespace App\Services\Infrastructure;

use App\Enums\DomainKind;
use App\Enums\DomainStatus;
use App\Models\DnsRecord;
use App\Models\Domain;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Registro de dominios, renovaciones y DNS. Nada se cambia en el
 * registrador ni en el DNS real: solo se anota lo que hizo el equipo.
 */
class DomainService
{
    private const SUMMARY = ['name', 'kind', 'parent_id', 'client_id', 'installation_id', 'server_id', 'registrar_id', 'expires_on'];

    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Domain
    {
        return DB::transaction(function () use ($data, $actor) {
            $domain = new Domain($data);
            $domain->forceFill(['status' => DomainStatus::Active, 'created_by' => $actor->id])->save();

            $this->audit->record($domain, 'created', "{$domain->kind->label()} {$domain->name}", new: array_filter($domain->only(self::SUMMARY), fn ($value) => $value !== null));

            return $domain;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Domain $domain, array $data): void
    {
        DB::transaction(function () use ($domain, $data) {
            $domain->fill($data);

            if (! $domain->isDirty()) {
                return;
            }

            $changes = array_keys($domain->getDirty());
            $old = Arr::only($domain->getOriginal(), $changes);
            $domain->save();

            $this->audit->record($domain, 'updated', null, $old, $domain->only($changes));
        });
    }

    public function changeStatus(Domain $domain, DomainStatus $status, ?string $note): void
    {
        DB::transaction(function () use ($domain, $status, $note) {
            if ($domain->status === $status) {
                throw ValidationException::withMessages(['status' => "El dominio ya está {$status->label()}."]);
            }

            $old = $domain->status;
            $domain->forceFill(['status' => $status])->save();

            $this->audit->record($domain, 'status_changed', $note, ['status' => $old], ['status' => $status]);
        });
    }

    /**
     * Registra una renovación hecha en el registrador.
     *
     * @param  array{renewed_on: string, expires_on: string, notes?: string|null}  $data
     */
    public function renew(Domain $domain, array $data, User $actor): void
    {
        DB::transaction(function () use ($domain, $data, $actor) {
            $domain = Domain::query()->lockForUpdate()->findOrFail($domain->id);

            if ($domain->kind === DomainKind::Subdomain) {
                throw ValidationException::withMessages(['record' => 'Un subdominio se renueva con su dominio.']);
            }

            if ($domain->status->isClosed()) {
                throw ValidationException::withMessages(['record' => "El dominio está {$domain->status->label()}: ya no se renueva."]);
            }

            $expires = Carbon::parse($data['expires_on']);

            if ($domain->expires_on !== null && $expires->lessThanOrEqualTo($domain->expires_on)) {
                throw ValidationException::withMessages(['expires_on' => 'El nuevo vencimiento debe ser posterior al actual ('.$domain->expires_on->format('d/m/Y').').']);
            }

            $renewal = $domain->renewals()->make([...Arr::only($data, ['renewed_on', 'notes']), 'previous_expires_on' => $domain->expires_on, 'expires_on' => $expires]);
            $renewal->forceFill(['created_by' => $actor->id])->save();

            $old = $domain->expires_on;
            $domain->forceFill(['expires_on' => $expires])->save();

            $this->audit->record($domain, 'renewed', $data['notes'] ?? null, ['expires_on' => $old], ['expires_on' => $expires]);
        });
    }

    public function delete(Domain $domain): void
    {
        DB::transaction(function () use ($domain) {
            if (! $domain->canBeDeleted()) {
                throw ValidationException::withMessages(['record' => 'El dominio tiene subdominios o renovaciones: cámbialo a Cancelado o Transferido.']);
            }

            $this->audit->record($domain, 'deleted', "{$domain->kind->label()} {$domain->name} eliminado", $domain->only(self::SUMMARY));
            $domain->delete();
        });
    }

    /**
     * Anota un registro DNS tal como está en el proveedor.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveDnsRecord(Domain $domain, ?DnsRecord $record, array $data): void
    {
        DB::transaction(function () use ($domain, $record, $data) {
            $record ??= $domain->dnsRecords()->make();
            $creating = ! $record->exists;
            $record->fill($data);

            if (! $record->isDirty()) {
                return;
            }

            $record->save();

            $this->audit->record($domain, 'dns', ($creating ? 'Registro anotado: ' : 'Registro modificado: ').$this->describe($record));
        });
    }

    public function deleteDnsRecord(Domain $domain, DnsRecord $record): void
    {
        DB::transaction(function () use ($domain, $record) {
            $this->audit->record($domain, 'dns', 'Registro quitado: '.$this->describe($record));
            $record->delete();
        });
    }

    private function describe(DnsRecord $record): string
    {
        return "{$record->type->value} {$record->host} → ".mb_strimwidth($record->value, 0, 120, '…');
    }
}
