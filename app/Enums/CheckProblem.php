<?php

namespace App\Enums;

/**
 * Por qué una revisión no salió bien.
 */
enum CheckProblem: string
{
    case Dns = 'dns';
    case PrivateAddress = 'direccion_privada';
    case Connection = 'conexion';
    case Certificate = 'certificado';
    case ServerError = 'error_servidor';

    public function label(): string
    {
        return match ($this) {
            self::Dns => 'El dominio no tiene dirección en el DNS',
            self::PrivateAddress => 'Apunta a una red privada: no se revisa',
            self::Connection => 'No respondió a tiempo o rechazó la conexión',
            self::Certificate => 'Responde, pero sin una conexión segura válida',
            self::ServerError => 'Respondió con un error del servidor',
        };
    }
}
