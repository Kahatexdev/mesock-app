<?php

use App\Database\Migrations\AddSummaryFieldsToAuditTables;
use App\Database\Migrations\CreateAuditKnittingTables;
use App\Database\Seeds\AuditKnittingSeeder;
use App\Libraries\AuditExcelExporter;
use App\Libraries\AuditSessionService;
use App\Libraries\AuditSummaryExporter;
use App\Models\AreaChecklistConfigModel;
use App\Models\AuditSessionModel;
use App\Models\ChecklistItemModel;
use CodeIgniter\Database\Forge;
use CodeIgniter\Test\CIUnitTestCase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;

final class AuditSummaryExporterTest extends CIUnitTestCase
{
    private Forge $forge;
    private AuditSessionModel $sessionModel;
    private ChecklistItemModel $itemModel;
    private AreaChecklistConfigModel $configModel;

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
        require_once APPPATH . 'Database/Migrations/2026-12-10-000001_AddSummaryFieldsToAuditTables.php';
        (new CreateAuditKnittingTables())->up();
        (new AuditKnittingSeeder(new \Config\Database(), $db))->run();
        (new AddSummaryFieldsToAuditTables())->up();

        $this->sessionModel = new AuditSessionModel();
        $this->itemModel    = new ChecklistItemModel();
        $this->configModel  = new AreaChecklistConfigModel();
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

    public function testBuildsMonthlySummaryWorkbookWithFormulasSuctionBrandsAndZeroSafety(): void
    {
        $suction = $this->itemModel->where('code', 'SUCTION')->first();
        $this->assertNotNull($suction);
        $this->configModel->insert([
            'area_code'         => 'KK1A',
            'checklist_item_id' => (int) $suction['id'],
            'is_required'       => 1,
            'sort_order'        => 160,
            'is_active'         => 1,
        ]);

        // Sesi 1: 2026-12-09 KK1A dengan running_machine_total = 285
        $s1   = $this->sessionModel->findOrCreateDraft('KK1A', '2026-12-09', 10, 'Auditor A', 285);
        $sid1 = (int) $s1['id'];
        AuditSessionService::updateSessionNotes($sid1, 'CONTOH');

        $allOkKk1a = $this->buildAllRequiredOk('KK1A');
        $itemsByCode = [];
        foreach ($this->itemModel->findAll() as $item) {
            $itemsByCode[(string) $item['code']] = (int) $item['id'];
        }

        // Mesin 1 (RUNNING, Lonati): temuan Kaki + Rubber
        $r1 = $allOkKk1a;
        $r1[$itemsByCode['SENSOR_KAKI']]    = '0';
        $r1[$itemsByCode['TENSION_RUBBER']] = '0';
        AuditSessionService::saveMachineEntry($sid1, [
            'machine_no'     => '1',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
            'machine_brand'  => 'Lonati',
            'results'        => $r1,
        ], 10);

        // Mesin 2 (RUNNING, Lonati): temuan Face Yarn + Suction
        $r2 = $allOkKk1a;
        $r2[$itemsByCode['TENSION_FACE_YARN']] = '0';
        $r2[$itemsByCode['SUCTION']]           = '0';
        AuditSessionService::saveMachineEntry($sid1, [
            'machine_no'     => '2',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'TERRY',
            'machine_brand'  => 'Lonati',
            'results'        => $r2,
        ], 10);

        // Mesin 3 (CO, Rosso): dipisah jadi baris sendiri untuk brand "Rosso"
        AuditSessionService::saveMachineEntry($sid1, [
            'machine_no'     => '3',
            'machine_status' => 'CO',
            'needle'         => '144',
            'machine_type'   => '',
            'machine_brand'  => 'Rosso',
            'results'        => [
                $itemsByCode['TENSION_DESIGN'] => '0',
                $itemsByCode['SUCTION']        => '0',
            ],
        ], 10);

        // Sesi 2: 2026-12-10 KK7 dengan default running_machine_total = 0 (uji aman #DIV/0!)
        $s2   = $this->sessionModel->findOrCreateDraft('KK7', '2026-12-10', 10, 'Auditor B');
        $sid2 = (int) $s2['id'];
        AuditSessionService::saveMachineEntry($sid2, [
            'machine_no'     => '5',
            'machine_status' => 'STOP',
            'needle'         => '',
            'machine_type'   => '',
            'machine_brand'  => 'Sangiacomo',
            'results'        => [],
        ], 10);

        $payload = AuditSummaryExporter::generateFromFilters(['month' => '2026-12']);
        $this->assertSame('Summary Audit Tension 2026-12.xlsx', $payload['filename']);
        $this->assertStringStartsWith('PK', $payload['binary']);

        $tmp = tempnam(sys_get_temp_dir(), 'summary_xlsx_');
        file_put_contents($tmp, $payload['binary']);
        try {
            $reader = IOFactory::createReader('Xlsx');
            $loaded = $reader->load($tmp);
        } finally {
            @unlink($tmp);
        }

        $this->assertSame(['sumarry audit tension'], $loaded->getSheetNames());
        $sheet = $loaded->getSheet(0);

        $this->assertSame('SUMMARY AUDIT TENSION AUTOMATIC & SENSOR JARUM "TIDAK DI FUNGSIKAN"', $sheet->getCell('A1')->getValue());
        $this->assertSame('BULAN : DESEMBER', $sheet->getCell('A2')->getValue());
        $this->assertSame('TAHUN : 2026', $sheet->getCell('E2')->getValue());
        $this->assertSame('B8', $sheet->getFreezePane());

        $merges = array_values($sheet->getMergeCells());
        foreach ([
            'A1:X1', 'A3:A6', 'B3:B6', 'C3:C6', 'D3:X3',
            'D4:G4', 'H4:I5', 'J4:S4', 'T4:X4',
            'D5:D6', 'E5:G5', 'R5:S5', 'T5:V5', 'W5:X5',
            'Z3:AA4', 'Z5:AA5', 'A8:A9',
        ] as $range) {
            $this->assertContains($range, $merges);
        }

        // Header V3 labels
        $this->assertSame('POINT AUDIT', $sheet->getCell('D3')->getValue());
        $this->assertSame('Total Point', $sheet->getCell('F6')->getValue());
        $this->assertSame('Sensor jarum', $sheet->getCell('H4')->getValue());
        $this->assertSame('Rubber', $sheet->getCell('J5')->getValue());
        $this->assertSame('Mesin Bermasalah', $sheet->getCell('W5')->getValue());
        $this->assertSame('Catatan', $sheet->getCell('Z3')->getValue());
        $this->assertSame('Face yarn tidak tumpuk & tidak disambung', $sheet->getCell('Z5')->getValue());

        // Baris 8 = 2026-12-09 KK1A - Lonati (merged A8:A9)
        $this->assertSame('9', $sheet->getCell('A8')->getValue());
        $this->assertSame('KK1A', $sheet->getCell('B8')->getValue());
        $this->assertSame('Lonati', $sheet->getCell('C8')->getValue());
        $this->assertSame(285, $sheet->getCell('D8')->getValue());
        $this->assertSame(2, $sheet->getCell('E8')->getValue());
        $this->assertSame('=6*E8', $sheet->getCell('F8')->getValue());
        $this->assertEquals(12, $sheet->getCell('F8')->getCalculatedValue());
        $this->assertSame(1, $sheet->getCell('H8')->getValue()); // Sensor jarum global
        $this->assertSame(1, $sheet->getCell('J8')->getValue()); // Rubber
        $this->assertSame(1, $sheet->getCell('L8')->getValue()); // Face yarn
        $this->assertSame(0, $sheet->getCell('N8')->getValue()); // Back yarn
        $this->assertSame(0, $sheet->getCell('P8')->getValue()); // Design
        $this->assertSame(1, $sheet->getCell('R8')->getValue()); // Suction
        $this->assertSame('=H8+J8+L8+N8+P8+R8', $sheet->getCell('T8')->getValue());
        $this->assertEquals(4, $sheet->getCell('T8')->getCalculatedValue());
        $this->assertEqualsWithDelta(4 / 6, (float) $sheet->getCell('U8')->getCalculatedValue(), 0.01);
        $this->assertEqualsWithDelta(4 / 12 * 100, (float) $sheet->getCell('V8')->getCalculatedValue(), 0.01);
        $this->assertSame(2, $sheet->getCell('W8')->getValue()); // Mesin bermasalah (mesin 1 & 2)
        $this->assertEqualsWithDelta(100.0, (float) $sheet->getCell('X8')->getCalculatedValue(), 0.01);
        $this->assertSame(0, $sheet->getCell('Z8')->getValue()); // Face yarn tidak tumpuk & tidak disambung
        $this->assertEquals(0, $sheet->getCell('AA8')->getCalculatedValue());

        // Baris 9 = 2026-12-09 KK1A - Rosso
        $this->assertSame('KK1A', $sheet->getCell('B9')->getValue());
        $this->assertSame('Rosso', $sheet->getCell('C9')->getValue());
        $this->assertSame(285, $sheet->getCell('D9')->getValue());
        $this->assertSame(1, $sheet->getCell('E9')->getValue());
        $this->assertEquals(6, $sheet->getCell('F9')->getCalculatedValue());
        $this->assertSame(0, $sheet->getCell('H9')->getValue()); // Sensor jarum global
        $this->assertSame(0, $sheet->getCell('J9')->getValue()); // Rubber
        $this->assertSame(0, $sheet->getCell('L9')->getValue()); // Face yarn
        $this->assertSame(0, $sheet->getCell('N9')->getValue()); // Back yarn
        $this->assertSame(1, $sheet->getCell('P9')->getValue()); // Design
        $this->assertSame(1, $sheet->getCell('R9')->getValue()); // Suction
        $this->assertEquals(2, $sheet->getCell('T9')->getCalculatedValue());
        $this->assertEqualsWithDelta(2 / 6, (float) $sheet->getCell('U9')->getCalculatedValue(), 0.01);
        $this->assertEqualsWithDelta(2 / 6 * 100, (float) $sheet->getCell('V9')->getCalculatedValue(), 0.01);
        $this->assertSame(1, $sheet->getCell('W9')->getValue()); // Mesin bermasalah (mesin 3)
        $this->assertEqualsWithDelta(100.0, (float) $sheet->getCell('X9')->getCalculatedValue(), 0.01);
        $this->assertSame(0, $sheet->getCell('Z9')->getValue());

        // Baris 10 = 2026-12-10 KK7 (default MC Jalan = 0 -> G10 = 0 tanpa #DIV/0!)
        $this->assertSame('10', $sheet->getCell('A10')->getValue());
        $this->assertSame('KK7', $sheet->getCell('B10')->getValue());
        $this->assertSame('Sangiacomo', $sheet->getCell('C10')->getValue());
        $this->assertSame(0, $sheet->getCell('D10')->getValue());
        $this->assertSame(1, $sheet->getCell('E10')->getValue());
        $this->assertEquals(0, $sheet->getCell('G10')->getCalculatedValue());
        $this->assertEquals(0, $sheet->getCell('T10')->getCalculatedValue());
        $this->assertSame(0, $sheet->getCell('W10')->getValue());
        $this->assertSame(0, $sheet->getCell('Z10')->getValue());

        $this->assertSame('Note:', $sheet->getCell('A12')->getValue());
        $this->assertSame('Rubber', $sheet->getCell('I12')->getValue());
        $this->assertSame('= karet', $sheet->getCell('K12')->getValue());

        // Style & warna sesuai template V3
        $this->assertSame('Cambria', $sheet->getStyle('A1')->getFont()->getName());
        $this->assertEquals(14, $sheet->getStyle('A1')->getFont()->getSize());
        $this->assertSame('CCFFFF', $sheet->getStyle('D4')->getFill()->getStartColor()->getRGB());
        $this->assertSame('CCFECC', $sheet->getStyle('H4')->getFill()->getStartColor()->getRGB());
        $this->assertSame('FFFFCC', $sheet->getStyle('J4')->getFill()->getStartColor()->getRGB());
        $this->assertSame('CCCCFF', $sheet->getStyle('T4')->getFill()->getStartColor()->getRGB());
        $this->assertSame('EDEDED', $sheet->getStyle('W5')->getFill()->getStartColor()->getRGB());
        $this->assertSame('FFC000', $sheet->getStyle('Z3')->getFill()->getStartColor()->getRGB());
        $this->assertSame('Cambria', $sheet->getStyle('A8')->getFont()->getName());
        $this->assertSame('0000FF', $sheet->getStyle('A8')->getFont()->getColor()->getRGB());
        $this->assertEquals(6, $sheet->getStyle('F7')->getFont()->getSize());
        $this->assertSame(PageSetup::PAPERSIZE_A4, $sheet->getPageSetup()->getPaperSize());
        $this->assertEqualsWithDelta(0.1, $sheet->getPageMargins()->getLeft(), 0.001);
        $this->assertEqualsWithDelta(0.1, $sheet->getPageMargins()->getRight(), 0.001);
    }

    /**
     * @return array<int, string>
     */
    private function buildAllRequiredOk(string $areaCode): array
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
