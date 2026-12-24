<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/** One sheet of the Distance Travelled workbook. */
class DistanceTravelledReportSheet extends DefaultValueBinder implements FromArray, WithHeadings, WithTitle, WithColumnWidths, WithEvents, WithStrictNullComparison, WithCustomValueBinder
{
    private const STATUS_COLORS = [
        'Proper' => 'FF2E7D32',
        'Partial' => 'FFEF6C00',
        'Not Punched In' => 'FF616161',
        'Not Received' => 'FFC62828',
    ];

    /** @param array<string, int> $columns heading => width */
    public function __construct(
        private string $title,
        private array $columns,
        private array $rows,
        private ?string $statusColumn = null,
        private bool $hasTotal = false,
        private string $freezeAt = 'A2'
    ) {
    }

    public function title(): string
    {
        return $this->title;
    }

    public function headings(): array
    {
        return array_keys($this->columns);
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function columnWidths(): array
    {
        $widths = [];
        foreach (array_values($this->columns) as $i => $width) {
            $widths[Coordinate::stringFromColumnIndex($i + 1)] = $width;
        }

        return $widths;
    }

    /** Text stays text: codes and mobiles keep their digits, a name starting with "=" is no formula. */
    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastColumn = Coordinate::stringFromColumnIndex(count($this->columns));
                $lastRow = count($this->rows) + 1;

                $sheet->getStyle("A1:{$lastColumn}{$lastRow}")->applyFromArray([
                    'font' => ['name' => 'Calibri', 'size' => 9],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $band = fn (string $color, int $size) => [
                    'font' => ['bold' => true, 'size' => $size, 'color' => ['argb' => 'FFFFFFFF']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $color]],
                ];
                $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray($band('FF1E88E5', 11) + [
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(48);
                $sheet->freezePane($this->freezeAt);

                if ($this->statusColumn) {
                    $index = Coordinate::columnIndexFromString($this->statusColumn) - 1;
                    foreach ($this->rows as $i => $row) {
                        if ($color = self::STATUS_COLORS[$row[$index]] ?? null) {
                            $sheet->getStyle($this->statusColumn . ($i + 2))->getFont()->setBold(true)->getColor()->setARGB($color);
                        }
                    }
                }
                if ($this->hasTotal) {
                    $sheet->getStyle("A{$lastRow}:{$lastColumn}{$lastRow}")->applyFromArray($band('FF43A047', 9));
                }
            },
        ];
    }
}
