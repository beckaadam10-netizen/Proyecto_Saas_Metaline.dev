<?php

namespace Tests\Feature\Projects;

use App\Enums\DeploymentStatus;
use App\Enums\MaintenanceStatus;
use App\Enums\Role;
use App\Enums\ServiceType;
use App\Enums\TicketStatus;
use App\Models\Client;
use App\Models\CustomProject;
use App\Models\FinancialObligation;
use App\Models\MaintenanceContract;
use App\Models\ProjectDeployment;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Projects\MaintenanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Instalaciones, mantenimiento y soporte (Paso 8, entrega 5).
 */
class OperationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $billing;

    private User $support;

    private CustomProject $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 10:00:00');
        $this->admin = User::factory()->role(Role::Admin)->create();
        $this->billing = User::factory()->role(Role::Billing)->create();
        $this->support = User::factory()->role(Role::Support)->create();
        $this->actingAs($this->admin)->post(route('projects.store'), [
            'client_id' => Client::factory()->create()->id, 'name' => 'Ventas', 'system_type' => 'sistema_web', 'priority' => 'media',
            'requested_on' => '2026-03-01', 'currency' => 'BOB', 'budget' => '1000',
        ])->assertSessionHasNoErrors();
        $this->project = CustomProject::sole();
    }

    private function deployment(array $overrides = [])
    {
        return $this->actingAs($this->support)->post(route('projects.deployments.store', $this->project), [
            'environment' => 'produccion', 'domain' => 'ventas.cliente.com', 'version' => '1.0', 'deployed_on' => '2026-03-09', 'status' => 'activo', ...$overrides,
        ]);
    }

    private function contract(array $overrides = [])
    {
        return $this->actingAs($this->billing)->post(route('projects.maintenance.store'), [
            'project_id' => $this->project->id, 'name' => 'Soporte anual', 'currency' => 'BOB', 'starts_on' => '2026-03-10', 'ends_on' => '2027-03-09',
            'billing_period' => 'mensual', 'price' => '300', ...$overrides,
        ]);
    }

    private function ticket(array $overrides = [])
    {
        return $this->actingAs($this->support)->post(route('projects.tickets.store'), [
            'project_id' => $this->project->id, 'title' => 'No imprime', 'category' => 'error', 'priority' => 'alta', 'reported_on' => '2026-03-10', ...$overrides,
        ]);
    }

    private function charges(): array
    {
        return FinancialObligation::query()->orderBy('due_on')->get()->map(fn (FinancialObligation $item) => $item->due_on->toDateString())->all();
    }

    private function generateDue(): void
    {
        $this->artisan('metaline:cobrar-mantenimientos')->assertSuccessful();
    }

    // ── Permisos ─────────────────────────────────────────────────────

    public function test_support_handles_tickets_and_billing_handles_contracts()
    {
        $this->contract()->assertSessionHasNoErrors();
        $this->ticket()->assertSessionHasNoErrors();
        $this->deployment()->assertSessionHasNoErrors();
        [$contract, $ticket, $deployment] = [MaintenanceContract::sole(), SupportTicket::sole(), ProjectDeployment::sole()];

        // Soporte sabe que hay contrato, pero no cuánto cuesta ni sus cobros.
        $this->actingAs($this->support);
        $this->get(route('projects.maintenance.index'))->assertInertia(fn (Assert $page) => $page->where('contracts.data.0.price', null)->where('form', null));
        $this->get(route('projects.maintenance.show', $contract))->assertInertia(fn (Assert $page) => $page
            ->where('contract.price', null)->where('contract.terms.0.price', null)->where('contract.installments', null)->has('history.0.changes', 1)->where('can.cancel', false));
        $this->post(route('projects.maintenance.store'), [])->assertForbidden();
        $this->put(route('projects.maintenance.update', $contract), [])->assertForbidden();
        foreach (['renew', 'cancel', 'charge'] as $action) {
            $this->post(route("projects.maintenance.{$action}", $contract), [])->assertForbidden();
        }

        $this->actingAs($this->billing);
        $this->get(route('projects.tickets.show', $ticket))->assertInertia(fn (Assert $page) => $page->where('form', null));
        $this->post(route('projects.tickets.store'), [])->assertForbidden();
        $this->put(route('projects.tickets.update', $ticket), [])->assertForbidden();
        $this->post(route('projects.tickets.status', $ticket), [])->assertForbidden();
        $this->post(route('projects.deployments.store', $this->project), [])->assertForbidden();
        $this->put(route('projects.deployments.update', [$this->project, $deployment]), [])->assertForbidden();

        auth()->logout();
        foreach (['tickets', 'maintenance'] as $name) {
            $this->get(route("projects.{$name}.index"))->assertRedirect(route('login'));
        }
    }

    // ── Instalaciones ────────────────────────────────────────────────

    public function test_a_new_version_replaces_the_previous_one_in_the_same_place()
    {
        $this->deployment()->assertSessionHasNoErrors();
        $this->deployment(['environment' => 'pruebas'])->assertSessionHasNoErrors();
        $this->deployment(['version' => '1.1'])->assertSessionHasNoErrors();
        $this->deployment(['version' => '1.2', 'status' => 'fallido'])->assertSessionHasNoErrors();

        $this->assertSame([DeploymentStatus::Replaced, DeploymentStatus::Active, DeploymentStatus::Active, DeploymentStatus::Failed], ProjectDeployment::query()->orderBy('id')->get()->pluck('status')->all());
        $old = ProjectDeployment::query()->first();
        $this->put(route('projects.deployments.update', [$this->project, $old]), ['environment' => 'produccion', 'deployed_on' => '2026-03-08', 'status' => 'reemplazado'])->assertSessionHasNoErrors();
        $this->deployment(['status' => 'reemplazado'])->assertSessionHasErrors('status');
        $this->deployment(['domain' => 'https://ventas.cliente.com/login'])->assertSessionHasErrors('domain');
        $this->deployment(['deployed_on' => '2026-03-11'])->assertSessionHasErrors('deployed_on');
    }

    #[DataProvider('secrets')]
    public function test_texts_that_look_like_secrets_are_rejected(string $text, bool $rejected)
    {
        $response = $this->deployment(['notes' => $text]);
        $rejected ? $response->assertSessionHasErrors('notes') : $response->assertSessionHasNoErrors();
    }

    public static function secrets(): array
    {
        return [
            ['Contraseña: Abc123', true],
            ["usuario root\npassword = secreto", true],
            ['API_KEY=abcdef', true],
            ['mysql://root:clave@localhost/ventas', true],
            ["-----BEGIN RSA PRIVATE KEY-----\nabc", true],
            ['La contraseña la tiene el cliente en su gestor', false],
            ['Se cambió el token de acceso por uno nuevo', false],
            ['Ver https://ventas.cliente.com:8080/ayuda', false],
        ];
    }

    // ── Mantenimiento ────────────────────────────────────────────────

    public function test_installments_are_charged_before_they_start()
    {
        $this->contract()->assertSessionHasNoErrors();
        $contract = MaintenanceContract::sole();
        $this->assertSame(['MNT-000001', MaintenanceStatus::Active], [$contract->code, $contract->status()]);
        $this->assertCount(12, app(MaintenanceService::class)->installments($contract));

        $charge = FinancialObligation::sole();
        $this->assertSame(['300.00', ServiceType::Maintenance, '2026-03-10'], [$charge->amount, $charge->service_type, $charge->due_on->toDateString()]);
        $this->get(route('billing.obligations.show', $charge))->assertInertia(fn (Assert $page) => $page->where('obligation.origin.code', 'MNT-000001'));

        $this->travelTo('2026-03-30');
        $this->generateDue();
        $this->assertCount(1, $this->charges());
        $this->travelTo('2026-03-31');
        $this->generateDue();
        $this->generateDue();
        $this->assertSame(['2026-03-10', '2026-04-10'], $this->charges());

        // Una cuota cancelada no vuelve sola, pero se puede generar a mano.
        $this->actingAs($this->admin)->post(route('billing.obligations.cancel', FinancialObligation::query()->latest('id')->first()), ['reason' => 'Cortesía'])->assertSessionHasNoErrors();
        $this->generateDue();
        $this->assertCount(2, $this->charges());
        $generate = fn (string $date) => $this->post(route('projects.maintenance.charge', $contract), ['starts_on' => $date]);
        $generate('2026-04-10')->assertSessionHasNoErrors();
        $generate('2026-04-10')->assertSessionHasErrors('record');
        $generate('2026-04-11')->assertSessionHasErrors('record');
        $this->assertCount(3, $this->charges());
    }

    public function test_past_installments_are_not_charged_on_their_own()
    {
        $this->contract(['starts_on' => '2025-12-15', 'ends_on' => '2026-12-14'])->assertSessionHasNoErrors();
        $this->generateDue();
        // La del 15 de marzo entra por fecha; las anteriores, solo a mano.
        $this->assertSame(['2026-03-15'], $this->charges());
        $this->post(route('projects.maintenance.charge', MaintenanceContract::sole()), ['starts_on' => '2026-02-15'])->assertSessionHasNoErrors();
        $this->assertSame(['2026-03-10', '2026-03-15'], $this->charges());
    }

    public function test_single_payment_and_free_contracts()
    {
        $this->contract(['billing_period' => 'unico', 'price' => '1200'])->assertSessionHasNoErrors();
        $this->contract(['name' => 'Garantía', 'price' => '0'])->assertSessionHasNoErrors();
        $this->generateDue();
        $this->assertSame(['1200.00'], FinancialObligation::query()->pluck('amount')->all());

        $this->contract(['ends_on' => '2026-03-10', 'price' => '-1', 'billing_period' => 'diario'])->assertSessionHasErrors(['ends_on', 'price', 'billing_period']);
    }

    public function test_renewing_keeps_the_previous_terms()
    {
        $this->contract(['starts_on' => '2026-03-10', 'ends_on' => '2026-06-09']);
        $contract = MaintenanceContract::sole();
        $renew = fn (array $data = []) => $this->actingAs($this->billing)->post(route('projects.maintenance.renew', $contract), [
            'starts_on' => '2026-06-10', 'ends_on' => '2027-06-09', 'billing_period' => 'anual', 'price' => '3000', ...$data,
        ]);

        $renew()->assertSessionHasErrors('record'); // Faltan más de 60 días.
        $this->travelTo('2026-05-20');
        $this->get(route('projects.maintenance.index', ['vencen' => 'pronto']))->assertInertia(fn (Assert $page) => $page->has('contracts.data', 1)->where('endingSoon', 1));
        $renew(['starts_on' => '2026-06-01'])->assertSessionHasErrors('starts_on');
        $renew(['starts_on' => '2026-06-11'])->assertSessionHasErrors('starts_on');
        $renew()->assertSessionHasNoErrors();
        $renew()->assertSessionHasErrors('record');

        $contract->refresh();
        $this->assertSame([MaintenanceStatus::Active, '2027-06-09', ['300.00', '3000.00']], [$contract->status(), $contract->ends_on->toDateString(), $contract->terms->pluck('price')->all()]);
        $this->get(route('projects.maintenance.index', ['estado' => 'vigente']))->assertInertia(fn (Assert $page) => $page->has('contracts.data', 1)->where('statusCounts.vigente', 1)->where('statusCounts.por_iniciar', 0));

        $this->expectException(LogicException::class);
        $contract->terms()->first()->update(['price' => '1']);
    }

    public function test_an_expired_contract_resumes_after_a_pause()
    {
        $this->contract(['ends_on' => '2026-04-09']);
        $contract = MaintenanceContract::sole();
        $this->travelTo('2026-07-01');
        $this->assertSame(MaintenanceStatus::Expired, $contract->status());
        $this->post(route('projects.maintenance.renew', $contract), ['starts_on' => '2026-07-01', 'ends_on' => '2026-12-31', 'billing_period' => 'mensual', 'price' => '350'])->assertSessionHasNoErrors();
        $this->assertSame(['2026-03-10', '2026-07-01'], $this->charges());
    }

    public function test_cancelling_closes_only_future_unpaid_installments()
    {
        $this->contract(['starts_on' => '2026-03-10']);
        $this->travelTo('2026-04-01');
        $this->generateDue();
        $contract = MaintenanceContract::sole();
        $cancel = fn (array $data) => $this->actingAs($this->billing)->post(route('projects.maintenance.cancel', $contract), $data);
        $cancel([])->assertSessionHasErrors('reason');
        $cancel(['reason' => 'El cliente no sigue'])->assertSessionHasNoErrors();
        $cancel(['reason' => 'x'])->assertSessionHasErrors('record');

        $this->assertSame([false, true], FinancialObligation::query()->orderBy('due_on')->get()->map(fn ($item) => $item->cancelled_at !== null)->all());
        $this->travelTo('2026-06-01');
        $this->generateDue();
        $this->assertCount(2, $this->charges());
    }

    // ── Soporte ──────────────────────────────────────────────────────

    public function test_a_ticket_needs_its_solution_to_be_resolved_and_a_reason_to_reopen()
    {
        $this->ticket(['title' => '', 'reported_on' => '2026-03-11'])->assertSessionHasErrors(['title', 'reported_on']);
        $this->ticket(['responsible_id' => $this->support->id])->assertSessionHasNoErrors();
        $ticket = SupportTicket::sole();
        $move = fn (string $status, ?string $text = null) => $this->post(route('projects.tickets.status', $ticket), ['status' => $status, 'text' => $text]);

        $move('en_proceso')->assertSessionHasNoErrors();
        $move('resuelto')->assertSessionHasErrors('text');
        $move('resuelto', 'password: 123')->assertSessionHasErrors('text');
        $move('resuelto', 'Se actualizó el controlador')->assertSessionHasNoErrors();
        $ticket->refresh();
        $this->assertSame(['TCK-000001', TicketStatus::Resolved, '2026-03-10', 'Se actualizó el controlador'], [$ticket->code, $ticket->status, $ticket->resolved_on->toDateString(), $ticket->solution]);

        $move('cerrado')->assertSessionHasNoErrors(); // Ya tenía solución.
        $move('abierto')->assertSessionHasErrors('text');
        $move('abierto', 'Volvió a fallar')->assertSessionHasNoErrors();
        $this->assertNull($ticket->refresh()->solution);

        $this->put(route('projects.tickets.update', $ticket), ['title' => 'No imprime', 'category' => 'error', 'priority' => 'urgente', 'reported_on' => '2026-03-10', 'responsible_id' => ''])->assertSessionHasNoErrors();
        $log = $ticket->auditLogs()->where('event', 'updated')->sole();
        $this->assertEquals(['priority' => 'alta', 'responsible' => $this->support->name], $log->old_values);
    }

    public function test_lists_alerts_and_summary()
    {
        $this->ticket(['priority' => 'urgente']);
        $this->ticket(['title' => 'Consulta', 'priority' => 'baja']);
        $this->contract(['ends_on' => '2026-03-30']);

        $titles = fn (array $query) => array_column($this->get(route('projects.tickets.index', $query))->viewData('page')['props']['tickets']['data'], 'title');
        $this->assertSame(['No imprime'], $titles(['prioridad' => 'urgente']));
        $this->assertSame(['Consulta'], $titles(['q' => 'TCK-000002']));
        $this->get(route('projects.tickets.index', ['estado' => 'x']))->assertRedirect(route('projects.tickets.index'));

        $this->get(route('projects.index'))->assertInertia(fn (Assert $page) => $page->where('summary.contracts', 1)->where('summary.openTickets', 2));
        $alert = collect($this->get(route('dashboard'))->viewData('page')['props']['dashboard']['alerts'])->firstWhere('key', 'projects');
        $this->assertSame([2, 'danger', 'Tickets urgentes: 1 · Mantenimientos por terminar: 1'], [$alert['count'], $alert['severity'], $alert['description']]);
    }

    public function test_a_cancelled_project_stops_everything_but_lets_the_contract_be_cancelled()
    {
        $this->contract()->assertSessionHasNoErrors();
        $this->ticket()->assertSessionHasNoErrors();
        $this->actingAs($this->admin)->post(route('projects.status', $this->project), ['status' => 'cancelado', 'reason' => 'x'])->assertSessionHasNoErrors();

        $this->ticket()->assertSessionHasErrors('record');
        $this->deployment()->assertSessionHasErrors('record');
        $this->contract()->assertSessionHasErrors('record');
        $this->travelTo('2026-04-05');
        $this->generateDue();
        $this->assertCount(1, $this->charges());
        $this->actingAs($this->billing)->post(route('projects.maintenance.cancel', MaintenanceContract::sole()), ['reason' => 'Proyecto cancelado'])->assertSessionHasNoErrors();
    }

    public function test_lists_do_not_repeat_queries()
    {
        $count = function (string $url): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get($url)->assertOk();

            return count(DB::getQueryLog());
        };
        $urls = [route('projects.tickets.index'), route('projects.show', $this->project)];
        $fill = function () {
            $this->ticket(['responsible_id' => $this->support->id]);
            $this->deployment();
        };
        $fill();
        $count($urls[0]);
        $before = array_map($count, $urls);
        $fill();
        $fill();
        $this->assertSame($before, array_map($count, $urls));
    }
}
