<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProfitLossExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithStyles, WithTitle
{
    private int $headerRow = 3;
    private int $incomeSectionRow = 4;
    private int $totalIncomeRow = 0;
    private int $expenseSectionRow = 0;
    private int $totalExpenseRow = 0;
    private int $netIncomeRow = 0;

    public function __construct(
        private readonly array $report
    ) {}

    public function title(): string
    {
        return 'Profit Loss';
    }

    public function array(): array
    {
        $months = $this->report['months'];
        $rows = [];

        $rows[] = ['Laporan Profit / Loss', "Periode: {$this->report['period']['start']} s/d {$this->report['period']['end']}"];
        $rows[] = [];
        $rows[] = array_merge(['Category'], $months, ['Total']);

        $this->incomeSectionRow = count($rows) + 1;
        $rows[] = ['INCOME'];

        foreach ($this->report['income']['categories'] as $category) {
            $line = [$category['name']];
            foreach ($months as $month) {
                $line[] = $category['amounts'][$month] ?? 0;
            }
            $line[] = $category['total'];
            $rows[] = $line;
        }

        $this->totalIncomeRow = count($rows) + 1;
        $totalIncomeLine = ['Total Income'];
        foreach ($months as $month) {
            $totalIncomeLine[] = $this->report['income']['totals'][$month] ?? 0;
        }
        $totalIncomeLine[] = $this->report['income']['grand_total'];
        $rows[] = $totalIncomeLine;

        $rows[] = [];

        $this->expenseSectionRow = count($rows) + 1;
        $rows[] = ['EXPENSE'];

        foreach ($this->report['expense']['categories'] as $category) {
            $line = [$category['name']];
            foreach ($months as $month) {
                $line[] = $category['amounts'][$month] ?? 0;
            }
            $line[] = $category['total'];
            $rows[] = $line;
        }

        $this->totalExpenseRow = count($rows) + 1;
        $totalExpenseLine = ['Total Expense'];
        foreach ($months as $month) {
            $totalExpenseLine[] = $this->report['expense']['totals'][$month] ?? 0;
        }
        $totalExpenseLine[] = $this->report['expense']['grand_total'];
        $rows[] = $totalExpenseLine;

        $rows[] = [];

        $this->netIncomeRow = count($rows) + 1;
        $netIncomeLine = ['Net Income'];
        foreach ($months as $month) {
            $netIncomeLine[] = $this->report['net_income']['amounts'][$month] ?? 0;
        }
        $netIncomeLine[] = $this->report['net_income']['grand_total'];
        $rows[] = $netIncomeLine;

        return $rows;
    }

    public function columnFormats(): array
    {
        $formats = [];
        $totalColumns = count($this->report['months']) + 2;

        for ($col = 2; $col <= $totalColumns; $col++) {
            $letter = Coordinate::stringFromColumnIndex($col);
            $formats[$letter] = '#,##0';
        }

        return $formats;
    }

    public function styles(Worksheet $sheet): ?array
    {
        $lastCol = Coordinate::stringFromColumnIndex(count($this->report['months']) + 2);

        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            "A{$this->headerRow}:{$lastCol}{$this->headerRow}" => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            ],
            "A{$this->incomeSectionRow}:{$lastCol}{$this->incomeSectionRow}" => [
                'font' => ['bold' => true, 'color' => ['rgb' => '0F5132']],
            ],
            "A{$this->totalIncomeRow}:{$lastCol}{$this->totalIncomeRow}" => [
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E6F4EA']],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN],
                    'bottom' => ['borderStyle' => Border::BORDER_THIN],
                ],
            ],
            "A{$this->expenseSectionRow}:{$lastCol}{$this->expenseSectionRow}" => [
                'font' => ['bold' => true, 'color' => ['rgb' => '842029']],
            ],
            "A{$this->totalExpenseRow}:{$lastCol}{$this->totalExpenseRow}" => [
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FCE8E6']],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN],
                    'bottom' => ['borderStyle' => Border::BORDER_THIN],
                ],
            ],
            "A{$this->netIncomeRow}:{$lastCol}{$this->netIncomeRow}" => [
                'font' => ['bold' => true, 'size' => 11],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE],
                ],
            ],
        ];
    }
}
