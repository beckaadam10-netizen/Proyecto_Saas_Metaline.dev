<?php

namespace Tests\Feature\Products;

use App\Enums\ProductAvailability;
use App\Enums\ProductStatus;
use App\Enums\Role;
use App\Models\ProductCategory;
use App\Models\ProductDomain;
use App\Models\ProductModule;
use App\Models\SaasProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * Catálogo de productos SaaS: ficha, listado, estado, logo, categorías y
 * permisos (Paso 5).
 */
class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->admin = User::factory()->role(Role::Admin)->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Gestión Ágil',
            'slug' => '',
            'availability' => 'no_disponible',
            'architecture' => 'base_compartida',
            ...$overrides,
        ];
    }

    // ── Permisos ─────────────────────────────────────────────────────

    public function test_support_and_billing_can_view_but_not_modify()
    {
        $product = SaasProduct::factory()->ready()->create();
        $module = $product->modules()->first();
        $version = $product->versions()->first();
        $domain = ProductDomain::factory()->for($product, 'product')->create();
        $category = ProductCategory::factory()->create();

        foreach ([Role::Support, Role::Billing] as $role) {
            $this->actingAs(User::factory()->role($role)->create());

            $this->get(route('products.index'))->assertOk();
            $this->get(route('products.show', $product))->assertOk();
            $this->get(route('products.categories.index'))->assertOk();

            $this->get(route('products.create'))->assertForbidden();
            $this->post(route('products.store'), $this->payload())->assertForbidden();
            $this->get(route('products.edit', $product))->assertForbidden();
            $this->put(route('products.update', $product), $this->payload())->assertForbidden();
            $this->patch(route('products.status', $product), ['status' => 'activo'])->assertForbidden();
            $this->delete(route('products.destroy', $product), ['password' => 'password'])->assertForbidden();

            $this->post(route('products.modules.store', $product), ['name' => 'X'])->assertForbidden();
            $this->put(route('products.modules.update', [$product, $module]), ['name' => 'X'])->assertForbidden();
            $this->patch(route('products.modules.toggle', [$product, $module]), ['is_active' => false])->assertForbidden();
            $this->patch(route('products.modules.move', [$product, $module]), ['direction' => 'subir'])->assertForbidden();
            $this->delete(route('products.modules.destroy', [$product, $module]))->assertForbidden();
            $this->post(route('products.features.store', [$product, $module]), ['name' => 'X'])->assertForbidden();
            $this->post(route('products.versions.store', $product), ['number' => '2.0.0'])->assertForbidden();
            $this->patch(route('products.versions.current', [$product, $version]))->assertForbidden();
            $this->delete(route('products.versions.destroy', [$product, $version]))->assertForbidden();
            $this->post(route('products.domains.store', $product), ['domain' => 'x.com', 'environment' => 'demo'])->assertForbidden();
            $this->patch(route('products.domains.primary', [$product, $domain]))->assertForbidden();
            $this->delete(route('products.domains.destroy', [$product, $domain]))->assertForbidden();

            $this->post(route('products.categories.store'), ['name' => 'X'])->assertForbidden();
            $this->put(route('products.categories.update', $category), ['name' => 'X'])->assertForbidden();
            $this->delete(route('products.categories.destroy', $category))->assertForbidden();
        }
    }

    public function test_users_without_role_2fa_or_session_are_blocked()
    {
        $this->get(route('products.index'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->withoutRole()->create())
            ->get(route('products.index'))->assertForbidden();

        $this->actingAs(User::factory()->withoutTwoFactor()->create())
            ->get(route('products.index'))->assertRedirect(route('two-factor.setup'));
    }

    // ── Alta y edición ───────────────────────────────────────────────

    public function test_a_product_is_created_as_draft_with_code_and_slug()
    {
        $this->actingAs($this->admin)
            // El estado no se puede imponer desde el formulario.
            ->post(route('products.store'), $this->payload(['status' => 'activo', 'code' => 'HACK']))
            ->assertSessionHasNoErrors();

        $product = SaasProduct::firstOrFail();

        $this->assertSame('PRD-000001', $product->code);
        $this->assertSame('gestion-agil', $product->slug);
        $this->assertSame(ProductStatus::Draft, $product->status);
        $this->assertSame($this->admin->id, $product->created_by);
        $this->assertDatabaseHas('audit_logs', ['event' => 'created', 'auditable_id' => $product->id, 'user_id' => $this->admin->id]);
    }

    public function test_product_data_is_validated()
    {
        SaasProduct::factory()->create(['slug' => 'ocupado']);
        $inactive = ProductCategory::factory()->create(['is_active' => false]);

        $this->actingAs($this->admin)
            ->post(route('products.store'), $this->payload([
                'name' => '',
                'slug' => 'Ocupado',
                'category_id' => $inactive->id,
                'availability' => 'disponible',
                'architecture' => 'monolito',
                'access_url' => 'javascript:alert(1)',
            ]))
            ->assertSessionHasErrors(['name', 'slug', 'category_id', 'availability', 'architecture', 'access_url']);

        $this->assertSame(1, SaasProduct::count());
    }

    public function test_the_slug_of_a_deleted_product_stays_reserved()
    {
        SaasProduct::factory()->create(['slug' => 'reservado'])->delete();

        $this->actingAs($this->admin)
            ->post(route('products.store'), $this->payload(['slug' => 'reservado']))
            ->assertSessionHasErrors('slug');
    }

    public function test_updates_are_recorded_and_ignore_line_ending_differences()
    {
        $product = SaasProduct::factory()->create(['name' => 'Antes', 'slug' => 'antes', 'description' => "Uno\nDos"]);
        $data = $this->payload(['name' => 'Antes', 'slug' => 'antes', 'short_description' => $product->short_description, 'description' => "Uno\r\nDos"]);

        $this->actingAs($this->admin)->put(route('products.update', $product), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('audit_logs', 0);

        $this->actingAs($this->admin)->put(route('products.update', $product), [...$data, 'name' => 'Después'])->assertSessionHasNoErrors();

        $log = $product->auditLogs()->sole();
        $this->assertSame(['name' => 'Antes'], $log->old_values);
        $this->assertSame(['name' => 'Después'], $log->new_values);
    }

    public function test_a_published_product_keeps_its_required_data()
    {
        $product = SaasProduct::factory()->status(ProductStatus::Active)->create();

        $this->actingAs($this->admin)
            ->put(route('products.update', $product), $this->payload(['short_description' => '', 'category_id' => 'ninguna']))
            ->assertSessionHasErrors(['short_description', 'category_id']);
    }

    public function test_a_product_keeps_its_category_after_it_is_disabled()
    {
        $product = SaasProduct::factory()->status(ProductStatus::Active)->create();
        $product->category->update(['is_active' => false]);

        $this->actingAs($this->admin)
            ->put(route('products.update', $product), $this->payload([
                'short_description' => 'Texto', 'category_id' => $product->category_id, 'availability' => 'disponible',
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(ProductAvailability::Available, $product->fresh()->availability);
    }

    // ── Logo ─────────────────────────────────────────────────────────

    public function test_the_logo_is_private_and_replaced_without_leaving_files()
    {
        $this->actingAs($this->admin)
            ->post(route('products.store'), $this->payload(['logo' => UploadedFile::fake()->image('../../evil.png', 200, 200)]))
            ->assertSessionHasNoErrors();

        $product = SaasProduct::firstOrFail();
        $first = $product->logo_path;

        $this->assertMatchesRegularExpression('#^products/logos/[A-Za-z0-9]{40}\.png$#', $first);
        Storage::disk('local')->assertExists($first);

        $this->get(route('products.logo', $product))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->put(route('products.update', $product), $this->payload(['logo' => UploadedFile::fake()->image('b.jpg', 100, 100)]))
            ->assertSessionHasNoErrors();

        Storage::disk('local')->assertMissing($first);
        $second = $product->fresh()->logo_path;
        Storage::disk('local')->assertExists($second);

        $this->put(route('products.update', $product), $this->payload(['remove_logo' => '1']))->assertSessionHasNoErrors();

        Storage::disk('local')->assertMissing($second);
        $this->get(route('products.logo', $product))->assertNotFound();

        auth()->logout();
        $this->get(route('products.logo', $product))->assertRedirect(route('login'));
    }

    public function test_unsafe_or_oversized_logos_are_rejected()
    {
        $files = [
            UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->createWithContent('logo.png', '<?php echo 1;'),
            UploadedFile::fake()->image('logo.png', 200, 200)->size(2049),
            UploadedFile::fake()->image('logo.png', 20, 20),
        ];

        foreach ($files as $file) {
            $this->actingAs($this->admin)
                ->post(route('products.store'), $this->payload(['logo' => $file]))
                ->assertSessionHasErrors('logo');
        }

        $this->assertSame(0, SaasProduct::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    // ── Estado ───────────────────────────────────────────────────────

    public function test_a_draft_needs_every_requirement_to_be_activated()
    {
        $product = SaasProduct::factory()->create(['short_description' => null]);

        $this->actingAs($this->admin)
            ->patch(route('products.status', $product), ['status' => 'activo'])
            ->assertSessionHasErrors('status');

        $message = session('errors')->first('status');
        foreach (['categoría', 'descripción corta', 'versión actual', 'módulo activo'] as $missing) {
            $this->assertStringContainsString($missing, $message);
        }

        $ready = SaasProduct::factory()->ready()->create();
        $this->patch(route('products.status', $ready), ['status' => 'activo'])->assertSessionHasNoErrors();
        $this->assertSame(ProductStatus::Active, $ready->fresh()->status);
    }

    public function test_leaving_active_requires_a_reason_and_removes_availability()
    {
        $product = SaasProduct::factory()->status(ProductStatus::Active)->create(['availability' => ProductAvailability::Available]);

        $this->actingAs($this->admin)
            ->patch(route('products.status', $product), ['status' => 'mantenimiento'])
            ->assertSessionHasErrors('reason');

        $this->patch(route('products.status', $product), ['status' => 'mantenimiento', 'reason' => 'Migración'])
            ->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame(ProductStatus::Maintenance, $product->status);
        $this->assertSame(ProductAvailability::Unavailable, $product->availability);

        $log = $product->auditLogs()->sole();
        $this->assertSame('disponible', $log->old_values['availability']);
        $this->assertStringContainsString('Migración', $log->description);
    }

    public function test_a_published_product_cannot_go_back_to_draft()
    {
        foreach ([ProductStatus::Active, ProductStatus::Maintenance, ProductStatus::Retired] as $status) {
            $product = SaasProduct::factory()->status($status)->create();

            $this->actingAs($this->admin)
                ->patch(route('products.status', $product), ['status' => 'borrador'])
                ->assertSessionHasErrors('status');

            $this->assertSame($status, $product->fresh()->status);
        }
    }

    // ── Eliminación ──────────────────────────────────────────────────

    public function test_only_drafts_can_be_deleted_and_with_password()
    {
        $draft = SaasProduct::factory()->create();

        $this->actingAs($this->admin)
            ->delete(route('products.destroy', $draft), ['password' => 'incorrecta'])
            ->assertSessionHasErrors('password');
        $this->assertNotSoftDeleted($draft);

        $this->delete(route('products.destroy', $draft), ['password' => 'password'])->assertRedirect(route('products.index'));
        $this->assertSoftDeleted($draft);
        $this->get(route('products.show', $draft))->assertNotFound();

        $active = SaasProduct::factory()->status(ProductStatus::Active)->create();
        $this->delete(route('products.destroy', $active), ['password' => 'password'])->assertForbidden();
        $this->assertNotSoftDeleted($active);
    }

    // ── Listado ──────────────────────────────────────────────────────

    public function test_the_list_searches_and_filters()
    {
        $category = ProductCategory::factory()->create();
        $legal = SaasProduct::factory()->create(['name' => 'Alfa Legal', 'category_id' => $category->id]);
        ProductDomain::factory()->for($legal, 'product')->create(['domain' => 'alfa.bo']);
        SaasProduct::factory()->status(ProductStatus::Active)->create(['name' => 'Beta Stock', 'availability' => ProductAvailability::Available]);

        $expect = fn (array $query, array $names) => $this->actingAs($this->admin)
            ->get(route('products.index', $query))
            ->assertInertia(fn (Assert $page) => $page
                ->component('products/index')
                ->where('products.data', fn ($rows) => collect($rows)->pluck('name')->all() === $names)
                ->where('statusCounts.borrador', 1)
                ->where('statusCounts.activo', 1));

        $expect([], ['Beta Stock', 'Alfa Legal']);
        $expect(['orden' => 'nombre'], ['Alfa Legal', 'Beta Stock']);
        $expect(['q' => 'legal'], ['Alfa Legal']);
        $expect(['q' => 'alfa.bo'], ['Alfa Legal']);
        $expect(['q' => '%'], []);
        $expect(['categoria' => $category->id], ['Alfa Legal']);
        $expect(['estado' => 'activo'], ['Beta Stock']);
        $expect(['disponibilidad' => 'disponible'], ['Beta Stock']);

        $this->get(route('products.index', ['estado' => 'inventado']))->assertRedirect(route('products.index'));
    }

    public function test_the_list_and_detail_do_not_run_n_plus_one_queries()
    {
        $this->actingAs($this->admin);

        $count = function (string $url): int {
            DB::enableQueryLog();
            DB::flushQueryLog();
            $this->get($url)->assertOk();

            return count(DB::getQueryLog());
        };

        $product = SaasProduct::factory()->ready()->create();
        $count(route('products.index')); // Calienta cachés.
        $listBefore = $count(route('products.index'));
        $detailBefore = $count(route('products.show', $product));

        SaasProduct::factory()->count(8)->ready()->create();
        ProductModule::factory()->count(6)->for($product, 'product')->hasFeatures(3)->create();

        $this->assertSame($listBefore, $count(route('products.index')));
        $this->assertSame($detailBefore, $count(route('products.show', $product)));
    }

    // ── Categorías ───────────────────────────────────────────────────

    public function test_categories_are_managed_and_protected_while_in_use()
    {
        $this->actingAs($this->admin);

        $this->post(route('products.categories.store'), ['name' => 'Gestión Legal'])->assertSessionHasNoErrors();
        $category = ProductCategory::firstOrFail();
        $this->assertSame('gestion-legal', $category->slug);
        $this->assertTrue($category->is_active);

        // Mismo slug aunque cambien los acentos.
        $this->post(route('products.categories.store'), ['name' => 'Gestion legal'])->assertSessionHasErrors('name');
        $this->post(route('products.categories.store'), ['name' => '¡!'])->assertSessionHasErrors('name');

        $this->put(route('products.categories.update', $category), ['name' => 'Legal', 'is_active' => false])->assertSessionHasNoErrors();
        $this->assertFalse($category->fresh()->is_active);

        // Un producto eliminado también la protege, porque es recuperable.
        $product = SaasProduct::factory()->create(['category_id' => $category->id]);
        $product->delete();
        $this->delete(route('products.categories.destroy', $category))->assertSessionHasErrors('record');
        $this->assertModelExists($category);

        $product->forceDelete();
        $this->delete(route('products.categories.destroy', $category))->assertSessionHasNoErrors();
        $this->assertModelMissing($category);
    }

    // ── Dashboard ────────────────────────────────────────────────────

    public function test_the_dashboard_counts_products()
    {
        SaasProduct::factory()->count(2)->create();
        SaasProduct::factory()->create()->delete();

        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('dashboard.stats.products.available', true)
                ->where('dashboard.stats.products.value', 2));
    }
}
