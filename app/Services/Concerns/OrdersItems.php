<?php

namespace App\Services\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Orden y claves estables de los elementos de un producto. Debe usarse con
 * el producto bloqueado, para que dos personas no generen la misma posición.
 */
trait OrdersItems
{
    /**
     * Intercambia el elemento con su vecino y renumera las posiciones.
     * Devuelve false si ya estaba en el extremo.
     */
    private function move(HasMany $siblings, Model $item, string $direction): bool
    {
        $items = $siblings->get()->all();
        $index = array_search($item->id, array_column($items, 'id'), true);
        $target = $direction === 'subir' ? $index - 1 : $index + 1;

        if ($index === false || ! isset($items[$target])) {
            return false;
        }

        [$items[$index], $items[$target]] = [$items[$target], $items[$index]];

        foreach ($items as $position => $sibling) {
            if ($sibling->position !== $position + 1) {
                $sibling->forceFill(['position' => $position + 1])->save();
            }
        }

        return true;
    }

    private function nextPosition(HasMany $siblings): int
    {
        return (int) $siblings->max('position') + 1;
    }

    /**
     * Clave estable derivada del nombre, sin repetir entre sus hermanos.
     */
    private function uniqueKey(HasMany $siblings, string $name, string $fallback, int $length): string
    {
        $base = rtrim(Str::limit(Str::slug($name), $length, ''), '-') ?: $fallback;
        $taken = $siblings->pluck('key')->all();
        $key = $base;

        for ($suffix = 2; in_array($key, $taken, true); $suffix++) {
            $key = "{$base}-{$suffix}";
        }

        return $key;
    }
}
