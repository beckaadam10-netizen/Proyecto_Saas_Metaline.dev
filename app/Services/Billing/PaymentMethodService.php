<?php

namespace App\Services\Billing;

use App\Enums\PaymentMethodType;
use App\Models\PaymentMethod;
use App\Services\AuditLogger;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Catálogo de métodos de pago. No se eliminan: se desactivan.
 */
class PaymentMethodService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): PaymentMethod
    {
        return DB::transaction(function () use ($data) {
            $method = new PaymentMethod($data);
            $method->is_active ??= true;
            $method->save();

            $this->audit->record($method, 'created', "Método de pago: {$method->name}", new: $method->only(['name', 'type', 'requires_reference', 'bank_name', 'account_alias', 'account_last4']));

            return $method;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PaymentMethod $method, array $data): void
    {
        DB::transaction(function () use ($method, $data) {
            $method->fill($data);

            if (! $method->isDirty()) {
                return;
            }

            $changes = array_keys($method->getDirty());
            $old = Arr::only($method->getOriginal(), $changes);
            $method->save();

            $this->audit->record($method, 'updated', "Método de pago: {$method->name}", $old, $method->only($changes));
        });
    }

    /**
     * Crea un método por cada clase habitual. Solo con el catálogo vacío.
     */
    public function createDefaults(): void
    {
        DB::transaction(function () {
            if (PaymentMethod::query()->lockForUpdate()->exists()) {
                return;
            }

            foreach (PaymentMethodType::cases() as $type) {
                $this->create([
                    'name' => $type->label(),
                    'type' => $type->value,
                    'requires_reference' => $type->usuallyHasReference(),
                ]);
            }
        });
    }
}
