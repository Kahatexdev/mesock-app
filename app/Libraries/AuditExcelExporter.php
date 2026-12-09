<?php

namespace App\Libraries;

use App\Models\AuditEntryResultModel;
use App\Models\AuditMachineEntryModel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AuditExcelExporter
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
     * Bangun workbook Excel native (.xlsx) dengan 1 sheet per sesi audit.
     *
     * @param list<array<string, mixed>> $sessions
     */
    public static function buildSpreadsheetForSessions(array $sessions): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getDefaultStyle()->getFont()->setName('Calibri')->setSize(10);

        if ($sessions === []) {
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Audit Knitting');
            $sheet->setCellValueExplicit('A1', 'AUDIT KNITTING', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit('A2', 'Tidak ada data sesi audit.', DataType::TYPE_STRING);

            return $spreadsheet;
        }

        $entryModel  = new AuditMachineEntryModel();
        $resultModel = new AuditEntryResultModel();
        $usedTitles  = [];

        foreach ($sessions as $index => $session) {
            $sheet = $index === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $title = self::makeUniqueSheetTitle((string) ($session['area_code'] ?? ''), $usedTitles);
            $sheet->setTitle($title);

            self::populateSessionSheet($sheet, $session, $entryModel, $resultModel);
        }

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    /**
     * Render Spreadsheet menjadi string biner .xlsx.
     */
    public static function toBinaryString(Spreadsheet $spreadsheet): string
    {
        $writer = new Xlsx($spreadsheet);
        $stream = fopen('php://temp', 'r+b');
        if ($stream === false) {
            throw new \RuntimeException('Gagal membuka stream sementara untuk export Excel.');
        }

        try {
            $writer->save($stream);
            rewind($stream);
            $binary = stream_get_contents($stream);

            return $binary === false ? '' : $binary;
        } finally {
            fclose($stream);
        }
    }

    /**
     * @param array<string, mixed> $session
     */
    private static function populateSessionSheet(
        Worksheet $sheet,
        array $session,
        AuditMachineEntryModel $entryModel,
        AuditEntryResultModel $resultModel
    ): void {
        $columns      = AuditSessionService::resolveColumnsForSession($session);
        $sessionId    = (int) ($session['id'] ?? 0);
        $entries      = $sessionId > 0 ? $entryModel->getOrderedForSession($sessionId) : [];
        $resultMap    = $sessionId > 0 ? $resultModel->getMapForSession($sessionId) : [];
        $lastColIndex = 4 + count($columns);
        $lastCol      = Coordinate::stringFromColumnIndex($lastColIndex);

        self::writeTitleAndMeta($sheet, $session, $lastCol);
        self::writeHeaders($sheet, $columns, $lastCol, $lastColIndex);
        $lastDataRow = self::writeDataRows($sheet, $columns, $entries, $resultMap, $lastCol, $lastColIndex);
        self::applyTableBordersAndWidths($sheet, $columns, $lastCol, $lastColIndex, $lastDataRow);
        self::writeFooterNotes($sheet, (string) ($session['notes'] ?? ''), $lastDataRow);
    }

    /**
     * @param array<string, mixed> $session
     */
    private static function writeTitleAndMeta(Worksheet $sheet, array $session, string $lastCol): void
    {
        $areaCode    = trim((string) ($session['area_code'] ?? ''));
        $tanggalIndo = self::formatIndonesianDate((string) ($session['audit_date'] ?? ''));

        $sheet->setCellValueExplicit('A1', 'AUDIT KNITTING', DataType::TYPE_STRING);
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->getStyle("A1:{$lastCol}1")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 13],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $sheet->setCellValueExplicit('A2', 'Area : ' . $areaCode, DataType::TYPE_STRING);
        $sheet->getStyle('A2')->getFont()->setBold(true);

        $sheet->setCellValueExplicit("{$lastCol}2", 'Tanggal : ' . $tanggalIndo, DataType::TYPE_STRING);
        $sheet->getStyle("{$lastCol}2")->applyFromArray([
            'font'      => ['bold' => true],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(18);
    }

    /**
     * @param list<array<string, mixed>> $columns
     */
    private static function writeHeaders(
        Worksheet $sheet,
        array $columns,
        string $lastCol,
        int $lastColIndex
    ): void {
        $sheet->setCellValueExplicit('A3', 'No Mc', DataType::TYPE_STRING);
        $sheet->mergeCells('A3:A4');

        $sheet->setCellValueExplicit('B3', 'Jarum', DataType::TYPE_STRING);
        $sheet->mergeCells('B3:B4');

        $sheet->setCellValueExplicit('C3', 'Jenis', DataType::TYPE_STRING);
        $sheet->mergeCells('C3:C4');

        $colIdx = 4;
        foreach (self::groupContiguousColumns($columns) as $group) {
            $count = count($group['items']);

            if ($count >= 2) {
                $startCol = Coordinate::stringFromColumnIndex($colIdx);
                $endCol   = Coordinate::stringFromColumnIndex($colIdx + $count - 1);

                $sheet->setCellValueExplicit("{$startCol}3", $group['category'], DataType::TYPE_STRING);
                $sheet->mergeCells("{$startCol}3:{$endCol}3");

                foreach ($group['items'] as $offset => $item) {
                    $itemCol = Coordinate::stringFromColumnIndex($colIdx + $offset);
                    $sheet->setCellValueExplicit("{$itemCol}4", (string) ($item['label'] ?? ''), DataType::TYPE_STRING);
                }
            } else {
                $item      = $group['items'][0];
                $colLetter = Coordinate::stringFromColumnIndex($colIdx);

                $sheet->setCellValueExplicit("{$colLetter}3", (string) ($item['label'] ?? ''), DataType::TYPE_STRING);
                $sheet->mergeCells("{$colLetter}3:{$colLetter}4");
            }

            $colIdx += $count;
        }

        $ketCol = Coordinate::stringFromColumnIndex($lastColIndex);
        $sheet->setCellValueExplicit("{$ketCol}3", 'Keterangan', DataType::TYPE_STRING);
        $sheet->mergeCells("{$ketCol}3:{$ketCol}4");

        $sheet->getStyle("A3:{$lastCol}4")->applyFromArray([
            'font'      => ['bold' => true],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'EEF2F6'],
            ],
        ]);
        $sheet->getRowDimension(3)->setRowHeight(22);
        $sheet->getRowDimension(4)->setRowHeight(30);
    }

    /**
     * @param list<array<string, mixed>> $columns
     * @param list<array<string, mixed>> $entries
     * @param array<int, array<int, array<string, mixed>>> $resultMap
     */
    private static function writeDataRows(
        Worksheet $sheet,
        array $columns,
        array $entries,
        array $resultMap,
        string $lastCol,
        int $lastColIndex
    ): int {
        if ($entries === []) {
            return 4;
        }

        $rowNum          = 5;
        $beforeKetCol    = Coordinate::stringFromColumnIndex($lastColIndex - 1);

        foreach ($entries as $entry) {
            $machineNo = (string) ($entry['machine_no'] ?? '');
            $status    = strtoupper((string) ($entry['machine_status'] ?? ''));

            $displayMachineNo = match ($status) {
                'CO'    => $machineNo . ' (CO)',
                'STOP'  => $machineNo . ' (S)',
                default => $machineNo,
            };

            $sheet->setCellValueExplicit("A{$rowNum}", $displayMachineNo, DataType::TYPE_STRING);

            $needle = (string) ($entry['needle'] ?? '');
            if ($needle !== '') {
                $sheet->setCellValue("B{$rowNum}", is_numeric($needle) ? (int) $needle : $needle);
            } else {
                $sheet->setCellValueExplicit("B{$rowNum}", '', DataType::TYPE_STRING);
            }

            $sheet->setCellValueExplicit("C{$rowNum}", (string) ($entry['machine_type'] ?? ''), DataType::TYPE_STRING);

            $entryId      = (int) ($entry['id'] ?? 0);
            $entryResults = $resultMap[$entryId] ?? [];

            foreach ($columns as $offset => $col) {
                $colLetter = Coordinate::stringFromColumnIndex(4 + $offset);
                $itemId    = (int) ($col['checklist_item_id'] ?? 0);
                $inputType = strtoupper((string) ($col['input_type'] ?? 'CHECK'));
                $res       = $entryResults[$itemId] ?? null;

                if ($inputType === 'TEXT') {
                    $textValue = $res !== null ? (string) ($res['value_text'] ?? '') : '';
                    $sheet->setCellValueExplicit("{$colLetter}{$rowNum}", $textValue, DataType::TYPE_STRING);
                    continue;
                }

                $statusVal = $res['status_value'] ?? null;
                if ($statusVal === null || $statusVal === '') {
                    $cellVal = '';
                } elseif ((int) $statusVal === 1) {
                    $cellVal = 'v';
                } elseif ((int) $statusVal === 0) {
                    $cellVal = 'x';
                } else {
                    $cellVal = '';
                }

                $sheet->setCellValueExplicit("{$colLetter}{$rowNum}", $cellVal, DataType::TYPE_STRING);
            }

            $sheet->setCellValueExplicit("{$lastCol}{$rowNum}", (string) ($entry['keterangan'] ?? ''), DataType::TYPE_STRING);

            $sheet->getStyle("A{$rowNum}:{$beforeKetCol}{$rowNum}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);

            $sheet->getStyle("{$lastCol}{$rowNum}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);

            $rowNum++;
        }

        return $rowNum - 1;
    }

    /**
     * @param list<array<string, mixed>> $columns
     */
    private static function applyTableBordersAndWidths(
        Worksheet $sheet,
        array $columns,
        string $lastCol,
        int $lastColIndex,
        int $lastDataRow
    ): void {
        $sheet->getStyle("A3:{$lastCol}{$lastDataRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => '000000'],
                ],
            ],
        ]);

        $sheet->getColumnDimension('A')->setWidth(12);
        $sheet->getColumnDimension('B')->setWidth(8);
        $sheet->getColumnDimension('C')->setWidth(10);

        foreach ($columns as $offset => $col) {
            $colLetter = Coordinate::stringFromColumnIndex(4 + $offset);
            $labelLen  = mb_strlen((string) ($col['label'] ?? ''));
            $width     = max(11, min(18, $labelLen + 3));
            $sheet->getColumnDimension($colLetter)->setWidth($width);
        }

        $ketCol = Coordinate::stringFromColumnIndex($lastColIndex);
        $sheet->getColumnDimension($ketCol)->setWidth(24);
    }

    private static function writeFooterNotes(Worksheet $sheet, string $notes, int $lastDataRow): void
    {
        $footerStartRow = $lastDataRow + 2;

        $sheet->setCellValueExplicit("A{$footerStartRow}", 'Note :', DataType::TYPE_STRING);
        $sheet->getStyle("A{$footerStartRow}")->getFont()->setBold(true);

        $lines = [
            'v = Tidak ada temuan',
            'x = Ada temuan',
        ];

        $trimmedNotes = trim($notes);
        if ($trimmedNotes !== '') {
            foreach (preg_split('/\r\n|\r|\n/', $trimmedNotes) ?: [] as $noteLine) {
                $cleanLine = trim($noteLine);
                if ($cleanLine !== '') {
                    $lines[] = $cleanLine;
                }
            }
        }

        foreach ($lines as $idx => $line) {
            $row = $footerStartRow + $idx;
            $sheet->setCellValueExplicit("B{$row}", $line, DataType::TYPE_STRING);
        }
    }

    /**
     * Kelompokkan kolom checklist berurutan berdasarkan category (preserve contiguous order).
     *
     * @param list<array<string, mixed>> $columns
     * @return list<array{category: string, items: list<array<string, mixed>>}>
     */
    private static function groupContiguousColumns(array $columns): array
    {
        $groups = [];

        foreach ($columns as $col) {
            $category = trim((string) ($col['category'] ?? ''));
            $lastIdx  = count($groups) - 1;

            if ($lastIdx >= 0 && $category !== '' && $groups[$lastIdx]['category'] === $category) {
                $groups[$lastIdx]['items'][] = $col;
                continue;
            }

            $groups[] = [
                'category' => $category,
                'items'    => [$col],
            ];
        }

        return $groups;
    }

    private static function formatIndonesianDate(string $dateStr): string
    {
        $trimmed = trim($dateStr);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $trimmed, $m) === 1) {
            $year  = $m[1];
            $month = (int) $m[2];
            $day   = (int) $m[3];

            if (isset(self::BULAN_INDO[$month])) {
                return "{$day} " . self::BULAN_INDO[$month] . " {$year}";
            }
        }

        return $trimmed;
    }

    /**
     * @param list<string> $usedTitles
     */
    private static function makeUniqueSheetTitle(string $rawAreaCode, array &$usedTitles): string
    {
        $cleaned = trim((string) preg_replace('/[\[\]:*?\/\\\\]/', '', $rawAreaCode));
        if ($cleaned === '') {
            $cleaned = 'Sheet';
        }

        $base = mb_substr($cleaned, 0, 31);
        $candidate = $base;
        $counter   = 2;

        while (in_array(mb_strtolower($candidate), $usedTitles, true)) {
            $suffix    = " ({$counter})";
            $maxBase   = 31 - mb_strlen($suffix);
            $candidate = mb_substr($base, 0, max(1, $maxBase)) . $suffix;
            $counter++;
        }

        $usedTitles[] = mb_strtolower($candidate);

        return $candidate;
    }
}
