<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\ClientStatus;
use App\Enums\PlanStatus;
use App\Enums\SubscriptionEventStatus;
use App\Enums\SubscriptionStatus;
use App\Enums\SubscriptionTermsStatus;
use App\Models\Plan;
use App\Models\SubscriptionEvent;
use LogicException;

/**
 * Cambios de plan, precio y límites, historial y avisos (Paso 7).
 */
class SubscriptionTermsTest extends SubscriptionTestCase
{
    // ── Cambio de plan ───────────────────────────────────────────────

    public function test_an_upgrade_applies_immediately_without_moving_the_period()
    {
        $subscription = $this->active();

        $this->changePlan($subscription, ['reason' => ''])->assertSessionHasErrors('reason');
        $this->changePlan($subscription)->assertSessionHasNoErrors();

        $subscription->refresh();
        $this->assertSame([$this->pro->id, '200.00', '2026-02-14'], [$subscription->plan_id, $subscription->price, $subscription->period_ends_on->toDateString()]);
        $this->assertSame('20.00', $subscription->limits()->sole()->value);

        [$old, $new] = $subscription->histories()->orderBy('version')->get()->all();
        $this->assertSame([SubscriptionTermsStatus::Replaced, 'Básico', '2026-01-15'], [$old->status, $old->planName(), $old->ended_on->toDateString()]);
        $this->assertSame([SubscriptionTermsStatus::Current, 'Pro', 'mejora'], [$new->status, $new->planName(), $new->change_type->value]);

        $log = $subscription->auditLogs()->where('event', 'terms_changed')->sole();
        $this->assertSame(['plan' => 'Básico', 'price' => '100.00 BOB', 'Usuarios' => '5 usuarios'], $log->old_values);
    }

    public function test_a_downgrade_waits_for_the_renewal_and_keeps_the_reduced_limit_pending()
    {
        $subscription = $this->active(['plan_id' => $this->pro->id, 'price' => '200']);

        $this->changePlan($subscription, ['plan_id' => $this->basic->id, 'price' => '100'])->assertSessionHasNoErrors();
        $scheduled = $subscription->scheduledTerms()->sole();
        $this->assertSame(['reduccion', '2026-02-15'], [$scheduled->change_type->value, $scheduled->effective_on->toDateString()]);
        $this->assertSame($this->pro->id, $subscription->refresh()->plan_id);

        // Solo puede haber uno programado.
        $this->changePlan($subscription, ['plan_id' => $this->basic->id, 'price' => '100'])->assertSessionHasErrors('record');

        // Renovar por adelantado cobra el precio nuevo, pero no adelanta el cambio.
        $this->travelTo('2026-02-10');
        $this->renew($subscription)->assertSessionHasNoErrors();
        $this->assertSame('100.00', $subscription->renewals()->latest('number')->first()->amount);
        $this->assertSame($this->pro->id, $subscription->refresh()->plan_id);
        $this->post(route('subscriptions.scheduled.discard', $subscription))->assertSessionHasErrors('record');

        $this->travelTo('2026-02-15 00:10:00');
        $this->sync();
        $subscription->refresh();
        $this->assertSame([$this->basic->id, SubscriptionStatus::Active], [$subscription->plan_id, $subscription->status]);

        $limit = $subscription->limits()->sole();
        $this->assertSame(['20.00', '5.00'], [$limit->value, $limit->pending_value]);
    }

    public function test_a_scheduled_change_without_renewal_never_applies_and_can_be_discarded()
    {
        $subscription = $this->active(['plan_id' => $this->pro->id, 'price' => '200']);
        $this->changePlan($subscription, ['plan_id' => $this->basic->id, 'price' => '100']);

        $this->travelTo('2026-02-16');
        $this->sync();
        $this->assertSame([$this->pro->id, SubscriptionStatus::Grace], [$subscription->refresh()->plan_id, $subscription->status]);

        $this->post(route('subscriptions.scheduled.discard', $subscription))->assertSessionHasNoErrors();
        $this->assertSame(SubscriptionTermsStatus::Discarded, $subscription->histories()->latest('version')->first()->status);

        $this->renew($subscription)->assertSessionHasNoErrors();
        $this->assertSame('200.00', $subscription->renewals()->latest('number')->first()->amount);
    }

    public function test_changing_the_billing_period_waits_for_the_renewal_and_restarts_the_reference_day()
    {
        $subscription = $this->active();

        // Más caro por mes, pero cambia de mensual a anual.
        $this->changePlan($subscription, ['billing_period' => 'anual', 'price' => '2000'])->assertSessionHasNoErrors();
        $this->assertNotNull($subscription->scheduledTerms()->first());

        $this->travelTo('2026-02-15');
        $this->renew($subscription)->assertSessionHasNoErrors();
        $subscription->refresh();
        $this->assertSame(['2026-02-15', '2027-02-14', $this->pro->id], [
            $subscription->anchor_on->toDateString(), $subscription->period_ends_on->toDateString(), $subscription->plan_id,
        ]);
    }

    public function test_plan_changes_are_validated()
    {
        $subscription = $this->active();
        $foreign = Plan::factory()->status(PlanStatus::Active)->create(['is_public' => true]);

        $this->changePlan($subscription, ['plan_id' => $foreign->id, 'price' => '100'])->assertSessionHasErrors('plan_id');
        $this->changePlan($subscription, ['price' => '150'])->assertSessionHasErrors('price_reason');

        $this->pro->forceFill(['is_public' => false])->save();
        $this->changePlan($subscription)->assertSessionHasErrors('plan_id');

        $this->assertSame(1, $subscription->histories()->count());
    }

    public function test_a_pending_subscription_changes_directly()
    {
        $subscription = $this->pending(['plan_id' => $this->pro->id, 'price' => '200']);

        $this->changePlan($subscription, ['plan_id' => $this->basic->id, 'price' => '100'])->assertSessionHasNoErrors();

        $limit = $subscription->limits()->sole();
        $this->assertSame([$this->basic->id, '5.00', null], [$subscription->refresh()->plan_id, $limit->value, $limit->pending_value]);
        $this->assertSame(0, $subscription->events()->count());
    }

    // ── Precio ───────────────────────────────────────────────────────

    public function test_a_price_change_keeps_the_contracted_terms_and_starts_at_the_renewal()
    {
        $subscription = $this->active();
        $this->basic->planLimits()->update(['value' => 1]); // El plan cambió después.

        $this->post(route('subscriptions.price', $subscription), ['price' => '100', 'reason' => 'x'])->assertSessionHasErrors('price');
        $this->post(route('subscriptions.price', $subscription), ['price' => '90', 'reason' => 'Fidelidad'])->assertSessionHasNoErrors();
        $this->assertSame('100.00', $subscription->refresh()->price);

        $this->travelTo('2026-02-15');
        $this->renew($subscription)->assertSessionHasNoErrors();

        $this->assertSame('90.00', $subscription->refresh()->price);
        $this->assertSame(['5.00', null], [$subscription->limits()->sole()->value, $subscription->limits()->sole()->pending_value]);
    }

    // ── Límites ──────────────────────────────────────────────────────

    public function test_limit_increases_apply_now_and_reductions_need_a_usage_check()
    {
        $subscription = $this->active();
        $adjust = fn (array $limit) => $this->post(route('subscriptions.limits', $subscription), ['limits' => ['usuarios' => $limit], 'reason' => 'Acuerdo']);

        $adjust(['is_unlimited' => false, 'value' => '2.5'])->assertSessionHasErrors('limits.usuarios.value');
        $adjust(['is_unlimited' => false, 'value' => ''])->assertSessionHasErrors('limits.usuarios.value');
        $adjust(['is_unlimited' => false, 'value' => '5'])->assertSessionHasErrors('limits');

        $adjust(['is_unlimited' => false, 'value' => '8'])->assertSessionHasNoErrors();
        $limit = $subscription->limits()->sole();
        $this->assertSame(['8.00', null], [$limit->value, $limit->pending_value]);

        $adjust(['is_unlimited' => true, 'value' => ''])->assertSessionHasNoErrors();
        $this->assertTrue($limit->refresh()->is_unlimited);

        $adjust(['is_unlimited' => false, 'value' => '3'])->assertSessionHasNoErrors();
        $limit->refresh();
        $this->assertSame([true, '3.00'], [$limit->is_unlimited, $limit->pending_value]);

        $confirm = fn (string $usage) => $this->post(route('subscriptions.limits.confirm', [$subscription, $limit]), ['usage' => $usage]);
        $confirm('6')->assertSessionHasErrors('usage');
        $this->assertTrue($limit->refresh()->is_unlimited);

        $confirm('3')->assertSessionHasNoErrors();
        $limit->refresh();
        $this->assertSame([false, '3.00', null], [$limit->is_unlimited, $limit->value, $limit->pending_value]);
        $confirm('1')->assertSessionHasErrors('record');

        // El límite de otra suscripción no se puede tocar.
        $other = $this->active(['tenant_name' => 'Otra']);
        $this->post(route('subscriptions.limits.confirm', [$other, $limit]), ['usage' => '1'])->assertNotFound();
    }

    // ── Integridad del historial ─────────────────────────────────────

    public function test_contracted_terms_cannot_be_rewritten()
    {
        $terms = $this->active()->currentTerms()->sole();

        $this->expectException(LogicException::class);
        $terms->update(['price' => '1.00']);
    }

    public function test_registered_periods_cannot_be_rewritten()
    {
        $period = $this->active()->renewals()->sole();

        $this->expectException(LogicException::class);
        $period->update(['amount' => '1.00']);
    }

    // ── Avisos para las aplicaciones ─────────────────────────────────

    public function test_events_are_ordered_and_carry_no_personal_data()
    {
        $subscription = $this->active();
        $this->changePlan($subscription);
        $this->post(route('subscriptions.suspend', $subscription), ['reason' => 'Motivo interno']);

        $events = $subscription->events()->orderBy('sequence')->get();
        $this->assertSame([1, 2, 3], $events->pluck('sequence')->all());
        $this->assertSame(3, $events->pluck('uuid')->unique()->count());

        $payload = $events->last()->payload;
        $this->assertSame([$subscription->uuid, 'suspendida', false], [$payload['subscription']['id'], $payload['subscription']['status'], $payload['subscription']['access']]);
        $this->assertSame($events->last()->uuid, $payload['event_id']);
        $this->assertSame(['key' => 'usuarios', 'unlimited' => false, 'value' => '20', 'unit' => 'usuarios'], $payload['limits'][0]);

        $json = json_encode($payload);
        foreach ([$this->client->trade_name, $this->client->tax_id, '200.00', 'Motivo interno', 'REC-001'] as $private) {
            $this->assertStringNotContainsString((string) $private, $json);
        }
    }

    public function test_delivery_failures_are_retried_and_never_touch_the_subscription()
    {
        $subscription = $this->active();
        $event = $subscription->events()->sole();
        $before = $subscription->fresh()->toArray();

        $this->assertSame(1, SubscriptionEvent::query()->due()->count());
        $event->markFailed('Tiempo de espera agotado');
        $this->assertSame(0, SubscriptionEvent::query()->due()->count());
        $this->travel(2)->minutes();
        $this->assertSame(1, SubscriptionEvent::query()->due()->count());

        foreach (range(2, 6) as $attempt) {
            $event->markFailed("Intento {$attempt}");
        }
        $this->assertSame([SubscriptionEventStatus::Failed, 6, null], [$event->status, $event->attempts, $event->next_attempt_at]);
        $this->assertSame($before, $subscription->fresh()->toArray());

        $event->markDelivered();
        $event->markDelivered();
        $event->markFailed('Respuesta tardía');
        $this->assertSame([SubscriptionEventStatus::Delivered, 7], [$event->fresh()->status, $event->fresh()->attempts]);
    }

    public function test_a_failed_operation_leaves_no_trace()
    {
        $subscription = $this->active();
        $this->payNext($subscription);
        $counts = fn () => [$subscription->events()->count(), $subscription->auditLogs()->count(), $subscription->renewals()->count()];
        $before = $counts();

        $this->client->forceFill(['status' => ClientStatus::Suspended])->save();
        $this->travelTo('2026-02-16');
        $this->post(route('subscriptions.renew', $subscription), ['expected_end' => '2026-02-14', ...self::PAID])->assertSessionHasErrors('record');

        $this->assertSame($before, $counts());
    }
}
