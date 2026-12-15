<?php

namespace App\Support;

use App\Enums\DomainEnvironment;
use App\Enums\LimitValueType;
use App\Enums\ProductArchitecture;
use App\Enums\ProductAvailability;
use App\Enums\ProductStatus;
use App\Models\AuditLog;
use App\Models\ProductCategory;
use App\Models\ProductDomain;
use App\Models\ProductFeature;
use App\Models\ProductModule;
use App\Models\ProductVersion;
use App\Models\SaasProduct;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Convierte los modelos del catálogo en los datos que recibe React.
 * Solo se envían los campos necesarios para cada pantalla.
 */
final class ProductPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function listItem(SaasProduct $product): array
    {
        return [
            'id' => $product->id,
            'code' => $product->code,
            'name' => $product->name,
            'slug' => $product->slug,
            'shortDescription' => $product->short_description,
            'category' => $product->category?->name,
            'logoUrl' => self::logoUrl($product),
            'version' => $product->currentVersion?->number,
            'status' => $product->status->value,
            'statusLabel' => $product->status->label(),
            'availability' => $product->availability->value,
            'availabilityLabel' => $product->availability->label(),
            'modulesCount' => (int) ($product->modules_count ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(SaasProduct $product): array
    {
        return [
            ...self::listItem($product),
            'description' => $product->description,
            'architecture' => $product->architecture->value,
            'architectureLabel' => $product->architecture->label(),
            'accessUrl' => $product->access_url,
            'technicalNotes' => $product->technical_notes,
            'versionReleasedAt' => $product->currentVersion?->released_at?->toDateString(),
            'createdBy' => $product->creator?->name,
            'createdAt' => $product->created_at?->toIso8601String(),
            'updatedAt' => $product->updated_at?->toIso8601String(),
            'transitions' => array_map(fn (ProductStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
                'requiresReason' => $status->requiresReason(),
            ], $product->status->transitions()),
            'requirements' => $product->activationRequirements(),
        ];
    }

    /**
     * Datos para el formulario de edición.
     *
     * @return array<string, mixed>
     */
    public static function form(SaasProduct $product): array
    {
        return [
            'id' => $product->id,
            'code' => $product->code,
            'name' => $product->name,
            'slug' => $product->slug,
            'short_description' => $product->short_description ?? '',
            'description' => $product->description ?? '',
            'category_id' => $product->category_id,
            'availability' => $product->availability->value,
            'architecture' => $product->architecture->value,
            'access_url' => $product->access_url ?? '',
            'technical_notes' => $product->technical_notes ?? '',
            'logoUrl' => self::logoUrl($product),
            'status' => $product->status->value,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function module(ProductModule $module): array
    {
        return [
            'id' => $module->id,
            'key' => $module->key,
            'name' => $module->name,
            'description' => $module->description,
            'isActive' => $module->is_active,
            'features' => $module->features->map(fn (ProductFeature $feature) => [
                'id' => $feature->id,
                'key' => $feature->key,
                'name' => $feature->name,
                'description' => $feature->description,
                'isActive' => $feature->is_active,
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function version(ProductVersion $version): array
    {
        return [
            'id' => $version->id,
            'number' => $version->number,
            'releasedAt' => $version->released_at?->toDateString(),
            'isReleased' => $version->isReleased(),
            'notes' => $version->notes,
            'isCurrent' => $version->is_current,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function domain(ProductDomain $domain): array
    {
        return [
            'id' => $domain->id,
            'domain' => $domain->domain,
            'environment' => $domain->environment->value,
            'environmentLabel' => $domain->environment->label(),
            'notes' => $domain->notes,
            'isPrimary' => $domain->is_primary,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function category(ProductCategory $category): array
    {
        return [
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
            'description' => $category->description,
            'isActive' => $category->is_active,
            'productsCount' => (int) ($category->products_count ?? 0),
        ];
    }

    /**
     * Historial del producto, con el nombre de las categorías resuelto en
     * una sola consulta.
     *
     * @param  Collection<int, AuditLog>  $logs
     * @return list<array<string, mixed>>
     */
    public static function history(Collection $logs): array
    {
        $categories = ProductCategory::query()->pluck('name', 'id');

        $display = fn (string $field, mixed $value) => match ($field) {
            'status' => ProductStatus::tryFrom($value)?->label() ?? $value,
            'availability' => ProductAvailability::tryFrom($value)?->label() ?? $value,
            'architecture' => ProductArchitecture::tryFrom($value)?->label() ?? $value,
            'environment' => DomainEnvironment::tryFrom($value)?->label() ?? $value,
            'category_id' => $categories[$value] ?? 'Categoría eliminada',
            'value_type' => LimitValueType::tryFrom($value)?->label() ?? $value,
            'is_current', 'is_primary', 'allows_unlimited' => $value ? 'Sí' : 'No',
            default => is_string($value) ? Str::limit($value, 200) : $value,
        };

        return $logs
            ->map(fn (AuditLog $log) => AuditLogPresenter::entry($log, self::FIELD_LABELS, $display))
            ->values()
            ->all();
    }

    private const FIELD_LABELS = [
        'name' => 'Nombre',
        'slug' => 'Slug',
        'short_description' => 'Descripción corta',
        'description' => 'Descripción',
        'category_id' => 'Categoría',
        'availability' => 'Disponibilidad',
        'architecture' => 'Arquitectura',
        'access_url' => 'URL de acceso',
        'technical_notes' => 'Obs. técnicas',
        'status' => 'Estado',
        'number' => 'Versión',
        'current_version' => 'Versión actual',
        'released_at' => 'Publicación',
        'notes' => 'Notas',
        'is_current' => 'Actual',
        'domain' => 'Dominio',
        'environment' => 'Uso',
        'is_primary' => 'Principal',
        'value_type' => 'Tipo de valor',
        'unit' => 'Unidad',
        'allows_unlimited' => 'Admite ilimitado',
    ];

    /**
     * Catálogos para los formularios. Incluye la categoría del producto
     * aunque esté desactivada.
     *
     * @return array<string, mixed>
     */
    public static function options(?SaasProduct $product = null): array
    {
        $categories = ProductCategory::query()
            ->where('is_active', true)
            ->when($product?->category_id, fn ($query, $id) => $query->orWhere('id', $id))
            ->orderBy('name')
            ->get(['id', 'name']);

        return [
            'categories' => self::categoryOptions($categories),
            'statuses' => ProductStatus::options(),
            'availabilities' => ProductAvailability::options(),
            'architectures' => ProductArchitecture::options(),
            'environments' => DomainEnvironment::options(),
            'limitValueTypes' => LimitValueType::options(),
        ];
    }

    /**
     * @param  Collection<int, ProductCategory>  $categories
     * @return list<array{value: string, label: string}>
     */
    public static function categoryOptions(Collection $categories): array
    {
        return $categories
            ->map(fn (ProductCategory $category) => ['value' => (string) $category->id, 'label' => $category->name])
            ->values()
            ->all();
    }

    /**
     * El parámetro "v" cambia con el archivo, para no ver un logo anterior
     * guardado en la caché del navegador.
     */
    private static function logoUrl(SaasProduct $product): ?string
    {
        return $product->logo_path
            ? route('products.logo', ['product' => $product, 'v' => substr(md5($product->logo_path), 0, 8)], false)
            : null;
    }
}
