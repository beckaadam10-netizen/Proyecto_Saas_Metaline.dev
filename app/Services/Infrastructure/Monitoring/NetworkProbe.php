<?php

namespace App\Services\Infrastructure\Monitoring;

/**
 * Consultas de red que no pasan por el cliente HTTP de Laravel: DNS y
 * lectura del certificado. Separadas para poder simularlas en las pruebas.
 */
class NetworkProbe
{
    private const TIMEOUT = 8;

    /**
     * Direcciones del dominio en el DNS.
     *
     * @return list<string>
     */
    public function addresses(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];
        $addresses = array_values(array_filter(array_map(fn (array $record) => $record['ip'] ?? $record['ipv6'] ?? null, $records)));

        // Primero IPv4: no todos los equipos tienen salida por IPv6.
        usort($addresses, fn (string $a, string $b) => str_contains($a, ':') <=> str_contains($b, ':'));

        // Sigue los alias (CNAME) que dns_get_record no resuelve.
        return $addresses ?: (@gethostbynamel($host.'.') ?: []);
    }

    /** Distingue un dominio sin DNS de que este equipo no tenga internet. */
    public function isOnline(): bool
    {
        return $this->addresses((string) config('infrastructure.monitoring.reference_host')) !== [];
    }

    /**
     * Certificado que entrega el servidor, si es para ese dominio. Se lee
     * aunque esté vencido: justamente eso es lo que hay que saber.
     *
     * @return array{expires: int, issuer: string|null}|null
     */
    public function certificate(string $host, string $address): ?array
    {
        $context = stream_context_create(['ssl' => [
            'capture_peer_cert' => true,
            'verify_peer' => false,
            'verify_peer_name' => true,
            'peer_name' => $host,
            'SNI_enabled' => true,
        ]]);
        $target = 'ssl://'.(str_contains($address, ':') ? "[{$address}]" : $address).':443';
        $stream = @stream_socket_client($target, $code, $message, self::TIMEOUT, STREAM_CLIENT_CONNECT, $context);

        if ($stream === false) {
            return null;
        }

        $certificate = stream_context_get_params($stream)['options']['ssl']['peer_certificate'] ?? null;
        fclose($stream);
        $data = $certificate ? openssl_x509_parse($certificate) : false;

        if ($data === false || ! isset($data['validTo_time_t'])) {
            return null;
        }

        $issuer = $data['issuer']['O'] ?? $data['issuer']['CN'] ?? null;

        return ['expires' => (int) $data['validTo_time_t'], 'issuer' => is_array($issuer) ? ($issuer[0] ?? null) : $issuer];
    }
}
