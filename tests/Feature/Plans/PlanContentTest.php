<?php

namespace Tests\Feature\Plans;

use App\Enums\BillingPeriod;
use App\Enums\LimitValueType;
use App\Enums\PlanStatus;
use App\Enums\Role;
use App\Models\Plan;
use App\Models\ProductFeature;
use App\Models\ProductLimit;
use App\Models\ProductModule;
use App\Models\SaasProduct;
use App\Models\User;
use App\Support\PlanSnapshot;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Funcionalidades, límites y copia de lo contratado (Paso 6).
 */
class PlanContentTest extends TestCase
{
    use RefreshDatabase;

    private Plan $plan;

    private ProductModule $module;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->role(Role::Admin)->create());
        $this->plan = Plan::factory()->create();
        $this->module = ProductModule::factory()->for($this->plan->product, 'product')->create(['name' => 'Expedientes', 'key' => 'expedientes']);
    }

    private function feature(string $name, array $attributes = []): ProductFeature
    {
        return ProductFeature::factory()->for($this->module, 'module')->create(['name' => $name, ...$attributes]);
    }

    private function limit(array $attributes = []): ProductLimit
    {
        return ProductLimit::factory()->for($this->plan->product, 'product')->create($attributes);
    }

    // ── Funcionalidades ──────────────────────────────────────────────

    public function test_features_are_synchronized_and_only_differences_are_recorded()
    {
        [$search, $export, $alerts] = [$this->feature('Buscar'), $this->feature('Exportar'), $this->feature('Alertas')];
        $sync = fn (array $features) => $this->put(route('plans.features.update', $this->plan), ['features' => $features]);

        $sync([
            ['feature_id' => $search->id, 'mode' => 'incluida'],
            ['feature_id' => $export->id, 'mode' => 'opcional', 'values' => [['name' => 'Formatos', 'value' => 'PDF']]],
        ])->assertSessionHasNoErrors();
        $searchRow = $this->plan->planFeatures()->where('feature_id', $search->id)->sole();

        $sync([
            ['feature_id' => $search->id, 'mode' => 'incluida'],
            ['feature_id' => $alerts->id, 'mode' => 'incluida'],
        ])->assertSessionHasNoErrors();

        // Lo que no cambia conserva su fila.
        $this->assertSame($searchRow->id, $this->plan->planFeatures()->where('feature_id', $search->id)->sole()->id);
        $this->assertSame(2, $this->plan->planFeatures()->count());
        $this->assertDatabaseCount('plan_feature_values', 0);

        $log = $this->plan->auditLogs()->latest('id')->first();
        $this->assertSame(['Expedientes: Exportar' => 'Opcional (Formatos: PDF)'], $log->old_values);
        $this->assertSame(['Expedientes: Alertas' => 'Incluida'], $log->new_values);

        // Guardar sin cambios no ensucia el historial.
        $logs = $this->plan->auditLogs()->count();
        $sync([
            ['feature_id' => $search->id, 'mode' => 'incluida'],
            ['feature_id' => $alerts->id, 'mode' => 'incluida'],
        ]);
        $this->assertSame($logs, $this->plan->auditLogs()->count());
    }

    public function test_only_active_features_of_the_same_product_can_be_added()
    {
        $foreign = ProductFeature::factory()->create();
        $inactive = $this->feature('Inactiva', ['is_active' => false]);
        $valid = $this->feature('Buscar');
        $sync = fn (array $features) => $this->put(route('plans.features.update', $this->plan), ['features' => $features]);

        foreach ([$foreign, $inactive] as $feature) {
            $sync([['feature_id' => $feature->id, 'mode' => 'incluida']])->assertSessionHasErrors('features.0.feature_id');
        }

        $sync([['feature_id' => $valid->id, 'mode' => 'gratis']])->assertSessionHasErrors('features.0.mode');
        $sync([['feature_id' => $valid->id, 'mode' => 'incluida', 'values' => [
            ['name' => 'Formato', 'value' => 'PDF'], ['name' => 'FORMATO', 'value' => 'Excel'],
        ]]])->assertSessionHasErrors('features.0.values');
        $this->assertSame(0, $this->plan->planFeatures()->count());

        // Si el plan ya la tenía, se puede conservar aunque se desactive.
        $this->plan->planFeatures()->create(['feature_id' => $inactive->id, 'mode' => 'incluida']);
        $sync([['feature_id' => $inactive->id, 'mode' => 'incluida']])->assertSessionHasNoErrors();
    }

    public function test_an_activated_plan_keeps_at_least_one_included_feature()
    {
        $plan = Plan::factory()->status(PlanStatus::Active)->create();
        $featureId = $plan->planFeatures()->sole()->feature_id;

        $this->put(route('plans.features.update', $plan), ['features' => []])->assertSessionHasErrors('features');
        $this->put(route('plans.features.update', $plan), ['features' => [['feature_id' => $featureId, 'mode' => 'opcional']]])
            ->assertSessionHasErrors('features');

        $this->assertSame('incluida', $plan->planFeatures()->sole()->mode->value);
    }

    public function test_catalog_items_used_by_a_plan_cannot_be_deleted()
    {
        $feature = $this->feature('Buscar');
        $this->plan->planFeatures()->create(['feature_id' => $feature->id, 'mode' => 'incluida']);
        $product = $this->plan->product;

        $this->delete(route('products.features.destroy', [$product, $this->module, $feature]))->assertSessionHasErrors('record');
        $this->delete(route('products.modules.destroy', [$product, $this->module]))->assertSessionHasErrors('record');
        $this->assertModelExists($feature);

        // Un plan eliminado ya no la retiene.
        $this->plan->delete();
        $this->delete(route('products.modules.destroy', [$product, $this->module]))->assertSessionHasNoErrors();
        $this->assertModelMissing($feature);
    }

    // ── Límites ──────────────────────────────────────────────────────

    public function test_limits_are_defined_per_product_with_a_stable_key()
    {
        $product = $this->plan->product;
        $data = ['name' => 'Usuarios máximos', 'value_type' => 'entero', 'unit' => 'usuarios', 'allows_unlimited' => '1'];

        $this->post(route('products.limits.store', $product), $data)->assertSessionHasNoErrors();
        $limit = $product->limits()->sole();
        $this->assertSame(['usuarios-maximos', true], [$limit->key, $limit->allows_unlimited]);

        $this->post(route('products.limits.store', $product), $data)->assertSessionHasErrors('name');
        $this->post(route('products.limits.store', $product), [])->assertSessionHasErrors(['name', 'value_type', 'unit']);
        // La unidad no es la cantidad.
        $this->post(route('products.limits.store', $product), [...$data, 'name' => 'Otro', 'unit' => '2'])->assertSessionHasErrors('unit');
        $this->post(route('products.limits.store', SaasProduct::factory()->create()), $data)->assertSessionHasNoErrors();

        $this->put(route('products.limits.update', [$product, $limit]), [...$data, 'name' => 'Cuentas'])->assertSessionHasNoErrors();
        $this->assertSame(['Cuentas', 'usuarios-maximos'], [$limit->fresh()->name, $limit->fresh()->key]);
    }

    public function test_plan_limits_follow_the_definition_of_each_limit()
    {
        $users = $this->limit(['name' => 'Usuarios', 'unit' => 'usuarios', 'allows_unlimited' => true]);
        $storage = $this->limit(['name' => 'Espacio', 'unit' => 'GB', 'value_type' => LimitValueType::Decimal]);
        $sync = fn (array $limits) => $this->put(route('plans.limits.update', $this->plan), ['limits' => $limits]);

        $sync([$users->id => ['is_unlimited' => false, 'value' => '2.5'], $storage->id => ['is_unlimited' => true, 'value' => '']])
            ->assertSessionHasErrors(["limits.{$users->id}.value", "limits.{$storage->id}.is_unlimited"]);
        $sync([$users->id => ['is_unlimited' => false, 'value' => '-1']])->assertSessionHasErrors("limits.{$users->id}.value");

        // Un límite de otro producto se ignora.
        $foreign = ProductLimit::factory()->create();
        $sync([
            $users->id => ['is_unlimited' => true, 'value' => '99'],
            $storage->id => ['is_unlimited' => false, 'value' => '2.5'],
            $foreign->id => ['is_unlimited' => false, 'value' => '1'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, $this->plan->planLimits()->count());
        $this->assertNull($this->plan->planLimits()->where('limit_id', $users->id)->sole()->value);
        $this->assertSame(['Usuarios' => 'Ilimitado', 'Espacio' => '2.5 GB'], $this->plan->auditLogs()->latest('id')->first()->new_values);

        // En borrador se puede volver a dejar sin definir.
        $sync([$users->id => ['is_unlimited' => false, 'value' => '']])->assertSessionHasNoErrors();
        $this->assertSame(1, $this->plan->planLimits()->count());
    }

    public function test_zero_is_a_valid_limit()
    {
        $limit = $this->limit();

        $this->put(route('plans.limits.update', $this->plan), ['limits' => [$limit->id => ['is_unlimited' => false, 'value' => 0]]])
            ->assertSessionHasNoErrors();

        $item = $this->plan->planLimits()->sole();
        $this->assertSame(['0.00', '0'], [$item->value, $item->formattedValue()]);
    }

    public function test_an_activated_plan_needs_all_its_limits()
    {
        $plan = Plan::factory()->status(PlanStatus::Active)->create();
        $limit = ProductLimit::factory()->for($plan->product, 'product')->create();

        $this->put(route('plans.limits.update', $plan), ['limits' => [$limit->id => ['is_unlimited' => false, 'value' => '']]])
            ->assertSessionHasErrors("limits.{$limit->id}.value");
        $this->put(route('plans.limits.update', $plan), ['limits' => [$limit->id => ['is_unlimited' => false, 'value' => 10]]])
            ->assertSessionHasNoErrors();

        $this->delete(route('products.limits.destroy', [$plan->product, $limit]))->assertSessionHasErrors('record');
        $this->assertModelExists($limit);
    }

    public function test_a_limit_definition_cannot_contradict_existing_plans()
    {
        $limit = $this->limit(['value_type' => LimitValueType::Decimal, 'allows_unlimited' => true]);
        $row = $this->plan->planLimits()->create(['limit_id' => $limit->id, 'value' => '2.5']);
        $data = ['name' => $limit->name, 'unit' => 'GB', 'value_type' => 'entero', 'allows_unlimited' => '1'];
        $update = fn (array $data) => $this->put(route('products.limits.update', [$this->plan->product, $limit]), $data);

        $update($data)->assertSessionHasErrors('value_type');

        $row->update(['is_unlimited' => true, 'value' => null]);
        $update([...$data, 'allows_unlimited' => '0'])->assertSessionHasErrors('allows_unlimited');

        $row->update(['is_unlimited' => false, 'value' => '3']);
        $update([...$data, 'allows_unlimited' => '0'])->assertSessionHasNoErrors();

        // En un borrador, eliminar el límite también quita su cantidad.
        $this->delete(route('products.limits.destroy', [$this->plan->product, $limit]))->assertSessionHasNoErrors();
        $this->assertModelMissing($row);
    }

    // ── Copia de lo contratado ───────────────────────────────────────

    public function test_the_snapshot_keeps_price_features_and_limits_after_the_plan_changes()
    {
        $plan = Plan::factory()->status(PlanStatus::Active)->create();
        $product = $plan->product;
        $limit = ProductLimit::factory()->for($product, 'product')->create(['name' => 'Usuarios', 'key' => 'usuarios']);
        $plan->planLimits()->create(['limit_id' => $limit->id, 'value' => 5]);
        $feature = $plan->planFeatures()->sole();
        $feature->values()->create(['name' => 'Formatos', 'value' => 'PDF', 'position' => 1]);

        $snapshot = PlanSnapshot::take($plan->fresh(), BillingPeriod::Monthly);

        $this->post(route('plans.prices.store', $plan), ['billing_period' => 'mensual', 'amount' => '500', 'reason' => 'Alza'])->assertSessionHasNoErrors();
        $this->put(route('plans.limits.update', $plan), ['limits' => [$limit->id => ['is_unlimited' => false, 'value' => 1]]])->assertSessionHasNoErrors();

        $this->assertSame(['100.00', 'BOB', 'mensual'], [$snapshot['price']['amount'], $snapshot['price']['currency'], $snapshot['price']['billing_period']]);
        $this->assertSame(['usuarios', '5', false], [$snapshot['limits'][0]['key'], $snapshot['limits'][0]['value'], $snapshot['limits'][0]['unlimited']]);
        $this->assertSame("{$feature->feature->module->key}.{$feature->feature->key}", $snapshot['features'][0]['key']);
        $this->assertSame(['Formatos' => 'PDF'], $snapshot['features'][0]['values']);

        // El precio exacto que se contrató sigue existiendo.
        $this->assertDatabaseHas('plan_prices', ['id' => $snapshot['price']['id'], 'amount' => 100]);
        $this->assertSame('500.00', PlanSnapshot::take($plan->fresh(), BillingPeriod::Monthly)['price']['amount']);

        // Se puede guardar como JSON sin perder nada.
        $this->assertEquals($snapshot, json_decode(json_encode($snapshot), true));

        // Lo desactivado en el producto deja de ofrecerse.
        $feature->feature->forceFill(['is_active' => false])->save();
        $this->assertSame([], PlanSnapshot::take($plan->fresh(), BillingPeriod::Monthly)['features']);

        $this->expectException(DomainException::class);
        PlanSnapshot::take($plan->fresh(), BillingPeriod::Annual);
    }
}
