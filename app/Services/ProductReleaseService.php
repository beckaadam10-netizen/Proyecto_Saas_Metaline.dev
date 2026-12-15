<?php

namespace App\Services;

use App\Models\ProductDomain;
use App\Models\ProductVersion;
use App\Models\SaasProduct;
use App\Models\User;
use Closure;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Versiones y dominios de un producto SaaS. Son registros del catálogo:
 * no despliegan código ni modifican DNS.
 */
class ProductReleaseService
{
    public function __construct(private AuditLogger $audit) {}

    // ── Versiones ────────────────────────────────────────────────────

    /**
     * La primera versión publicada queda como actual automáticamente.
     *
     * @param  array<string, mixed>  $data
     */
    public function addVersion(SaasProduct $product, array $data, bool $current, User $actor): ProductVersion
    {
        return $this->locked($product, function () use ($product, $data, $current, $actor) {
            $version = new ProductVersion($data);
            $version->created_by = $actor->id;

            if ($current) {
                $this->ensureReleased($version);
            }

            $makeCurrent = $current || ($version->isReleased() && $product->currentVersion()->doesntExist());

            if ($makeCurrent) {
                $product->versions()->update(['is_current' => false]);
            }

            $version->is_current = $makeCurrent;
            $product->versions()->save($version);

            $this->audit->record($product, 'version_added', "Versión {$version->number}", new: $version->only(['number', 'released_at', 'notes', 'is_current']));

            return $version;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateVersion(SaasProduct $product, ProductVersion $version, array $data): void
    {
        $this->locked($product, function () use ($product, $version, $data) {
            $version->refresh()->fill($data);

            if ($version->is_current) {
                $this->ensureReleased($version);
            }

            if (! $version->isDirty()) {
                return;
            }

            $changes = array_keys($version->getDirty());
            $old = Arr::only($version->getOriginal(), $changes);
            $version->save();

            $this->audit->record($product, 'version_updated', "Versión {$version->number}", $old, $version->only($changes));
        });
    }

    public function setCurrentVersion(SaasProduct $product, ProductVersion $version): void
    {
        $this->locked($product, function () use ($product, $version) {
            $version->refresh();

            if ($version->is_current) {
                return;
            }

            $this->ensureReleased($version);

            $previous = $product->currentVersion()->first();
            $product->versions()->update(['is_current' => false]);
            $version->forceFill(['is_current' => true])->save();

            $this->audit->record(
                $product,
                'version_current',
                null,
                $previous ? ['current_version' => $previous->number] : [],
                ['current_version' => $version->number],
            );
        });
    }

    public function removeVersion(SaasProduct $product, ProductVersion $version): void
    {
        $this->locked($product, function () use ($product, $version) {
            $version->refresh();

            if ($version->is_current) {
                throw ValidationException::withMessages([
                    'record' => 'No se puede eliminar la versión actual. Marca otra como actual primero.',
                ]);
            }

            $version->delete();

            $this->audit->record($product, 'version_removed', "Versión {$version->number}", $version->only(['number', 'released_at']));
        });
    }

    // ── Dominios ─────────────────────────────────────────────────────

    /**
     * @param  array<string, mixed>  $data
     */
    public function addDomain(SaasProduct $product, array $data, bool $primary): ProductDomain
    {
        return $this->locked($product, function () use ($product, $data, $primary) {
            $makePrimary = $primary || $product->domains()->doesntExist();

            if ($makePrimary) {
                $product->domains()->update(['is_primary' => false]);
            }

            $domain = new ProductDomain($data);
            $domain->is_primary = $makePrimary;
            $product->domains()->save($domain);

            $this->audit->record($product, 'domain_added', $domain->domain, new: $domain->only(['domain', 'environment', 'notes', 'is_primary']));

            return $domain;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateDomain(SaasProduct $product, ProductDomain $domain, array $data): void
    {
        $this->locked($product, function () use ($product, $domain, $data) {
            $domain->fill($data);

            if (! $domain->isDirty()) {
                return;
            }

            $changes = array_keys($domain->getDirty());
            $old = Arr::only($domain->getOriginal(), $changes);
            $domain->save();

            $this->audit->record($product, 'domain_updated', $domain->domain, $old, Arr::only($domain->getAttributes(), $changes));
        });
    }

    public function setPrimaryDomain(SaasProduct $product, ProductDomain $domain): void
    {
        $this->locked($product, function () use ($product, $domain) {
            if ($domain->refresh()->is_primary) {
                return;
            }

            $product->domains()->update(['is_primary' => false]);
            $domain->forceFill(['is_primary' => true])->save();

            $this->audit->record($product, 'domain_primary', $domain->domain);
        });
    }

    public function removeDomain(SaasProduct $product, ProductDomain $domain): void
    {
        $this->locked($product, function () use ($product, $domain) {
            $wasPrimary = $domain->refresh()->is_primary;
            $domain->delete();

            // Si era el principal, el dominio más antiguo pasa a serlo.
            if ($wasPrimary) {
                $product->domains()->oldest('id')->first()?->forceFill(['is_primary' => true])->save();
            }

            $this->audit->record($product, 'domain_removed', $domain->domain, $domain->only(['domain', 'environment']));
        });
    }

    // ── Apoyo ────────────────────────────────────────────────────────

    private function ensureReleased(ProductVersion $version): void
    {
        if (! $version->isReleased()) {
            throw ValidationException::withMessages([
                'released_at' => 'La versión actual necesita una fecha de publicación que no sea futura.',
                'record' => "La versión {$version->number} todavía no está publicada: indica su fecha de publicación.",
            ]);
        }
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
            $product->refresh();

            return $operation();
        });
    }
}
