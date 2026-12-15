<?php

namespace App\Http\Requests\Products;

use App\Enums\ProductArchitecture;
use App\Enums\ProductAvailability;
use App\Enums\ProductStatus;
use App\Models\SaasProduct;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de la ficha de un producto.
 *
 * Mientras está en Borrador casi todo es opcional. Una vez publicado no
 * puede quedarse sin los datos que se exigieron para activarlo.
 */
class ProductRequest extends FormRequest
{
    public const SLUG_PATTERN = '/^[a-z0-9]+(-[a-z0-9]+)*$/';

    /** 2 MB, el mismo límite que trae PHP por defecto (upload_max_filesize). */
    public const LOGO_MAX_KB = 2048;

    public function authorize(): bool
    {
        $product = $this->product();

        return $product
            ? $this->user()->can('update', $product)
            : $this->user()->can('create', SaasProduct::class);
    }

    protected function prepareForValidation(): void
    {
        $slug = $this->filled('slug') ? $this->input('slug') : $this->input('name');

        $this->merge([
            'slug' => Str::slug(is_string($slug) ? $slug : ''),
            'category_id' => $this->input('category_id') === 'ninguna' ? null : $this->input('category_id'),
            // Mismo salto de línea siempre: evita cambios falsos en el historial.
            'description' => $this->normalizeText('description'),
            'technical_notes' => $this->normalizeText('technical_notes'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $product = $this->product();
        $required = $product && $product->status !== ProductStatus::Draft ? 'required' : 'nullable';

        return [
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'required', 'string', 'max:140', 'regex:'.self::SLUG_PATTERN,
                Rule::unique('saas_products', 'slug')->ignore($product),
            ],
            'short_description' => [$required, 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'category_id' => [
                $required, 'integer',
                // Categorías activas, o la que el producto ya tenía asignada.
                Rule::exists('product_categories', 'id')->where(function ($query) use ($product) {
                    $query->where(fn ($query) => $query
                        ->where('is_active', true)
                        ->when($product?->category_id, fn ($query, $id) => $query->orWhere('id', $id)));
                }),
            ],
            'availability' => [
                'required',
                Rule::enum(ProductAvailability::class),
                function (string $attribute, mixed $value, Closure $fail) use ($product) {
                    if ($value === ProductAvailability::Available->value && $product?->status !== ProductStatus::Active) {
                        $fail('Solo un producto Activo puede estar Disponible.');
                    }
                },
            ],
            'architecture' => ['required', Rule::enum(ProductArchitecture::class)],
            'access_url' => ['nullable', 'url:http,https', 'max:255'],
            'technical_notes' => ['nullable', 'string', 'max:5000'],
            // Sin SVG: puede contener código.
            'logo' => [
                'nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:'.self::LOGO_MAX_KB,
                'dimensions:min_width=64,min_height=64,max_width=4000,max_height=4000',
            ],
            'remove_logo' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre comercial',
            'slug' => 'slug',
            'short_description' => 'descripción corta',
            'description' => 'descripción completa',
            'category_id' => 'categoría',
            'availability' => 'disponibilidad comercial',
            'architecture' => 'tipo de arquitectura',
            'access_url' => 'URL de acceso',
            'technical_notes' => 'observaciones técnicas',
            'logo' => 'logo',
        ];
    }

    public function messages(): array
    {
        return [
            'slug.required' => 'El slug debe contener letras o números.',
            'slug.unique' => 'Ese slug ya está en uso (incluidos los productos eliminados).',
            'category_id.exists' => 'Selecciona una categoría activa.',
            'logo.image' => 'El logo debe ser una imagen PNG, JPG o WebP.',
            'logo.mimes' => 'El logo debe ser una imagen PNG, JPG o WebP.',
            'logo.max' => 'El logo no puede superar los 2 MB.',
            'logo.uploaded' => 'No se pudo subir el logo. Comprueba que no supere los 2 MB.',
            'logo.dimensions' => 'El logo debe medir entre 64 y 4000 píxeles por lado.',
        ];
    }

    private function product(): ?SaasProduct
    {
        return $this->route('product');
    }

    private function normalizeText(string $field): mixed
    {
        $value = $this->input($field);

        return is_string($value) ? str_replace("\r\n", "\n", $value) : $value;
    }
}
