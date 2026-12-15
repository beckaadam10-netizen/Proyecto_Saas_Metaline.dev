<?php

namespace App\Http\Requests\Plans;

use App\Enums\BillingPeriod;
use App\Enums\Currency;
use App\Enums\ProductStatus;
use App\Models\Plan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Alta y edición de la ficha de un plan. El producto solo se elige al
 * crearlo: las funcionalidades y los límites del plan dependen de él.
 */
class PlanRequest extends FormRequest
{
    public const MAX_AMOUNT = 99999999.99;

    public function authorize(): bool
    {
        $plan = $this->plan();

        return $plan
            ? $this->user()->can('update', $plan)
            : $this->user()->can('create', Plan::class);
    }

    protected function prepareForValidation(): void
    {
        $description = $this->input('description');

        $this->merge([
            'description' => is_string($description) ? str_replace("\r\n", "\n", $description) : $description,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $plan = $this->plan();
        $productId = $plan ? $plan->product_id : $this->input('product_id');

        $rules = [
            'name' => [
                'required', 'string', 'max:80',
                // Único en el producto, entre planes no eliminados.
                Rule::unique('plans', 'name')
                    ->where('product_id', is_scalar($productId) ? $productId : null)
                    ->whereNull('deleted_at')
                    ->ignore($plan),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'currency' => ['required', Rule::enum(Currency::class)],
        ];

        if ($plan === null) {
            $rules['product_id'] = [
                'required', 'integer',
                Rule::exists('saas_products', 'id')
                    ->whereNull('deleted_at')
                    ->whereNot('status', ProductStatus::Retired->value),
            ];
            $rules['prices'] = ['nullable', 'array:'.implode(',', array_column(BillingPeriod::cases(), 'value'))];
            $rules['prices.*'] = self::amountRules('nullable');
        }

        return $rules;
    }

    /**
     * @return list<string>
     */
    public static function amountRules(string $presence): array
    {
        return [$presence, 'numeric', 'decimal:0,2', 'min:0', 'max:'.self::MAX_AMOUNT];
    }

    public function attributes(): array
    {
        return [
            'product_id' => 'producto',
            'name' => 'nombre',
            'description' => 'descripción',
            'currency' => 'moneda',
            'prices.mensual' => 'precio mensual',
            'prices.anual' => 'precio anual',
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'Este producto ya tiene un plan con ese nombre.',
            'product_id.exists' => 'Selecciona un producto que no esté retirado.',
        ];
    }

    private function plan(): ?Plan
    {
        return $this->route('plan');
    }
}
