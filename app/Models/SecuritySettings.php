<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;

/**
 * Parámetros de seguridad que se pueden ajustar desde el panel. Los mínimos
 * y máximos impiden dejarlo desprotegido por error: la verificación en dos
 * pasos, Turnstile y el registro cerrado no se pueden apagar desde aquí.
 *
 * @property int $id
 * @property int $session_minutes
 * @property int $password_min
 * @property int $login_per_minute
 * @property int $login_per_account
 * @property int $failures_high
 * @property int $failures_critical
 * @property int $accounts_per_ip
 * @property int $events_months
 * @property int $api_per_minute
 * @property int $api_days
 */
class SecuritySettings extends Model
{
    protected $table = 'security_settings';

    /** Campo => [valor inicial, mínimo, máximo]. */
    public const FIELDS = [
        'session_minutes' => [120, 15, 480],
        'password_min' => [12, 12, 64],
        'login_per_minute' => [5, 3, 10],
        'login_per_account' => [30, 10, 100],
        'failures_high' => [5, 3, 20],
        'failures_critical' => [10, 5, 50],
        'accounts_per_ip' => [5, 3, 50],
        'events_months' => [12, 6, 60],
        'api_per_minute' => [60, 10, 600],
        'api_days' => [180, 30, 365],
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return array_map(fn () => 'integer', self::FIELDS);
    }

    /**
     * Se lee una vez por petición. Si la tabla aún no existe (antes de
     * migrar) rigen los valores iniciales: el panel no deja de funcionar.
     */
    public static function current(): self
    {
        return once(function () {
            try {
                return self::query()->first() ?? self::initial();
            } catch (QueryException) {
                return self::initial();
            }
        });
    }

    public static function initial(): self
    {
        return new self(array_map(fn (array $field) => $field[0], self::FIELDS));
    }
}
