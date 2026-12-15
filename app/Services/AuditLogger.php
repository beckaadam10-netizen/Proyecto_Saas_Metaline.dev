<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Registra el historial de modificaciones de negocio (audit_logs).
 *
 * Se usa para operaciones administrativas (alta, edición, cambios de
 * estado, eliminaciones...). Los accesos y la autenticación se registran
 * aparte, en la bitácora de seguridad (SecurityLogger).
 */
class AuditLogger
{
    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public function record(
        Model $auditable,
        string $event,
        ?string $description = null,
        array $old = [],
        array $new = [],
    ): AuditLog {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        return AuditLog::create([
            'user_id' => Auth::id(),
            'auditable_type' => $auditable->getMorphClass(),
            'auditable_id' => $auditable->getKey(),
            'event' => $event,
            'description' => $description ? Str::limit($description, 250, '…') : null,
            'old_values' => $old === [] ? null : $this->normalize($old),
            'new_values' => $new === [] ? null : $this->normalize($new),
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 500, '') : null,
        ]);
    }

    /**
     * Valores serializables (enums → su valor, fechas → texto).
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function normalize(array $values): array
    {
        return array_map(function ($value) {
            return match (true) {
                $value instanceof \BackedEnum => $value->value,
                $value instanceof \DateTimeInterface => $value->format('Y-m-d'),
                default => $value,
            };
        }, $values);
    }
}
