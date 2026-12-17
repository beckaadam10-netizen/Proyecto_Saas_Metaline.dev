<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\ObligationStatus;
use App\Enums\Role;
use App\Enums\SubscriptionStatus;
use App\Models\FinancialObligation;
use App\Models\User;
use App\Services\Billing\PaymentService;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Cobro de cada período y su relación con la activación y la renovación
 * (Paso 9, entrega 2).
 */
class SubscriptionChargesTest extends SubscriptionTestCase
{
    private function admin(): static
    {
        return $this->actingAs(User::factory()->role(Role::Admin)->create());
    }

    private function index(array $query): array
    {
        return collect($this->get(route('subscriptions.index', $query))->viewData('page')['props']['subscriptions']['data'])->pluck('code')->all();
    }

    public function test_contracting_charges_the_first_period_and_only_a_full_confirmed_payment_activates_it()
    {
        $subscription = $this->pending();
        $charge = $this->nextCharge($subscription);

        $this->assertSame(['100.00', 'BOB', '2026-01-22', $this->client->id], [$charge->amount, $charge->currency->value, $charge->due_on->toDateString(), $charge->client_id]);
        $this->assertStringContainsString('SUS-000001: Básico', $charge->concept);

        $activate = fn () => $this->post(route('subscriptions.activate', $subscription), ['starts_on' => '2026-01-15', ...self::PAID]);
        $activate()->assertSessionHasErrors('backing');

        // Un pago parcial no alcanza.
        $this->payNext($subscription, '40');
        $activate()->assertSessionHasErrors(['backing' => "Falta confirmar el pago de {$charge->code}: queda un saldo de 60.00 BOB."]);

        // Pagar no activa por sí solo: queda lista.
        $payment = $this->payNext($subscription);
        $this->assertSame(SubscriptionStatus::Pending, $subscription->fresh()->status);
        $this->assertSame([$subscription->code], $this->index(['vencimiento' => 'pagadas']));
        $this->get(route('subscriptions.show', $subscription))->assertInertia(fn (Assert $page) => $page
            ->where('charge.status', 'pagada')->where('can.generateCharge', false)->where('can.authorizeUnpaid', false));

        $activate()->assertSessionHasNoErrors();
        $period = $subscription->renewals()->sole();
        $this->assertSame([$charge->id, '2026-01-15', "PAG-000001, {$payment->code}"], [$period->obligation_id, $period->paid_on->toDateString(), $period->payment_reference]);
        $this->assertSame([], $this->index(['vencimiento' => 'pagadas']));
    }

    public function test_confirming_the_payment_says_which_subscription_is_ready()
    {
        $subscription = $this->pending();
        $charge = $this->nextCharge($subscription);
        $payment = $this->payNext($subscription, '99');
        $this->assertNotNull($payment);

        $last = app(PaymentService::class)->register($this->client->id, [
            'payment_method_id' => $payment->payment_method_id, 'service_type' => 'suscripcion', 'concept' => 'Resto', 'currency' => 'BOB', 'amount' => '1', 'paid_on' => '2026-01-15',
        ], [$charge->id => '1'], '7b1cf4fc-6d2a-4a5e-9f0f-0d5b0f0a1b2c', $this->billing);

        $this->admin()->post(route('billing.payments.confirm', $last))->assertSessionHasNoErrors();
        $this->get(route('billing.payments.show', $last))->assertInertia(fn (Assert $page) => $page
            ->hasFlash('toast.message', "Pago {$last->code} confirmado. {$subscription->code} está pagada: ya puedes registrar su período."));
    }

    public function test_the_next_charge_is_generated_once_before_the_expiry()
    {
        $subscription = $this->active(); // Hasta el 14 de febrero.

        $this->travelTo('2026-02-03');
        $this->sync();
        $this->assertNull($this->nextCharge($subscription));

        $this->travelTo('2026-02-04');
        $this->sync();
        $this->sync();
        $charge = $this->nextCharge($subscription);
        $this->assertSame(['2026-02-14', null], [$charge->due_on->toDateString(), $charge->created_by]);
        $this->assertSame(2, FinancialObligation::count());

        // Generado, pero sin pagar: no se renueva y vence igual que siempre.
        $this->post(route('subscriptions.renew', $subscription), ['expected_end' => '2026-02-14', ...self::PAID])->assertSessionHasErrors('backing');
        $this->travelTo('2026-02-15');
        $this->sync();
        $this->assertSame([SubscriptionStatus::Grace, ObligationStatus::Overdue], [$subscription->fresh()->status, $this->nextCharge($subscription)->status()]);
        $this->assertSame(2, FinancialObligation::count());
    }

    public function test_a_cancelled_charge_is_not_regenerated_on_its_own()
    {
        $subscription = $this->active();
        $this->travelTo('2026-02-05');
        $this->sync();
        $first = $this->nextCharge($subscription);

        $this->admin()->post(route('billing.obligations.cancel', $first), ['reason' => 'Cortesía'])->assertSessionHasNoErrors();
        $this->sync();
        $this->assertTrue($this->nextCharge($subscription)->is($first));

        $this->post(route('subscriptions.charge', $subscription))->assertSessionHasNoErrors();
        $this->assertFalse($this->nextCharge($subscription)->is($first));
        $this->post(route('subscriptions.charge', $subscription))->assertSessionHasErrors('record');
    }

    public function test_the_charge_cannot_be_generated_too_early()
    {
        $annual = $this->active(['billing_period' => 'anual', 'price' => '1000']);

        $this->post(route('subscriptions.charge', $annual))->assertSessionHasErrors('record');
        $this->assertNull($this->nextCharge($annual));
    }

    public function test_an_unpaid_authorization_keeps_the_debt()
    {
        $subscription = $this->active();
        $this->travelTo('2026-02-10');

        $this->admin()->post(route('subscriptions.renew', $subscription), [
            'expected_end' => '2026-02-14', 'backing' => 'autorizado', 'authorization_reason' => 'Paga a fin de mes',
        ])->assertSessionHasNoErrors();

        $period = $subscription->renewals()->latest('number')->first();
        $this->assertSame(['autorizado', null, ObligationStatus::Pending], [$period->backing->value, $period->payment_reference, $period->obligation->status()]);

        // Esa cuenta ya se usó: pagarla no habilita otro período.
        $this->get(route('subscriptions.show', $subscription))->assertInertia(fn (Assert $page) => $page
            ->where('charge', null)->where('renewals.0.obligation.code', $period->obligation->code));
    }

    public function test_authorizing_a_courtesy_or_an_already_paid_period()
    {
        $subscription = $this->active();
        $this->travelTo('2026-02-10');
        $this->payNext($subscription);
        $renew = ['expected_end' => '2026-02-14', 'backing' => 'autorizado', 'authorization_reason' => 'Cortesía'];

        $this->admin()->post(route('subscriptions.renew', $subscription), $renew)->assertSessionHasErrors('backing');

        $other = $this->pending(['tenant_name' => 'Otra']);
        $this->post(route('billing.obligations.cancel', $this->nextCharge($other)), ['reason' => 'Cortesía'])->assertSessionHasNoErrors();
        $this->post(route('subscriptions.activate', $other), ['starts_on' => '2026-02-10', ...self::PAID])->assertSessionHasErrors('backing');
        $this->post(route('subscriptions.activate', $other), ['starts_on' => '2026-02-10', ...$renew])->assertSessionHasNoErrors();
        $this->assertNull($other->renewals()->sole()->obligation_id);
    }

    public function test_the_open_charge_follows_the_agreed_price_until_it_has_payments()
    {
        $subscription = $this->pending();
        $price = fn (string $amount) => $this->post(route('subscriptions.price', $subscription), ['price' => $amount, 'reason' => 'Acuerdo']);

        $price('80')->assertSessionHasNoErrors();
        $charge = $this->nextCharge($subscription);
        $this->assertSame(['80.00', 1], [$charge->amount, FinancialObligation::count()]);

        // Desde Cobros no se puede cambiar el importe.
        $this->put(route('billing.obligations.update', $charge), ['service_type' => 'suscripcion', 'concept' => 'X', 'amount' => '10', 'due_on' => '2026-01-30'])
            ->assertSessionHasErrors('amount');

        $this->payNext($subscription, '30');
        $price('70')->assertSessionHasErrors('record');
        $this->changePlan($subscription)->assertSessionHasErrors('record');
        $this->assertSame('80.00', $subscription->fresh()->price);
    }

    public function test_a_scheduled_downgrade_changes_the_next_charge_and_discarding_restores_it()
    {
        $subscription = $this->active(['plan_id' => $this->pro->id, 'price' => '200']);
        $this->travelTo('2026-02-10');
        $this->sync();
        $this->assertSame('200.00', $this->nextCharge($subscription)->amount);

        $this->changePlan($subscription, ['plan_id' => $this->basic->id, 'price' => '100'])->assertSessionHasNoErrors();
        $this->assertSame('100.00', $this->nextCharge($subscription)->amount);

        $this->post(route('subscriptions.scheduled.discard', $subscription))->assertSessionHasNoErrors();
        $this->assertSame('200.00', $this->nextCharge($subscription)->amount);
    }

    public function test_a_refund_reopens_the_debt_but_never_suspends()
    {
        $subscription = $this->pending();
        $payment = $this->payNext($subscription);
        $this->post(route('subscriptions.activate', $subscription), ['starts_on' => '2026-01-15', ...self::PAID])->assertSessionHasNoErrors();

        $this->admin()->post(route('billing.payments.void', $payment), ['reason' => 'No llegó', 'password' => 'password'])->assertSessionHasNoErrors();

        $this->sync();
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
        $this->assertSame(ObligationStatus::Pending, $subscription->renewals()->sole()->obligation->status());
    }

    public function test_cancelling_closes_the_unpaid_charge_and_is_blocked_when_it_has_payments()
    {
        $cancel = fn ($subscription) => $this->post(route('subscriptions.cancel', $subscription), ['reason' => 'Cierre', 'password' => 'password']);

        $unpaid = $this->pending();
        $cancel($unpaid)->assertSessionHasNoErrors();
        $this->assertSame(ObligationStatus::Cancelled, $this->nextCharge($unpaid)->status());

        $paid = $this->pending(['tenant_name' => 'Otra']);
        $this->payNext($paid);
        $cancel($paid)->assertSessionHasErrors('record');
        $this->assertSame(SubscriptionStatus::Pending, $paid->fresh()->status);
    }

    public function test_support_does_not_see_charges()
    {
        $subscription = $this->active();
        $this->travelTo('2026-02-10');
        $this->sync();

        $this->actingAs(User::factory()->role(Role::Support)->create());
        $this->get(route('subscriptions.show', $subscription))->assertInertia(fn (Assert $page) => $page
            ->where('charge', null)->where('renewals.0.obligation', null)->where('can.registerPayment', false));
        $this->get(route('clients.show', $this->client))->assertInertia(fn (Assert $page) => $page->where('account', null));
    }
}
