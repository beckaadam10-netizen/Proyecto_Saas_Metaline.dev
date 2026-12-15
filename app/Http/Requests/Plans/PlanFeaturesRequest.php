<?php

namespace App\Http\Requests\Plans;

use App\Enums\PlanFeatureMode;
use App\Models\Plan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Funcionalidades de un plan: solo se envían las incluidas u opcionales.
 */
class PlanFeaturesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('plan'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'features' => ['present', 'array', 'max:1000'],
            'features.*.feature_id' => ['required', 'integer', 'distinct'],
            'features.*.mode' => ['required', Rule::enum(PlanFeatureMode::class)],
            'features.*.values' => ['sometimes', 'array', 'max:10'],
            'features.*.values.*.name' => ['required', 'string', 'max:80'],
            'features.*.values.*.value' => ['required', 'string', 'max:160'],
        ];
    }

    /**
     * Las funcionalidades deben ser del producto del plan. Una desactivada
     * en el catálogo solo se admite si el plan ya la tenía.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            /** @var Plan $plan */
            $plan = $this->route('plan');
            $items = $this->input('features', []);

            $allowed = $plan->product->features()
                ->where('product_features.is_active', true)
                ->where('product_modules.is_active', true)
                ->pluck('product_features.id')
                ->merge($plan->planFeatures()->pluck('feature_id'))
                ->flip();

            foreach ($items as $index => $item) {
                if (! $allowed->has((int) $item['feature_id'])) {
                    $validator->errors()->add("features.{$index}.feature_id", 'Esa funcionalidad no está disponible en el producto.');
                }

                // Igual que la base de datos: sin distinguir mayúsculas ni acentos.
                $names = array_map(
                    fn (array $value) => Str::lower(Str::ascii($value['name'])),
                    $item['values'] ?? [],
                );

                if (count($names) !== count(array_unique($names))) {
                    $validator->errors()->add("features.{$index}.values", 'No repitas el nombre de un detalle.');
                }
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'features.*.mode' => 'modalidad',
            'features.*.values' => 'detalles',
            'features.*.values.*.name' => 'detalle',
            'features.*.values.*.value' => 'valor',
        ];
    }
}
