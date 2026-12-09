<?php

use App\Database\Migrations\CreateAuditKnittingTables;
use App\Database\Seeds\AuditKnittingSeeder;
use App\Libraries\AuditExcelExporter;
use App\Libraries\AuditSessionService;
use App\Models\AreaChecklistConfigModel;
use App\Models\AuditSessionModel;
use App\Models\ChecklistItemModel;
use CodeIgniter\Database\Forge;
use CodeIgniter\Test\CIUnitTestCase;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;

final class AuditExcelExporterTest extends CIUnitTestCase
{
    private Forge $forge;
    private AuditSessionModel $sessionModel;
    private AreaChecklistConfigModel $configModel;
    private ChecklistItemModel $itemModel;

    protected function setUp(): void
    {
        parent::setUp();

        $db          = \Config\Database::connect();
        $this->forge = \Config\Database::forge($db);

        $this->forge->addField([
            'id'          => ['type' => 'INTEGER', 'auto_increment' => true],
            'name'        => ['type' => 'VARCHAR', 'constraint' => 100],
            'code'        => ['type' => 'VARCHAR', 'constraint' => 30],
            'group_area'  => ['type' => 'VARCHAR', 'constraint' => 50],
            'description' => ['type' => 'TEXT', 'null' => true],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code');
        $this->forge->createTable('areas', true);

        require_once APPPATH . 'Database/Migrations/2026-12-09-000001_CreateAuditKnittingTables.php';
        (new CreateAuditKnittingTables())->up();
        (new AuditKnittingSeeder(new \Config\Database(), $db))->run();

        $this->sessionModel = new AuditSessionModel();
        $this->configModel  = new AreaChecklistConfigModel();
        $this->itemModel    = new ChecklistItemModel();
    }

    protected function tearDown(): void
    {
        foreach ([
            'audit_entry_results',
            'audit_machine_entries',
            'area_checklist_configs',
            'checklist_items',
            'audit_sessions',
            'areas',
        ] as $table) {
            $this->forge->dropTable($table, true);
        }

        parent::tearDown();
    }

    public function testExportsMultiSheetWorkbookMatchingTemplateStructure(): void
    {
        // Session 1: KK1A (11 dynamic columns -> A..O)
        $s1 = $this->sessionModel->findOrCreateDraft('KK1A', '2026-12-08', 10, 'Auditor A');
        $kk1aRequired = $this->buildAllRequiredResults('KK1A');

        AuditSessionService::saveMachineEntry((int) $s1['id'], [
            'machine_no'     => '1',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
            'keterangan'     => 'Normal',
            'results'        => $kk1aRequired,
        ], 10);

        AuditSessionService::saveMachineEntry((int) $s1['id'], [
            'machine_no'     => '3',
            'machine_status' => 'CO',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
            'results'        => [],
        ], 10);

        $perTension = $this->itemModel->where('code', 'PER_TENSION')->first();
        $this->assertNotNull($perTension);

        AuditSessionService::saveMachineEntry((int) $s1['id'], [
            'machine_no'     => '5',
            'machine_status' => 'CO',
            'needle'         => '144',
            'machine_type'   => '',
            'results'        => [
                (int) $perTension['id'] => '0',
            ],
        ], 10);

        AuditSessionService::updateSessionNotes((int) $s1['id'], "Catatan baris 1\nCatatan baris 2");
        $s1 = $this->sessionModel->find((int) $s1['id']);

        // Session 2: KK7 (15 dynamic columns -> A..S)
        $s2 = $this->sessionModel->findOrCreateDraft('KK7', '2026-12-08', 10, 'Auditor B');
        $kk7Required = $this->buildAllRequiredResults('KK7');
        $oliStandar  = $this->itemModel->where('code', 'OLI_STANDAR_WAKTU')->first();
        $this->assertNotNull($oliStandar);

        // Machine 2 (168, RUNNING) -> row 5
        AuditSessionService::saveMachineEntry((int) $s2['id'], [
            'machine_no'     => '2',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
            'results'        => $kk7Required,
        ], 10);

        // Machine 8 (168, RUNNING) with OLI_STANDAR_WAKTU = '3/40' and 0 finding -> row 6
        $kk7WithFinding = $kk7Required;
        $firstCheckId = null;
        foreach ($this->configModel->getActiveItemsForArea('KK7') as $col) {
            if ($col['input_type'] === 'CHECK') {
                $firstCheckId = (int) $col['checklist_item_id'];
                break;
            }
        }
        $this->assertNotNull($firstCheckId);
        $kk7WithFinding[$firstCheckId] = '0';
        $kk7WithFinding[(int) $oliStandar['id']] = '3/40';

        AuditSessionService::saveMachineEntry((int) $s2['id'], [
            'machine_no'     => '8',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
            'results'        => $kk7WithFinding,
        ], 10);

        // Machine 1 (STOP, blank needle/type) -> row 7
        AuditSessionService::saveMachineEntry((int) $s2['id'], [
            'machine_no'     => '1',
            'machine_status' => 'STOP',
            'needle'         => '',
            'machine_type'   => '',
            'results'        => [],
        ], 10);

        $s2 = $this->sessionModel->find((int) $s2['id']);

        $spreadsheet = AuditExcelExporter::buildSpreadsheetForSessions([$s1, $s2]);
        $binary      = AuditExcelExporter::toBinaryString($spreadsheet);

        $this->assertNotEmpty($binary);

        $tmpFile = tempnam(sys_get_temp_dir(), 'audit_xlsx_');
        file_put_contents($tmpFile, $binary);

        try {
            $loaded = IOFactory::load($tmpFile);
        } finally {
            @unlink($tmpFile);
        }

        $this->assertSame(['KK1A', 'KK7'], $loaded->getSheetNames());

        // Validate KK1A sheet
        $sheet1 = $loaded->getSheetByName('KK1A');
        $this->assertNotNull($sheet1);
        $this->assertSame('AUDIT KNITTING', $sheet1->getCell('A1')->getValue());
        $this->assertSame('Area : KK1A', $sheet1->getCell('A2')->getValue());
        $this->assertSame('Tanggal : 8 Desember 2026', $sheet1->getCell('O2')->getValue());

        $merged1 = array_values($sheet1->getMergeCells());
        foreach (['A1:O1', 'A3:A4', 'B3:B4', 'C3:C4', 'D3:E3', 'F3:J3', 'K3:K4', 'L3:M3', 'N3:N4', 'O3:O4'] as $range) {
            $this->assertContains($range, $merged1, "KK1A should contain merged range {$range}");
        }

        $this->assertSame('No Mc', $sheet1->getCell('A3')->getValue());
        $this->assertSame('Jarum', $sheet1->getCell('B3')->getValue());
        $this->assertSame('Jenis', $sheet1->getCell('C3')->getValue());
        $this->assertSame('Keterangan', $sheet1->getCell('O3')->getValue());

        // Machine rows in KK1A: row 5 = 1, row 6 = 3 (CO), row 7 = 5 (CO)
        $this->assertSame('1', $sheet1->getCell('A5')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet1->getCell('A5')->getDataType());
        $this->assertSame(168, $sheet1->getCell('B5')->getValue());
        $this->assertSame('PLAIN', $sheet1->getCell('C5')->getValue());
        $this->assertSame('v', $sheet1->getCell('D5')->getValue());
        $this->assertSame('Normal', $sheet1->getCell('O5')->getValue());

        $this->assertSame('3 (CO)', $sheet1->getCell('A6')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet1->getCell('A6')->getDataType());
        $this->assertSame('', (string) $sheet1->getCell('D6')->getValue());

        $this->assertSame('5 (CO)', $sheet1->getCell('A7')->getValue());
        $this->assertSame(144, $sheet1->getCell('B7')->getValue());
        $this->assertSame('', (string) $sheet1->getCell('C7')->getValue());
        $this->assertSame('x', $sheet1->getCell('N7')->getValue());

        // Footer Note : block in KK1A
        $noteFound = false;
        $noteTextFound = [];
        for ($r = 8; $r <= $sheet1->getHighestRow(); $r++) {
            if ($sheet1->getCell("A{$r}")->getValue() === 'Note :') {
                $noteFound = true;
            }
            $valB = (string) $sheet1->getCell("B{$r}")->getValue();
            if ($valB !== '') {
                $noteTextFound[] = $valB;
            }
        }
        $this->assertTrue($noteFound, 'KK1A should have Note : footer label');
        $this->assertContains('Catatan baris 1', $noteTextFound);
        $this->assertContains('Catatan baris 2', $noteTextFound);

        // Validate KK7 sheet
        $sheet2 = $loaded->getSheetByName('KK7');
        $this->assertNotNull($sheet2);
        $this->assertSame('Tanggal : 8 Desember 2026', $sheet2->getCell('S2')->getValue());

        $merged2 = array_values($sheet2->getMergeCells());
        $this->assertContains('N3:Q3', $merged2, 'KK7 should merge Yarn Feeder header at N3:Q3');
        $this->assertSame('Yarn Feeder', $sheet2->getCell('N3')->getValue());
        $this->assertContains('S3:S4', $merged2, 'KK7 Keterangan should be at S3:S4');

        // Row 5 = machine 2, Row 6 = machine 8 (with '3/40' & finding '0'), Row 7 = machine 1 (S)
        $this->assertSame('8', $sheet2->getCell('A6')->getValue());
        $this->assertSame('x', $sheet2->getCell('D6')->getValue());
        $this->assertSame('3/40', $sheet2->getCell('L6')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet2->getCell('L6')->getDataType());

        $this->assertSame('1 (S)', $sheet2->getCell('A7')->getValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet2->getCell('A7')->getDataType());
    }

    public function testSubmittedSessionUsesFrozenSnapshotWhenAreaConfigChanges(): void
    {
        $s1 = $this->sessionModel->findOrCreateDraft('KK1A', '2026-12-09', 10, 'Auditor A');
        $kk1aRequired = $this->buildAllRequiredResults('KK1A');

        AuditSessionService::saveMachineEntry((int) $s1['id'], [
            'machine_no'     => '1',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
            'results'        => $kk1aRequired,
        ], 10);

        AuditSessionService::submitSession((int) $s1['id'], 10);
        $submitted = $this->sessionModel->find((int) $s1['id']);

        // Deactivate all configs in KK1A AFTER submit
        $this->configModel->where('area_code', 'KK1A')
            ->set(['is_active' => 0])
            ->update();

        $spreadsheet = AuditExcelExporter::buildSpreadsheetForSessions([$submitted]);
        $binary      = AuditExcelExporter::toBinaryString($spreadsheet);

        $tmpFile = tempnam(sys_get_temp_dir(), 'audit_snap_');
        file_put_contents($tmpFile, $binary);

        try {
            $loaded = IOFactory::load($tmpFile);
        } finally {
            @unlink($tmpFile);
        }

        $sheet = $loaded->getSheetByName('KK1A');
        $this->assertNotNull($sheet);
        $merged = array_values($sheet->getMergeCells());
        $this->assertContains('A1:O1', $merged);
        $this->assertContains('O3:O4', $merged);
        $this->assertSame('Keterangan', $sheet->getCell('O3')->getValue());
        $this->assertSame('v', $sheet->getCell('D5')->getValue());
    }

    public function testHandlesSanitizedUniqueSheetNamesEmptyEntriesAndEmptySessionList(): void
    {
        // Empty session list produces valid single-sheet workbook
        $emptyWorkbook = AuditExcelExporter::buildSpreadsheetForSessions([]);
        $emptyBinary   = AuditExcelExporter::toBinaryString($emptyWorkbook);
        $this->assertNotEmpty($emptyBinary);

        $tmpEmpty = tempnam(sys_get_temp_dir(), 'audit_empty_');
        file_put_contents($tmpEmpty, $emptyBinary);
        try {
            $loadedEmpty = IOFactory::load($tmpEmpty);
        } finally {
            @unlink($tmpEmpty);
        }
        $this->assertSame(['Audit Knitting'], $loadedEmpty->getSheetNames());

        // Sanitized & deduplicated sheet names (>31 chars, forbidden chars, duplicate area_code, 0 entries)
        $longCode = 'AREA[1]:*?/\\_' . str_repeat('X', 30);
        $sA = [
            'id'         => 0,
            'area_code'  => $longCode,
            'audit_date' => '2026-12-09',
            'status'     => 'DRAFT',
            'notes'      => '',
        ];
        $sB = [
            'id'         => 0,
            'area_code'  => $longCode,
            'audit_date' => '2026-12-10',
            'status'     => 'DRAFT',
            'notes'      => 'Catatan sesi kedua',
        ];

        $workbook = AuditExcelExporter::buildSpreadsheetForSessions([$sA, $sB]);
        $binary   = AuditExcelExporter::toBinaryString($workbook);

        $tmpDup = tempnam(sys_get_temp_dir(), 'audit_dup_');
        file_put_contents($tmpDup, $binary);
        try {
            $loadedDup = IOFactory::load($tmpDup);
        } finally {
            @unlink($tmpDup);
        }

        $names = $loadedDup->getSheetNames();
        $this->assertCount(2, $names);
        $this->assertNotSame($names[0], $names[1]);
        foreach ($names as $name) {
            $this->assertLessThanOrEqual(31, mb_strlen($name));
            $this->assertMatchesRegularExpression('/^[^\[\]:*?\/\\\\]+$/', $name);
        }

        $firstSheet = $loadedDup->getSheet(0);
        $this->assertSame('No Mc', $firstSheet->getCell('A3')->getValue());
        $this->assertSame('Note :', $firstSheet->getCell('A6')->getValue());
    }

    /**
     * @return array<int, string>
     */
    private function buildAllRequiredResults(string $areaCode): array
    {
        $items   = $this->configModel->getActiveItemsForArea($areaCode);
        $results = [];

        foreach ($items as $item) {
            if ((int) $item['is_required'] !== 1) {
                continue;
            }

            $results[(int) $item['checklist_item_id']] = $item['input_type'] === 'TEXT' ? '3/40' : '1';
        }

        return $results;
    }
}
