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

        $sheet->mergeCells('A1:X1');
        $sheet->setCellValueExplicit(
            'A1',
            'SUMMARY AUDIT TENSION AUTOMATIC & SENSOR JARUM "TIDAK DI FUNGSIKAN"',
            DataType::TYPE_STRING
        );
        $sheet->getStyle('A1:X1')->applyFromArray([
            'font'      => ['name' => 'Cambria', 'size' => 14, 'bold' => false, 'color' => ['rgb' => '000000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(22);

        if ($singleMonth && preg_match('/^(.+?)\s+(\d{4})$/', trim($periodLabel), $pm) === 1) {
            $sheet->setCellValueExplicit('A2', 'BULAN : ' . mb_strtoupper($pm[1]), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('E2', 'TAHUN : ' . $pm[2], DataType::TYPE_STRING);
        } else {
            $sheet->setCellValueExplicit('A2', 'PERIODE : ' . mb_strtoupper($periodLabel), DataType::TYPE_STRING);
        }
        $sheet->getStyle('A2:E2')->applyFromArray([
            'font'      => ['name' => 'Cambria', 'size' => 11, 'bold' => false, 'color' => ['rgb' => '000000']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(15);

        self::writeSummaryHeaders($sheet);

        $rowNum = 8;
        if ($summaryRows === []) {
            $sheet->mergeCells('A8:X8');
            $sheet->setCellValueExplicit('A8', 'Belum ada sesi audit pada periode ini.', DataType::TYPE_STRING);
            $sheet->getStyle('A8')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $lastDataRow = 8;
        } else {
            $mergeStartRow = null;
            $prevDateKey   = null;

            foreach ($summaryRows as $row) {
                $auditDate = (string) ($row['audit_date'] ?? '');
                $tglVal    = $auditDate;
                if (preg_match('/^\d{4}-(\d{2})-(\d{2})$/', $auditDate, $m) === 1) {
                    $tglVal = $singleMonth ? (string) ((int) $m[2]) : ($m[2] . '/' . $m[1]);
                }

                $counts = is_array($row['counts'] ?? null) ? $row['counts'] : [];
                $sensorJarum = array_key_exists('SENSOR_JARUM', $counts)
                    ? max(0, (int) $counts['SENSOR_JARUM'])
                    : max(0, (int) ($counts['SENSOR_KAKI'] ?? 0)) + max(0, (int) ($counts['SENSOR_LATCH_HOOK'] ?? 0));

                $sheet->setCellValueExplicit("A{$rowNum}", $tglVal, DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("B{$rowNum}", (string) ($row['area_code'] ?? ''), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("C{$rowNum}", (string) ($row['machine_brands'] ?? ''), DataType::TYPE_STRING);
                $sheet->setCellValue("D{$rowNum}", max(0, (int) ($row['running_machine_total'] ?? 0)));
                $sheet->setCellValue("E{$rowNum}", max(0, (int) ($row['audited_count'] ?? 0)));
                $sheet->setCellValue("F{$rowNum}", "=6*E{$rowNum}");
                $sheet->setCellValue("G{$rowNum}", "=IF(D{$rowNum}>0,E{$rowNum}/D{$rowNum}*100,0)");

                $sheet->setCellValue("H{$rowNum}", $sensorJarum);
                $sheet->setCellValue("I{$rowNum}", "=IF(F{$rowNum}>0,H{$rowNum}/F{$rowNum}*100,0)");

                $sheet->setCellValue("J{$rowNum}", max(0, (int) ($counts['TENSION_RUBBER'] ?? 0)));
                $sheet->setCellValue("K{$rowNum}", "=IF(F{$rowNum}>0,J{$rowNum}/F{$rowNum}*100,0)");
                $sheet->setCellValue("L{$rowNum}", max(0, (int) ($counts['TENSION_FACE_YARN'] ?? 0)));
                $sheet->setCellValue("M{$rowNum}", "=IF(F{$rowNum}>0,L{$rowNum}/F{$rowNum}*100,0)");
                $sheet->setCellValue("N{$rowNum}", max(0, (int) ($counts['TENSION_BACK_YARN'] ?? 0)));
                $sheet->setCellValue("O{$rowNum}", "=IF(F{$rowNum}>0,N{$rowNum}/F{$rowNum}*100,0)");
                $sheet->setCellValue("P{$rowNum}", max(0, (int) ($counts['TENSION_DESIGN'] ?? 0)));
                $sheet->setCellValue("Q{$rowNum}", "=IF(F{$rowNum}>0,P{$rowNum}/F{$rowNum}*100,0)");
                $sheet->setCellValue("R{$rowNum}", max(0, (int) ($counts['SUCTION'] ?? 0)));
                $sheet->setCellValue("S{$rowNum}", "=IF(F{$rowNum}>0,R{$rowNum}/F{$rowNum}*100,0)");

                $sheet->setCellValue("T{$rowNum}", "=H{$rowNum}+J{$rowNum}+L{$rowNum}+N{$rowNum}+P{$rowNum}+R{$rowNum}");
                $sheet->setCellValue("U{$rowNum}", "=T{$rowNum}/6");
                $sheet->setCellValue("V{$rowNum}", "=IF(F{$rowNum}>0,T{$rowNum}/F{$rowNum}*100,0)");
                $sheet->setCellValue("W{$rowNum}", max(0, (int) ($row['problem_machine_count'] ?? 0)));
                $sheet->setCellValue("X{$rowNum}", "=IF(E{$rowNum}>0,W{$rowNum}/E{$rowNum}*100,0)");

                $sheet->setCellValue("Z{$rowNum}", max(0, (int) ($row['benang_tumpuk_count'] ?? 0)));
                $sheet->setCellValue("AA{$rowNum}", "=IF(E{$rowNum}>0,Z{$rowNum}/E{$rowNum}*100,0)");

                $sheet->getStyle("A{$rowNum}:X{$rowNum}")->applyFromArray([
                    'font'      => ['name' => 'Cambria', 'size' => 11, 'bold' => false, 'color' => ['rgb' => '0000FF']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getStyle("Z{$rowNum}:AA{$rowNum}")->applyFromArray([
                    'font'      => ['name' => 'Cambria', 'size' => 11, 'bold' => false, 'color' => ['rgb' => '0000FF']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);

                foreach (['G', 'I', 'K', 'M', 'O', 'Q', 'S', 'U', 'V', 'X', 'AA'] as $pctCol) {
                    $sheet->getStyle("{$pctCol}{$rowNum}")->getNumberFormat()->setFormatCode('0.00');
                }
                foreach (['D', 'E', 'F', 'H', 'J', 'L', 'N', 'P', 'R', 'T', 'W', 'Z'] as $intCol) {
                    $sheet->getStyle("{$intCol}{$rowNum}")->getNumberFormat()->setFormatCode('0');
                }

                if ($prevDateKey === null) {
                    $prevDateKey   = $auditDate;
                    $mergeStartRow = $rowNum;
                } elseif ($auditDate !== $prevDateKey) {
                    if ($mergeStartRow !== null && ($rowNum - 1) > $mergeStartRow) {
                        $sheet->mergeCells("A{$mergeStartRow}:A" . ($rowNum - 1));
                    }
                    $prevDateKey   = $auditDate;
                    $mergeStartRow = $rowNum;
                }

                $rowNum++;
            }

            if ($mergeStartRow !== null && ($rowNum - 1) > $mergeStartRow) {
                $sheet->mergeCells("A{$mergeStartRow}:A" . ($rowNum - 1));
            }

            $lastDataRow = $rowNum - 1;
        }

        $borderStyle = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => '000000'],
                ],
            ],
        ];
        $sheet->getStyle("A3:X{$lastDataRow}")->applyFromArray($borderStyle);
        $sheet->getStyle("Z3:AA{$lastDataRow}")->applyFromArray($borderStyle);

        $sheet->freezePane('B8');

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
            'A3:A6', 'B3:B6', 'C3:C6',
            'D3:X3',
            'D4:G4', 'H4:I5', 'J4:S4', 'T4:X4',
            'D5:D6', 'E5:G5',
            'J5:K5', 'L5:M5', 'N5:O5', 'P5:Q5', 'R5:S5',
            'T5:V5', 'W5:X5',
            'Z3:AA4', 'Z5:AA5',
        ];
        foreach ($merges as $range) {
            $sheet->mergeCells($range);
        }

        $cells = [
            'A3'  => 'Tgl',
            'B3'  => 'Area',
            'C3'  => 'Jenis Mesin',
            'D3'  => 'POINT AUDIT',
            'D4'  => 'Jumlah MC',
            'H4'  => 'Sensor jarum',
            'J4'  => 'Tension & Automatic',
            'T4'  => 'Total',
            'D5'  => 'Jalan',
            'E5'  => 'Audit',
            'J5'  => 'Rubber',
            'L5'  => 'Face yarn',
            'N5'  => 'Back yarn',
            'P5'  => 'Design',
            'R5'  => 'Suction',
            'T5'  => 'Point Masalah',
            'W5'  => 'Mesin Bermasalah',
            'E6'  => 'Jml',
            'F6'  => 'Total Point',
            'G6'  => '%',
            'H6'  => 'Jml',
            'I6'  => '%',
            'J6'  => 'Jml',
            'K6'  => '%',
            'L6'  => 'Jml',
            'M6'  => '%',
            'N6'  => 'Jml',
            'O6'  => '%',
            'P6'  => 'Jml',
            'Q6'  => '%',
            'R6'  => 'Jml',
            'S6'  => '%',
            'T6'  => 'Temuan',
            'U6'  => 'Rata-rata',
            'V6'  => '%',
            'W6'  => 'Mc',
            'X6'  => '%',
            'Z3'  => 'Catatan',
            'Z5'  => 'Face yarn tidak tumpuk & tidak disambung',
            'Z6'  => 'Mc',
            'AA6' => '%',
        ];
        foreach ($cells as $coord => $text) {
            $sheet->setCellValueExplicit($coord, $text, DataType::TYPE_STRING);
        }

        $row7 = [
            'A'  => 'A',
            'B'  => 'B',
            'C'  => 'C',
            'D'  => 'D',
            'E'  => 'E',
            'F'  => 'F = Ex6',
            'G'  => 'G=E:Dx100',
            'H'  => 'H',
            'I'  => 'I=H:Fx100',
            'J'  => 'J',
            'K'  => 'K=J:Fx100',
            'L'  => 'L',
            'M'  => 'M=L:Fx100',
            'N'  => 'N',
            'O'  => 'O=N:Fx100',
            'P'  => 'P',
            'Q'  => 'Q=P:Fx100',
            'R'  => 'R',
            'S'  => 'S=R:Fx100',
            'T'  => 'T',
            'U'  => 'U=T:6',
            'V'  => 'V=T:Fx100',
            'W'  => 'W',
            'X'  => 'X=W:Ex100',
            'Z'  => 'Z',
            'AA' => 'AA = Z:Ex100',
        ];
        foreach ($row7 as $colL => $guide) {
            $sheet->setCellValueExplicit("{$colL}7", $guide, DataType::TYPE_STRING);
        }

        $baseStyle = [
            'font'      => ['name' => 'Cambria', 'size' => 11, 'bold' => false, 'color' => ['rgb' => '000000']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
        ];
        $sheet->getStyle('A3:X7')->applyFromArray($baseStyle);
        $sheet->getStyle('Z3:AA7')->applyFromArray($baseStyle);

        $sheet->getStyle('D4:G7')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('CCFFFF');
        $sheet->getStyle('H4:I7')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('CCFECC');
        $sheet->getStyle('J4:S7')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFFCC');
        $sheet->getStyle('T4:V7')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('CCCCFF');
        $sheet->getStyle('W5:X7')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EDEDED');
        $sheet->getStyle('Z3:AA7')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFC000');

        $sheet->getStyle('A7:X7')->getFont()->setName('Cambria')->setBold(false)->setSize(6);
        $sheet->getStyle('Z7:AA7')->getFont()->setName('Cambria')->setBold(false)->setSize(6);
        $sheet->getStyle('Z5:AA5')->getFont()->setName('Cambria')->setBold(false)->setSize(9);

        $sheet->getRowDimension(3)->setRowHeight(18);
        $sheet->getRowDimension(4)->setRowHeight(18);
        $sheet->getRowDimension(5)->setRowHeight(28);
        $sheet->getRowDimension(6)->setRowHeight(26);
        $sheet->getRowDimension(7)->setRowHeight(12);
    }

    private static function applySummaryColumnWidths(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet $sheet): void
    {
        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(9);
        $sheet->getColumnDimension('C')->setWidth(18);
        $sheet->getColumnDimension('D')->setWidth(8);
        $sheet->getColumnDimension('E')->setWidth(7);
        $sheet->getColumnDimension('F')->setWidth(9);
        $sheet->getColumnDimension('G')->setWidth(8);

        for ($colIdx = 8; $colIdx <= 19; $colIdx++) {
            $colL = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->getColumnDimension($colL)->setWidth(($colIdx % 2 === 0) ? 7 : 8);
        }

        $sheet->getColumnDimension('T')->setWidth(8);
        $sheet->getColumnDimension('U')->setWidth(9);
        $sheet->getColumnDimension('V')->setWidth(8);
        $sheet->getColumnDimension('W')->setWidth(7);
        $sheet->getColumnDimension('X')->setWidth(8);
        $sheet->getColumnDimension('Y')->setWidth(3);
        $sheet->getColumnDimension('Z')->setWidth(8);
        $sheet->getColumnDimension('AA')->setWidth(9);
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
            $sheet->setCellValueExplicit("I{$r}", $pair[0], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("K{$r}", $pair[1], DataType::TYPE_STRING);
            $sheet->getStyle("I{$r}:K{$r}")->getFont()->setName('Cambria')->setSize(10)->setBold(true);
        }
    }
}
