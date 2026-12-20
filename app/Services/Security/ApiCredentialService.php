<?php

namespace App\Services\Security;

use App\Enums\InstallationStatus;
use App\Enums\SecurityEventType;
use App\Models\ApiCredential;
use App\Models\Installation;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SecurityLogger;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Alta, rotación y revocación de credenciales. El secreto solo se devuelve
 * al crearlas; nunca pasa por las bitácoras.
 */
class ApiCredentialService
{
    public function __construct(private AuditLogger $audit, private SecurityLogger $security) {}

    /**
     * @param  array{installation_id: int, name: string, abilities: list<string>, allowed_ips: list<string>|null, expires_at: CarbonInterface}  $data
     * @return array{ApiCredential, string}
     */
    public function create(array $data, User $actor): array
    {
        return DB::transaction(function () use ($data, $actor) {
            $installation = Installation::query()->lockForUpdate()->findOrFail($data['installation_id']);

            if ($installation->status === InstallationStatus::Retired) {
                throw ValidationException::withMessages(['installation_id' => 'La instalación está retirada.']);
            }

            [$credential, $secret] = $this->issue($data, $actor);
            $this->audit->record($credential, 'created', "Credencial {$credential->name} para {$installation->code}", new: $credential->only(['key_id', 'installation_id', 'expires_at']));
            $this->log(SecurityEventType::ApiCredentialCreated, $credential, $actor);

            return [$credential, $secret];
        });
    }

    /**
     * Crea el reemplazo y deja la anterior unas horas, para cambiarla en la
     * instalación sin cortar la comunicación.
     *
     * @return array{ApiCredential, string}
     */
    public function rotate(ApiCredential $credential, int $graceHours, CarbonInterface $expiresAt, User $actor): array
    {
        return DB::transaction(function () use ($credential, $graceHours, $expiresAt, $actor) {
            $credential = $this->lock($credential);

            if ($credential->replaced_by_id !== null) {
                throw ValidationException::withMessages(['record' => 'Esta credencial ya tiene su reemplazo.']);
            }

            [$next, $secret] = $this->issue([...$credential->only(['installation_id', 'name', 'abilities', 'allowed_ips']), 'expires_at' => $expiresAt], $actor);
            $ends = now()->addHours($graceHours);

            $credential->forceFill([
                'replaced_by_id' => $next->id,
                'expires_at' => $credential->expires_at->lessThan($ends) ? $credential->expires_at : $ends,
            ])->save();

            $this->audit->record($credential, 'rotated', $graceHours === 0 ? 'La anterior dejó de servir al instante' : "La anterior sirve {$graceHours} horas más", new: ['key_id' => $next->key_id]);
            $this->audit->record($next, 'created', "Reemplaza a {$credential->key_id}", new: $next->only(['key_id', 'installation_id', 'expires_at']));
            $this->log(SecurityEventType::ApiCredentialRotated, $next, $actor);

            return [$next, $secret];
        });
    }

    public function revoke(ApiCredential $credential, string $reason, User $actor): void
    {
        DB::transaction(function () use ($credential, $reason, $actor) {
            $credential = $this->lock($credential);
            $credential->forceFill(['revoked_at' => now(), 'revoked_by' => $actor->id, 'revoke_reason' => $reason])->save();

            $this->audit->record($credential, 'revoked', $reason);
            $this->log(SecurityEventType::ApiCredentialRevoked, $credential, $actor);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{ApiCredential, string}
     */
    private function issue(array $data, User $actor): array
    {
        $secret = Str::random(64);
        $credential = new ApiCredential($data);
        $credential->forceFill(['key_id' => 'mtl_'.Str::lower(Str::random(24)), 'secret' => $secret, 'created_by' => $actor->id])->save();

        return [$credential, $secret];
    }

    private function lock(ApiCredential $credential): ApiCredential
    {
        $credential = ApiCredential::query()->lockForUpdate()->findOrFail($credential->id);

        if (! $credential->isUsable()) {
            throw ValidationException::withMessages(['record' => 'La credencial ya no está vigente.']);
        }

        return $credential;
    }

    private function log(SecurityEventType $type, ApiCredential $credential, User $actor): void
    {
        $this->security->record($type, $actor, metadata: ['credencial' => $credential->key_id, 'instalacion' => $credential->installation->code, 'responsable' => $actor->email]);
    }
}
