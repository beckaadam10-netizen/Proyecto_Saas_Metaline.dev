<?php

namespace App\Services\Infrastructure\Monitoring;

use App\Enums\CheckProblem;
use App\Models\Domain;
use App\Models\DomainCheck;
use App\Services\AuditLogger;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Visita un dominio como lo haría cualquier persona y anota el resultado.
 * Es de solo lectura: no entra al servidor ni envía datos.
 */
class DomainChecker
{
    private const TIMEOUT = 10;

    public function __construct(private NetworkProbe $network, private AuditLogger $audit) {}

    /** null si este equipo no tiene internet: eso no dice nada del dominio. */
    public function check(Domain $domain): ?DomainCheck
    {
        $addresses = $this->network->addresses($domain->name);

        if ($addresses === []) {
            return $this->network->isOnline() ? $this->save($domain, ['reachable' => false, 'problem' => CheckProblem::Dns]) : null;
        }

        // Nunca se visita la red interna, aunque el dominio apunte a ella.
        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) === false) {
                return $this->save($domain, ['reachable' => null, 'problem' => CheckProblem::PrivateAddress]);
            }
        }

        $address = $addresses[0];
        $certificate = $this->network->certificate($domain->name, $address);
        $visit = $this->visit($domain->name, $address, 'https') ?? $this->visit($domain->name, $address, 'http');

        if ($visit === null) {
            return $this->network->isOnline()
                ? $this->save($domain, ['reachable' => false, 'problem' => CheckProblem::Connection], $certificate)
                : null;
        }

        $failed = $visit['http_status'] >= 500;

        return $this->save($domain, [
            ...$visit,
            'reachable' => ! $failed,
            'problem' => match (true) {
                $failed => CheckProblem::ServerError,
                ! $visit['secure'] => CheckProblem::Certificate,
                default => null,
            },
        ], $certificate);
    }

    /**
     * @return array{secure: bool, http_status: int, response_ms: int}|null
     */
    private function visit(string $host, string $address, string $scheme): ?array
    {
        $port = $scheme === 'https' ? 443 : 80;
        $started = hrtime(true);

        try {
            $client = Http::timeout(self::TIMEOUT)
                ->connectTimeout(self::TIMEOUT)
                ->withoutRedirecting()
                ->withUserAgent('Mozilla/5.0 (compatible; MetalineMonitor/1.0)')
                // Se conecta a la dirección ya comprobada, sin volver a consultar el DNS.
                ->withOptions([
                    'stream' => false,
                    'proxy' => '',
                    'curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:".(str_contains($address, ':') ? "[{$address}]" : $address)]],
                ]);
            $response = $client->head("{$scheme}://{$host}/");

            // Algunos servidores no admiten HEAD: se confirma pidiendo la página.
            if ($response->serverError()) {
                $response = $client->withHeaders(['Range' => 'bytes=0-0'])->get("{$scheme}://{$host}/");
            }
        } catch (ConnectionException|RequestException) {
            return null;
        }

        return ['secure' => $scheme === 'https', 'http_status' => $response->status(), 'response_ms' => (int) ((hrtime(true) - $started) / 1_000_000)];
    }

    /**
     * @param  array<string, mixed>  $result
     * @param  array{expires: int, issuer: string|null}|null  $certificate
     */
    private function save(Domain $domain, array $result, ?array $certificate = null): DomainCheck
    {
        return DB::transaction(function () use ($domain, $result, $certificate) {
            $expires = $certificate ? Carbon::createFromTimestamp($certificate['expires'], config('app.timezone'))->startOfDay() : null;

            if ($expires !== null && $domain->ssl_expires_on?->toDateString() !== $expires->toDateString()) {
                $old = ['ssl_expires_on' => $domain->ssl_expires_on];
                $domain->forceFill(['ssl_expires_on' => $expires, 'ssl_issuer' => $certificate['issuer'] ? Str::limit($certificate['issuer'], 80, '') : $domain->ssl_issuer])->save();
                $this->audit->record($domain, 'certificate', 'Leído del certificado en la revisión automática', $old, ['ssl_expires_on' => $expires]);
            }

            /** @var DomainCheck */
            return $domain->checks()->create([...$result, 'checked_at' => now(), 'certificate_expires_on' => $expires]);
        });
    }
}
