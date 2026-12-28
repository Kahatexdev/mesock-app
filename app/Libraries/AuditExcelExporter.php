<?php

namespace App\Libraries;

use App\Models\AuditEntryResultModel;
use App\Models\AuditMachineAttachmentModel;
use App\Models\AuditMachineEntryModel;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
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

    private const BULAN_SINGKAT = [
        1  => 'Jan',
        2  => 'Feb',
        3  => 'Mar',
        4  => 'Apr',
        5  => 'Mei',
        6  => 'Jun',
        7  => 'Jul',
        8  => 'Agu',
        9  => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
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
            self::applyA4LandscapePageSetup($sheet);

            return $spreadsheet;
        }

        $entryModel      = new AuditMachineEntryModel();
        $resultModel     = new AuditEntryResultModel();
        $attachmentModel = new AuditMachineAttachmentModel();
        $hasAttTable     = \Config\Database::connect()->tableExists('audit_machine_attachments');
        $usedTitles      = [];
        $sheetCursor     = 0;

        foreach ($sessions as $session) {
            $sheet = $sheetCursor === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $sheetCursor++;
            $title = self::makeUniqueSheetTitle((string) ($session['area_code'] ?? ''), $usedTitles);
            $sheet->setTitle($title);

            $entries = self::populateSessionSheet($sheet, $session, $entryModel, $resultModel);

            $sessionId = (int) ($session['id'] ?? 0);
            if ($hasAttTable && $sessionId > 0) {
                $attachmentsByEntry = $attachmentModel->getGroupedForSession($sessionId);
                if ($attachmentsByEntry !== []) {
                    $photoSheet = $spreadsheet->createSheet();
                    $sheetCursor++;
                    $photoBaseTitle = self::buildPhotoSheetBaseTitle(
                        (string) ($session['area_code'] ?? ''),
                        (string) ($session['audit_date'] ?? '')
                    );
                    $photoSheet->setTitle(self::makeUniqueSheetTitle($photoBaseTitle, $usedTitles));
                    self::populatePhotoEvidenceSheet($photoSheet, $session, $entries, $attachmentsByEntry);
                }
            }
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
     * @return list<array<string, mixed>>
     */
    private static function populateSessionSheet(
        Worksheet $sheet,
        array $session,
        AuditMachineEntryModel $entryModel,
        AuditEntryResultModel $resultModel
    ): array {
        $columns      = AuditSessionService::resolveColumnsForSession($session);
        $sessionId    = (int) ($session['id'] ?? 0);
        $area    = $session['area_code'];
        $entries      = $sessionId > 0 ? $entryModel->getOrderedForSession($sessionId) : [];
        $resultMap    = $sessionId > 0 ? $resultModel->getMapForSession($sessionId) : [];
        $lastColIndex = 5 + count($columns);
        $lastCol      = Coordinate::stringFromColumnIndex($lastColIndex);

        self::writeTitleAndMeta($sheet, $session, $lastCol);
        self::writeHeaders($sheet, $columns, $lastCol, $lastColIndex);

        $dataResult = self::writeDataRows(
            $sheet,
            $columns,
            $entries,
            $resultMap,
            $lastCol,
            $lastColIndex,
            $area
        );

        // [DIUBAH] Ambil lastRow dari array.
        self::applyTableBordersAndWidths(
            $sheet,
            $columns,
            $lastCol,
            $lastColIndex,
            $dataResult['lastRow']
        );

        // [DIUBAH] Kirim data rekap ke footer.
        self::writeFooterNotes(
            $sheet,
            (string) ($session['notes'] ?? ''),
            $dataResult['lastRow'],
            $dataResult
        );
        self::applyA4LandscapePageSetup($sheet);

        return $entries;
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

        $sheet->setCellValueExplicit('B3', 'Tipe MC', DataType::TYPE_STRING);
        $sheet->mergeCells('B3:B4');

        $sheet->setCellValueExplicit('C3', 'Jarum', DataType::TYPE_STRING);
        $sheet->mergeCells('C3:C4');

        $sheet->setCellValueExplicit('D3', 'Jenis', DataType::TYPE_STRING);
        $sheet->mergeCells('D3:D4');


        $colIdx = 5;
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
        int $lastColIndex,
        string $area = ''
    ): array {

        // [BARU] Variabel penghitung mesin
        $totalMesinBagus      = 0;
        $totalMesinBermasalah = 0;

        if ($area === '' && !empty($entries)) {
            $area = (string) ($entries[0]['area'] ?? '');
        }

        $area = strtoupper(trim($area));

        // Area khusus
        $isSpecialArea = in_array($area, ['KK9D', 'KK8D'], true);

        if ($entries === []) {
            // [DIUBAH] Sebelumnya return 4
            return [
                'lastRow'          => 4,
                'total_mesin'      => 0,
                'mesin_bagus'      => 0,
                'mesin_bermasalah' => 0,
            ];
        }

        $rowNum          = 5;
        $beforeKetCol    = Coordinate::stringFromColumnIndex($lastColIndex - 1);

        foreach ($entries as $entry) {
            self::writeMachineIdentityCells($sheet, $rowNum, $entry);

            $entryId      = (int) ($entry['id'] ?? 0);
            $entryResults = $resultMap[$entryId] ?? [];

            $allV = count($columns) > 0;
            $hasX = false;  //Pengecekan apakah mesin memiliki X

            // Checklist wajib khusus KK9D & KK8D
            $tipeMC = strtoupper(trim((string) ($entry['machine_brand'] ?? '')));
            $checklistWajib = [];


            if ($isSpecialArea) {
                if (str_contains($tipeMC, 'ROSSO')) {
                    $checklistWajib = [
                        'kaki',
                        'latch & hook',
                    ];
                } elseif (str_contains($tipeMC, 'AURORA')) {
                    $checklistWajib = [
                        'positive detector',
                        'back detector',
                        'left detector',
                    ];
                } elseif (str_contains($tipeMC, 'LONATI')) {
                    $checklistWajib = [
                        'first',
                        'second',
                        'heel + toe',
                    ];
                }

                // CHECKLIST UMUM UNTUK SEMUA BRAND
                $checklistUmum = [
                    'rubber',
                    'face yarn',
                    'back yarn',
                    'design',
                    'suction',
                ];

                // Gabungkan checklist khusus + umum
                $checklistWajib = array_merge(
                    $checklistWajib,
                    $checklistUmum
                );

                if (count($checklistWajib) === 5) {
                    // Hanya checklist umum yang ditemukan,
                    // berarti brand tidak dikenali.
                    $allV = false;
                }
            }

            $requiredFound = 0;
            foreach ($columns as $offset => $col) {
                $colLetter = Coordinate::stringFromColumnIndex(5 + $offset);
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

                // PERHITUNGAN MESIN BAGUS & BERMASALAH
                if ($isSpecialArea) {

                    // Ambil nama checklist
                    $label = strtolower(
                        trim((string) ($col['label'] ?? ''))
                    );

                    // Cek apakah checklist wajib untuk tipe MC
                    $isRequired = in_array(
                        $label,
                        $checklistWajib,
                        true
                    );

                    if ($isRequired) {
                        $requiredFound++;
                        if ($cellVal !== 'v') {
                            $allV = false;
                        }
                        if ($cellVal === 'x') {
                            $hasX = true;
                        }
                    }
                } else {
                    if ($offset <= 6) {
                        if ($cellVal !== 'v') {
                            $allV = false;
                        }
                        if ($cellVal === 'x') {
                            $hasX = true;
                        }
                    }
                }

                // WARNA MERAH UNTUK X
                if ($cellVal === 'x') {
                    // Tandai mesin bermasalah
                    $hasX = true;
                    $sheet->getStyle("{$colLetter}{$rowNum}")->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['rgb' => '9C0006']],
                        'fill' => [
                            'fillType'   => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'FFC7CE'],
                        ],
                    ]);
                }
            }

            // Pastikan checklist wajib benar-benar ditemukan
            if ($isSpecialArea && $requiredFound === 0) {
                $allV = false;
            }
            //HITUNG TOTAL MESIN
            if ($allV) {
                $totalMesinBagus++;
            } elseif ($hasX) {
                $totalMesinBermasalah++;
            }

            // Jika semua checklist bernilai V, warnai baris hijau
            if ($allV) {
                $sheet->getStyle("A{$rowNum}:" . Coordinate::stringFromColumnIndex($lastColIndex - 2) . "{$rowNum}")
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID);

                $sheet->getStyle("A{$rowNum}:" . Coordinate::stringFromColumnIndex($lastColIndex - 2) . "{$rowNum}")
                    ->getFill()
                    ->getStartColor()
                    ->setRGB('92D050');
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

        $lastDataRow = $rowNum - 1;
        $totalRow    = $rowNum;

        // Label TOTAL MASALAH
        $sheet->mergeCells("A{$totalRow}:D{$totalRow}");
        $sheet->setCellValue("A{$totalRow}", 'TOTAL MASALAH');

        // Hitung jumlah X pada setiap kolom checklist
        foreach ($columns as $offset => $col) {
            $colLetter = Coordinate::stringFromColumnIndex(5 + $offset);
            $inputType = strtoupper((string) ($col['input_type'] ?? 'CHECK'));

            if ($inputType !== 'TEXT') {
                $sheet->setCellValue(
                    "{$colLetter}{$totalRow}",
                    "=COUNTIF({$colLetter}5:{$colLetter}{$lastDataRow},\"x\")"
                );
            }
        }

        // Styling baris TOTAL
        $sheet->getStyle("A{$totalRow}:{$lastCol}{$totalRow}")
            ->applyFromArray([
                'font' => [
                    'bold' => true,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'D9EAD3'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                    ],
                ],
            ]);

        return [
            'lastRow'          => $totalRow,
            'total_mesin'      => count($entries),
            'mesin_bagus'      => $totalMesinBagus,
            'mesin_bermasalah' => $totalMesinBermasalah,
        ];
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

    private static function writeFooterNotes(
        Worksheet $sheet,
        string $notes,
        int $lastDataRow,
        array $dataResult
    ): void {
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

        // REKAP TOTAL HASIL AUDIT
        $summaryRow = $footerStartRow;


        // Mengambil hasil perhitungan dari writeDataRows()
        $summary = [
            [
                'label' => 'Total Mesin Bagus',
                'value' => $dataResult['mesin_bagus'],
                'color' => '92D050', // Hijau pekat
            ],
            [
                'label' => 'Total Mesin Bermasalah',
                'value' => $dataResult['mesin_bermasalah'],
                'color' => 'FFC7CE', // Merah
            ],
            [
                'label' => 'Total Audit Mesin',
                'value' => $dataResult['total_mesin'],
                'color' => null, // Tanpa warna
            ],
        ];

        foreach ($summary as $item) {
            // Merge kolom E sampai G
            $sheet->mergeCells("E{$summaryRow}:G{$summaryRow}");

            // Isi label dan nilai
            $sheet->setCellValue("E{$summaryRow}", $item['label']);
            $sheet->setCellValue("H{$summaryRow}", $item['value']);

            // Styling
            $sheet->getStyle("E{$summaryRow}:H{$summaryRow}")
                ->applyFromArray([
                    'font' => [
                        'bold' => true,
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                        ],
                    ],
                ]);

            // Warna khusus baris Mesin Bagus dan Bermasalah
            if ($item['color'] !== null) {
                $sheet->getStyle("E{$summaryRow}:H{$summaryRow}")
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID);

                $sheet->getStyle("E{$summaryRow}:H{$summaryRow}")
                    ->getFill()
                    ->getStartColor()
                    ->setRGB($item['color']);
            }

            $summaryRow++;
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

    /**
     * Tulis kolom identitas mesin standar (A: No Mc, B: Jarum, C: Jenis).
     *
     * @param array<string, mixed> $entry
     */
    private static function writeMachineIdentityCells(Worksheet $sheet, int $rowNum, array $entry): void
    {
        $machineNo = (string) ($entry['machine_no'] ?? '');
        $status    = strtoupper((string) ($entry['machine_status'] ?? ''));

        $displayMachineNo = match ($status) {
            'CO'    => $machineNo . ' (CO)',
            'STOP'  => $machineNo . ' (S)',
            default => $machineNo,
        };

        $sheet->setCellValueExplicit("A{$rowNum}", $displayMachineNo, DataType::TYPE_STRING);

        $sheet->setCellValueExplicit("B{$rowNum}", $entry['machine_brand'], DataType::TYPE_STRING);

        $needle = (string) ($entry['needle'] ?? '');
        if ($needle !== '') {
            $sheet->setCellValue("C{$rowNum}", is_numeric($needle) ? (int) $needle : $needle);
        } else {
            $sheet->setCellValueExplicit("C{$rowNum}", '', DataType::TYPE_STRING);
        }

        $sheet->setCellValueExplicit("D{$rowNum}", (string) ($entry['machine_type'] ?? ''), DataType::TYPE_STRING);
    }

    /**
     * Format judul dasar sheet bukti foto: contoh "Foto KK1A 9 Des 26".
     */
    private static function buildPhotoSheetBaseTitle(string $areaCode, string $dateStr): string
    {
        $area  = trim($areaCode) !== '' ? trim($areaCode) : 'AREA';
        $short = self::formatShortIndonesianDate($dateStr);

        return $short !== '' ? "Foto {$area} {$short}" : "Foto {$area}";
    }

    private static function formatShortIndonesianDate(string $dateStr): string
    {
        $trimmed = trim($dateStr);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $trimmed, $m) === 1) {
            $year2 = substr($m[1], -2);
            $month = (int) $m[2];
            $day   = (int) $m[3];

            if (isset(self::BULAN_SINGKAT[$month])) {
                return "{$day} " . self::BULAN_SINGKAT[$month] . " {$year2}";
            }
        }

        return $trimmed;
    }

    /**
     * Buat sheet bukti foto per area & tanggal dengan baris sesuai No Mc, Jarum, Jenis.
     *
     * @param array<string, mixed>                     $session
     * @param list<array<string, mixed>>               $entries
     * @param array<int, list<array<string, mixed>>>   $attachmentsByEntry
     */
    private static function populatePhotoEvidenceSheet(
        Worksheet $sheet,
        array $session,
        array $entries,
        array $attachmentsByEntry
    ): void {
        $areaCode    = trim((string) ($session['area_code'] ?? ''));
        $tanggalIndo = self::formatIndonesianDate((string) ($session['audit_date'] ?? ''));

        $sheet->mergeCells('A1:H1');
        $sheet->setCellValueExplicit('A1', 'BUKTI FOTO / LAMPIRAN AUDIT KNITTING', DataType::TYPE_STRING);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getRowDimension(1)->setRowHeight(22);

        $sheet->setCellValueExplicit('A2', 'Area : ' . $areaCode, DataType::TYPE_STRING);
        $sheet->setCellValueExplicit('H2', 'Tanggal : ' . $tanggalIndo, DataType::TYPE_STRING);
        $sheet->getStyle('A2:H2')->getFont()->setBold(true);
        $sheet->getStyle('H2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $headers = [
            'A' => 'No Mc',
            'B' => 'Jarum',
            'C' => 'Jenis',
            'D' => 'Status',
            'E' => 'Keterangan',
            'F' => 'Lampiran 1',
            'G' => 'Lampiran 2',
            'H' => 'Lampiran 3',
        ];

        foreach ($headers as $col => $title) {
            $sheet->setCellValueExplicit("{$col}3", $title, DataType::TYPE_STRING);
        }

        $sheet->getStyle('A3:H3')->applyFromArray([
            'font' => ['bold' => true],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'EDF1F5'],
            ],
        ]);
        $sheet->getRowDimension(3)->setRowHeight(24);

        $rowNum = 4;
        foreach ($entries as $entry) {
            $entryId   = (int) ($entry['id'] ?? 0);
            $entryAtts = $attachmentsByEntry[$entryId] ?? [];
            if ($entryAtts === []) {
                continue;
            }

            self::writeMachineIdentityCells($sheet, $rowNum, $entry);
            $sheet->setCellValueExplicit("D{$rowNum}", strtoupper((string) ($entry['machine_status'] ?? 'RUNNING')), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$rowNum}", (string) ($entry['keterangan'] ?? ''), DataType::TYPE_STRING);

            $sheet->getStyle("A{$rowNum}:D{$rowNum}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                ->setVertical(Alignment::VERTICAL_CENTER);

            $sheet->getStyle("E{$rowNum}")->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_LEFT)
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);

            $rowHasImage = false;
            $attCols     = ['F', 'G', 'H'];

            for ($idx = 0; $idx < 3; $idx++) {
                $colLetter = $attCols[$idx];
                $att       = $entryAtts[$idx] ?? null;

                if ($att === null) {
                    $sheet->setCellValueExplicit("{$colLetter}{$rowNum}", '', DataType::TYPE_STRING);
                    continue;
                }

                $drawing = self::createMemoryDrawingFromAttachment($att, "{$colLetter}{$rowNum}");
                if ($drawing !== null) {
                    $drawing->setWorksheet($sheet);
                    $rowHasImage = true;
                    continue;
                }

                $mime         = strtolower((string) ($att['mime_type'] ?? ''));
                $originalName = (string) ($att['original_name'] ?? 'Lampiran');
                $sizeKb       = max(1, (int) ceil(((int) ($att['file_size'] ?? 0)) / 1024));
                $label        = $mime === 'application/pdf'
                    ? "[PDF] {$originalName} ({$sizeKb} KB)"
                    : "[File] {$originalName} ({$sizeKb} KB)";

                $sheet->setCellValueExplicit("{$colLetter}{$rowNum}", $label, DataType::TYPE_STRING);
                $sheet->getStyle("{$colLetter}{$rowNum}")->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(true);
            }

            if ($rowHasImage) {
                $sheet->getRowDimension($rowNum)->setRowHeight(105);
            }

            $rowNum++;
        }

        $lastDataRow = max(3, $rowNum - 1);
        $sheet->getStyle("A3:H{$lastDataRow}")->applyFromArray([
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
        $sheet->getColumnDimension('D')->setWidth(11);
        $sheet->getColumnDimension('E')->setWidth(24);
        $sheet->getColumnDimension('F')->setWidth(28);
        $sheet->getColumnDimension('G')->setWidth(28);
        $sheet->getColumnDimension('H')->setWidth(28);
        self::applyA4LandscapePageSetup($sheet);
    }

    /**
     * Terapkan ukuran kertas A4 Landscape & fit 1 halaman lebar pada worksheet export.
     */
    public static function applyA4LandscapePageSetup(Worksheet $sheet): void
    {
        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $pageSetup->setFitToPage(true);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);
        $pageSetup->setHorizontalCentered(true);

        $margins = $sheet->getPageMargins();
        $margins->setTop(0.1);
        $margins->setBottom(0.1);
        $margins->setLeft(0.1);
        $margins->setRight(0.1);
        $margins->setHeader(0.0);
        $margins->setFooter(0.0);
    }

    /**
     * @param array<string, mixed> $att
     */
    private static function createMemoryDrawingFromAttachment(array $att, string $coordinates): ?MemoryDrawing
    {
        $mime = strtolower((string) ($att['mime_type'] ?? ''));
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) {
            return null;
        }

        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        $base    = realpath(WRITEPATH . 'uploads/audit-mc');
        $relPath = ltrim((string) ($att['file_path'] ?? ''), '/\\');
        if ($base === false || $relPath === '') {
            return null;
        }

        $absPath = realpath(WRITEPATH . 'uploads/' . $relPath);
        if ($absPath === false || ! str_starts_with($absPath, $base . DIRECTORY_SEPARATOR) || ! is_file($absPath)) {
            return null;
        }

        $raw = @file_get_contents($absPath);
        if ($raw === false || $raw === '') {
            return null;
        }

        $srcImg = @imagecreatefromstring($raw);
        if ($srcImg === false) {
            return null;
        }

        if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
            $exif = @exif_read_data($absPath);
            $ori  = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
            $rotated = match ($ori) {
                3       => @imagerotate($srcImg, 180, 0),
                6       => @imagerotate($srcImg, -90, 0),
                8       => @imagerotate($srcImg, 90, 0),
                default => false,
            };
            if ($rotated !== false) {
                $srcImg = $rotated;
            }
        }

        $srcW = imagesx($srcImg);
        $srcH = imagesy($srcImg);
        if ($srcW <= 0 || $srcH <= 0) {
            return null;
        }

        $maxDim = 600;
        $scale  = min(1.0, $maxDim / max($srcW, $srcH));
        $dstW   = max(1, (int) round($srcW * $scale));
        $dstH   = max(1, (int) round($srcH * $scale));

        $dstImg = imagecreatetruecolor($dstW, $dstH);
        if ($dstImg === false) {
            return null;
        }

        $white = imagecolorallocate($dstImg, 255, 255, 255);
        imagefill($dstImg, 0, 0, $white);
        imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $dstW, $dstH, $srcW, $srcH);

        $drawing = new MemoryDrawing();
        $drawing->setName((string) ($att['original_name'] ?? 'Bukti Foto'));
        $drawing->setImageResource($dstImg);
        $drawing->setRenderingFunction(MemoryDrawing::RENDERING_PNG);
        $drawing->setMimeType(MemoryDrawing::MIMETYPE_PNG);
        $drawing->setCoordinates($coordinates);
        $drawing->setOffsetX(6);
        $drawing->setOffsetY(6);
        $drawing->setWidthAndHeight(190, 120);

        return $drawing;
    }
}
