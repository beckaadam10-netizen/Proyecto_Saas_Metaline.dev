<?php

namespace App\Support;

use App\Models\AuditLog;
use Closure;

/**
 * Convierte un registro del historial en los datos que recibe React.
 * Cada módulo aporta sus etiquetas y cómo mostrar sus valores.
 */
final class AuditLogPresenter
{
    /**
     * @param  array<string, string>  $labels
     * @param  Closure(string, mixed): mixed  $display
     * @return array<string, mixed>
     */
    public static function entry(AuditLog $log, array $labels, Closure $display): array
    {
        $old = $log->old_values ?? [];
        $new = $log->new_values ?? [];
        $fields = array_unique([...array_keys($old), ...array_keys($new)]);

        return [
            'id' => $log->id,
            'event' => $log->event,
            'description' => $log->description,
            'user' => $log->user?->name ?? 'Sistema',
            'changes' => array_values(array_map(fn (string $field) => [
                'field' => $labels[$field] ?? $field,
                'old' => self::value($old[$field] ?? null, $field, $display),
                'new' => self::value($new[$field] ?? null, $field, $display),
            ], $fields)),
            'createdAt' => $log->created_at->toIso8601String(),
            'createdAgo' => $log->created_at->diffForHumans(),
        ];
    }

    /**
     * @param  Closure(string, mixed): mixed  $display
     */
    private static function value(mixed $value, string $field, Closure $display): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $shown = $display($field, $value);

        return is_scalar($shown) ? (string) $shown : json_encode($shown);
    }
}
