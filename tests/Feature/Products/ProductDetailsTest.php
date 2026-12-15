<?php

namespace Tests\Feature\Products;

use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Models\ProductDomain;
use App\Models\ProductFeature;
use App\Models\ProductModule;
use App\Models\ProductVersion;
use App\Models\SaasProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Módulos, funcionalidades, versiones, dominios e historial (Paso 5).
 */
class ProductDetailsTest extends TestCase
{
    use RefreshDatabase;

    private SaasProduct $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->role(Role::Admin)->create());
        $this->product = SaasProduct::factory()->create();
    }

    private function addModule(string $name): ProductModule
    {
        $this->post(route('products.modules.store', $this->product), ['name' => $name])->assertSessionHasNoErrors();

        return $this->product->modules()->where('name', $name)->firstOrFail();
    }

    // ── Módulos ──────────────────────────────────────────────────────

    public function test_modules_keep_a_stable_key_and_unique_names()
    {
        $module = $this->addModule('Expedientes Judiciales');
        $this->assertSame('expedientes-judiciales', $module->key);

        $this->post(route('products.modules.store', $this->product), ['name' => 'Expedientes Judiciales'])->assertSessionHasErrors('name');

        $this->put(route('products.modules.update', [$this->product, $module]), ['name' => 'Casos', 'description' => 'Seguimiento'])
            ->assertSessionHasNoErrors();
        $module->refresh();
        $this->assertSame('Casos', $module->name);
        $this->assertSame('expedientes-judiciales', $module->key);

        // El nombre liberado se puede reutilizar, con otra clave.
        $this->assertSame('expedientes-judiciales-2', $this->addModule('Expedientes Judiciales')->key);

        // Otro producto puede tener un módulo con el mismo nombre.
        $this->post(route('products.modules.store', SaasProduct::factory()->create()), ['name' => 'Casos'])->assertSessionHasNoErrors();
    }

    public function test_modules_can_be_reordered()
    {
        $a = $this->addModule('A');
        $this->addModule('B');
        $c = $this->addModule('C');
        $order = fn () => $this->product->modules()->pluck('name')->implode('');

        $this->patch(route('products.modules.move', [$this->product, $c]), ['direction' => 'subir'])->assertSessionHasNoErrors();
        $this->assertSame('ACB', $order());

        $this->patch(route('products.modules.move', [$this->product, $a]), ['direction' => 'bajar']);
        $this->assertSame('CAB', $order());

        // En el extremo no hace nada.
        $this->patch(route('products.modules.move', [$this->product, $c]), ['direction' => 'subir']);
        $this->assertSame('CAB', $order());

        $this->patch(route('products.modules.move', [$this->product, $a]), ['direction' => 'lado'])->assertSessionHasErrors('direction');
    }

    public function test_a_published_product_keeps_at_least_one_active_module()
    {
        $product = SaasProduct::factory()->status(ProductStatus::Active)->create();
        $only = $product->modules()->sole();

        $this->patch(route('products.modules.toggle', [$product, $only]), ['is_active' => false])->assertSessionHasErrors('record');
        $this->assertTrue($only->fresh()->is_active);

        ProductModule::factory()->for($product, 'product')->create();
        $this->patch(route('products.modules.toggle', [$product, $only]), ['is_active' => false])->assertSessionHasNoErrors();
        $this->assertFalse($only->fresh()->is_active);
    }

    public function test_modules_and_features_are_only_deleted_in_draft()
    {
        $module = ProductModule::factory()->for($this->product, 'product')->create();
        $feature = ProductFeature::factory()->for($module, 'module')->create();

        $this->delete(route('products.features.destroy', [$this->product, $module, $feature]))->assertSessionHasNoErrors();
        $this->assertModelMissing($feature);

        $this->delete(route('products.modules.destroy', [$this->product, $module]))->assertSessionHasNoErrors();
        $this->assertModelMissing($module);

        $active = SaasProduct::factory()->status(ProductStatus::Active)->create();
        $activeModule = $active->modules()->sole();
        $activeFeature = ProductFeature::factory()->for($activeModule, 'module')->create();

        $this->delete(route('products.features.destroy', [$active, $activeModule, $activeFeature]))->assertForbidden();
        $this->delete(route('products.modules.destroy', [$active, $activeModule]))->assertForbidden();
        $this->assertModelExists($activeFeature);
    }

    // ── Funcionalidades ──────────────────────────────────────────────

    public function test_features_are_created_edited_ordered_and_toggled()
    {
        $module = $this->addModule('Documentos');

        foreach (['Subir archivos', 'Firmar'] as $name) {
            $this->post(route('products.features.store', [$this->product, $module]), ['name' => $name, 'description' => 'Detalle'])
                ->assertSessionHasNoErrors();
        }
        [$upload, $sign] = $module->features()->get()->all();
        $this->assertSame('subir-archivos', $upload->key);

        $this->patch(route('products.features.move', [$this->product, $module, $sign]), ['direction' => 'subir']);
        $this->assertSame(['Firmar', 'Subir archivos'], $module->features()->pluck('name')->all());

        $this->put(route('products.features.update', [$this->product, $module, $upload]), ['name' => 'Firmar'])->assertSessionHasErrors('name');
        $this->put(route('products.features.update', [$this->product, $module, $upload]), ['name' => 'Adjuntar', 'description' => 'Nuevo'])
            ->assertSessionHasNoErrors();
        $this->patch(route('products.features.toggle', [$this->product, $module, $upload]), ['is_active' => false]);

        $upload->refresh();
        $this->assertSame(['Adjuntar', 'subir-archivos', false], [$upload->name, $upload->key, $upload->is_active]);
    }

    public function test_items_of_another_product_cannot_be_touched()
    {
        $foreign = ProductFeature::factory()->create();
        $module = ProductModule::factory()->for($this->product, 'product')->create();
        $version = ProductVersion::factory()->create();
        $domain = ProductDomain::factory()->create();

        $this->put(route('products.modules.update', [$this->product, $foreign->module]), ['name' => 'Hack'])->assertNotFound();
        $this->put(route('products.features.update', [$this->product, $module, $foreign]), ['name' => 'Hack'])->assertNotFound();
        $this->patch(route('products.versions.current', [$this->product, $version]))->assertNotFound();
        $this->delete(route('products.domains.destroy', [$this->product, $domain]))->assertNotFound();

        $this->assertNotSame('Hack', $foreign->fresh()->name);
        $this->assertModelExists($domain);
    }

    // ── Versiones ────────────────────────────────────────────────────

    public function test_versions_keep_a_single_current_one()
    {
        $add = fn (array $data) => $this->post(route('products.versions.store', $this->product), $data);
        $today = now()->toDateString();

        // En preparación: no puede ser la actual.
        $add(['number' => '0.9.0-beta.1'])->assertSessionHasNoErrors();
        $this->assertNull($this->product->currentVersion()->first());
        $add(['number' => '0.9.1', 'is_current' => '1'])->assertSessionHasErrors('released_at');
        $add(['number' => '0.9.1', 'released_at' => now()->addDay()->toDateString(), 'is_current' => '1'])->assertSessionHasErrors('released_at');

        // La primera publicada queda como actual.
        $add(['number' => 'v1.0.0', 'released_at' => $today])->assertSessionHasNoErrors();
        $this->assertSame('1.0.0', $this->product->currentVersion()->first()->number);

        $add(['number' => '1.1.0', 'released_at' => $today, 'is_current' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('1.1.0', $this->product->versions()->where('is_current', true)->sole()->number);

        $first = $this->product->versions()->where('number', '1.0.0')->sole();
        $this->patch(route('products.versions.current', [$this->product, $first]))->assertSessionHasNoErrors();
        $this->assertSame('1.0.0', $this->product->versions()->where('is_current', true)->sole()->number);

        $add(['number' => '1.0.0', 'released_at' => $today])->assertSessionHasErrors('number');
        $add(['number' => 'final'])->assertSessionHasErrors('number');
    }

    public function test_the_current_version_is_protected()
    {
        $current = ProductVersion::factory()->current()->for($this->product, 'product')->create();
        $draft = ProductVersion::factory()->for($this->product, 'product')->create(['released_at' => null]);

        $this->delete(route('products.versions.destroy', [$this->product, $current]))->assertSessionHasErrors('record');
        $this->put(route('products.versions.update', [$this->product, $current]), ['number' => $current->number, 'released_at' => ''])
            ->assertSessionHasErrors('released_at');
        $this->patch(route('products.versions.current', [$this->product, $draft]))->assertSessionHasErrors('record');

        $this->assertTrue($current->fresh()->is_current);
        $this->assertNotNull($current->fresh()->released_at);

        $this->delete(route('products.versions.destroy', [$this->product, $draft]))->assertSessionHasNoErrors();
        $this->assertModelMissing($draft);
    }

    // ── Dominios ─────────────────────────────────────────────────────

    public function test_domains_are_normalized_unique_and_keep_a_single_primary()
    {
        $add = fn (array $data) => $this->post(route('products.domains.store', $this->product), ['environment' => 'produccion', ...$data]);

        $add(['domain' => 'https://App.Ejemplo.com/login?x=1'])->assertSessionHasNoErrors();
        $first = $this->product->domains()->sole();
        $this->assertSame('app.ejemplo.com', $first->domain);
        $this->assertTrue($first->is_primary);

        $add(['domain' => '*.ejemplo.com', 'is_primary' => '1'])->assertSessionHasNoErrors();
        $this->assertSame('*.ejemplo.com', $this->product->domains()->where('is_primary', true)->sole()->domain);

        foreach (['localhost', 'con espacio.com', '-mal.com', '192.168.0.1', 'a.*.com', ''] as $invalid) {
            $add(['domain' => $invalid])->assertSessionHasErrors('domain');
        }

        // Único en todo el catálogo.
        $this->post(route('products.domains.store', SaasProduct::factory()->create()), ['domain' => 'APP.ejemplo.com', 'environment' => 'demo'])
            ->assertSessionHasErrors('domain');

        // Al quitar el principal, otro lo reemplaza.
        $this->delete(route('products.domains.destroy', [$this->product, $this->product->domains()->where('is_primary', true)->sole()]));
        $this->assertTrue($first->fresh()->is_primary);
    }

    // ── Historial ────────────────────────────────────────────────────

    public function test_the_history_shows_readable_changes()
    {
        $product = SaasProduct::factory()->status(ProductStatus::Active)->create();
        $this->patch(route('products.status', $product), ['status' => 'retirado', 'reason' => 'Reemplazado'])->assertSessionHasNoErrors();
        $this->post(route('products.domains.store', $product), ['domain' => 'x.ejemplo.com', 'environment' => 'pruebas']);

        $this->get(route('products.show', $product))
            ->assertInertia(fn (Assert $page) => $page
                ->component('products/show')
                ->where('history.0.event', 'domain_added')
                ->where('history.0.changes.1', ['field' => 'Uso', 'old' => null, 'new' => 'Pruebas'])
                ->where('history.1.changes.0', ['field' => 'Estado', 'old' => 'Activo', 'new' => 'Retirado'])
                ->where('can.delete', false)
                ->where('can.deleteStructure', false));
    }
}
