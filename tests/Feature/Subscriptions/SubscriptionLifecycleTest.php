<?php

namespace Tests\Feature\Subscriptions;

use App\Enums\BillingPeriod;
use App\Enums\ClientStatus;
use App\Enums\Role;
use App\Enums\SubscriptionStatus;
use App\Models\Client;
use App\Models\Subscription;
use App\Models\User;
use App\Support\SubscriptionPeriod;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;

/**
 * Contratación, estados, períodos, vencimientos y permisos (Paso 7).
 */
class SubscriptionLifecycleTest extends SubscriptionTestCase
{
    // ── Permisos ─────────────────────────────────────────────────────

    public function test_support_can_view_but_not_modify()
    {
        $subscription = $this->active();
        $limit = $subscription->limits()->sole();
        $this->actingAs(User::factory()->role(Role::Support)->create());

        $this->get(route('subscriptions.index'))->assertOk();
        $this->get(route('subscriptions.show', $subscription))->assertOk();

        $this->get(route('subscriptions.create'))->assertForbidden();
        $this->get(route('subscriptions.plan.edit', $subscription))->assertForbidden();
        $this->put(route('subscriptions.update', $subscription), [])->assertForbidden();
        $this->post(route('subscriptions.limits.confirm', [$subscription, $limit]), [])->assertForbidden();

        foreach (['store', 'activate', 'renew', 'charge', 'suspend', 'reactivate', 'cancel', 'plan.update', 'price', 'limits', 'scheduled.discard'] as $name) {
            $this->post(route("subscriptions.{$name}", $subscription), [])->assertForbidden();
        }

        auth()->logout();
        $this->get(route('subscriptions.index'))->assertRedirect(route('login'));
    }

    // ── Contratación ─────────────────────────────────────────────────

    public function test_contracting_creates_a_pending_subscription_with_a_copy_of_the_plan()
    {
        $subscription = $this->pending();

        $this->assertSame('SUS-000001', $subscription->code);
        $this->assertSame(SubscriptionStatus::Pending, $subscription->status);
        $this->assertNull($subscription->period_ends_on);
        $this->assertNotSame($subscription->uuid, $subscription->tenant_uuid);

        $terms = $subscription->currentTerms()->sole();
        $this->assertSame(['Básico', '100.00', 1], [$terms->planName(), $terms->price, $terms->version]);
        $this->assertSame('5.00', $subscription->limits()->sole()->value);

        // La aplicación SaaS no sabe nada hasta que se activa.
        $this->assertSame(0, $subscription->events()->count());
    }

    public function test_later_changes_to_the_plan_do_not_alter_what_was_contracted()
    {
        $subscription = $this->active();

        $this->actingAs(User::factory()->role(Role::Admin)->create());
        $this->put(route('plans.update', $this->basic), ['name' => 'Inicial', 'currency' => 'BOB'])->assertSessionHasNoErrors();
        $this->post(route('plans.prices.store', $this->basic), ['billing_period' => 'mensual', 'amount' => '999', 'reason' => 'Alza'])->assertSessionHasNoErrors();
        $this->put(route('plans.limits.update', $this->basic), ['limits' => [$this->users->id => ['is_unlimited' => false, 'value' => 1]]])->assertSessionHasNoErrors();

        $this->get(route('subscriptions.show', $subscription))->assertInertia(fn (Assert $page) => $page
            ->where('subscription.plan.name', 'Básico')
            ->where('subscription.price', 100)
            ->where('limits.0.value', 5));

        // Ni siquiera al renovar.
        $this->travelTo('2026-02-10');
        $this->renew($subscription)->assertSessionHasNoErrors();
        $this->assertSame('100.00', $subscription->renewals()->latest('number')->first()->amount);
    }

    public function test_contract_data_is_validated()
    {
        $post = fn (array $data) => $this->post(route('subscriptions.store'), $this->contract($data));

        $post(['client_id' => 99, 'plan_id' => 99, 'billing_period' => 'diario', 'tenant_name' => '', 'price' => '-1', 'contracted_on' => '2026-01-16', 'grace_days' => 28])
            ->assertSessionHasErrors(['client_id', 'plan_id', 'billing_period', 'tenant_name', 'price', 'contracted_on', 'grace_days']);

        // Un precio distinto al de lista exige motivo.
        $post(['price' => '80'])->assertSessionHasErrors('price_reason');

        $post(['client_id' => Client::factory()->status(ClientStatus::Suspended)->create()->id])->assertSessionHasErrors('client_id');

        $this->basic->forceFill(['is_public' => false])->save();
        $post([])->assertSessionHasErrors('plan_id');

        $this->assertSame(0, Subscription::count());

        $this->basic->forceFill(['is_public' => true])->save();
        $post(['price' => '80', 'price_reason' => 'Cliente fundador'])->assertSessionHasNoErrors();
        $this->assertSame('80.00', Subscription::sole()->price);
    }

    public function test_the_same_company_cannot_contract_a_product_twice()
    {
        $first = $this->active();

        // Da igual el plan, las mayúsculas, los acentos o los espacios.
        $this->post(route('subscriptions.store'), $this->contract(['tenant_name' => '  ESTUDIO vidál ', 'plan_id' => $this->pro->id, 'price' => '200']))
            ->assertSessionHasErrors('tenant_name');

        // Otra empresa del mismo cliente sí.
        $other = $this->pending(['tenant_name' => 'Sucursal Norte']);
        $this->put(route('subscriptions.update', $other), ['tenant_name' => 'Estudio Vidal', 'grace_days' => 7])
            ->assertSessionHasErrors('tenant_name');

        $this->post(route('subscriptions.cancel', $first), ['reason' => 'Cierre', 'password' => 'password'])->assertSessionHasNoErrors();
        $this->post(route('subscriptions.store'), $this->contract())->assertSessionHasNoErrors();
    }

    // ── Activación y respaldo del pago ───────────────────────────────

    public function test_activation_requires_a_verified_payment_or_an_authorization()
    {
        $subscription = $this->pending();
        $activate = fn (array $data) => $this->post(route('subscriptions.activate', $subscription), ['starts_on' => '2026-01-15', ...$data]);

        $activate([])->assertSessionHasErrors('backing');
        // Declarar que está pagado no basta.
        $activate(['backing' => 'pagado'])->assertSessionHasErrors('backing');
        // Facturación no puede autorizar sin pago.
        $activate(['backing' => 'autorizado', 'authorization_reason' => 'Convenio'])->assertSessionHasErrors('backing');
        $this->assertSame(SubscriptionStatus::Pending, $subscription->fresh()->status);

        $admin = User::factory()->role(Role::Admin)->create();
        $this->actingAs($admin);
        $activate(['backing' => 'autorizado'])->assertSessionHasErrors('authorization_reason');
        $activate(['backing' => 'autorizado', 'authorization_reason' => 'Convenio'])->assertSessionHasNoErrors();

        $subscription->refresh();
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);
        $this->assertSame('2026-02-14', $subscription->period_ends_on->toDateString());

        $period = $subscription->renewals()->sole();
        $this->assertSame(['autorizado', 'Convenio', null, $admin->id], [
            $period->backing->value, $period->authorization_reason, $period->payment_reference, $period->confirmed_by,
        ]);

        $activate(self::PAID)->assertSessionHasErrors('record');
    }

    public function test_activation_rejects_periods_that_already_ended_and_inactive_clients()
    {
        $subscription = $this->pending();

        $this->post(route('subscriptions.activate', $subscription), ['starts_on' => '2025-11-01', ...self::PAID])->assertSessionHasErrors('starts_on');

        $this->client->forceFill(['status' => ClientStatus::Inactive])->save();
        $this->post(route('subscriptions.activate', $subscription), ['starts_on' => '2026-01-15', ...self::PAID])->assertSessionHasErrors('record');
        $this->assertSame(0, $subscription->renewals()->count());
    }

    // ── Cálculo de períodos ──────────────────────────────────────────

    public function test_periods_keep_the_contract_day_even_after_short_months()
    {
        $anchor = Date::parse('2026-01-31');
        $start = $anchor;
        $ends = [];

        for ($i = 0; $i < 4; $i++) {
            $end = SubscriptionPeriod::endFor($anchor, $start, BillingPeriod::Monthly);
            $ends[] = $end->toDateString();
            $start = $end->addDay();
        }

        // 28 feb, 31 mar, 30 abr y 31 may son los inicios siguientes.
        $this->assertSame(['2026-02-27', '2026-03-30', '2026-04-29', '2026-05-30'], $ends);
        $this->assertSame('2028-02-28', SubscriptionPeriod::endFor(Date::parse('2027-02-28')->addDay(), Date::parse('2027-03-01'), BillingPeriod::Annual)->addDay(-1)->toDateString());
    }

    // ── Vencimiento ──────────────────────────────────────────────────

    public function test_an_unrenewed_subscription_goes_through_grace_and_then_expires()
    {
        $subscription = $this->active(); // Cubierta hasta el 14 de febrero, incluido.

        $this->travelTo('2026-02-14 23:59:00');
        $this->sync();
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);

        $this->travelTo('2026-02-15 00:05:00');
        $this->sync();
        $this->assertSame(SubscriptionStatus::Grace, $subscription->fresh()->status);
        $this->assertSame('2026-02-21', $subscription->fresh()->grace_ends_on->toDateString());

        $this->travelTo('2026-02-21 23:00:00');
        $this->sync();
        $this->assertSame(SubscriptionStatus::Grace, $subscription->fresh()->status);

        $this->travelTo('2026-02-22 00:05:00');
        $this->sync();
        $this->sync(); // Repetir no hace nada.
        $this->assertSame(SubscriptionStatus::Expired, $subscription->fresh()->status);

        $this->assertSame(
            ['subscription.activated', 'subscription.grace_started', 'subscription.expired'],
            $subscription->events()->orderBy('sequence')->pluck('type')->map->value->all(),
        );

        // Nunca cancela ni suspende sola, por mucho tiempo que pase.
        $this->travelTo('2027-06-01');
        $this->sync();
        $this->assertSame(SubscriptionStatus::Expired, $subscription->fresh()->status);
    }

    public function test_without_grace_or_after_a_long_outage_it_expires_directly()
    {
        $noGrace = $this->active(['grace_days' => 0]);
        $late = $this->active(['tenant_name' => 'Otra']);

        $this->travelTo('2026-02-15');
        $this->sync();
        $this->assertSame([SubscriptionStatus::Expired, SubscriptionStatus::Grace], [$noGrace->fresh()->status, $late->fresh()->status]);

        $third = $this->active(['tenant_name' => 'Tercera']);
        $this->travelTo('2026-06-01');
        $this->sync();
        $this->assertSame(SubscriptionStatus::Expired, $third->fresh()->status);
    }

    public function test_extending_grace_updates_the_deadline()
    {
        $subscription = $this->active();
        $this->travelTo('2026-02-16');
        $this->sync();

        $this->put(route('subscriptions.update', $subscription), ['tenant_name' => 'Estudio Vidal', 'grace_days' => 20])->assertSessionHasNoErrors();
        $this->assertSame('2026-03-06', $subscription->fresh()->grace_ends_on->toDateString());

        $this->put(route('subscriptions.update', $subscription), ['tenant_name' => 'Estudio Vidal', 'grace_days' => 1])->assertSessionHasNoErrors();
        $this->assertSame(SubscriptionStatus::Expired, $subscription->fresh()->status);
    }

    // ── Renovación ───────────────────────────────────────────────────

    public function test_renewing_before_expiry_or_in_grace_continues_the_period()
    {
        $subscription = $this->active();

        $this->travelTo('2026-02-01');
        $this->renew($subscription)->assertSessionHasNoErrors();
        $this->assertSame('2026-03-14', $subscription->refresh()->period_ends_on->toDateString());

        // En gracia tampoco se regalan días.
        $this->travelTo('2026-03-18');
        $this->sync();
        $this->renew($subscription)->assertSessionHasNoErrors();
        $subscription->refresh();
        $this->assertSame([SubscriptionStatus::Active, '2026-03-15', '2026-04-14', null], [
            $subscription->status, $subscription->period_starts_on->toDateString(), $subscription->period_ends_on->toDateString(), $subscription->grace_ends_on,
        ]);
        $this->assertSame([1, 2, 3], $subscription->renewals()->orderBy('number')->pluck('number')->all());
    }

    public function test_a_double_submission_does_not_renew_twice()
    {
        $subscription = $this->active();
        $this->travelTo('2026-02-10');
        $this->payNext($subscription);
        $data = ['expected_end' => '2026-02-14', ...self::PAID];

        $this->post(route('subscriptions.renew', $subscription), $data)->assertSessionHasNoErrors();
        $this->post(route('subscriptions.renew', $subscription), $data)->assertSessionHasErrors('record');

        $this->assertSame(2, $subscription->renewals()->count());
    }

    public function test_renewal_is_only_open_close_to_the_expiry()
    {
        $subscription = $this->active(['billing_period' => 'anual', 'price' => '1000']);
        $this->assertSame('2027-01-14', $subscription->period_ends_on->toDateString());

        $this->renew($subscription)->assertSessionHasErrors('record');

        $this->travelTo('2026-12-15');
        $this->renew($subscription)->assertSessionHasNoErrors();
        $this->assertSame('2028-01-14', $subscription->refresh()->period_ends_on->toDateString());
    }

    public function test_an_expired_subscription_resumes_on_the_chosen_date()
    {
        $subscription = $this->active();
        $this->travelTo('2026-04-20');

        // La tarea no corrió: la operación igual detecta que está vencida.
        $this->renew($subscription)->assertSessionHasErrors('starts_on');
        $this->renew($subscription, ['starts_on' => '2026-04-21'])->assertSessionHasErrors('starts_on');
        $this->renew($subscription, ['starts_on' => '2026-02-10'])->assertSessionHasErrors('starts_on');
        $this->renew($subscription, ['starts_on' => '2026-02-20'])->assertSessionHasErrors('starts_on'); // Ya habría terminado.
        $this->renew($subscription, ['starts_on' => '2026-04-20'])->assertSessionHasNoErrors();

        $subscription->refresh();
        $this->assertSame([SubscriptionStatus::Active, '2026-04-20', '2026-05-19'], [
            $subscription->status, $subscription->anchor_on->toDateString(), $subscription->period_ends_on->toDateString(),
        ]);
    }

    // ── Suspensión, reactivación y cancelación ───────────────────────

    public function test_suspending_and_reactivating()
    {
        $subscription = $this->active();

        $this->post(route('subscriptions.suspend', $subscription), [])->assertSessionHasErrors('reason');
        $this->post(route('subscriptions.suspend', $subscription), ['reason' => 'Uso indebido'])->assertSessionHasNoErrors();
        $this->assertSame(SubscriptionStatus::Suspended, $subscription->fresh()->status);

        $this->post(route('subscriptions.reactivate', $subscription))->assertSessionHasNoErrors();
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);

        // Con el período terminado, reactivar exige renovar.
        $this->post(route('subscriptions.suspend', $subscription), ['reason' => 'Otra vez']);
        $this->travelTo('2026-03-01');
        $this->sync();
        $this->assertSame(SubscriptionStatus::Suspended, $subscription->fresh()->status);
        $this->post(route('subscriptions.reactivate', $subscription))->assertSessionHasErrors('record');
        $this->renew($subscription, ['starts_on' => '2026-03-01'])->assertSessionHasNoErrors();
        $this->assertSame(SubscriptionStatus::Active, $subscription->fresh()->status);
    }

    public function test_invalid_transitions_are_rejected()
    {
        $pending = $this->pending();
        $this->post(route('subscriptions.suspend', $pending), ['reason' => 'x'])->assertSessionHasErrors('record');
        $this->post(route('subscriptions.reactivate', $pending))->assertSessionHasErrors('record');
        $this->renew($pending, ['expected_end' => '2026-02-14'])->assertSessionHasErrors('record');

        $this->assertSame(SubscriptionStatus::Pending, $pending->fresh()->status);
        $this->assertSame([], SubscriptionStatus::Cancelled->transitions());
        $this->assertFalse(SubscriptionStatus::Expired->canBecome(SubscriptionStatus::Suspended));
    }

    public function test_cancellation_is_final_and_keeps_the_history()
    {
        $subscription = $this->active();

        $this->post(route('subscriptions.cancel', $subscription), ['reason' => 'Cierre', 'password' => 'mala'])->assertSessionHasErrors('password');
        $this->post(route('subscriptions.cancel', $subscription), ['reason' => 'Cierre', 'password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSame(SubscriptionStatus::Cancelled, $subscription->fresh()->status);

        $this->renew($subscription)->assertSessionHasErrors('record');
        $this->changePlan($subscription)->assertSessionHasErrors('record');
        $this->put(route('subscriptions.update', $subscription), ['tenant_name' => 'X', 'grace_days' => 1])->assertSessionHasErrors('record');
        $this->post(route('subscriptions.cancel', $subscription), ['reason' => 'Otra', 'password' => 'password'])->assertSessionHasErrors('record');

        $this->assertSame([1, 1], [$subscription->renewals()->count(), $subscription->histories()->count()]);
        $this->expectException(LogicException::class);
        $subscription->delete();
    }

    public function test_a_client_with_subscriptions_cannot_be_deleted()
    {
        $client = Client::factory()->prospect()->create();
        $this->assertTrue($this->billing->can('delete', $client));

        $this->client->forceFill(['status' => ClientStatus::Prospect])->save();
        $this->assertTrue($this->billing->can('delete', $this->client));
        $this->client->forceFill(['status' => ClientStatus::Active])->save();
        $this->pending();
        $this->client->forceFill(['status' => ClientStatus::Prospect])->save();

        $this->delete(route('clients.destroy', $this->client), ['password' => 'password'])->assertForbidden();
    }

    // ── Listado y dashboard ──────────────────────────────────────────

    public function test_the_list_filters_and_the_dashboard_shows_real_data()
    {
        $this->active(['tenant_name' => 'Uno']);
        $annual = $this->active(['tenant_name' => 'Dos', 'billing_period' => 'anual', 'price' => '1000']);
        $this->travelTo('2026-02-10');
        $this->pending(['tenant_name' => 'Tres', 'plan_id' => $this->pro->id, 'price' => '200']);

        $names = fn (array $query) => collect($this->get(route('subscriptions.index', $query))->viewData('page')['props']['subscriptions']['data'])->pluck('tenantName')->sort()->values()->all();

        $this->assertSame(['Dos', 'Tres', 'Uno'], $names([]));
        $this->assertSame(['Dos'], $names(['q' => $annual->code]));
        $this->assertSame(['Dos', 'Tres', 'Uno'], $names(['cliente' => $this->client->id]));
        $this->assertSame(['Tres'], $names(['plan' => $this->pro->id]));
        $this->assertSame(['Tres'], $names(['estado' => 'pendiente']));
        $this->assertSame(['Uno'], $names(['vencimiento' => 'proximas']));
        $this->assertSame([], $names(['vencimiento' => 'atencion']));
        $this->get(route('subscriptions.index', ['estado' => 'raro']))->assertRedirect(route('subscriptions.index'));

        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.stats.active_subscriptions.value', 2)
            ->where('dashboard.stats.expired_subscriptions.value', 0)
            ->has('dashboard.charts.subscriptions_by_status.segments', 2)
            ->has('dashboard.tables.upcoming_renewals.rows', 1)
            ->where('dashboard.tables.upcoming_renewals.rows.0.daysLeft', 4)
            ->where('dashboard.alerts.0.key', 'expired_subscriptions')
            ->where('dashboard.alerts.0.severity', 'warning'));

        $this->travelTo('2026-03-01');
        $this->sync();
        $this->assertSame(['Uno'], $names(['vencimiento' => 'atencion']));
        $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.stats.expired_subscriptions.value', 1)
            ->where('dashboard.alerts.0.severity', 'danger'));
    }

    public function test_the_screens_do_not_run_n_plus_one_queries()
    {
        $subscription = $this->active();
        $urls = [route('subscriptions.index'), route('clients.show', $this->client)];
        $count = function (string $url): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get($url)->assertOk();

            return count(DB::getQueryLog());
        };

        $count($urls[0]);
        $before = array_map($count, $urls);

        foreach (range(1, 4) as $n) {
            $this->active(['tenant_name' => "Empresa {$n}"]);
        }

        $this->assertSame($before, array_map($count, $urls));
        $this->assertNotNull($subscription->fresh());
    }
}
