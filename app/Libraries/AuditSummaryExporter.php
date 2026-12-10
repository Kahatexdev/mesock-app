<?php

namespace App\Libraries;

use App\Models\AuditSessionModel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class AuditSummaryExporter
{
    private const BULAN_INDO = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Bangun workbook SUMARRY AUDIT TENSION (.xlsx) persis mengikuti template bulanan.
     *
     * @param list<array<string, mixed>> $summaryRows
     */
    public static function buildSummarySpreadsheet(array $summaryRows, string $periodLabel, bool $singleMonth = true): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName('Cambria')->setSize(11);

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('sumarry audit tension');

        $sheet->mergeCells('A1:Y1');
        $sheet->setCellValueExplicit(
            'A1',
            'SUMARRY AUDIT TENSION AUTOMATIC & SENSOR JARUM "TIDAK DI FUNGSIKAN"',
            DataType::TYPE_STRING
        );
        $sheet->getStyle('A1:Y1')->applyFromArray([
            'font'      => ['name' => 'Cambria', 'size' => 14, 'bold' => false, 'color' => ['rgb' => '000000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);

        $sheet->setCellValueExplicit('A2', 'BULAN : ' . $periodLabel, DataType::TYPE_STRING);
        $sheet->getStyle('A2')->applyFromArray([
            'font'      => ['name' => 'Cambria', 'size' => 11, 'bold' => false, 'color' => ['rgb' => '000000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(15);

        self::writeSummaryHeaders($sheet);

        $rowNum = 7;
        if ($summaryRows === []) {
            $sheet->mergeCells('A7:Y7');
            $sheet->setCellValueExplicit('A7', 'Belum ada sesi audit pada periode ini.', DataType::TYPE_STRING);
            $sheet->getStyle('A7')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $lastDataRow = 7;
        } else {
            foreach ($summaryRows as $row) {
                $auditDate = (string) ($row['audit_date'] ?? '');
                $tglVal    = $auditDate;
                if (preg_match('/^\d{4}-(\d{2})-(\d{2})$/', $auditDate, $m) === 1) {
                    $tglVal = $singleMonth ? (string) ((int) $m[2]) : ($m[2] . '/' . $m[1]);
                }

                $counts = is_array($row['counts'] ?? null) ? $row['counts'] : [];

                $sheet->setCellValueExplicit("A{$rowNum}", $tglVal, DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("B{$rowNum}", (string) ($row['area_code'] ?? ''), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("C{$rowNum}", (string) ($row['machine_brands'] ?? ''), DataType::TYPE_STRING);
                $sheet->setCellValue("D{$rowNum}", max(0, (int) ($row['running_machine_total'] ?? 0)));
                $sheet->setCellValue("E{$rowNum}", max(0, (int) ($row['audited_count'] ?? 0)));
                $sheet->setCellValue("F{$rowNum}", "=IF(D{$rowNum}>0,E{$rowNum}/D{$rowNum}*100,0)");

                $sheet->setCellValue("G{$rowNum}", max(0, (int) ($counts['SENSOR_KAKI'] ?? 0)));
                $sheet->setCellValue("H{$rowNum}", "=IF(E{$rowNum}>0,G{$rowNum}/E{$rowNum}*100,0)");
                $sheet->setCellValue("I{$rowNum}", max(0, (int) ($counts['SENSOR_LATCH_HOOK'] ?? 0)));
                $sheet->setCellValue("J{$rowNum}", "=IF(E{$rowNum}>0,I{$rowNum}/E{$rowNum}*100,0)");

                $sheet->setCellValue("K{$rowNum}", max(0, (int) ($counts['TENSION_RUBBER'] ?? 0)));
                $sheet->setCellValue("L{$rowNum}", "=IF(E{$rowNum}>0,K{$rowNum}/E{$rowNum}*100,0)");
                $sheet->setCellValue("M{$rowNum}", max(0, (int) ($counts['TENSION_FACE_YARN'] ?? 0)));
                $sheet->setCellValue("N{$rowNum}", "=IF(E{$rowNum}>0,M{$rowNum}/E{$rowNum}*100,0)");
                $sheet->setCellValue("O{$rowNum}", max(0, (int) ($counts['TENSION_BACK_YARN'] ?? 0)));
                $sheet->setCellValue("P{$rowNum}", "=IF(E{$rowNum}>0,O{$rowNum}/E{$rowNum}*100,0)");
                $sheet->setCellValue("Q{$rowNum}", max(0, (int) ($counts['TENSION_DESIGN'] ?? 0)));
                $sheet->setCellValue("R{$rowNum}", "=IF(E{$rowNum}>0,Q{$rowNum}/E{$rowNum}*100,0)");
                $sheet->setCellValue("S{$rowNum}", max(0, (int) ($counts['SUCTION'] ?? 0)));
                $sheet->setCellValue("T{$rowNum}", "=IF(E{$rowNum}>0,S{$rowNum}/E{$rowNum}*100,0)");

                $sheet->setCellValue("U{$rowNum}", "=G{$rowNum}+I{$rowNum}+K{$rowNum}+M{$rowNum}+O{$rowNum}+Q{$rowNum}+S{$rowNum}");
                $sheet->setCellValue("V{$rowNum}", "=IF(E{$rowNum}>0,U{$rowNum}/E{$rowNum}*100,0)");
                $sheet->setCellValue("W{$rowNum}", "=U{$rowNum}/7");
                $sheet->setCellValue("X{$rowNum}", "=IF(U{$rowNum}>0,W{$rowNum}/U{$rowNum}*100,0)");
                $sheet->setCellValueExplicit("Y{$rowNum}", (string) ($row['notes'] ?? ''), DataType::TYPE_STRING);

                $sheet->getStyle("A{$rowNum}:Y{$rowNum}")->applyFromArray([
                    'font'      => ['name' => 'Cambria', 'size' => 11, 'bold' => false, 'color' => ['rgb' => '0000FF']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle("Y{$rowNum}")->getAlignment()->setWrapText(true);

                foreach (['F', 'H', 'J', 'L', 'N', 'P', 'R', 'T', 'V', 'W', 'X'] as $pctCol) {
                    $sheet->getStyle("{$pctCol}{$rowNum}")->getNumberFormat()->setFormatCode('0.00');
                }

                $rowNum++;
            }

            $lastDataRow = $rowNum - 1;
        }

        $sheet->getStyle("A3:Y{$lastDataRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => '000000'],
                ],
            ],
        ]);

        self::applySummaryColumnWidths($sheet);
        self::writeSummaryFooterNotes($sheet, $lastDataRow + 2);
        AuditExcelExporter::applyA4LandscapePageSetup($sheet);

        return $spreadsheet;
    }

    public static function formatMonthLabel(string $yearMonth): string
    {
        if (preg_match('/^(\d{4})-(\d{2})$/', trim($yearMonth), $m) === 1) {
            $monthName = self::BULAN_INDO[(int) $m[2]] ?? $m[2];

            return $monthName . ' ' . $m[1];
        }

        return $yearMonth;
    }

    /**
     * Validasi filter GET, tarik data summary dari DB, dan bangun file biner .xlsx.
     *
     * @param array<string, mixed> $rawFilters
     * @return array{binary: string, filename: string}
     */
    public static function generateFromFilters(array $rawFilters): array
    {
        $month    = trim((string) (is_scalar($rawFilters['month'] ?? null) ? $rawFilters['month'] : ''));
        $dateFrom = trim((string) (is_scalar($rawFilters['date_from'] ?? null) ? $rawFilters['date_from'] : ''));
        $dateTo   = trim((string) (is_scalar($rawFilters['date_to'] ?? null) ? $rawFilters['date_to'] : ''));
        $areaCode = trim((string) (is_scalar($rawFilters['area_code'] ?? null) ? $rawFilters['area_code'] : ''));
        $status   = strtoupper(trim((string) (is_scalar($rawFilters['status'] ?? null) ? $rawFilters['status'] : '')));

        if (! in_array($status, ['DRAFT', 'SUBMITTED'], true)) {
            $status = '';
        }

        $filters     = ['area_code' => $areaCode, 'status' => $status];
        $singleMonth = true;

        if ($dateFrom !== '' || $dateTo !== '') {
            if (($dateFrom !== '' && ! self::isValidDate($dateFrom)) || ($dateTo !== '' && ! self::isValidDate($dateTo))) {
                throw new \DomainException('Format rentang tanggal summary tidak valid.');
            }
            $filters['date_from'] = $dateFrom;
            $filters['date_to']   = $dateTo;
            $singleMonth          = $dateFrom !== '' && $dateTo !== '' && substr($dateFrom, 0, 7) === substr($dateTo, 0, 7);
            $periodLabel          = trim(($dateFrom !== '' ? $dateFrom : '...') . ' s/d ' . ($dateTo !== '' ? $dateTo : '...'));
            $safeToken            = preg_replace('/[^0-9A-Za-z_-]/', '_', $periodLabel) ?: date('Y-m');
        } else {
            if ($month === '') {
                $month = date('Y-m');
            }
            if (preg_match('/^(\d{4})-(\d{2})$/', $month, $m) !== 1 || ! checkdate((int) $m[2], 1, (int) $m[1])) {
                throw new \DomainException('Format bulan summary harus YYYY-MM.');
            }
            $filters['month'] = $month;
            $periodLabel      = self::formatMonthLabel($month);
            $safeToken        = $month;
        }

        $rows = (new AuditSessionModel())->getSummaryTensionRows($filters);
        if ($rows === []) {
            throw new \DomainException('Belum ada data sesi audit untuk periode summary tersebut.');
        }

        $areaSuffix  = $areaCode !== '' ? ' ' . (preg_replace('/[^A-Za-z0-9_-]/', '', $areaCode) ?: 'AREA') : '';
        $spreadsheet = self::buildSummarySpreadsheet($rows, $periodLabel, $singleMonth);
        $binary      = AuditExcelExporter::toBinaryString($spreadsheet);

        return [
            'binary'   => $binary,
            'filename' => "Summary Audit Tension{$areaSuffix} {$safeToken}.xlsx",
        ];
    }

    private static function isValidDate(string $value): bool
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return false;
        }

        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $value);

        return $dt !== false && $dt->format('Y-m-d') === $value;
    }

    private static function writeSummaryHeaders(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $merges = [
            'A3:A5', 'B3:B5', 'C3:C5',
            'D3:F3', 'D4:D5', 'E4:F4',
            'G3:J3', 'G4:H4', 'I4:J4',
            'K3:T3', 'K4:L4', 'M4:N4', 'O4:P4', 'Q4:R4', 'S4:T4',
            'U3:X3', 'U4:V4', 'W4:X4',
            'Y3:Y6',
        ];
        foreach ($merges as $range) {
            $sheet->mergeCells($range);
        }

        $row3 = [
            'A3' => 'Tgl',
            'B3' => 'Area',
            'C3' => 'Jenis Mesin',
            'D3' => 'Jumlah MC',
            'G3' => 'Sensor jarum',
            'K3' => 'Tension & Automatic',
            'U3' => 'Total',
            'Y3' => 'Keterangan',
        ];
        foreach ($row3 as $coord => $text) {
            $sheet->setCellValueExplicit($coord, $text, DataType::TYPE_STRING);
        }

        $row4 = [
            'D4' => 'Jalan',
            'E4' => 'Audit',
            'G4' => 'Kaki',
            'I4' => 'Latch & Hook',
            'K4' => 'Ruber',
            'M4' => 'Face yarn',
            'O4' => 'Back yarn',
            'Q4' => 'Design',
            'S4' => 'Suction',
            'U4' => 'Masalah',
            'W4' => 'Rata-rata',
        ];
        foreach ($row4 as $coord => $text) {
            $sheet->setCellValueExplicit($coord, $text, DataType::TYPE_STRING);
        }

        for ($colIdx = 5; $colIdx <= 24; $colIdx++) {
            $colL  = Coordinate::stringFromColumnIndex($colIdx);
            $label = ($colIdx % 2 === 1) ? 'Mc' : '%';
            $sheet->setCellValueExplicit("{$colL}5", $label, DataType::TYPE_STRING);
        }

        $row6 = [
            'A', 'B', 'C', 'D', 'E', 'F=E:D',
            'G', 'H=G:E', 'I', 'J=I:E',
            'K', 'L=K:E', 'M', 'N=M:E', 'O', 'P=O:E', 'Q', 'R=Q:E', 'S', 'T=S:E',
            'U', 'V=U:E', 'W=U:7', 'X=W:U',
        ];
        foreach ($row6 as $idx => $guide) {
            $colL = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValueExplicit("{$colL}6", $guide, DataType::TYPE_STRING);
        }

        $sheet->getStyle('A3:Y6')->applyFromArray([
            'font'      => ['name' => 'Cambria', 'size' => 11, 'bold' => false, 'color' => ['rgb' => '000000']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
        ]);
        $sheet->getStyle('D3:F6')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('CCFFFF');
        $sheet->getStyle('G3:J6')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('CCFECC');
        $sheet->getStyle('K3:T6')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFFCC');
        $sheet->getStyle('U3:X6')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('CCCCFF');
        $sheet->getStyle('A6:X6')->getFont()->setName('Cambria')->setBold(false)->setSize(6);
        $sheet->getRowDimension(3)->setRowHeight(18);
        $sheet->getRowDimension(4)->setRowHeight(18);
        $sheet->getRowDimension(5)->setRowHeight(16);
        $sheet->getRowDimension(6)->setRowHeight(10);
    }

    private static function applySummaryColumnWidths(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(10);
        $sheet->getColumnDimension('C')->setWidth(16);
        $sheet->getColumnDimension('D')->setWidth(9);

        for ($colIdx = 5; $colIdx <= 24; $colIdx++) {
            $colL = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->getColumnDimension($colL)->setWidth(($colIdx % 2 === 1) ? 7 : 8);
        }

        $sheet->getColumnDimension('Y')->setWidth(24);
    }

    private static function writeSummaryFooterNotes(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet, int $startRow): void
    {
        $sheet->setCellValueExplicit("A{$startRow}", 'Note:', DataType::TYPE_STRING);
        $sheet->getStyle("A{$startRow}")->getFont()->setName('Cambria')->setSize(10)->setBold(true);

        $notes = [
            ['Rubber', '= karet'],
            ['Face yarn', '= cotton'],
            ['Back yarn', '= spandex'],
            ['Design', '= nylon / polyester'],
        ];

        foreach ($notes as $idx => $pair) {
            $r = $startRow + $idx;
            $sheet->setCellValueExplicit("H{$r}", $pair[0], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("J{$r}", $pair[1], DataType::TYPE_STRING);
            $sheet->getStyle("H{$r}:J{$r}")->getFont()->setName('Cambria')->setSize(10)->setBold(true);
        }
    }
}
