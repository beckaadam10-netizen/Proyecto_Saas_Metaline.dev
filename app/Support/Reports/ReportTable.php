<?php

namespace App\Support\Reports;

/**
 * Resultado de un reporte: lo mismo se muestra en pantalla y se exporta.
 * Los importes van como número; las fechas, como "Y-m-d".
 */
final class ReportTable
{
    /**
     * @param  list<array{key: string, label: string, type: 'text'|'money'|'date'|'number'}>  $columns
     * @param  list<array<string, mixed>>  $rows  Un "href" opcional enlaza la fila (no se exporta).
     * @param  array<string, float>|null  $totals
     * @param  list<string>  $notes
     */
    public function __construct(
        public readonly string $key,
        public readonly string $title,
        public readonly array $columns,
        public readonly array $rows,
        public readonly ?array $totals = null,
        public readonly array $notes = [],
        public readonly bool $truncated = false,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'title' => $this->title,
            'columns' => $this->columns,
            'rows' => $this->rows,
            'totals' => $this->totals,
            'notes' => $this->notes,
            'truncated' => $this->truncated,
        ];
    }
}
