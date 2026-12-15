<?php

namespace App\Services;

use App\Enums\LimitValueType;
use App\Enums\PlanStatus;
use App\Models\PlanLimit;
use App\Models\ProductLimit;
use App\Models\SaasProduct;
use App\Services\Concerns\OrdersItems;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Definición de los límites de uso de un producto. Cada producto tiene los
 * suyos; la cantidad que permite cada plan la gestiona PlanContentService.
 */
class ProductLimitService
{
    use OrdersItems;

    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function add(SaasProduct $product, array $data): ProductLimit
    {
        return $this->locked($product, function () use ($product, $data) {
            $limit = new ProductLimit($data);
            $limit->allows_unlimited ??= false;
            $limit->key = $this->uniqueKey($product->limits(), $data['name'], 'limite', 90);
            $limit->position = $this->nextPosition($product->limits());
            $product->limits()->save($limit);

            $this->audit->record($product, 'limit_added', "Límite agregado: {$limit->name}", new: $limit->only(['name', 'description', 'value_type', 'unit', 'allows_unlimited']));

            return $limit;
        });
    }

    /**
     * No permite cambios que dejarían sin sentido las cantidades que los
     * planes ya tienen definidas.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(SaasProduct $product, ProductLimit $limit, array $data): void
    {
        $this->locked($product, function () use ($product, $limit, $data) {
            $limit->fill($data);

            if (! $limit->isDirty()) {
                return;
            }

            if ($limit->isDirty('value_type') && $limit->value_type === LimitValueType::Integer
                && $this->livePlanLimits($limit)->whereRaw('value <> ROUND(value)')->exists()) {
                throw ValidationException::withMessages([
                    'value_type' => 'Hay planes con cantidades decimales en este límite. Cámbialas antes.',
                ]);
            }

            if ($limit->isDirty('allows_unlimited') && ! $limit->allows_unlimited
                && $this->livePlanLimits($limit)->where('is_unlimited', true)->exists()) {
                throw ValidationException::withMessages([
                    'allows_unlimited' => 'Hay planes que lo ofrecen como ilimitado. Defíneles una cantidad antes.',
                ]);
            }

            $changes = array_keys($limit->getDirty());
            $old = Arr::only($limit->getOriginal(), $changes);
            $limit->save();

            $this->audit->record($product, 'limit_updated', "Límite modificado: {$limit->name}", $old, $limit->only($changes));
        });
    }

    public function reorder(SaasProduct $product, ProductLimit $limit, string $direction): void
    {
        $this->locked($product, function () use ($product, $limit, $direction) {
            if ($this->move($product->limits(), $limit, $direction)) {
                $this->audit->record($product, 'limit_moved', "{$limit->name} ".($direction === 'subir' ? 'sube' : 'baja'));
            }
        });
    }

    public function remove(SaasProduct $product, ProductLimit $limit): void
    {
        $this->locked($product, function () use ($product, $limit) {
            // Los planes activados lo necesitan; en los borradores desaparece.
            if ($this->livePlanLimits($limit)
                ->whereHas('plan', fn ($plan) => $plan->where('status', '!=', PlanStatus::Draft->value))
                ->exists()) {
                throw ValidationException::withMessages([
                    'record' => 'Este límite forma parte de planes que ya fueron activados y no se puede eliminar.',
                ]);
            }

            $limit->delete();

            $this->audit->record($product, 'limit_removed', "Límite eliminado: {$limit->name}", $limit->only(['name', 'unit']));
        });
    }

    /**
     * Cantidades de este límite en planes no eliminados.
     *
     * @return Builder<PlanLimit>
     */
    private function livePlanLimits(ProductLimit $limit)
    {
        return PlanLimit::query()->where('limit_id', $limit->id)->whereHas('plan');
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $operation
     * @return T
     */
    private function locked(SaasProduct $product, Closure $operation): mixed
    {
        return DB::transaction(function () use ($product, $operation) {
            SaasProduct::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();

            return $operation();
        });
    }
}
