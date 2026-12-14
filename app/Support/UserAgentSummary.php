<?php

namespace App\Support;

/**
 * Resumen legible de un User-Agent ("Chrome en Windows").
 *
 * Solo informativo (bitácora y sesiones): el User-Agent lo envía el
 * navegador y puede falsearse, así que nunca se usa para autorizar.
 */
class UserAgentSummary
{
    /** @var array<string, string> patrón => navegador (el orden importa) */
    private const BROWSERS = [
        '/Edg(e|A|iOS)?\//' => 'Edge',
        '/OPR\/|Opera/' => 'Opera',
        '/Firefox\/|FxiOS/' => 'Firefox',
        '/Chrome\/|CriOS/' => 'Chrome',
        '/Safari\//' => 'Safari',
    ];

    /** @var array<string, string> patrón => sistema (el orden importa) */
    private const PLATFORMS = [
        '/iPhone/' => 'iPhone',
        '/iPad/' => 'iPad',
        '/Android/' => 'Android',
        '/Windows/' => 'Windows',
        '/Macintosh|Mac OS X/' => 'macOS',
        '/Linux/' => 'Linux',
    ];

    /**
     * @return array{browser: string|null, platform: string|null, mobile: bool, label: string}
     */
    public static function from(?string $userAgent): array
    {
        $userAgent ??= '';

        $browser = self::match(self::BROWSERS, $userAgent);
        $platform = self::match(self::PLATFORMS, $userAgent);
        $mobile = (bool) preg_match('/Mobile|iPhone|Android.+Mobile/', $userAgent);

        $label = match (true) {
            $browser && $platform => "{$browser} en {$platform}",
            (bool) $browser => $browser,
            (bool) $platform => $platform,
            default => 'Dispositivo desconocido',
        };

        return compact('browser', 'platform', 'mobile', 'label');
    }

    /**
     * @param  array<string, string>  $patterns
     */
    private static function match(array $patterns, string $userAgent): ?string
    {
        foreach ($patterns as $pattern => $name) {
            if (preg_match($pattern, $userAgent)) {
                return $name;
            }
        }

        return null;
    }
}
