<?php

namespace App\Exports;

use App\Models\Organization;
use Carbon\CarbonImmutable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AssetReportExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithEvents, WithStyles
{
    /** @var array<int, string> */
    public const HEADINGS = [
        'No',
        'Tran. Date',
        'Asset Name',
        'Asset #',
        'Acquisition Date',
        'Transfer Date',
        'Historical Cost',
        'NBC Total Cost',
        'Useful Life',
        'Straight Line Rate (Year)',
        'Straight Line Rate (Month)',
        'Depr. Exp',
        'Total Accumulated as of Current Date',
        'Current Month Depre.',
        'Ending Net Book Value',
    ];

    private const HEADING_ROW = 4;

    private const COLUMN_COUNT = 15;

    /**
     * @param  array<string, mixed>  $report  Result of AssetReportService::build().
     */
    public function __construct(
        private readonly array $report,
        private readonly string $organizationName,
    ) {}

    /**
     * @return array<int, array<int, mixed>>
     */
    public function array(): array
    {

        $period = $this->report['period'];
        $reportDate = CarbonImmutable::parse($this->report['generated_at'] ?? now())->format('d-M-Y');
        $rows = [
            [$this->organizationName],
            ['Fixed Asset Depreciation Report'],
            ["Report Date: {$reportDate}    Reporting Period: {$period['start_date']} to {$period['end_date']}"],
            self::HEADINGS,
        ];
        $assetCount = 0;

        foreach ($this->report['groups'] as $group) {
            $totals = $group['totals'];
            $categoryRow = array_fill(0, self::COLUMN_COUNT, null);
            $categoryRow[0] = 'Type: ' . ($group['category_name'] ?? 'Uncategorized');
            $categoryRow[12] = (float) $totals['total_accumulated_depreciation'];
            $categoryRow[13] = (float) $totals['current_month_depreciation'];
            $categoryRow[14] = (float) $totals['ending_net_book_value'];
            $rows[] = $categoryRow;

            $assetNumber = 0;
            foreach ($group['assets'] as $asset) {
                $assetNumber++;
                $assetCount++;
                $rows[] = $this->assetRow($assetNumber, $asset);
            }
        }

        if ($assetCount === 0) {
            $emptyRow = array_fill(0, self::COLUMN_COUNT, null);
            $emptyRow[0] = 'No assets found for this reporting period.';
            $rows[] = $emptyRow;
        }

        $rows[] = array_fill(0, self::COLUMN_COUNT, null);
        $preparedByRow = array_fill(0, self::COLUMN_COUNT, null);
        $preparedByRow[0] = 'Prepared By';
        $preparedByRow[12] = 'Verified By';
        $rows[] = $preparedByRow;

        $rows[] = array_fill(0, self::COLUMN_COUNT, null);
        $rows[] = array_fill(0, self::COLUMN_COUNT, null);

        $nameRow = array_fill(0, self::COLUMN_COUNT, null);
        $nameRow[0] = 'Name:';
        $nameRow[12] = 'Name:';
        $rows[] = $nameRow;

        $positionRow = array_fill(0, self::COLUMN_COUNT, null);
        $positionRow[0] = 'Position:';
        $positionRow[12] = 'Position:';
        $rows[] = $positionRow;

        $dateRow = array_fill(0, self::COLUMN_COUNT, null);
        $dateRow[0] = 'Date:';
        $dateRow[12] = 'Date:';
        $rows[] = $dateRow;

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $asset
     * @return array<int, mixed>
     */
    private function assetRow(int $number, array $asset): array
    {
        $endingNetBookValue = (float) $asset['ending_net_book_value'];

        return [
            $number,
            $this->excelDate($asset['transaction_date'] ?? null),
            $asset['asset_name'],
            $asset['asset_tag'] ?? '-',
            $this->excelDate($asset['acquisition_date'] ?? null),
            $this->excelDate($asset['transfer_date'] ?? null),
            (float) $asset['historical_cost'],
            $endingNetBookValue,
            (int) $asset['useful_life_years'],
            (float) $asset['straight_line_rate_year'],
            (float) $asset['straight_line_rate_month'],
            (float) $asset['period_depreciation'],
            (float) $asset['total_accumulated_depreciation'],
            (float) $asset['current_month_depreciation'],
            $endingNetBookValue,
        ];
    }

    private function excelDate(?string $date): ?float
    {
        return $date === null ? null : Date::dateTimeToExcel(CarbonImmutable::parse($date));
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return [
            'B' => 'dd-mmm-yyyy',
            'E' => 'dd-mmm-yyyy',
            'F' => 'dd-mmm-yyyy',
            'G' => '#,##0.00',
            'H' => '#,##0.00',
            'I' => '0',
            'J' => '0.00\%',
            'K' => '0.00\%',
            'L' => '#,##0.00',
            'M' => '#,##0.00',
            'N' => '#,##0.00',
            'O' => '#,##0.00',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function styles(Worksheet $worksheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 16, 'color' => ['argb' => 'FF1F3864']]],
            2 => ['font' => ['bold' => true, 'size' => 14]],
            3 => ['font' => ['italic' => true, 'color' => ['argb' => 'FF555555']]],
            self::HEADING_ROW => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1F3864']],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
            ],
        ];
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $worksheet = $event->sheet;
                $lastRow = $worksheet->getHighestRow();
                $dataEndRow = $lastRow - 7;
                $footerStartRow = $dataEndRow + 2;
                $signatureSpaceRow = $footerStartRow + 1;
                $signatureLineRow = $footerStartRow + 2;
                $nameRow = $footerStartRow + 3;
                $positionRow = $footerStartRow + 4;
                $dateRow = $footerStartRow + 5;
                $footerEndRow = $dateRow;

                foreach ([1, 2, 3] as $rowNumber) {
                    $worksheet->mergeCells("A{$rowNumber}:O{$rowNumber}");
                }

                $worksheet->freezePane('A' . (self::HEADING_ROW + 1));
                $worksheet->getRowDimension(self::HEADING_ROW)->setRowHeight(36);
                $worksheet->setAutoFilter('A' . self::HEADING_ROW . ':O' . $dataEndRow);
                $worksheet->getDelegate()->getPageSetup()
                    ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
                    ->setFitToWidth(1)
                    ->setFitToHeight(0)
                    ->setFitToPage(true);
                $worksheet->getDelegate()->getPageSetup()->setPrintArea("A1:O{$footerEndRow}");

                $worksheet->getStyle("A1:O{$footerEndRow}")->getAlignment()
                    ->setVertical(Alignment::VERTICAL_CENTER);
                $worksheet->getStyle('A1:O3')->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_LEFT);

                if ($dataEndRow >= self::HEADING_ROW) {
                    $worksheet->getStyle('A' . self::HEADING_ROW . ":O{$dataEndRow}")
                        ->getBorders()->getAllBorders()
                        ->setBorderStyle(Border::BORDER_THIN)
                        ->getColor()->setARGB('FFB7C9D6');
                }

                $rowNumber = self::HEADING_ROW + 1;
                foreach ($this->report['groups'] as $group) {
                    $worksheet->getStyle("A{$rowNumber}:O{$rowNumber}")->applyFromArray([
                        'font' => ['bold' => true],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFDCE6F1']],
                    ]);
                    $rowNumber += count($group['assets']) + 1;
                }

                $worksheet->mergeCells("A{$footerStartRow}:B{$footerStartRow}");
                $worksheet->mergeCells("M{$footerStartRow}:N{$footerStartRow}");
                $worksheet->mergeCells("A{$signatureSpaceRow}:B{$signatureSpaceRow}");
                $worksheet->mergeCells("M{$signatureSpaceRow}:N{$signatureSpaceRow}");
                $worksheet->mergeCells("A{$signatureLineRow}:B{$signatureLineRow}");
                $worksheet->mergeCells("M{$signatureLineRow}:N{$signatureLineRow}");
                $worksheet->mergeCells("A{$nameRow}:B{$nameRow}");
                $worksheet->mergeCells("M{$nameRow}:N{$nameRow}");
                $worksheet->mergeCells("A{$positionRow}:G{$positionRow}");
                $worksheet->mergeCells("M{$positionRow}:N{$positionRow}");
                $worksheet->mergeCells("A{$dateRow}:G{$dateRow}");
                $worksheet->mergeCells("M{$dateRow}:N{$dateRow}");
                $worksheet->getStyle("A{$footerStartRow}:B{$footerStartRow}")
                    ->getFont()->setBold(true);
                $worksheet->getStyle("A{$footerStartRow}:B{$dateRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $worksheet->getStyle("M{$footerStartRow}:N{$dateRow}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                $worksheet->getRowDimension($signatureSpaceRow)->setRowHeight(42);
                $worksheet->getStyle("A{$signatureLineRow}:B{$signatureLineRow}")
                    ->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);
                $worksheet->getStyle("M{$signatureLineRow}:N{$signatureLineRow}")
                    ->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);
            },
        ];
    }
}
