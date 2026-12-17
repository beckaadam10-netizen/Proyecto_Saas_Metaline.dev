<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\BillingPeriod;
use App\Enums\PlanFeatureMode;
use App\Enums\PlanStatus;
use App\Enums\Role;
use App\Models\Client;
use App\Models\FinancialObligation;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Plan;
use App\Models\ProductLimit;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Billing\PaymentService;
use App\Services\Subscriptions\SubscriptionChargeService;
use App\Support\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Escenario común: un cliente activo y dos planes del mismo producto.
 *
 * Básico: 100 al mes / 1000 al año, 5 usuarios.
 * Pro: 200 al mes / 2000 al año, 20 usuarios.
 */
abstract class SubscriptionTestCase extends TestCase
{
    use RefreshDatabase;

    protected const PAID = ['backing' => 'pagado'];

    protected User $billing;

    protected Client $client;

    protected Plan $basic;

    protected Plan $pro;

    protected ProductLimit $users;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-01-15 10:00:00');

        $this->billing = User::factory()->role(Role::Billing)->create();
        $this->actingAs($this->billing);
        $this->client = Client::factory()->create();

        $this->basic = Plan::factory()->status(PlanStatus::Active)->withPrice('1000.00', BillingPeriod::Annual)
            ->create(['name' => 'Básico', 'is_public' => true]);
        $this->pro = Plan::factory()->withPrice('200.00')->withPrice('2000.00', BillingPeriod::Annual)
            ->create(['product_id' => $this->basic->product_id, 'name' => 'Pro', 'status' => PlanStatus::Active, 'is_public' => true, 'position' => 2]);

        $feature = $this->basic->planFeatures()->sole();
        $this->pro->planFeatures()->create(['feature_id' => $feature->feature_id, 'mode' => PlanFeatureMode::Included]);

        $this->users = ProductLimit::factory()->for($this->basic->product, 'product')
            ->create(['name' => 'Usuarios', 'key' => 'usuarios', 'unit' => 'usuarios', 'allows_unlimited' => true]);
        $this->basic->planLimits()->create(['limit_id' => $this->users->id, 'value' => 5]);
        $this->pro->planLimits()->create(['limit_id' => $this->users->id, 'value' => 20]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function contract(array $overrides = []): array
    {
        return [
            'client_id' => $this->client->id,
            'plan_id' => $this->basic->id,
            'billing_period' => 'mensual',
            'tenant_name' => 'Estudio Vidal',
            'price' => '100',
            'contracted_on' => today()->toDateString(),
            'grace_days' => 7,
            ...$overrides,
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function pending(array $overrides = []): Subscription
    {
        $this->post(route('subscriptions.store'), $this->contract($overrides))->assertSessionHasNoErrors();

        return Subscription::query()->latest('id')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function active(array $overrides = []): Subscription
    {
        $subscription = $this->pending($overrides);
        $this->payNext($subscription);
        $this->post(route('subscriptions.activate', $subscription), ['starts_on' => today()->toDateString(), ...self::PAID])
            ->assertSessionHasNoErrors();

        return $subscription->refresh();
    }

    protected function nextCharge(Subscription $subscription): ?FinancialObligation
    {
        return app(SubscriptionChargeService::class)->next($subscription->refresh());
    }

    /**
     * Registra y confirma el pago del próximo período, si corresponde.
     */
    protected function payNext(Subscription $subscription, ?string $amount = null): ?Payment
    {
        $this->post(route('subscriptions.charge', $subscription));
        $charge = $this->nextCharge($subscription);

        if ($charge === null || $charge->balanceCents() === 0) {
            return null;
        }

        $amount ??= Money::fromCents($charge->balanceCents());
        $method = PaymentMethod::query()->firstOrCreate(['name' => 'Efectivo'], ['type' => 'efectivo', 'requires_reference' => false]);
        $payments = app(PaymentService::class);
        $payment = $payments->register($charge->client_id, [
            'payment_method_id' => $method->id, 'service_type' => 'suscripcion', 'concept' => 'Pago', 'currency' => $charge->currency->value,
            'amount' => $amount, 'paid_on' => today()->toDateString(), 'reference' => 'REC-001',
        ], [$charge->id => $amount], (string) Str::uuid(), $this->billing);

        // La referencia se repite entre pagos de prueba.
        $payment->forceFill(['reference_key' => null])->save();
        $payments->confirm($payment, $this->billing);

        return $payment->refresh();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function renew(Subscription $subscription, array $overrides = [])
    {
        $this->payNext($subscription);

        return $this->post(route('subscriptions.renew', $subscription), [
            'expected_end' => $subscription->refresh()->period_ends_on?->toDateString(),
            ...self::PAID,
            ...$overrides,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function changePlan(Subscription $subscription, array $overrides = [])
    {
        return $this->post(route('subscriptions.plan.update', $subscription), [
            'plan_id' => $this->pro->id, 'billing_period' => 'mensual', 'price' => '200', 'reason' => 'Creció el equipo', ...$overrides,
        ]);
    }

    protected function sync(): void
    {
        $this->artisan('metaline:vencer-suscripciones')->assertSuccessful();
    }
}
