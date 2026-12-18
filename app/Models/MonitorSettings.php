<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Umbrales del monitoreo: una sola fila, con valores iniciales.
 *
 * @property int $id
 * @property bool $checks_enabled
 * @property int $failures_to_alert
 * @property int $expiry_notice_days
 * @property int|null $slow_ms
 */
class MonitorSettings extends Model
{
    protected $table = 'monitor_settings';

    protected $fillable = ['checks_enabled', 'failures_to_alert', 'expiry_notice_days', 'slow_ms'];

    protected $attributes = [
        'checks_enabled' => true,
        // Un solo fallo puede ser un corte momentáneo.
        'failures_to_alert' => 2,
        'expiry_notice_days' => 30,
        'slow_ms' => null,
    ];

    protected function casts(): array
    {
        return ['checks_enabled' => 'boolean', 'failures_to_alert' => 'integer', 'expiry_notice_days' => 'integer', 'slow_ms' => 'integer'];
    }

    /** Se lee una vez por petición o por tarea. */
    public static function current(): self
    {
        return once(fn () => self::query()->first() ?? new self);
    }
}
