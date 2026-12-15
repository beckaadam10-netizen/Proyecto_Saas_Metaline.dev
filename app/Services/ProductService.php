<?php

namespace App\Services;

use App\Enums\ProductAvailability;
use App\Enums\ProductStatus;
use App\Models\SaasProduct;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Operaciones sobre la ficha de un producto SaaS: alta, edición, logo,
 * estado y eliminación. Todas van en transacción y quedan en el historial.
 *
 * Los módulos y funcionalidades están en ProductStructureService; las
 * versiones y los dominios, en ProductReleaseService.
 */
class ProductService
{
    /** Los logos son privados: solo los sirve ProductLogoController. */
    public const LOGO_DISK = 'local';

    private const LOGO_DIRECTORY = 'products/logos';

    /** Campos de la ficha que se registran en el historial. */
    private const TRACKED = [
        'name', 'slug', 'short_description', 'description', 'category_id',
        'availability', 'architecture', 'access_url', 'technical_notes',
    ];

    public function __construct(private AuditLogger $audit) {}

    /**
     * Todo producto nace en Borrador.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?UploadedFile $logo, User $actor): SaasProduct
    {
        return $this->withLogo($logo, fn (?string $path) => DB::transaction(function () use ($data, $path, $actor) {
            $product = new SaasProduct(Arr::only($data, self::TRACKED));
            $product->status = ProductStatus::Draft;
            $product->logo_path = $path;
            $product->created_by = $actor->id;
            $product->updated_by = $actor->id;
            $product->save();

            $product->forceFill(['code' => SaasProduct::codeFor($product->id)])->save();

            $this->audit->record($product, 'created', "Alta del producto {$product->code}", new: [
                ...Arr::only($product->getAttributes(), self::TRACKED),
                'status' => $product->status,
            ]);

            return $product;
        }));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(SaasProduct $product, array $data, ?UploadedFile $logo, bool $removeLogo, User $actor): SaasProduct
    {
        return $this->withLogo($logo, fn (?string $path) => DB::transaction(function () use ($product, $data, $path, $removeLogo, $actor) {
            $product->fill(Arr::only($data, self::TRACKED));

            $changes = array_keys($product->getDirty());
            $old = Arr::only($product->getOriginal(), $changes);
            $new = Arr::only($product->getAttributes(), $changes);
            $previousLogo = $product->logo_path;

            if ($path !== null) {
                $product->logo_path = $path;
            } elseif ($removeLogo) {
                $product->logo_path = null;
            }

            if (! $product->isDirty()) {
                return $product;
            }

            $logoChanged = $product->isDirty('logo_path');
            $product->updated_by = $actor->id;
            $product->save();

            if ($changes !== []) {
                $this->audit->record($product, 'updated', 'Datos generales actualizados', $old, $new);
            }

            if ($logoChanged) {
                $this->audit->record($product, 'logo_changed', $product->logo_path ? 'Logo actualizado' : 'Logo eliminado');

                if ($previousLogo !== null) {
                    // Solo se borra el archivo si la transacción se confirma.
                    DB::afterCommit(fn () => Storage::disk(self::LOGO_DISK)->delete($previousLogo));
                }
            }

            return $product;
        }));
    }

    /**
     * Cambio de estado: respeta las transiciones permitidas y, para pasar a
     * Activo, los requisitos del producto. Al dejar de estar Activo deja
     * también de ofrecerse como Disponible.
     */
    public function changeStatus(SaasProduct $product, ProductStatus $status, ?string $reason, User $actor): SaasProduct
    {
        return DB::transaction(function () use ($product, $status, $reason, $actor) {
            $this->lock($product);
            $previous = $product->status;

            if ($previous === $status) {
                return $product;
            }

            if (! in_array($status, $previous->transitions(), true)) {
                throw ValidationException::withMessages([
                    'status' => "Un producto en estado {$previous->label()} no puede pasar a {$status->label()}.",
                ]);
            }

            if ($status === ProductStatus::Active) {
                $missing = array_column(
                    array_filter($product->activationRequirements(), fn (array $requirement) => ! $requirement['met']),
                    'label',
                );

                if ($missing !== []) {
                    throw ValidationException::withMessages([
                        'status' => 'Para activar el producto falta: '.implode(', ', array_map('mb_strtolower', $missing)).'.',
                    ]);
                }
            }

            $old = ['status' => $previous];
            $new = ['status' => $status];

            if ($status !== ProductStatus::Active && $product->availability === ProductAvailability::Available) {
                $old['availability'] = $product->availability;
                $new['availability'] = ProductAvailability::Unavailable;
                $product->availability = ProductAvailability::Unavailable;
            }

            $product->status = $status;
            $product->updated_by = $actor->id;
            $product->save();

            $this->audit->record($product, 'status_changed', $reason ? "Motivo: {$reason}" : null, $old, $new);

            return $product;
        });
    }

    /**
     * Eliminación lógica: solo productos en Borrador (también lo exige
     * SaasProductPolicy). Conserva el logo porque es recuperable.
     */
    public function delete(SaasProduct $product, User $actor): void
    {
        DB::transaction(function () use ($product, $actor) {
            $this->lock($product);

            if ($product->status !== ProductStatus::Draft) {
                throw ValidationException::withMessages([
                    'record' => 'Solo se pueden eliminar productos en Borrador. Para los demás, cambia su estado a Retirado.',
                ]);
            }

            if ($product->plans()->exists()) {
                throw ValidationException::withMessages([
                    'record' => 'Este producto tiene planes. Elimínalos antes de eliminar el producto.',
                ]);
            }

            $product->updated_by = $actor->id;
            $product->save();

            $this->audit->record($product, 'deleted', "Producto {$product->code} eliminado (recuperable)");

            $product->delete();
        });
    }

    /**
     * Guarda el logo antes de la operación y lo descarta si esta falla, para
     * no dejar archivos huérfanos.
     *
     * @param  callable(string|null): SaasProduct  $operation
     */
    private function withLogo(?UploadedFile $logo, callable $operation): SaasProduct
    {
        $path = null;

        if ($logo !== null) {
            // Nombre aleatorio: nunca se usa el nombre que envía el navegador.
            $path = $logo->store(self::LOGO_DIRECTORY, self::LOGO_DISK)
                ?: throw new RuntimeException('No se pudo guardar el logo del producto.');
        }

        try {
            return $operation($path);
        } catch (Throwable $exception) {
            if ($path !== null) {
                Storage::disk(self::LOGO_DISK)->delete($path);
            }

            throw $exception;
        }
    }

    /**
     * Bloquea la fila y relee el producto, para validar sobre datos vigentes.
     */
    private function lock(SaasProduct $product): void
    {
        SaasProduct::query()->whereKey($product->id)->lockForUpdate()->firstOrFail();
        $product->refresh();
    }
}
