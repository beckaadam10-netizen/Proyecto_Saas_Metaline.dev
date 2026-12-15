<?php

namespace Tests\Feature\Plans;

use App\Enums\BillingPeriod;
use App\Enums\PlanStatus;
use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Models\Plan;
use App\Models\PlanPrice;
use App\Models\ProductFeature;
use App\Models\ProductLimit;
use App\Models\SaasProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;
use Tests\TestCase;

/**
 * Planes: permisos, ficha, precios, estado, publicación, orden, listado y
 * comparación (Paso 6).
 */
class PlanManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->role(Role::Admin)->create();
        $this->actingAs($this->admin);
    }

    // ── Permisos ─────────────────────────────────────────────────────

    public function test_support_and_billing_can_view_but_not_modify()
    {
        $plan = Plan::factory()->withPrice()->create();
        $price = $plan->prices()->sole();
        $limit = ProductLimit::factory()->for($plan->product, 'product')->create();

        foreach ([Role::Support, Role::Billing] as $role) {
            $this->actingAs(User::factory()->role($role)->create());

            $this->get(route('plans.index'))->assertOk();
            $this->get(route('plans.show', $plan))->assertOk();
            $this->get(route('plans.compare', ['producto' => $plan->product_id]))->assertOk();

            $this->get(route('plans.create'))->assertForbidden();
            $this->post(route('plans.store'), [])->assertForbidden();
            $this->get(route('plans.edit', $plan))->assertForbidden();
            $this->put(route('plans.update', $plan), [])->assertForbidden();
            $this->patch(route('plans.status', $plan), ['status' => 'activo'])->assertForbidden();
            $this->patch(route('plans.visibility', $plan), ['is_public' => true])->assertForbidden();
            $this->patch(route('plans.move', $plan), ['direction' => 'subir'])->assertForbidden();
            $this->delete(route('plans.destroy', $plan), ['password' => 'password'])->assertForbidden();
            $this->post(route('plans.prices.store', $plan), [])->assertForbidden();
            $this->patch(route('plans.prices.retire', [$plan, $price]))->assertForbidden();
            $this->get(route('plans.features.edit', $plan))->assertForbidden();
            $this->put(route('plans.features.update', $plan), ['features' => []])->assertForbidden();
            $this->get(route('plans.limits.edit', $plan))->assertForbidden();
            $this->put(route('plans.limits.update', $plan), ['limits' => []])->assertForbidden();

            $this->post(route('products.limits.store', $plan->product), [])->assertForbidden();
            $this->put(route('products.limits.update', [$plan->product, $limit]), [])->assertForbidden();
            $this->patch(route('products.limits.move', [$plan->product, $limit]), ['direction' => 'subir'])->assertForbidden();
            $this->delete(route('products.limits.destroy', [$plan->product, $limit]))->assertForbidden();
        }

        auth()->logout();
        $this->get(route('plans.index'))->assertRedirect(route('login'));
    }

    // ── Alta y edición ───────────────────────────────────────────────

    public function test_a_plan_is_created_as_a_hidden_draft_with_its_prices()
    {
        $product = SaasProduct::factory()->create();

        $this->post(route('plans.store'), [
            'product_id' => $product->id,
            'name' => 'Básico',
            'currency' => 'BOB',
            'prices' => ['mensual' => '199.90', 'anual' => ''],
            // No se pueden imponer desde el formulario.
            'status' => 'activo',
            'is_public' => true,
            'code' => 'HACK',
        ])->assertSessionHasNoErrors();

        $plan = Plan::sole();
        $this->assertSame('PLN-000001', $plan->code);
        $this->assertSame(PlanStatus::Draft, $plan->status);
        $this->assertFalse($plan->is_public);
        $this->assertSame(1, $plan->position);

        $price = $plan->prices()->sole();
        $this->assertSame(['199.90', BillingPeriod::Monthly, $this->admin->id], [$price->amount, $price->billing_period, $price->created_by]);
    }

    public function test_plan_data_is_validated()
    {
        $retired = SaasProduct::factory()->status(ProductStatus::Retired)->create();

        $this->post(route('plans.store'), [
            'product_id' => $retired->id, 'name' => '', 'currency' => 'EUR', 'prices' => ['mensual' => '-1', 'anual' => '10.999'],
        ])->assertSessionHasErrors(['product_id', 'name', 'currency', 'prices.mensual', 'prices.anual']);

        $this->post(route('plans.store'), ['prices' => ['diario' => '5']])->assertSessionHasErrors('prices');
        $this->assertSame(0, Plan::count());
    }

    public function test_names_are_unique_per_product_among_live_plans()
    {
        $plan = Plan::factory()->create(['name' => 'Pro']);
        $data = ['name' => 'Pro', 'currency' => 'BOB'];

        $this->post(route('plans.store'), [...$data, 'product_id' => $plan->product_id])->assertSessionHasErrors('name');
        $this->post(route('plans.store'), [...$data, 'product_id' => SaasProduct::factory()->create()->id])->assertSessionHasNoErrors();

        $plan->delete();
        $this->post(route('plans.store'), [...$data, 'product_id' => $plan->product_id])->assertSessionHasNoErrors();
    }

    public function test_changing_the_currency_of_a_draft_closes_its_prices_and_is_blocked_later()
    {
        $draft = Plan::factory()->withPrice()->create();

        $this->put(route('plans.update', $draft), ['name' => $draft->name, 'currency' => 'USD'])->assertSessionHasNoErrors();
        $this->assertSame(0, $draft->currentPrices()->count());
        $this->assertSame('BOB', $draft->prices()->sole()->currency->value);

        $active = Plan::factory()->status(PlanStatus::Active)->create();
        $this->put(route('plans.update', $active), ['name' => $active->name, 'currency' => 'USD'])->assertSessionHasErrors('currency');
        $this->assertSame('BOB', $active->fresh()->currency->value);
        $this->assertSame(1, $active->currentPrices()->count());
    }

    // ── Precios ──────────────────────────────────────────────────────

    public function test_changing_a_price_keeps_the_previous_one()
    {
        $plan = Plan::factory()->status(PlanStatus::Active)->create();
        $first = $plan->prices()->sole();
        $set = fn (array $data) => $this->post(route('plans.prices.store', $plan), ['billing_period' => 'mensual', ...$data]);

        $set(['amount' => '120'])->assertSessionHasErrors('reason');
        $set(['amount' => '120', 'reason' => 'Ajuste anual'])->assertSessionHasNoErrors();

        $first->refresh();
        $this->assertSame('100.00', $first->amount);
        $this->assertNotNull($first->valid_until);

        $current = $plan->currentPrices()->sole();
        $this->assertSame(['120.00', 'Ajuste anual'], [$current->amount, $current->reason]);

        // El mismo importe no crea otro registro.
        $set(['amount' => '120.00'])->assertSessionHasNoErrors();
        $this->assertSame(2, $plan->prices()->count());

        // Un período nuevo no necesita motivo.
        $set(['billing_period' => 'anual', 'amount' => '1200'])->assertSessionHasNoErrors();
        $this->assertSame(2, $plan->currentPrices()->count());

        $log = $plan->auditLogs()->where('event', 'price_changed')->oldest('id')->first();
        $this->assertSame([['mensual' => '100.00 BOB'], ['mensual' => '120.00 BOB']], [$log->old_values, $log->new_values]);
    }

    public function test_a_stored_price_cannot_be_rewritten()
    {
        $price = Plan::factory()->withPrice()->create()->prices()->sole();

        $this->expectException(LogicException::class);
        $price->update(['amount' => '1.00']);
    }

    public function test_the_last_price_of_an_active_plan_cannot_be_retired()
    {
        $plan = Plan::factory()->status(PlanStatus::Active)->create();
        $monthly = $plan->prices()->sole();

        $this->patch(route('plans.prices.retire', [$plan, $monthly]))->assertSessionHasErrors('record');

        $this->post(route('plans.prices.store', $plan), ['billing_period' => 'anual', 'amount' => '900'])->assertSessionHasNoErrors();
        $this->patch(route('plans.prices.retire', [$plan, $monthly]))->assertSessionHasNoErrors();

        $this->assertNotNull($monthly->fresh()->valid_until);
        $this->assertSame(BillingPeriod::Annual, $plan->currentPrices()->sole()->billing_period);

        // Un precio de otro plan no se puede tocar.
        $foreign = Plan::factory()->withPrice()->create()->prices()->sole();
        $this->patch(route('plans.prices.retire', [$plan, $foreign]))->assertNotFound();
        $this->assertSame(1, PlanPrice::whereKey($foreign->id)->whereNull('valid_until')->count());
    }

    // ── Estado y publicación ─────────────────────────────────────────

    public function test_a_plan_needs_every_requirement_to_be_activated()
    {
        $plan = Plan::factory()->create();
        ProductLimit::factory()->for($plan->product, 'product')->create();

        $this->patch(route('plans.status', $plan), ['status' => 'activo'])->assertSessionHasErrors('status');

        $message = session('errors')->first('status');
        foreach (['producto activo', 'un precio', 'funcionalidad incluida', 'límites'] as $missing) {
            $this->assertStringContainsString($missing, $message);
        }

        $ready = Plan::factory()->ready()->create();
        $this->patch(route('plans.status', $ready), ['status' => 'activo'])->assertSessionHasNoErrors();
        $this->assertSame(PlanStatus::Active, $ready->fresh()->status);
        $this->assertFalse($ready->fresh()->is_public);
    }

    public function test_only_active_plans_are_published_and_deactivating_hides_them()
    {
        $draft = Plan::factory()->create();
        $this->patch(route('plans.visibility', $draft), ['is_public' => true])->assertSessionHasErrors('record');

        $plan = Plan::factory()->status(PlanStatus::Active)->create();
        $this->assertFalse($plan->isOffered());
        $this->patch(route('plans.visibility', $plan), ['is_public' => true])->assertSessionHasNoErrors();
        $this->assertTrue($plan->fresh()->isOffered());

        $this->patch(route('plans.status', $plan), ['status' => 'inactivo'])->assertSessionHasErrors('reason');
        $this->patch(route('plans.status', $plan), ['status' => 'inactivo', 'reason' => 'Reemplazado'])->assertSessionHasNoErrors();

        $plan->refresh();
        $this->assertSame([PlanStatus::Inactive, false], [$plan->status, $plan->is_public]);

        $this->patch(route('plans.status', $plan), ['status' => 'borrador'])->assertSessionHasErrors('status');
    }

    public function test_a_plan_is_not_offered_if_its_product_stops_being_active()
    {
        $plan = Plan::factory()->status(PlanStatus::Active)->create(['is_public' => true]);
        $this->assertTrue($plan->isOffered());

        $this->patch(route('products.status', $plan->product), ['status' => 'mantenimiento', 'reason' => 'x'])->assertSessionHasNoErrors();

        // El plan no se modifica, pero deja de ofrecerse.
        $fresh = $plan->fresh();
        $this->assertTrue($fresh->is_public);
        $this->assertFalse($fresh->isOffered());
    }

    // ── Eliminación ──────────────────────────────────────────────────

    public function test_only_drafts_can_be_deleted_and_with_password()
    {
        $draft = Plan::factory()->create();
        $this->delete(route('plans.destroy', $draft), ['password' => 'mala'])->assertSessionHasErrors('password');
        $this->delete(route('plans.destroy', $draft), ['password' => 'password'])->assertRedirect(route('plans.index'));
        $this->assertSoftDeleted($draft);

        $active = Plan::factory()->status(PlanStatus::Active)->create();
        $this->delete(route('plans.destroy', $active), ['password' => 'password'])->assertForbidden();
    }

    public function test_a_product_with_plans_cannot_be_deleted()
    {
        $plan = Plan::factory()->create();

        $this->delete(route('products.destroy', $plan->product), ['password' => 'password'])->assertSessionHasErrors('record');
        $this->assertNotSoftDeleted($plan->product);

        $plan->delete();
        $this->delete(route('products.destroy', $plan->product), ['password' => 'password'])->assertSessionHasNoErrors();
        $this->assertSoftDeleted($plan->product);
    }

    // ── Orden, listado y comparación ─────────────────────────────────

    public function test_plans_are_reordered_within_their_product()
    {
        $product = SaasProduct::factory()->create();
        foreach (['A', 'B', 'C'] as $name) {
            $this->post(route('plans.store'), ['product_id' => $product->id, 'name' => $name, 'currency' => 'BOB']);
        }

        $this->patch(route('plans.move', Plan::where('name', 'C')->sole()), ['direction' => 'subir'])->assertSessionHasNoErrors();

        $this->assertSame(['A', 'C', 'B'], $product->plans()->pluck('name')->all());
        $this->get(route('plans.compare', ['producto' => $product->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('plans/compare')
                ->where('comparison.plans.1.name', 'C'));
    }

    public function test_the_list_filters_and_calculates_the_annual_saving()
    {
        $legal = Plan::factory()->withPrice('100')->withPrice('1020', BillingPeriod::Annual)->create(['name' => 'Alfa']);
        Plan::factory()->status(PlanStatus::Active)->create(['name' => 'Beta', 'is_public' => true]);

        $names = fn (array $query) => collect($this->get(route('plans.index', $query))->viewData('page')['props']['plans']['data'])->pluck('name')->sort()->values()->all();

        $this->assertSame(['Alfa', 'Beta'], $names([]));
        $this->assertSame(['Alfa'], $names(['producto' => $legal->product_id]));
        $this->assertSame(['Alfa'], $names(['q' => $legal->product->name]));
        $this->assertSame(['Beta'], $names(['estado' => 'activo']));
        $this->assertSame(['Beta'], $names(['publicacion' => 'publicado']));
        $this->get(route('plans.index', ['estado' => 'raro']))->assertRedirect(route('plans.index'));

        $this->get(route('plans.show', $legal))
            ->assertInertia(fn (Assert $page) => $page->where('plan.annualSaving', 15));
    }

    public function test_the_screens_do_not_run_n_plus_one_queries()
    {
        $plan = Plan::factory()->status(PlanStatus::Active)->create();
        $urls = [
            route('plans.index'),
            route('plans.show', $plan),
            route('plans.compare', ['producto' => $plan->product_id]),
        ];
        $count = function (string $url): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get($url)->assertOk();

            return count(DB::getQueryLog());
        };

        $count($urls[0]);
        $before = array_map($count, $urls);

        $module = $plan->product->modules()->first();
        $features = ProductFeature::factory()->count(5)->for($module, 'module')->create();
        $limits = ProductLimit::factory()->count(4)->for($plan->product, 'product')->create();

        foreach ([$plan, ...Plan::factory()->count(4)->withPrice()->create(['product_id' => $plan->product_id])] as $item) {
            foreach ($features as $feature) {
                $item->planFeatures()->create(['feature_id' => $feature->id, 'mode' => 'incluida'])
                    ->values()->create(['name' => 'Detalle', 'value' => 'X', 'position' => 1]);
            }
            foreach ($limits as $limit) {
                $item->planLimits()->create(['limit_id' => $limit->id, 'value' => 5]);
            }
        }

        $this->assertSame($before, array_map($count, $urls));
    }
}
