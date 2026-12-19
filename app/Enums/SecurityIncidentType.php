<?php

namespace App\Enums;

enum SecurityIncidentType: string
{
    case UnauthorizedAccess = 'acceso_no_autorizado';
    case AccessAttempts = 'intentos_acceso';
    case ExposedCredential = 'credencial_expuesta';
    case DataLeak = 'fuga_datos';
    case Malware = 'malware';
    case Availability = 'disponibilidad';
    case Misconfiguration = 'configuracion';
    case Other = 'otro';

    public function label(): string
    {
        return match ($this) {
            self::UnauthorizedAccess => 'Acceso no autorizado',
            self::AccessAttempts => 'Intentos de acceso',
            self::ExposedCredential => 'Contraseña o clave expuesta',
            self::DataLeak => 'Fuga de información',
            self::Malware => 'Software malicioso',
            self::Availability => 'Ataque que deja sin servicio',
            self::Misconfiguration => 'Configuración insegura',
            self::Other => 'Otro',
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
