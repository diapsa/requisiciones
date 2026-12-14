<?php

namespace App\Services\Reports;

use Carbon\CarbonInterface;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithProperties;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * One sheet of a report in Excel, dressed like DIAPSA's PDFs: the logo, the title and the period on top,
 * the totals as cards, a navy heading row, striped rows, situations in color and a page set up to print.
 *
 * @phpstan-type ReportColumn array{heading: string, type: 'text'|'money'|'count'|'date', width: int}
 * @phpstan-type ReportTone 'warning'|'info'|'success'|'danger'
 * @phpstan-type ReportRow array{cells: list<string|int|float|CarbonInterface|null>, kind?: 'item'|'group'|'total', tones?: array<int, ReportTone>}
 * @phpstan-type ReportHighlight array{label: string, value: string|int|float, type: 'money'|'count', span?: int, isWarning?: bool}
 */
class ReportSheet implements Export, WithEvents, WithProperties, WithTitle
{
    /**
     * The palette of resources/views/components/pdf/layout.blade.php.
     */
    private const string Brand = '003349';

    private const string Accent = '0098E0';

    private const string Tint = 'E9F1F7';

    private const string TintSoft = 'F5F8FB';

    private const string Text = '1F2933';

    private const string Muted = '5F6B7A';

    private const string Line = 'C3CFDA';

    private const string LineSoft = 'E1E8EF';

    private const string Danger = 'B42318';

    /** @var array<string, array{fill: string, font: string}> */
    private const array Tones = [
        'warning' => ['fill' => 'FDF1DC', 'font' => 'A35A00'],
        'info' => ['fill' => 'E0F2FC', 'font' => '0A6FA8'],
        'success' => ['fill' => 'E3F4E8', 'font' => '1E7A3C'],
        'danger' => ['fill' => 'FDE8E6', 'font' => 'B42318'],
    ];

    /** @var array<string, string> */
    private const array Formats = [
        'money' => '"$"#,##0.00;-"$"#,##0.00',
        'count' => '#,##0',
        'date' => 'dd/mm/yyyy',
    ];

    /**
     * Column A stays empty as a margin.
     */
    private const int FirstColumn = 2;

    /**
     * @param  list<ReportColumn>  $columns
     * @param  list<ReportRow>  $rows
     * @param  list<ReportHighlight>  $highlights  cards above the table, left to right; span is how many columns each takes
     * @param  bool  $filterable  whether the heading row gets Excel's filter buttons
     */
    public function __construct(
        private string $tab,
        private string $heading,
        private string $subtitle,
        private array $columns,
        private array $rows,
        private array $highlights = [],
        private bool $filterable = true,
        private string $emptyMessage = 'No hay datos para mostrar.',
    ) {}

    public function title(): string
    {
        return $this->tab;
    }

    /** @return array<string, string> */
    public function properties(): array
    {
        return ['title' => $this->heading, 'creator' => 'DIAPSA', 'company' => 'DIAPSA'];
    }

    /** @return array<class-string, callable> */
    public function registerEvents(): array
    {
        return [AfterSheet::class => fn (AfterSheet $event) => $this->draw($event->sheet->getDelegate())];
    }

    private function draw(Worksheet $sheet): void
    {
        $sheet->getParentOrThrow()->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10)->getColor()->setRGB(self::Text);
        $sheet->setShowGridlines(false);
        $sheet->getTabColor()->setRGB(self::Brand);
        $sheet->getColumnDimension('A')->setWidth(2);

        foreach ($this->columns as $index => $column) {
            $sheet->getColumnDimension($this->letter($index))->setWidth($column['width']);
        }

        $this->drawLetterhead($sheet);
        $headingRow = $this->highlights === [] ? 7 : 10;

        if ($this->highlights !== []) {
            $this->drawHighlights($sheet, 7);
        }

        $this->drawHeadingRow($sheet, $headingRow);
        $lastRow = $this->drawRows($sheet, $headingRow + 1);
        $this->setUpPage($sheet, $headingRow, $lastRow);
    }

    /**
     * The same letterhead as the PDFs: a navy band with the logo for dark backgrounds and the title
     * on the right, over a thin blue line; then the period.
     */
    private function drawLetterhead(Worksheet $sheet): void
    {
        $lastColumn = $this->letter(count($this->columns) - 1);

        $sheet->getStyle($this->rowRange(2))->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::Brand);
        $sheet->getStyle($this->rowRange(3))->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::Accent);

        $logo = new Drawing;
        $logo->setName('DIAPSA');
        $logo->setPath(public_path('images/brand/diapsa/logo-osc.png'));
        $logo->setHeight(32);
        $logo->setCoordinates('B2');
        $logo->setOffsetX(10);
        $logo->setOffsetY(12);
        $logo->setWorksheet($sheet);

        $sheet->setCellValueExplicit('C2', mb_strtoupper($this->heading), DataType::TYPE_STRING);
        $sheet->mergeCells("C2:{$lastColumn}2");
        $sheet->getStyle('C2')->applyFromArray([
            'font' => ['size' => 14, 'bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);

        $sheet->setCellValueExplicit('B5', $this->subtitle.' · Generado el '.now()->format('d/m/Y \a \l\a\s H:i'), DataType::TYPE_STRING);
        $sheet->getStyle('B5')->getFont()->getColor()->setRGB(self::Muted);

        $sheet->getRowDimension(1)->setRowHeight(6);
        $sheet->getRowDimension(2)->setRowHeight(42);
        $sheet->getRowDimension(3)->setRowHeight(3);
        $sheet->getRowDimension(4)->setRowHeight(8);
        $sheet->getRowDimension(5)->setRowHeight(16);
        $sheet->getRowDimension(6)->setRowHeight(10);
    }

    private function drawHighlights(Worksheet $sheet, int $labelRow): void
    {
        $valueRow = $labelRow + 1;
        $column = 0;

        foreach ($this->highlights as $highlight) {
            $span = $highlight['span'] ?? 1;
            $from = $this->letter($column);
            $to = $this->letter($column + $span - 1);
            $column += $span;

            $sheet->setCellValueExplicit("{$from}{$labelRow}", $highlight['label'], DataType::TYPE_STRING);
            $sheet->setCellValue("{$from}{$valueRow}", (float) $highlight['value']);

            if ($span > 1) {
                $sheet->mergeCells("{$from}{$labelRow}:{$to}{$labelRow}");
                $sheet->mergeCells("{$from}{$valueRow}:{$to}{$valueRow}");
            }

            $sheet->getStyle("{$from}{$labelRow}:{$to}{$valueRow}")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::Tint]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'indent' => 1],
                'borders' => [
                    'left' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => self::Accent]],
                    'right' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => 'FFFFFF']],
                ],
            ]);
            $sheet->getStyle("{$from}{$labelRow}")->applyFromArray([
                'font' => ['size' => 9, 'color' => ['rgb' => self::Muted]],
                'alignment' => ['vertical' => Alignment::VERTICAL_BOTTOM],
            ]);
            $sheet->getStyle("{$from}{$valueRow}")->applyFromArray([
                'font' => ['size' => 15, 'bold' => true, 'color' => ['rgb' => ($highlight['isWarning'] ?? false) ? self::Danger : self::Brand]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'numberFormat' => ['formatCode' => self::Formats[$highlight['type']]],
            ]);
        }

        $sheet->getRowDimension($labelRow)->setRowHeight(20);
        $sheet->getRowDimension($valueRow)->setRowHeight(30);
        $sheet->getRowDimension($valueRow + 1)->setRowHeight(12);
    }

    /**
     * Headings aligned to the right keep two indents of room so the filter button does not cover them.
     */
    private function drawHeadingRow(Worksheet $sheet, int $row): void
    {
        $sheet->getStyle($this->rowRange($row))->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::Brand]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true, 'indent' => 1],
        ]);

        foreach ($this->columns as $index => $column) {
            $cell = $this->letter($index).$row;
            $sheet->setCellValueExplicit($cell, $column['heading'], DataType::TYPE_STRING);
            $sheet->getStyle($cell)->getAlignment()
                ->setHorizontal($this->alignment($column['type']))
                ->setIndent($this->alignment($column['type']) === Alignment::HORIZONTAL_RIGHT ? 2 : 1);
        }

        $sheet->getRowDimension($row)->setRowHeight(28);
    }

    /**
     * Writes the rows from $row down and returns the last row written.
     */
    private function drawRows(Worksheet $sheet, int $row): int
    {
        if ($this->rows === []) {
            $sheet->setCellValueExplicit("B{$row}", $this->emptyMessage, DataType::TYPE_STRING);
            $sheet->mergeCells($this->rowRange($row));
            $sheet->getStyle("B{$row}")->applyFromArray([
                'font' => ['italic' => true, 'color' => ['rgb' => self::Muted]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(32);

            return $row;
        }

        $firstRow = $row;
        $hasGroups = in_array('group', array_column($this->rows, 'kind'), true);
        $isStriped = false;

        foreach ($this->rows as $index => $reportRow) {
            $kind = $reportRow['kind'] ?? 'item';

            if ($kind === 'group' && $index > 0) {
                $sheet->getRowDimension($row)->setRowHeight(8);
                $row++;
            }

            $this->writeCells($sheet, $row, $reportRow['cells']);

            match ($kind) {
                'group' => $this->styleGroup($sheet, $row),
                'total' => $this->styleTotal($sheet, $row),
                'item' => $this->styleItem($sheet, $row, $isStriped, $hasGroups),
            };
            $isStriped = $kind === 'item' && ! $isStriped;

            foreach ($reportRow['tones'] ?? [] as $columnIndex => $tone) {
                $sheet->getStyle($this->letter($columnIndex).$row)->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => self::Tones[$tone]['font']]],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::Tones[$tone]['fill']]],
                ]);
            }

            $row++;
        }

        $lastRow = $row - 1;
        $this->formatColumns($sheet, $firstRow, $lastRow);

        if ($this->filterable) {
            $endsWithTotal = ($this->rows[array_key_last($this->rows)]['kind'] ?? 'item') === 'total';
            $sheet->setAutoFilter('B'.($firstRow - 1).':'.$this->letter(count($this->columns) - 1).($endsWithTotal ? $lastRow - 1 : $lastRow));
        }

        return $lastRow;
    }

    /**
     * Text goes in as text, so a name that starts with "=" is never read as a formula.
     *
     * @param  list<string|int|float|CarbonInterface|null>  $cells
     */
    private function writeCells(Worksheet $sheet, int $row, array $cells): void
    {
        foreach ($cells as $index => $value) {
            $cell = $this->letter($index).$row;

            if ($value instanceof CarbonInterface) {
                $sheet->setCellValue($cell, Date::PHPToExcel($value));
            } elseif (is_string($value)) {
                $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_STRING);
            } elseif ($value !== null) {
                $sheet->setCellValue($cell, $value);
            }
        }
    }

    private function styleGroup(Worksheet $sheet, int $row): void
    {
        $sheet->mergeCells($this->rowRange($row));
        $sheet->getStyle($this->rowRange($row))->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => self::Brand]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::Tint]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
            'borders' => ['left' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => self::Accent]]],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(22);
    }

    private function styleItem(Worksheet $sheet, int $row, bool $isStriped, bool $isInGroup): void
    {
        $style = [
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::LineSoft]]],
        ];

        if ($isStriped) {
            $style['fill'] = ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::TintSoft]];
        }

        $sheet->getStyle($this->rowRange($row))->applyFromArray($style);
        $sheet->getStyle("B{$row}")->getAlignment()->setIndent($isInGroup ? 2 : 1);
        $sheet->getRowDimension($row)->setRowHeight(20);

        if ($isInGroup) {
            $sheet->getRowDimension($row)->setOutlineLevel(1);
        }
    }

    private function styleTotal(Worksheet $sheet, int $row): void
    {
        $sheet->getStyle($this->rowRange($row))->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => self::Brand]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::Tint]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::Brand]],
                'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::Line]],
            ],
        ]);
        $sheet->getStyle("B{$row}")->getAlignment()->setIndent(1);
        $sheet->getRowDimension($row)->setRowHeight(24);
    }

    /**
     * Number formats and alignment by column type; negative amounts turn red.
     */
    private function formatColumns(Worksheet $sheet, int $firstRow, int $lastRow): void
    {
        foreach ($this->columns as $index => $column) {
            if ($column['type'] === 'text') {
                continue;
            }

            $style = $sheet->getStyle($this->letter($index).$firstRow.':'.$this->letter($index).$lastRow);
            $style->getNumberFormat()->setFormatCode(self::Formats[$column['type']]);
            $style->getAlignment()
                ->setHorizontal($this->alignment($column['type']))
                ->setIndent($this->alignment($column['type']) === Alignment::HORIZONTAL_RIGHT ? 2 : 1);

            if ($column['type'] === 'money') {
                $negative = new Conditional;
                $negative->setConditionType(Conditional::CONDITION_CELLIS)
                    ->setOperatorType(Conditional::OPERATOR_LESSTHAN)
                    ->addCondition('0');
                $negative->getStyle()->getFont()->getColor()->setRGB(self::Danger);
                $style->setConditionalStyles([$negative]);
            }
        }
    }

    private function setUpPage(Worksheet $sheet, int $headingRow, int $lastRow): void
    {
        $sheet->freezePane('A'.($headingRow + 1));
        $sheet->setShowSummaryBelow(false);
        $sheet->setSelectedCell('A1');

        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_LETTER)
            ->setFitToWidth(1)
            ->setFitToHeight(0)
            ->setHorizontalCentered(true)
            ->setRowsToRepeatAtTopByStartAndEnd($headingRow, $headingRow)
            ->setPrintArea('A1:'.$this->letter(count($this->columns) - 1).$lastRow);
        $sheet->getPageMargins()->setTop(0.5)->setBottom(0.6)->setLeft(0.4)->setRight(0.4);
        $sheet->getHeaderFooter()->setOddFooter('&L&8&K'.self::Muted.'DIAPSA · '.$this->heading.'&R&8&K'.self::Muted.'Página &P de &N');
    }

    private function rowRange(int $row): string
    {
        return "B{$row}:".$this->letter(count($this->columns) - 1).$row;
    }

    /**
     * The letter of a report column, counted from 0; column A is the margin.
     */
    private function letter(int $index): string
    {
        return Coordinate::stringFromColumnIndex(self::FirstColumn + $index);
    }

    private function alignment(string $type): string
    {
        return match ($type) {
            'money', 'count' => Alignment::HORIZONTAL_RIGHT,
            default => Alignment::HORIZONTAL_LEFT,
        };
    }
}
