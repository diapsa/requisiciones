<?php

namespace App\Services\Reports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithProperties;

/**
 * An Excel file with several sheets of one report.
 */
class ReportWorkbook implements Export, WithMultipleSheets, WithProperties
{
    /**
     * @param  list<ReportSheet>  $sheets
     */
    public function __construct(private string $title, private array $sheets) {}

    /** @return list<ReportSheet> */
    public function sheets(): array
    {
        return $this->sheets;
    }

    /** @return array<string, string> */
    public function properties(): array
    {
        return ['title' => $this->title, 'creator' => 'DIAPSA', 'company' => 'DIAPSA'];
    }
}
