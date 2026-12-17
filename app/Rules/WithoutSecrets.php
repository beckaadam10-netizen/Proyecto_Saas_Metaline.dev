<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Rechaza textos que parecen llevar una contraseña o una clave. Es una ayuda
 * contra descuidos: no puede reconocer todos los casos.
 */
class WithoutSecrets implements ValidationRule
{
    private const PATTERNS = [
        // "contraseña: abc123", "password = x", "api_key=...", "token: ..."
        '/\b(contrase(ñ|n)a|password|passwd|pwd|clave|pin|secret|secreto|token|api[ _-]?key|access[ _-]?key)\b\s*(es\b)?\s*[:=]\s*\S+/iu',
        '/-----BEGIN [A-Z ]*PRIVATE KEY-----/',
        // Usuario y contraseña dentro de una dirección.
        '#\b[a-z][a-z0-9+.-]*://[^\s/:@]+:[^\s/@]+@#i',
        '/\bAKIA[0-9A-Z]{16}\b/',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        foreach (self::PATTERNS as $pattern) {
            if (is_string($value) && preg_match($pattern, $value) === 1) {
                $fail('Parece que incluye una contraseña o una clave. Guárdala en un gestor de contraseñas, no aquí.');

                return;
            }
        }
    }
}
