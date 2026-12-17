<?php

namespace Tests\Feature\Billing;

use App\Enums\ObligationStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\Client;
use App\Models\FinancialMovement;
use App\Models\FinancialObligation;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;
use Tests\TestCase;

/**
 * Cuentas por cobrar, pagos, reembolsos y libro de movimientos (Paso 9,
 * entrega 1).
 */
class BillingTest extends TestCase
{
    use RefreshDatabase;

    private User $billing;

    private User $admin;

    private Client $client;

    private PaymentMethod $bank;

    private PaymentMethod $cash;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-03-10 10:00:00');
        $this->billing = User::factory()->role(Role::Billing)->create();
        $this->admin = User::factory()->role(Role::Admin)->create();
        $this->client = Client::factory()->create();
        $this->bank = PaymentMethod::create(['name' => 'Banco', 'type' => 'transferencia', 'requires_reference' => true]);
        $this->cash = PaymentMethod::create(['name' => 'Efectivo', 'type' => 'efectivo', 'requires_reference' => false]);
        $this->actingAs($this->billing);
    }

    private function obligation(array $overrides = []): FinancialObligation
    {
        $this->post(route('billing.obligations.store'), [
            'client_id' => $this->client->id, 'service_type' => 'otro', 'concept' => 'Servicio', 'currency' => 'BOB',
            'amount' => '1000', 'issued_on' => '2026-03-01', 'due_on' => '2026-03-31', ...$overrides,
        ])->assertSessionHasNoErrors();

        return FinancialObligation::query()->latest('id')->firstOrFail();
    }

    private function payload(array $overrides = []): array
    {
        return [
            'client_id' => $this->client->id, 'submission_id' => (string) Str::uuid(), 'payment_method_id' => $this->cash->id,
            'service_type' => 'otro', 'concept' => 'Pago', 'currency' => 'BOB', 'amount' => '1000', 'paid_on' => '2026-03-05',
            ...$overrides,
        ];
    }

    private function payment(array $overrides = []): Payment
    {
        $this->post(route('billing.payments.store'), $this->payload($overrides))->assertSessionHasNoErrors();

        return Payment::query()->latest('id')->firstOrFail();
    }

    private function confirm(Payment $payment)
    {
        return $this->actingAs($this->admin)->post(route('billing.payments.confirm', $payment));
    }

    private function confirmed(array $overrides = []): Payment
    {
        $payment = $this->actingAs($this->billing)->payment($overrides);
        $this->confirm($payment)->assertSessionHasNoErrors();

        return $payment->refresh();
    }

    private function refund(Payment $payment, array $overrides = [])
    {
        return $this->actingAs($this->admin)->post(route('billing.payments.refund', $payment), [
            'submission_id' => (string) Str::uuid(), 'allocation_id' => 'credito', 'payment_method_id' => $this->cash->id,
            'amount' => '100', 'refunded_on' => '2026-03-10', 'reason' => 'Devolución', 'password' => 'password', ...$overrides,
        ]);
    }

    private function book(): float
    {
        return (float) FinancialMovement::sum('amount');
    }

    // ── Permisos ─────────────────────────────────────────────────────

    public function test_each_role_only_does_what_it_is_allowed_to()
    {
        $obligation = $this->obligation();
        $payment = $this->payment();

        // Facturación registra, pero no confirma, anula, reembolsa ni cancela.
        foreach (['confirm', 'reject', 'void', 'refund'] as $action) {
            $this->post(route("billing.payments.{$action}", $payment), [])->assertForbidden();
        }
        $this->post(route('billing.obligations.cancel', $obligation), [])->assertForbidden();
        $this->post(route('billing.methods.store'), [])->assertForbidden();
        $this->get(route('billing.methods.index'))->assertOk();

        // Soporte no ve nada financiero, ni en el dashboard.
        $this->actingAs(User::factory()->role(Role::Support)->create());
        foreach (['obligations.index', 'payments.index', 'methods.index', 'payments.create', 'obligations.create'] as $name) {
            $this->get(route("billing.{$name}"))->assertForbidden();
        }
        $this->get(route('billing.payments.show', $payment))->assertForbidden();
        $this->get(route('billing.obligations.show', $obligation))->assertForbidden();
        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->missing('dashboard.stats.monthly_revenue')->missing('dashboard.tables.recent_payments')->where('notifications', []));

        auth()->logout();
        $this->get(route('billing.payments.index'))->assertRedirect(route('login'));
    }

    // ── Cuentas por cobrar ───────────────────────────────────────────

    public function test_obligation_data_is_validated()
    {
        $this->post(route('billing.obligations.store'), [
            'client_id' => 99, 'service_type' => 'x', 'concept' => '', 'currency' => 'EUR', 'amount' => '0', 'issued_on' => '2026-03-11', 'due_on' => '2026-03-01',
        ])->assertSessionHasErrors(['client_id', 'service_type', 'concept', 'currency', 'amount', 'issued_on', 'due_on']);

        $this->assertSame('CXC-000001', $this->obligation()->code);
    }

    public function test_the_status_of_an_obligation_follows_its_payments_and_due_date()
    {
        $obligation = $this->obligation();
        $this->assertSame(ObligationStatus::Pending, $obligation->status());

        // Un pago sin confirmar no cambia nada.
        $pending = $this->payment(['amount' => '400', 'allocations' => [$obligation->id => '400']]);
        $this->assertSame([ObligationStatus::Pending, 100000], [$obligation->fresh()->status(), $obligation->fresh()->balanceCents()]);

        $this->confirm($pending)->assertSessionHasNoErrors();
        $this->assertSame([ObligationStatus::Partial, 60000], [$obligation->fresh()->status(), $obligation->fresh()->balanceCents()]);

        // Vencida no significa impaga: conserva lo ya cobrado.
        $this->travelTo('2026-04-01');
        $this->assertSame([ObligationStatus::Overdue, 60000], [$obligation->fresh()->status(), $obligation->fresh()->balanceCents()]);

        $this->confirmed(['amount' => '600', 'allocations' => [$obligation->id => '600']]);
        $this->assertSame([ObligationStatus::Paid, 0], [$obligation->fresh()->status(), $obligation->fresh()->balanceCents()]);

        // El filtro en SQL coincide con el estado calculado.
        foreach (ObligationStatus::cases() as $status) {
            $this->assertSame($status === ObligationStatus::Paid ? 1 : 0, FinancialObligation::query()->inStatus($status)->count(), $status->value);
        }
    }

    public function test_amounts_in_use_cannot_change_and_debts_with_payments_cannot_be_cancelled()
    {
        $obligation = $this->obligation();
        $data = ['service_type' => 'otro', 'concept' => 'Servicio', 'amount' => '900', 'due_on' => '2026-03-31'];
        $this->put(route('billing.obligations.update', $obligation), $data)->assertSessionHasNoErrors();
        $this->assertSame('900.00', $obligation->fresh()->amount);

        $payment = $this->payment(['amount' => '100', 'allocations' => [$obligation->id => '100']]);
        $this->put(route('billing.obligations.update', $obligation), [...$data, 'amount' => '50'])->assertSessionHasErrors('amount');
        $this->put(route('billing.obligations.update', $obligation), [...$data, 'due_on' => '2026-04-30'])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->post(route('billing.obligations.cancel', $obligation), ['reason' => 'x'])->assertSessionHasErrors('record');
        $this->post(route('billing.payments.reject', $payment), ['reason' => 'No llegó'])->assertSessionHasNoErrors();
        $this->post(route('billing.obligations.cancel', $obligation), [])->assertSessionHasErrors('reason');
        $this->post(route('billing.obligations.cancel', $obligation), ['reason' => 'Acuerdo'])->assertSessionHasNoErrors();

        $this->assertSame(ObligationStatus::Cancelled, $obligation->fresh()->status());
        $this->put(route('billing.obligations.update', $obligation), $data)->assertSessionHasErrors('record');

        $this->expectException(LogicException::class);
        $obligation->delete();
    }

    // ── Registro de pagos ────────────────────────────────────────────

    public function test_payment_data_is_validated()
    {
        $post = fn (array $data) => $this->post(route('billing.payments.store'), $this->payload($data));

        $post(['amount' => '10.999', 'paid_on' => '2026-03-11', 'currency' => 'X', 'submission_id' => 'no'])
            ->assertSessionHasErrors(['amount', 'paid_on', 'currency', 'submission_id']);
        $post(['payment_method_id' => $this->bank->id])->assertSessionHasErrors('reference');

        $this->cash->update(['is_active' => false]);
        $post([])->assertSessionHasErrors('payment_method_id');
        $this->assertSame(0, Payment::count());
    }

    public function test_the_same_operation_cannot_be_registered_twice()
    {
        // Doble clic en el mismo formulario.
        $data = $this->payload();
        $this->post(route('billing.payments.store'), $data)->assertSessionHasNoErrors();
        $this->post(route('billing.payments.store'), $data)->assertSessionHasNoErrors();
        $this->assertSame(1, Payment::count());

        // Otro formulario con la misma transferencia, escrita distinto.
        $first = $this->payment(['payment_method_id' => $this->bank->id, 'reference' => 'TRF 001-A']);
        $this->post(route('billing.payments.store'), $this->payload(['payment_method_id' => $this->bank->id, 'reference' => 'trf001a']))
            ->assertSessionHasErrors('reference');

        // Si el primero se rechaza, la referencia queda libre.
        $this->actingAs($this->admin)->post(route('billing.payments.reject', $first), ['reason' => 'Mal cargado']);
        $this->payment(['payment_method_id' => $this->bank->id, 'reference' => 'TRF001A']);
    }

    public function test_allocations_are_checked_against_client_currency_and_balance()
    {
        $obligation = $this->obligation(['amount' => '500']);
        $dollars = $this->obligation(['currency' => 'USD']);
        $foreign = $this->obligation(['client_id' => Client::factory()->create()->id]);
        $post = fn (array $allocations) => $this->post(route('billing.payments.store'), $this->payload(['allocations' => $allocations]));

        $post([$obligation->id => '500.01'])->assertSessionHasErrors("allocations.{$obligation->id}");
        $post([$dollars->id => '10'])->assertSessionHasErrors("allocations.{$dollars->id}");
        $post([$foreign->id => '10'])->assertSessionHasErrors("allocations.{$foreign->id}");
        $post(['abc' => '10', 999 => '1'])->assertSessionHasErrors('allocations.999');

        $second = $this->obligation();
        $post([$obligation->id => '500', $second->id => '600'])->assertSessionHasErrors('allocations');
        $this->assertSame(0, Payment::count());

        // Un pago se puede repartir entre varias cuentas.
        $post([$obligation->id => '500', $second->id => '500'])->assertSessionHasNoErrors();
        $this->assertSame(2, Payment::sole()->allocations()->count());
    }

    public function test_only_pending_payments_can_be_corrected()
    {
        $obligation = $this->obligation();
        $payment = $this->payment(['allocations' => [$obligation->id => '1000']]);
        $data = $this->payload(['amount' => '700', 'concept' => 'Corregido', 'allocations' => [$obligation->id => '700']]);

        $this->put(route('billing.payments.update', $payment), $data)->assertSessionHasNoErrors();
        $this->assertSame(['700.00', '700.00'], [$payment->fresh()->amount, $payment->allocations()->sole()->amount]);

        $log = $payment->auditLogs()->where('event', 'updated')->sole();
        $this->assertSame('1000.00 BOB', $log->old_values['amount']);

        $this->confirm($payment);
        $this->put(route('billing.payments.update', $payment), $data)->assertSessionHasErrors('record');
        $this->get(route('billing.payments.edit', $payment))->assertRedirect(route('billing.payments.show', $payment));

        $this->expectException(LogicException::class);
        $payment->refresh()->update(['amount' => '1.00']);
    }

    // ── Confirmación ─────────────────────────────────────────────────

    public function test_confirming_records_the_income_once()
    {
        $payment = $this->payment();
        $this->assertSame(0.0, $this->book());

        $this->confirm($payment)->assertSessionHasNoErrors();
        $this->confirm($payment)->assertSessionHasErrors('record');

        $this->assertSame(1000.0, $this->book());
        $movement = $payment->movements()->sole();
        $this->assertSame(['ingreso', '2026-03-05'], [$movement->type->value, $movement->occurred_on->toDateString()]);
        $this->assertSame([$this->billing->id, $this->admin->id], [$payment->fresh()->registered_by, $payment->fresh()->confirmed_by]);
    }

    public function test_two_pending_payments_cannot_both_cover_the_same_balance()
    {
        $obligation = $this->obligation();
        $first = $this->payment(['allocations' => [$obligation->id => '1000']]);
        $second = $this->payment(['allocations' => [$obligation->id => '1000']]);

        $this->confirm($first)->assertSessionHasNoErrors();
        $this->confirm($second)->assertSessionHasErrors('record');

        $this->assertSame([PaymentStatus::Pending, 1000.0], [$second->fresh()->status, $this->book()]);
    }

    public function test_cents_add_up_exactly()
    {
        $obligation = $this->obligation(['amount' => '0.30']);

        foreach (['0.10', '0.10', '0.10'] as $amount) {
            $this->confirmed(['amount' => $amount, 'allocations' => [$obligation->id => $amount]]);
        }

        $this->assertSame(ObligationStatus::Paid, $obligation->fresh()->status());
        $this->assertSame(1, FinancialObligation::query()->inStatus(ObligationStatus::Paid)->count());
    }

    // ── Anulación ────────────────────────────────────────────────────

    public function test_voiding_reverts_the_income_and_restores_the_debt()
    {
        $obligation = $this->obligation();
        $payment = $this->confirmed(['allocations' => [$obligation->id => '1000']]);
        $this->travelTo('2026-05-02');

        $this->post(route('billing.payments.void', $payment), ['reason' => 'Error', 'password' => 'mala'])->assertSessionHasErrors('password');
        $this->post(route('billing.payments.void', $payment), ['reason' => 'Error', 'password' => 'password'])->assertSessionHasNoErrors();

        $this->assertSame([PaymentStatus::Voided, 0.0, 100000], [$payment->fresh()->status, $this->book(), $obligation->fresh()->balanceCents()]);
        // Se corrige el período del pago, no el actual. El registro queda.
        $this->assertSame(['2026-03-05'], $payment->movements()->pluck('occurred_on')->map->toDateString()->unique()->values()->all());
        $this->assertSame(2, $payment->movements()->count());
        $this->post(route('billing.payments.void', $payment), ['reason' => 'Error', 'password' => 'password'])->assertSessionHasErrors('record');
    }

    // ── Reembolsos ───────────────────────────────────────────────────

    public function test_refunds_come_from_a_debt_or_from_the_credit()
    {
        $obligation = $this->obligation(['amount' => '600']);
        $payment = $this->confirmed(['allocations' => [$obligation->id => '600']]);
        $allocation = $payment->allocations()->sole();

        $this->refund($payment, ['amount' => '400.01'])->assertSessionHasErrors('amount');
        $this->refund($payment, ['amount' => '400'])->assertSessionHasNoErrors();
        $this->assertSame([PaymentStatus::PartiallyRefunded, 0], [$payment->fresh()->status, $payment->fresh()->creditCents()]);
        $this->assertSame(ObligationStatus::Paid, $obligation->fresh()->status());

        $this->refund($payment, ['allocation_id' => $allocation->id, 'amount' => '200'])->assertSessionHasNoErrors();
        $this->assertSame([20000, 400.0], [$obligation->fresh()->balanceCents(), $this->book()]);

        // Con reembolsos ya no se puede anular.
        $this->post(route('billing.payments.void', $payment), ['reason' => 'x', 'password' => 'password'])->assertSessionHasErrors('record');

        $this->refund($payment, ['allocation_id' => $allocation->id, 'amount' => '400'])->assertSessionHasNoErrors();
        $this->assertSame([PaymentStatus::Refunded, 0.0], [$payment->fresh()->status, $this->book()]);
        $this->refund($payment, ['amount' => '1'])->assertSessionHasErrors('record');
    }

    public function test_refund_rules_and_double_submission()
    {
        $payment = $this->confirmed();
        $other = $this->confirmed(['allocations' => [$this->actingAs($this->billing)->obligation()->id => '1000']]);

        $this->refund($payment, ['refunded_on' => '2026-03-04'])->assertSessionHasErrors('refunded_on');
        $this->refund($payment, ['refunded_on' => '2026-03-11'])->assertSessionHasErrors('refunded_on');
        $this->refund($payment, ['password' => 'mala'])->assertSessionHasErrors('password');
        $this->refund($payment, ['allocation_id' => $other->allocations()->sole()->id])->assertSessionHasErrors('allocation_id');

        $id = (string) Str::uuid();
        $this->travel(2)->minutes();
        $this->refund($payment, ['submission_id' => $id])->assertSessionHasNoErrors();
        $this->refund($payment, ['submission_id' => $id])->assertSessionHasNoErrors();
        $this->assertSame(1, $payment->refunds()->count());
    }

    // ── Saldo a favor ────────────────────────────────────────────────

    public function test_credit_can_be_applied_later_without_new_income()
    {
        $payment = $this->confirmed();
        $this->actingAs($this->billing);
        $obligation = $this->obligation(['amount' => '700']);
        $apply = fn (string $amount) => $this->post(route('billing.payments.credit', $payment), ['allocations' => [$obligation->id => $amount]]);

        $apply('')->assertSessionHasErrors('allocations');
        $apply('1000.01')->assertSessionHasErrors('allocations');
        $apply('701')->assertSessionHasErrors("allocations.{$obligation->id}");
        $apply('300')->assertSessionHasNoErrors();
        $apply('400')->assertSessionHasNoErrors();

        $this->assertSame('700.00', $payment->allocations()->sole()->amount);
        $this->assertSame([ObligationStatus::Paid, 30000, 1000.0], [$obligation->fresh()->status(), $payment->fresh()->creditCents(), $this->book()]);
    }

    // ── Integridad ───────────────────────────────────────────────────

    public function test_the_book_is_append_only()
    {
        $movement = $this->confirmed()->movements()->sole();

        try {
            $movement->update(['amount' => '1']);
            $this->fail('El movimiento no debió modificarse.');
        } catch (LogicException) {
            $this->assertSame('1000.00', $movement->fresh()->amount);
        }

        $this->expectException(LogicException::class);
        $movement->delete();
    }

    public function test_a_client_with_financial_records_cannot_be_deleted()
    {
        $prospect = Client::factory()->prospect()->create();
        $this->assertTrue($this->billing->can('delete', $prospect));
        $this->obligation(['client_id' => $prospect->id]);
        $this->assertFalse($this->billing->can('delete', $prospect->fresh()));
    }

    // ── Métodos de pago ──────────────────────────────────────────────

    public function test_payment_methods_never_store_full_account_numbers()
    {
        $this->actingAs($this->admin);
        $data = ['name' => 'Cuenta BOB', 'type' => 'transferencia', 'requires_reference' => '1'];

        $this->post(route('billing.methods.store'), [...$data, 'account_last4' => '123456'])->assertSessionHasErrors('account_last4');
        $this->post(route('billing.methods.store'), [...$data, 'account_alias' => 'Cta 1000234567'])->assertSessionHasErrors('account_alias');
        $this->post(route('billing.methods.store'), [...$data, 'account_last4' => '4567'])->assertSessionHasNoErrors();
        $this->post(route('billing.methods.store'), $data)->assertSessionHasErrors('name');

        $method = PaymentMethod::where('name', 'Cuenta BOB')->sole();
        $this->patch(route('billing.methods.toggle', $method), ['is_active' => false])->assertSessionHasNoErrors();
        $this->assertFalse($method->fresh()->is_active);

        // Los habituales solo se crean con el catálogo vacío.
        $this->post(route('billing.methods.defaults'));
        $this->assertSame(3, PaymentMethod::count());
        PaymentMethod::query()->delete();
        $this->post(route('billing.methods.defaults'));
        $this->assertSame(6, PaymentMethod::count());
    }

    // ── Listados y dashboard ─────────────────────────────────────────

    public function test_lists_filter_and_the_dashboard_only_counts_confirmed_money()
    {
        $late = $this->obligation(['concept' => 'Atrasada', 'due_on' => '2026-03-02']);
        $this->obligation(['concept' => 'En dólares', 'currency' => 'USD', 'amount' => '50', 'service_type' => 'mantenimiento']);
        $this->confirmed(['amount' => '300', 'allocations' => [$late->id => '300']]);
        $this->confirmed(['amount' => '20', 'currency' => 'USD']);
        $this->actingAs($this->billing)->payment(['amount' => '999', 'concept' => 'Sin confirmar']);

        $concepts = fn (string $route, string $prop, array $query) => collect($this->get(route($route, $query))->viewData('page')['props'][$prop]['data'])->pluck('concept')->all();
        $this->assertSame(['Atrasada'], $concepts('billing.obligations.index', 'obligations', ['estado' => 'vencida']));
        $this->assertSame(['En dólares'], $concepts('billing.obligations.index', 'obligations', ['tipo' => 'mantenimiento']));
        $this->assertSame(['Sin confirmar'], $concepts('billing.payments.index', 'payments', ['estado' => 'pendiente']));
        $this->assertSame([], $concepts('billing.payments.index', 'payments', ['desde' => '2026-03-06']));
        $this->get(route('billing.payments.index', ['estado' => 'raro']))->assertRedirect(route('billing.payments.index'));

        $this->get(route('billing.obligations.index'))->assertInertia(fn (Assert $page) => $page
            ->where('totals', [['currency' => 'BOB', 'pending' => 700, 'overdue' => 700], ['currency' => 'USD', 'pending' => 50, 'overdue' => 0]]));

        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.stats.monthly_revenue.value', 300)
            ->has('dashboard.tables.recent_payments.rows', 3)
            ->where('dashboard.alerts.0.key', 'pending_payments')
            ->where('dashboard.alerts.0.count', 2));
    }

    public function test_the_screens_do_not_run_n_plus_one_queries()
    {
        $obligation = $this->obligation(['amount' => '100000']);
        $this->confirmed(['allocations' => [$obligation->id => '10']]);
        $urls = [route('billing.obligations.index'), route('billing.payments.index'), route('billing.obligations.show', $obligation)];
        $count = function (string $url): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get($url)->assertOk();

            return count(DB::getQueryLog());
        };
        $count($urls[0]);
        $before = array_map($count, $urls);

        foreach (range(1, 4) as $n) {
            $this->actingAs($this->billing)->obligation(['client_id' => Client::factory()->create()->id]);
            $this->confirmed(['allocations' => [$obligation->id => '10']]);
        }

        $this->assertSame($before, array_map($count, $urls));
    }
}
