<?php

namespace App\Services;

use App\Enums\BillingPeriod;
use App\Enums\PlanStatus;
use App\Models\Plan;
use App\Models\SaasProduct;
use App\Models\User;
use App\Services\Concerns\OrdersItems;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ficha de un plan: alta, edición, estado, publicación, orden y eliminación.
 *
 * Los precios están en PlanPriceService; las funcionalidades y los límites,
 * en PlanContentService. Cada operación queda en el historial.
 */
class PlanService
{
    use OrdersItems;

    public function __construct(private AuditLogger $audit, private PlanPriceService $prices) {}

    /**
     * Todo plan nace en Borrador y oculto.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, string|null>  $amounts  Importe inicial por período de facturación.
     */
    public function create(SaasProduct $product, array $data, array $amounts, User $actor): Plan
    {
        return DB::transaction(function () use ($product, $data, $amounts, $actor) {
            $this->lockProduct($product->id);

            $plan = new Plan(Arr::only($data, ['name', 'description', 'currency']));
            $plan->product_id = $product->id;
            $plan->status = PlanStatus::Draft;
            $plan->is_public = false;
            $plan->position = $this->nextPosition($product->plans());
            $plan->created_by = $actor->id;
            $plan->updated_by = $actor->id;
            $plan->save();

            $plan->forceFill(['code' => Plan::codeFor($plan->id)])->save();

            $this->audit->record($plan, 'created', "Alta del plan {$plan->code}", new: [
                ...$plan->only(['name', 'description', 'currency', 'status']),
                'product' => $product->name,
            ]);

            foreach ($amounts as $period => $amount) {
                if ($amount !== null) {
                    $this->prices->set($plan, BillingPeriod::from($period), $amount, null, $actor);
                }
            }

            return $plan;
        });
    }

    /**
     * La moneda solo cambia en Borrador; sus precios se cierran porque
     * estaban en la moneda anterior.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Plan $plan, array $data, User $actor): void
    {
        DB::transaction(function () use ($plan, $data, $actor) {
            $this->lock($plan);
            $plan->fill(Arr::only($data, ['name', 'description', 'currency']));

            if (! $plan->isDirty()) {
                return;
            }

            $currencyChanged = $plan->isDirty('currency');

            if ($currencyChanged && $plan->status !== PlanStatus::Draft) {
                throw ValidationException::withMessages([
                    'currency' => 'La moneda no se puede cambiar después de activar el plan. Crea otro plan en esa moneda.',
                ]);
            }

            $changes = array_keys($plan->getDirty());
            $old = Arr::only($plan->getOriginal(), $changes);
            $plan->updated_by = $actor->id;
            $plan->save();

            $this->audit->record($plan, 'updated', 'Datos generales actualizados', $old, $plan->only($changes));

            if ($currencyChanged) {
                $this->prices->closeAll($plan, 'Cambio de moneda');
            }
        });
    }

    /**
     * Para activar exige los requisitos del plan. Al desactivarlo también
     * deja de estar publicado.
     */
    public function changeStatus(Plan $plan, PlanStatus $status, ?string $reason, User $actor): void
    {
        DB::transaction(function () use ($plan, $status, $reason, $actor) {
            $this->lock($plan);
            $previous = $plan->status;

            if ($previous === $status) {
                return;
            }

            if (! in_array($status, $previous->transitions(), true)) {
                throw ValidationException::withMessages([
                    'status' => "Un plan en estado {$previous->label()} no puede pasar a {$status->label()}.",
                ]);
            }

            if ($status === PlanStatus::Active) {
                $missing = array_column(
                    array_filter($plan->activationRequirements(), fn (array $requirement) => ! $requirement['met']),
                    'label',
                );

                if ($missing !== []) {
                    throw ValidationException::withMessages([
                        'status' => 'Para activar el plan falta: '.implode(', ', array_map('mb_strtolower', $missing)).'.',
                    ]);
                }
            }

            $old = ['status' => $previous];
            $new = ['status' => $status];

            if ($status !== PlanStatus::Active && $plan->is_public) {
                $old['is_public'] = true;
                $new['is_public'] = false;
                $plan->is_public = false;
            }

            $plan->status = $status;
            $plan->updated_by = $actor->id;
            $plan->save();

            $this->audit->record($plan, 'status_changed', $reason ? "Motivo: {$reason}" : null, $old, $new);
        });
    }

    public function setPublic(Plan $plan, bool $public, User $actor): void
    {
        DB::transaction(function () use ($plan, $public, $actor) {
            $this->lock($plan);

            if ($plan->is_public === $public) {
                return;
            }

            if ($public && $plan->status !== PlanStatus::Active) {
                throw ValidationException::withMessages([
                    'record' => 'Solo se puede publicar un plan Activo.',
                ]);
            }

            $plan->is_public = $public;
            $plan->updated_by = $actor->id;
            $plan->save();

            $this->audit->record($plan, $public ? 'published' : 'hidden');
        });
    }

    public function reorder(Plan $plan, string $direction): void
    {
        DB::transaction(function () use ($plan, $direction) {
            $this->lockProduct($plan->product_id);

            if ($this->move($plan->product->plans(), $plan, $direction)) {
                $this->audit->record($plan, 'moved', $direction === 'subir' ? 'Se muestra antes' : 'Se muestra después');
            }
        });
    }

    /**
     * Eliminación lógica, solo en Borrador (también lo exige PlanPolicy).
     */
    public function delete(Plan $plan, User $actor): void
    {
        DB::transaction(function () use ($plan, $actor) {
            $this->lock($plan);

            if ($plan->status !== PlanStatus::Draft) {
                throw ValidationException::withMessages([
                    'record' => 'Solo se pueden eliminar planes en Borrador. Para los demás, cambia su estado a Inactivo.',
                ]);
            }

            $plan->updated_by = $actor->id;
            $plan->save();

            $this->audit->record($plan, 'deleted', "Plan {$plan->code} eliminado (recuperable)");

            $plan->delete();
        });
    }

    private function lock(Plan $plan): void
    {
        Plan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();
        $plan->refresh();
    }

    /**
     * El orden de los planes es por producto, así que se bloquea el producto.
     */
    private function lockProduct(int $productId): void
    {
        SaasProduct::query()->whereKey($productId)->lockForUpdate()->firstOrFail();
    }
}
