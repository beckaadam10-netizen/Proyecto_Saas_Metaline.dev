<?php

namespace App\Enums;

enum AlertType: string
{
    case DomainDown = 'dominio_caido';
    case DomainSlow = 'respuesta_lenta';
    case Certificate = 'certificado';
    case DomainExpiry = 'vencimiento_dominio';
    case BackupFailed = 'respaldo_fallido';
    case BackupMissing = 'respaldo_faltante';
    case BackupUnresolved = 'respaldo_sin_resultado';
    case ServerIncident = 'incidencia';

    public function label(): string
    {
        return match ($this) {
            self::DomainDown => 'Aplicación no disponible',
            self::DomainSlow => 'Respuesta lenta',
            self::Certificate => 'Certificado SSL',
            self::DomainExpiry => 'Vencimiento de dominio',
            self::BackupFailed => 'Respaldo fallido',
            self::BackupMissing => 'Falta un respaldo',
            self::BackupUnresolved => 'Respaldo sin resultado',
            self::ServerIncident => 'Incidencia de servidor',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $case) => ['value' => $case->value, 'label' => $case->label()], self::cases());
    }
}
