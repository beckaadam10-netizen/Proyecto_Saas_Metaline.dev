<?php

namespace App\Services;

use App\Enums\PlanFeatureMode;
use App\Enums\PlanStatus;
use App\Models\Plan;
use App\Models\PlanFeature;
use App\Models\PlanLimit;
use App\Models\ProductFeature;
use App\Models\ProductLimit;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Contenido de un plan: funcionalidades (con sus detalles) y límites.
 *
 * Define lo que se ofrece. Que un cliente pueda usar una funcionalidad o
 * haya superado un límite lo deberá comprobar Laravel en cada producto SaaS.
 */
class PlanContentService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Reemplaza las funcionalidades del plan por las indicadas. Conserva las
     * filas que no cambian y registra solo las diferencias.
     *
     * @param  list<array{feature_id: int, mode: string, values?: list<array{name: string, value: string}>}>  $features
     */
    public function syncFeatures(Plan $plan, array $features): void
    {
        DB::transaction(function () use ($plan, $features) {
            $this->lock($plan);

            $before = $this->describeFeatures($plan);
            $selected = collect($features)->keyBy(fn (array $item) => (int) $item['feature_id']);
            $existing = $plan->planFeatures()->get()->keyBy('feature_id');

            $existing->diffKeys($selected)->each->delete();

            foreach ($selected as $featureId => $item) {
                /** @var PlanFeature $planFeature */
                $planFeature = $existing->get($featureId) ?? $plan->planFeatures()->make(['feature_id' => $featureId]);
                $planFeature->mode = PlanFeatureMode::from($item['mode']);
                $planFeature->save();

                $this->syncValues($planFeature, $item['values'] ?? []);
            }

            if ($plan->status !== PlanStatus::Draft && ! $plan->hasIncludedFeature()) {
                throw ValidationException::withMessages([
                    'features' => 'Un plan que ya fue activado necesita al menos una funcionalidad incluida.',
                ]);
            }

            $this->recordDifferences($plan, 'features_updated', $before, $this->describeFeatures($plan));
        });
    }

    /**
     * Fija la cantidad de cada límite. Un valor vacío significa "sin
     * definir" y solo se admite en Borrador.
     *
     * @param  array<int, array{is_unlimited?: bool, value?: string|int|float|null}>  $limits  Por id de límite.
     */
    public function syncLimits(Plan $plan, array $limits): void
    {
        DB::transaction(function () use ($plan, $limits) {
            $this->lock($plan);

            $before = $this->describeLimits($plan);

            foreach ($limits as $limitId => $item) {
                $unlimited = (bool) ($item['is_unlimited'] ?? false);
                $value = $unlimited ? null : ($item['value'] ?? null);

                if (! $unlimited && blank($value)) {
                    $plan->planLimits()->where('limit_id', $limitId)->delete();

                    continue;
                }

                $plan->planLimits()->updateOrCreate(
                    ['limit_id' => $limitId],
                    ['is_unlimited' => $unlimited, 'value' => $value],
                );
            }

            if ($plan->status !== PlanStatus::Draft && $plan->missingLimitsCount() > 0) {
                throw ValidationException::withMessages([
                    'limits' => 'Un plan que ya fue activado necesita todos sus límites definidos.',
                ]);
            }

            $this->recordDifferences($plan, 'limits_updated', $before, $this->describeLimits($plan));
        });
    }

    /**
     * @param  list<array{name: string, value: string}>  $values
     */
    private function syncValues(PlanFeature $planFeature, array $values): void
    {
        $wanted = array_map(fn (array $value) => ['name' => $value['name'], 'value' => $value['value']], array_values($values));
        $current = $planFeature->values()->get()->map(fn ($value) => $value->only(['name', 'value']))->all();

        if ($wanted === $current) {
            return;
        }

        $planFeature->values()->delete();

        foreach ($wanted as $index => $value) {
            $planFeature->values()->create([...$value, 'position' => $index + 1]);
        }
    }

    /**
     * @return array<string, string> "Módulo: Funcionalidad" => texto legible
     */
    private function describeFeatures(Plan $plan): array
    {
        return $plan->planFeatures()
            ->with(['feature.module', 'values'])
            ->get()
            ->mapWithKeys(function (PlanFeature $item) {
                /** @var ProductFeature $feature */
                $feature = $item->feature;
                $details = $item->values->map(fn ($value) => "{$value->name}: {$value->value}")->implode('; ');

                return ["{$feature->module->name}: {$feature->name}" => $item->mode->label().($details !== '' ? " ({$details})" : '')];
            })
            ->all();
    }

    /**
     * @return array<string, string> Límite => texto legible
     */
    private function describeLimits(Plan $plan): array
    {
        return $plan->planLimits()
            ->with('limit')
            ->get()
            ->mapWithKeys(function (PlanLimit $item) {
                /** @var ProductLimit $limit */
                $limit = $item->limit;

                return [$limit->name => $item->is_unlimited ? 'Ilimitado' : $item->formattedValue().' '.$limit->unit];
            })
            ->all();
    }

    /**
     * @param  array<string, string>  $before
     * @param  array<string, string>  $after
     */
    private function recordDifferences(Plan $plan, string $event, array $before, array $after): void
    {
        $old = array_diff_assoc($before, $after);
        $new = array_diff_assoc($after, $before);

        if ($old !== [] || $new !== []) {
            $this->audit->record($plan, $event, null, $old, $new);
        }
    }

    private function lock(Plan $plan): void
    {
        Plan::query()->whereKey($plan->id)->lockForUpdate()->firstOrFail();
        $plan->refresh();
    }
}
