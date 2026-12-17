<?php

namespace Tests\Feature\Reports;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\CustomProject;
use App\Models\FinancialObligation;
use App\Models\MaintenanceContract;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Services\Billing\PaymentService;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Subscriptions\SubscriptionTestCase;
use ZipArchive;

/**
 * Panel financiero y reportes (Paso 9, entrega 4). Escenario en enero de
 * 2026, en bolivianos:
 *
 * - Suscripción: 100 cobrados.
 * - Proyecto: cuenta de 1000, se cobran 500 y se reembolsan 20.
 * - Mantenimiento: primera cuota de 300, cobrada.
 * - Pago de 50 sin cuenta (saldo a favor), uno de 70 anulado, uno de 40
 *   pendiente y uno de 999 en dólares.
 * - Cuenta de 200 vencida el 5 de enero.
 *
 * Ingresos: 100 + 500 + 300 + 50 − 20 = 930.
 */
class FinancialReportsTest extends SubscriptionTestCase
{
    private User $admin;

    private PaymentMethod $cash;

    private CustomProject $project;

    private FinancialObligation $projectCharge;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->role(Role::Admin)->create();
        $this->cash = PaymentMethod::query()->firstOrCreate(['name' => 'Efectivo'], ['type' => 'efectivo', 'requires_reference' => false]);
    }

    private function pay(int $clientId, string $type, string $amount, array $allocations = [], string $date = '2026-01-15', string $currency = 'BOB', bool $confirm = true): Payment
    {
        $payments = app(PaymentService::class);
        $payment = $payments->register($clientId, [
            'payment_method_id' => $this->cash->id, 'service_type' => $type, 'concept' => 'Pago', 'currency' => $currency,
            'amount' => $amount, 'paid_on' => $date,
        ], $allocations, (string) Str::uuid(), $this->admin);

        if ($confirm) {
            $payments->confirm($payment, $this->admin);
        }

        return $payment->refresh();
    }

    private function scenario(): void
    {
        $this->active();

        $this->actingAs($this->admin)->post(route('projects.store'), [
            'client_id' => $this->client->id, 'name' => 'Ventas', 'system_type' => 'sistema_web', 'priority' => 'media',
            'requested_on' => '2026-01-02', 'currency' => 'BOB', 'budget' => '1000',
        ])->assertSessionHasNoErrors();
        $this->project = CustomProject::sole();

        $this->post(route('billing.obligations.store'), [
            'client_id' => $this->client->id, 'service_type' => 'proyecto', 'concept' => 'Anticipo', 'currency' => 'BOB',
            'amount' => '1000', 'issued_on' => '2026-01-02', 'due_on' => '2026-02-28',
        ])->assertSessionHasNoErrors();
        $this->projectCharge = FinancialObligation::query()->latest('id')->firstOrFail();
        $this->projectCharge->forceFill(['source_type' => $this->project->getMorphClass(), 'source_id' => $this->project->id])->save();

        $projectPayment = $this->pay($this->client->id, 'proyecto', '500', [$this->projectCharge->id => '500'], '2026-01-10');

        $this->post(route('projects.maintenance.store'), [
            'project_id' => $this->project->id, 'name' => 'Soporte anual', 'currency' => 'BOB', 'starts_on' => '2026-01-15',
            'ends_on' => '2027-01-14', 'billing_period' => 'mensual', 'price' => '300',
        ])->assertSessionHasNoErrors();
        $this->artisan('metaline:cobrar-mantenimientos')->assertSuccessful();
        $maintenance = FinancialObligation::query()->where('source_type', (new MaintenanceContract)->getMorphClass())->sole();
        $this->pay($this->client->id, 'mantenimiento', '300', [$maintenance->id => '300']);

        $this->pay($this->client->id, 'otro', '50');
        $voided = $this->pay($this->client->id, 'otro', '70');
        app(PaymentService::class)->void($voided, 'Error', $this->admin);
        $this->pay($this->client->id, 'otro', '40', confirm: false);
        $this->pay($this->client->id, 'otro', '999', currency: 'USD');

        $this->post(route('billing.obligations.store'), [
            'client_id' => $this->client->id, 'service_type' => 'otro', 'concept' => 'Hosting', 'currency' => 'BOB',
            'amount' => '200', 'issued_on' => '2026-01-01', 'due_on' => '2026-01-05',
        ])->assertSessionHasNoErrors();

        $this->travelTo('2026-01-20 10:00:00');
        app(PaymentService::class)->refund($projectPayment->refresh(), [
            'allocation_id' => $projectPayment->allocations()->sole()->id, 'payment_method_id' => $this->cash->id,
            'amount' => '20', 'refunded_on' => '2026-01-20', 'reason' => 'Ajuste',
        ], (string) Str::uuid(), $this->admin);
    }

    // ── Permisos ─────────────────────────────────────────────────────

    public function test_support_sees_no_financial_information()
    {
        $this->actingAs(User::factory()->role(Role::Support)->create());

        $this->get(route('billing.index'))->assertForbidden();
        $this->get(route('reports.index'))->assertForbidden();
        $this->get(route('reports.export', 'pdf'))->assertForbidden();

        $this->actingAs($this->billing)->get(route('reports.index'))->assertOk();
    }

    // ── Panel ────────────────────────────────────────────────────────

    public function test_the_summary_is_calculated_from_the_records()
    {
        $this->scenario();

        $this->actingAs($this->billing)->get(route('billing.index'))->assertInertia(fn (Assert $page) => $page
            ->component('billing/summary')
            ->where('filters.desde', '2026-01-01')
            ->where('filters.hasta', '2026-01-20')
            ->where('summary.kpis.monthIncome', 930)
            ->where('summary.kpis.yearIncome', 930)
            ->where('summary.kpis.collected', 930)
            ->where('summary.kpis.pending', 520)
            ->where('summary.kpis.overdue', 200)
            ->where('summary.kpis.payments', 6)
            ->where('summary.kpis.toConfirm', 1)
            ->where('summary.grouping', 'dia')
            ->where('summary.unassigned', 50)
            ->where('summary.byService', [
                ['key' => 'suscripcion', 'label' => 'Suscripción SaaS', 'value' => 100],
                ['key' => 'proyecto', 'label' => 'Sistema a la medida', 'value' => 480],
                ['key' => 'mantenimiento', 'label' => 'Mantenimiento', 'value' => 300],
                ['key' => 'otro', 'label' => 'Otro servicio', 'value' => 50],
            ])
            ->where('summary.byProduct.0.value', 100)
            ->where('summary.byProject', [['key' => (string) $this->project->id, 'label' => 'Ventas', 'value' => 480, 'href' => "/sistemas/{$this->project->id}"]])
            ->where('summary.trend.9.collected', 500)
            ->where('summary.trend.19.collected', -20)
            ->has('summary.upcoming', 0));

        // Otra moneda, otro cliente y un producto filtran de verdad.
        $this->get(route('billing.index', ['moneda' => 'USD']))->assertInertia(fn (Assert $page) => $page->where('summary.kpis.collected', 999));
        $this->get(route('billing.index', ['cliente' => Client::factory()->create()->id]))->assertInertia(fn (Assert $page) => $page
            ->where('summary.kpis.collected', 0)->where('summary.kpis.overdue', 0)->where('summary.byService', []));
        $this->get(route('billing.index', ['producto' => $this->basic->product_id]))->assertInertia(fn (Assert $page) => $page
            ->where('summary.kpis.collected', 100)->where('summary.kpis.overdue', 0)->where('summary.byProject', []));
        $this->get(route('billing.index', ['tipo' => 'proyecto', 'desde' => '2025-01-01', 'hasta' => '2026-06-30']))->assertInertia(fn (Assert $page) => $page
            ->where('summary.kpis.collected', 480)->where('summary.grouping', 'mes')->has('summary.trend', 18));
    }

    public function test_an_empty_system_shows_zeros()
    {
        $this->actingAs($this->billing)->get(route('billing.index'))->assertInertia(fn (Assert $page) => $page
            ->where('summary.kpis.collected', 0)
            ->where('summary.kpis.pending', 0)
            ->where('summary.byService', [])
            ->where('summary.byProduct', [])
            ->where('summary.upcoming', []));
    }

    public function test_invalid_filters_go_back_without_them()
    {
        $this->actingAs($this->billing);

        $this->get(route('billing.index', ['desde' => '2026-02-01', 'hasta' => '2026-01-01']))->assertSessionHasErrors('desde');
        $this->get(route('billing.index', ['desde' => '2020-01-01', 'hasta' => '2026-01-01']))->assertSessionHasErrors('desde');
        $this->get(route('reports.index', ['reporte' => 'sueldos']))->assertSessionHasErrors('reporte');
        $this->get(route('reports.index', ['moneda' => 'EUR']))->assertSessionHasErrors('moneda');
    }

    // ── Reportes ─────────────────────────────────────────────────────

    /**
     * @return array<string, array{string, array<string, mixed>, int, array<string, float>|null}>
     */
    public static function reports(): array
    {
        return [
            'ingresos por día' => ['ingresos', ['agrupar' => 'dia'], 3, ['income' => 1020, 'refunds' => -20, 'voids' => -70, 'net' => 930]],
            'ingresos por mes' => ['ingresos', [], 1, ['income' => 1020, 'refunds' => -20, 'voids' => -70, 'net' => 930]],
            'por producto' => ['productos', [], 1, ['collected' => 100, 'refunded' => 0, 'net' => 100]],
            'por proyecto' => ['proyectos', [], 1, ['collected' => 500, 'refunded' => -20, 'net' => 480]],
            'por mantenimiento' => ['mantenimiento', [], 1, ['collected' => 300, 'refunded' => 0, 'net' => 300]],
            'cuentas por cobrar' => ['cuentas', [], 2, ['amount' => 1200, 'paid' => 480, 'balance' => 720]],
            'vencidos' => ['vencidos', [], 1, ['amount' => 200, 'paid' => 0, 'balance' => 200]],
            'pagos' => ['pagos', [], 6, ['net' => 930]],
            'facturación' => ['facturacion', [], 0, null],
        ];
    }

    #[DataProvider('reports')]
    public function test_each_report_adds_up(string $report, array $query, int $rows, ?array $totals)
    {
        $this->scenario();

        $this->actingAs($this->billing)->get(route('reports.index', ['reporte' => $report, ...$query]))->assertInertia(fn (Assert $page) => $page
            ->component('reports/index')
            ->where('report', $report)
            ->has('table.rows', $rows)
            ->where('table.totals', $totals)
            ->where('table.truncated', false));
    }

    public function test_overdue_payments_show_the_days_late()
    {
        $this->scenario();

        $this->actingAs($this->billing)->get(route('reports.index', ['reporte' => 'vencidos']))->assertInertia(fn (Assert $page) => $page
            ->where('table.rows.0.concept', 'Hosting')
            ->where('table.rows.0.days', 15)
            ->where('table.rows.0.balance', 200));
    }

    // ── Exportar ─────────────────────────────────────────────────────

    public function test_reports_are_exported_to_pdf_and_excel_and_logged()
    {
        $this->scenario();
        $this->actingAs($this->billing);

        $pdf = $this->get(route('reports.export', ['pdf', 'reporte' => 'cuentas']))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertStringContainsString('cuentas-por-cobrar-2026-01-20.pdf', $pdf->headers->get('Content-Disposition'));

        $excel = $this->get(route('reports.export', ['xlsx', 'reporte' => 'ingresos']))->assertOk()->assertDownload('ingresos-2026-01-20.xlsx');
        $this->assertStringStartsWith('PK', file_get_contents($excel->baseResponse->getFile()->getPathname()));

        $this->assertSame(2, AuditLog::query()->where('event', 'report_exported')->where('auditable_id', $this->billing->id)->count());
        $this->get(route('reports.export', 'csv'))->assertNotFound();
    }

    public function test_texts_are_never_exported_as_excel_formulas()
    {
        $this->client->forceFill(['trade_name' => '=HYPERLINK("http://example.test","x")'])->save();
        $this->post(route('billing.obligations.store'), [
            'client_id' => $this->client->id, 'service_type' => 'otro', 'concept' => '=1+1', 'currency' => 'BOB',
            'amount' => '200', 'issued_on' => '2026-01-01', 'due_on' => '2026-01-05',
        ])->assertSessionHasNoErrors();

        $excel = $this->actingAs($this->billing)->get(route('reports.export', ['xlsx', 'reporte' => 'cuentas']))->assertOk();

        $zip = new ZipArchive;
        $zip->open($excel->baseResponse->getFile()->getPathname());
        $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        $this->assertStringContainsString('=1+1', $sheet);
        $this->assertStringNotContainsString('<f>', $sheet);
    }
}
