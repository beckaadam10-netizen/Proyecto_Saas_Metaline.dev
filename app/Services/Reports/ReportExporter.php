<?php

namespace App\Services\Reports;

use App\Models\User;
use App\Support\DocumentPdf;
use App\Support\Reports\ReportFilters;
use App\Support\Reports\ReportTable;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exporta un reporte a PDF o a Excel con los mismos datos de la pantalla.
 */
class ReportExporter
{
    public function pdf(ReportTable $table, ReportFilters $filters, User $user): Response
    {
        $content = DocumentPdf::output('reports.pdf', [
            'table' => $table,
            'filters' => $filters->describe(FinancialReports::usesPeriod($table->key)),
            'currency' => $filters->currency,
            'generated' => $this->generated($user),
            'notes' => $this->notes($table),
            'money' => fn (float|int|null $amount) => DocumentPdf::money((string) $amount, $filters->currency),
        ], 'landscape');

        return response($content, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$this->fileName($table, 'pdf').'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function excel(ReportTable $table, ReportFilters $filters, User $user): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'reporte');
        $bold = new Style(fontBold: true);
        $header = new Style(fontBold: true, fontColor: 'FFFFFF', backgroundColor: '2B000B');
        $money = new Style(format: '#,##0.00');
        $moneyBold = new Style(fontBold: true, format: '#,##0.00');
        $date = new Style(format: 'dd/mm/yyyy');

        $options = new Options;
        foreach ($table->columns as $index => $column) {
            $options->setColumnWidth(match ($column['type']) {
                'money' => 16,
                'date', 'number' => 13,
                default => 26,
            }, $index + 1);
        }

        $writer = new Writer($options);
        $writer->openToFile($path);

        // Ningún texto se interpreta como fórmula: los datos vienen de usuarios.
        $text = fn (?string $value, ?Style $style = null) => Cell::fromValue($value, $style, detectFormulas: false);

        $writer->addRow(new Row([$text($table->title, new Style(fontBold: true, fontSize: 14))]));
        foreach ([...$filters->describe(FinancialReports::usesPeriod($table->key)), $this->generated($user)] as $line) {
            $writer->addRow(new Row([$text($line)]));
        }
        $writer->addRow(new Row([]));

        $writer->addRow(new Row(array_map(fn (array $column) => $text($column['label'], $header), $table->columns)));

        foreach ($table->rows as $row) {
            $writer->addRow(new Row(array_map(fn (array $column) => match ($column['type']) {
                'money' => Cell::fromValue((float) $row[$column['key']], $money),
                'number' => Cell::fromValue((int) $row[$column['key']]),
                'date' => Cell::fromValue(CarbonImmutable::parse($row[$column['key']])->toDateTimeImmutable(), $date),
                default => $text($row[$column['key']] === null ? null : (string) $row[$column['key']]),
            }, $table->columns)));
        }

        if ($table->totals !== null) {
            $writer->addRow(new Row(array_map(fn (array $column) => match (true) {
                array_key_exists($column['key'], $table->totals) => Cell::fromValue($table->totals[$column['key']], $moneyBold),
                $column === $table->columns[0] => $text('Total', $bold),
                default => $text(null),
            }, $table->columns)));
        }

        $writer->addRow(new Row([]));
        foreach ($this->notes($table) as $note) {
            $writer->addRow(new Row([$text($note)]));
        }

        $writer->close();

        return response()->download($path, $this->fileName($table, 'xlsx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'X-Content-Type-Options' => 'nosniff',
        ])->deleteFileAfterSend();
    }

    /**
     * @return list<string>
     */
    public function notes(ReportTable $table): array
    {
        return $table->truncated
            ? [...$table->notes, 'Se incluyen las primeras '.number_format(FinancialReports::EXPORT_LIMIT, 0, ',', '.').' filas: acota el período o el cliente para ver el resto.']
            : $table->notes;
    }

    private function generated(User $user): string
    {
        return 'Generado el '.now()->format('d/m/Y H:i')." por {$user->name}";
    }

    private function fileName(ReportTable $table, string $extension): string
    {
        return Str::slug($table->title).'-'.now()->format('Y-m-d').".{$extension}";
    }
}
