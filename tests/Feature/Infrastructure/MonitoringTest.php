<?php

namespace Tests\Feature\Infrastructure;

use App\Enums\CheckProblem;
use App\Enums\Role;
use App\Jobs\CheckDomain;
use App\Models\Domain;
use App\Models\DomainCheck;
use App\Models\MonitorAlert;
use App\Models\MonitorSettings;
use App\Models\Server;
use App\Models\User;
use App\Services\Infrastructure\Monitoring\AlertService;
use App\Services\Infrastructure\Monitoring\DomainChecker;
use App\Services\Infrastructure\Monitoring\NetworkProbe;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Once;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery\MockInterface;
use Tests\TestCase;

/**
 * Revisiones, alertas y umbrales (Paso 10, entrega 7). Nunca sale a internet.
 */
class MonitoringTest extends TestCase
{
    use RefreshDatabase;

    private Domain $domain;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 10:00:00');
        Http::preventStrayRequests();
        config(['inertia.ssr.enabled' => false]);
        $this->actingAs(User::factory()->role(Role::Support)->create());
        $this->post(route('infrastructure.domains.store'), ['kind' => 'dominio', 'name' => 'metaline.dev', 'expires_on' => '2027-04-01'])->assertSessionHasNoErrors();
        $this->domain = Domain::query()->firstOrFail();
    }

    private function network(array $addresses = ['93.184.216.34'], ?string $expires = null, bool $online = true): void
    {
        $this->mock(NetworkProbe::class, function (MockInterface $mock) use ($addresses, $expires, $online) {
            $mock->shouldReceive('addresses')->andReturn($addresses);
            $mock->shouldReceive('isOnline')->andReturn($online);
            $mock->shouldReceive('certificate')->andReturn($expires ? ['expires' => strtotime($expires), 'issuer' => "Let's Encrypt"] : null);
        });
    }

    private function check(): ?DomainCheck
    {
        return app(DomainChecker::class)->check($this->domain->refresh());
    }

    private function failChecks(int $times): void
    {
        foreach (range(1, $times) as $_) {
            $this->domain->checks()->create(['checked_at' => now(), 'reachable' => false, 'problem' => CheckProblem::Connection]);
        }
        app(AlertService::class)->sync();
    }

    public function test_only_the_technical_team_sees_the_monitoring()
    {
        $this->failChecks(2);
        $alert = MonitorAlert::query()->firstOrFail();

        $this->actingAs(User::factory()->role(Role::Billing)->create());
        $this->get(route('infrastructure.monitoring.index'))->assertForbidden();
        $this->get(route('infrastructure.monitoring.alerts'))->assertForbidden();
        $this->post(route('infrastructure.monitoring.run'))->assertForbidden();
        $this->post(route('infrastructure.monitoring.settings'), [])->assertForbidden();
        $this->post(route('infrastructure.monitoring.acknowledge', $alert), [])->assertForbidden();
        $this->post(route('infrastructure.monitoring.domains.check', $this->domain))->assertForbidden();
        $this->post(route('infrastructure.monitoring.domains.toggle', $this->domain))->assertForbidden();
    }

    public function test_a_visit_records_the_real_answer_and_certificate()
    {
        $this->network(expires: '2026-05-01 12:00:00');
        Http::fake(['https://metaline.dev/' => Http::response('', 302)]);

        $check = $this->check();
        $this->assertSame([true, true, 302, null], [$check->reachable, $check->secure, $check->http_status, $check->problem]);
        $this->assertSame(['2026-05-01', "Let's Encrypt"], [$this->domain->refresh()->ssl_expires_on->toDateString(), $this->domain->ssl_issuer]);

        // Sin cambios en el certificado no se repite el historial.
        $this->check();
        $this->assertSame(1, $this->domain->auditLogs()->where('event', 'certificate')->count());
    }

    public function test_failures_are_told_apart()
    {
        $this->network();
        Http::fake(['https://metaline.dev/' => Http::response('', 503)]);
        $this->assertSame([false, CheckProblem::ServerError], [$this->check()->reachable, $this->check()->problem]);

        Http::swap(new Factory);
        Http::fake(['https://*' => fn () => throw new ConnectionException('ssl'), 'http://*' => Http::response('ok')]);
        $insecure = $this->check();
        $this->assertSame([true, false, CheckProblem::Certificate], [$insecure->reachable, $insecure->secure, $insecure->problem]);

        Http::swap(new Factory);
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $this->assertSame(CheckProblem::Connection, $this->check()->problem);

        $this->network([]);
        $this->assertSame(CheckProblem::Dns, $this->check()->problem);

        // Sin internet propio no se culpa al dominio.
        $this->network([], online: false);
        $this->assertNull($this->check());
    }

    public function test_internal_addresses_are_never_visited()
    {
        Http::fake();

        foreach (['127.0.0.1', '10.0.0.5', '192.168.1.1', '169.254.169.254', '100.64.0.1', '::1', 'fd00::1'] as $address) {
            $this->network(['93.184.216.34', $address]);
            $check = $this->check();
            $this->assertSame([null, CheckProblem::PrivateAddress], [$check->reachable, $check->problem], $address);
        }

        Http::assertNothingSent();
    }

    public function test_an_alert_needs_repeated_failures_and_closes_itself()
    {
        $this->failChecks(1);
        $this->assertSame(0, MonitorAlert::query()->count());

        $this->failChecks(1);
        $this->failChecks(1);
        $alert = MonitorAlert::query()->sole();
        $this->assertSame('critica', $alert->severity->value);

        $this->post(route('infrastructure.monitoring.acknowledge', $alert), ['note' => 'Reviso el servidor'])->assertSessionHasNoErrors();
        $this->get(route('infrastructure.monitoring.index'))->assertInertia(fn (Assert $page) => $page
            ->component('infrastructure/monitoring/index')->where('openAlerts', 1)->where('alerts.0.acknowledgement', 'Reviso el servidor')->where('domains.data.0.check.reachable', false));

        $this->domain->checks()->create(['checked_at' => now(), 'reachable' => true, 'http_status' => 200, 'response_ms' => 120]);
        app(AlertService::class)->sync();
        $this->assertNotNull($alert->refresh()->resolved_at);
        $this->post(route('infrastructure.monitoring.acknowledge', $alert), ['note' => 'x'])->assertSessionHasErrors('record');
        $this->get(route('infrastructure.monitoring.alerts', ['estado' => 'resueltas']))->assertInertia(fn (Assert $page) => $page->has('alerts.data', 1));

        // Si vuelve a caer es otra alerta.
        $this->failChecks(2);
        $this->assertSame(2, MonitorAlert::query()->count());
    }

    public function test_expiries_incidents_and_backups_also_alert()
    {
        $this->domain->forceFill(['ssl_expires_on' => '2026-03-20', 'expires_on' => '2026-03-01'])->save();
        $server = new Server;
        $server->forceFill(['name' => 'vps-1', 'type' => 'vps', 'mode' => 'compartido', 'status' => 'activo'])->save();
        $this->post(route('infrastructure.servers.incidents.store', $server), ['title' => 'No responde', 'severity' => 'alta', 'occurred_at' => '2026-03-10 09:00'])->assertSessionHasNoErrors();
        $common = ['name' => 'Diario', 'type' => 'completo', 'target_kind' => 'servidor', 'target_id' => $server->id, 'storage' => 's3'];
        $this->post(route('infrastructure.schedules.store'), [...$common, 'frequency' => 'diaria', 'next_run_on' => '2026-03-08'])->assertSessionHasNoErrors();
        $this->post(route('infrastructure.backups.store'), [...$common, 'scheduled_for' => '2026-03-10 08:00'])->assertSessionHasNoErrors();

        app(AlertService::class)->sync();
        $this->assertEqualsCanonicalizing(
            ['certificado:media', 'vencimiento_dominio:critica', 'incidencia:alta', 'respaldo_faltante:media', 'respaldo_sin_resultado:baja'],
            MonitorAlert::query()->open()->get()->map(fn (MonitorAlert $alert) => "{$alert->type->value}:{$alert->severity->value}")->all(),
        );
        $this->get(route('infrastructure.monitoring.alerts'))->assertInertia(fn (Assert $page) => $page
            ->has('alerts.data', 5)->where('alerts.data.0.severity', 'critica')->where('alerts.data.1.href', route('infrastructure.servers.show', $server, false)));

        // Cerrado el dominio, sus avisos desaparecen.
        $this->post(route('infrastructure.domains.status', $this->domain), ['status' => 'cancelado']);
        app(AlertService::class)->sync();
        $this->assertSame(3, MonitorAlert::query()->open()->count());
    }

    public function test_thresholds_change_what_alerts()
    {
        $save = fn (array $data) => $this->post(route('infrastructure.monitoring.settings'), ['checks_enabled' => '1', 'failures_to_alert' => 1, 'expiry_notice_days' => 5, 'slow_ms' => 500, ...$data]);
        $save(['failures_to_alert' => 0, 'expiry_notice_days' => 999, 'slow_ms' => 1])->assertSessionHasErrors(['failures_to_alert', 'expiry_notice_days', 'slow_ms']);
        $save([])->assertSessionHasNoErrors();
        Once::flush();

        $this->domain->forceFill(['ssl_expires_on' => '2026-03-20'])->save();
        $this->domain->checks()->create(['checked_at' => now(), 'reachable' => true, 'http_status' => 200, 'response_ms' => 900]);
        app(AlertService::class)->sync();
        $this->assertSame(['respuesta_lenta'], MonitorAlert::query()->open()->pluck('type')->map->value->all());

        $save(['checks_enabled' => '0'])->assertSessionHasNoErrors();
        Once::flush();
        $this->assertSame(1, MonitorSettings::query()->count());
        Queue::fake();
        $this->artisan('metaline:monitorear')->assertSuccessful();
        Queue::assertNothingPushed();
        $this->assertSame(0, MonitorAlert::query()->open()->count());
    }

    public function test_only_active_watched_domains_are_queued()
    {
        Queue::fake();
        $this->artisan('metaline:monitorear')->assertSuccessful();
        Queue::assertPushed(CheckDomain::class, 1);

        $this->post(route('infrastructure.monitoring.domains.toggle', $this->domain))->assertSessionHasNoErrors();
        $this->assertFalse($this->domain->refresh()->is_monitored);
        $this->post(route('infrastructure.monitoring.domains.check', $this->domain));
        $this->post(route('infrastructure.monitoring.run'));
        Queue::assertPushed(CheckDomain::class, 1);

        $this->get(route('infrastructure.domains.show', $this->domain))->assertInertia(fn (Assert $page) => $page->where('monitoring.enabled', false)->where('monitoring.active', false));
    }
}
