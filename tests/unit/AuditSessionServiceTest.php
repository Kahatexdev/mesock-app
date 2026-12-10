<?php

use App\Database\Migrations\AddSummaryFieldsToAuditTables;
use App\Database\Migrations\CreateAuditKnittingTables;
use App\Database\Migrations\CreateAuditMachineAttachmentsTable;
use App\Database\Seeds\AuditKnittingSeeder;
use App\Libraries\AuditSessionService;
use App\Models\AreaChecklistConfigModel;
use App\Models\AuditEntryResultModel;
use App\Models\AuditMachineAttachmentModel;
use App\Models\AuditMachineEntryModel;
use App\Models\AuditSessionModel;
use App\Models\ChecklistItemModel;
use CodeIgniter\Database\Forge;
use CodeIgniter\Test\CIUnitTestCase;

final class AuditSessionServiceTest extends CIUnitTestCase
{
    private Forge $forge;
    private AuditSessionModel $sessionModel;
    private AuditMachineEntryModel $entryModel;
    private AuditEntryResultModel $resultModel;
    private AreaChecklistConfigModel $configModel;
    private ChecklistItemModel $itemModel;
    /** @var list<string> */
    private array $cleanupFiles = [];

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
        require_once APPPATH . 'Database/Migrations/2026-12-09-000002_CreateAuditMachineAttachmentsTable.php';
        require_once APPPATH . 'Database/Migrations/2026-12-10-000001_AddSummaryFieldsToAuditTables.php';
        (new CreateAuditKnittingTables())->up();
        (new CreateAuditMachineAttachmentsTable())->up();
        (new AuditKnittingSeeder(new \Config\Database(), $db))->run();
        (new AddSummaryFieldsToAuditTables())->up();

        $this->sessionModel = new AuditSessionModel();
        $this->entryModel   = new AuditMachineEntryModel();
        $this->resultModel  = new AuditEntryResultModel();
        $this->configModel  = new AreaChecklistConfigModel();
        $this->itemModel    = new ChecklistItemModel();
    }

    protected function tearDown(): void
    {
        foreach ($this->cleanupFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        $this->cleanupFiles = [];

        foreach ([
            'audit_machine_attachments',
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

    public function testDuplicateCompositeSpecIsRejectedWhileDifferentNeedleOrTypeSucceeds(): void
    {
        $session = $this->sessionModel->findOrCreateDraft('KK1A', '2026-12-09', 10, 'Auditor A');
        $results = $this->buildAllRequiredResults('KK1A');

        $entry1 = AuditSessionService::saveMachineEntry((int) $session['id'], [
            'machine_no'     => '1',
            'machine_status' => 'running',
            'needle'         => '168',
            'machine_type'   => 'Plain',
            'results'        => $results,
        ], 10);

        $entry2 = AuditSessionService::saveMachineEntry((int) $session['id'], [
            'machine_no'     => '1',
            'machine_status' => 'RUNNING',
            'needle'         => '144',
            'machine_type'   => 'PLAIN',
            'results'        => $results,
        ], 10);

        $this->assertGreaterThan(0, $entry1);
        $this->assertGreaterThan($entry1, $entry2);

        $saved1 = $this->entryModel->find($entry1);
        $this->assertSame('RUNNING', $saved1['machine_status']);
        $this->assertSame('PLAIN', $saved1['machine_type']);

        // Updating entry1 with its own (machine_no, needle, machine_type) succeeds and replaces results cleanly
        $perTension = $this->itemModel->where('code', 'PER_TENSION')->first();
        $updatedResults = $results;
        $updatedResults[(int) $perTension['id']] = '0';

        $updatedId = AuditSessionService::saveMachineEntry((int) $session['id'], [
            'machine_no'     => '1',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
            'keterangan'     => 'Update keterangan',
            'results'        => $updatedResults,
        ], 10, $entry1);

        $this->assertSame($entry1, $updatedId);
        $entry1Results = $this->resultModel->where('entry_id', $entry1)->findAll();
        $this->assertCount(10, $entry1Results);
        $map = $this->resultModel->getMapForSession((int) $session['id']);
        $this->assertSame(0, (int) $map[$entry1][(int) $perTension['id']]['status_value']);

        // Updating entry1 to collide with entry2 ('1', '144', 'PLAIN') throws DomainException
        try {
            AuditSessionService::saveMachineEntry((int) $session['id'], [
                'machine_no'     => '1',
                'machine_status' => 'RUNNING',
                'needle'         => '144',
                'machine_type'   => 'PLAIN',
                'results'        => $results,
            ], 10, $entry1);
            $this->fail('Expected DomainException when updating entry to duplicate composite key.');
        } catch (\DomainException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // Exact duplicate (session_id, '1', '168', 'PLAIN') for new entry throws DomainException
        $this->expectException(\DomainException::class);
        AuditSessionService::saveMachineEntry((int) $session['id'], [
            'machine_no'     => '1',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
            'results'        => $results,
        ], 10);
    }

    public function testRunningRequiresNeedleTypeAndRequiredItemsWhileOptionalTextMayBeBlank(): void
    {
        $session = $this->sessionModel->findOrCreateDraft('KK1A', '2026-12-09', 10, 'Auditor A');
        $results = $this->buildAllRequiredResults('KK1A');

        // OLI_STANDAR_WAKTU (is_required = 0) omitted -> allowed
        $entryId = AuditSessionService::saveMachineEntry((int) $session['id'], [
            'machine_no'     => '2',
            'machine_status' => 'RUNNING',
            'needle'         => '120',
            'machine_type'   => 'Terry',
            'results'        => $results,
        ], 10);
        $this->assertGreaterThan(0, $entryId);
        $this->assertCount(10, $this->resultModel->where('entry_id', $entryId)->findAll());

        // Optional TEXT item provided -> trimmed and saved with status_value = null
        $oliTextItem = $this->itemModel->where('code', 'OLI_STANDAR_WAKTU')->first();
        $withOliText = $results;
        $withOliText[(int) $oliTextItem['id']] = ' 3/40 ';
        $entryWithText = AuditSessionService::saveMachineEntry((int) $session['id'], [
            'machine_no'     => '2B',
            'machine_status' => 'RUNNING',
            'needle'         => '120',
            'machine_type'   => 'PLAIN',
            'results'        => $withOliText,
        ], 10);
        $this->assertCount(11, $this->resultModel->where('entry_id', $entryWithText)->findAll());
        $savedTextRow = $this->resultModel
            ->where('entry_id', $entryWithText)
            ->where('checklist_item_id', (int) $oliTextItem['id'])
            ->first();
        $this->assertNull($savedTextRow['status_value']);
        $this->assertSame('3/40', $savedTextRow['value_text']);

        // TEXT > 100 chars -> DomainException
        try {
            $tooLong = $results;
            $tooLong[(int) $oliTextItem['id']] = str_repeat('a', 101);
            AuditSessionService::saveMachineEntry((int) $session['id'], [
                'machine_no'     => '2C',
                'machine_status' => 'RUNNING',
                'needle'         => '120',
                'machine_type'   => 'PLAIN',
                'results'        => $tooLong,
            ], 10);
            $this->fail('Expected DomainException for TEXT > 100 chars.');
        } catch (\DomainException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // Missing needle on RUNNING -> DomainException
        try {
            AuditSessionService::saveMachineEntry((int) $session['id'], [
                'machine_no'     => '3',
                'machine_status' => 'RUNNING',
                'needle'         => '',
                'machine_type'   => 'PLAIN',
                'results'        => $results,
            ], 10);
            $this->fail('Expected DomainException for missing needle on RUNNING.');
        } catch (\DomainException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // Missing machine_type on RUNNING -> DomainException
        try {
            AuditSessionService::saveMachineEntry((int) $session['id'], [
                'machine_no'     => '3',
                'machine_status' => 'RUNNING',
                'needle'         => '168',
                'machine_type'   => '',
                'results'        => $results,
            ], 10);
            $this->fail('Expected DomainException for missing machine_type on RUNNING.');
        } catch (\DomainException $e) {
            $this->assertNotEmpty($e->getMessage());
        }

        // Missing required CHECK item on RUNNING -> DomainException
        $missingRequired = $results;
        $firstRequiredId = array_key_first($missingRequired);
        unset($missingRequired[$firstRequiredId]);

        $this->expectException(\DomainException::class);
        AuditSessionService::saveMachineEntry((int) $session['id'], [
            'machine_no'     => '3',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
            'results'        => $missingRequired,
        ], 10);
    }

    public function testCoAndStopAllowBlankSpecsAndEmptyOrPartialChecklist(): void
    {
        $session = $this->sessionModel->findOrCreateDraft('KK1A', '2026-12-09', 10, 'Auditor A');

        // STOP with blank needle, blank machine_type, and empty checklist -> 0 rows in audit_entry_results
        $stopEntryId = AuditSessionService::saveMachineEntry((int) $session['id'], [
            'machine_no'     => '4',
            'machine_status' => 'STOP',
            'needle'         => '',
            'machine_type'   => '',
            'results'        => [],
        ], 10);

        $this->assertGreaterThan(0, $stopEntryId);
        $this->assertCount(0, $this->resultModel->where('entry_id', $stopEntryId)->findAll());

        // CO with partial finding: 5 (CO) needle 144, blank machine_type, only PER_TENSION = 0
        $perTension = $this->itemModel->where('code', 'PER_TENSION')->first();
        $coEntryId  = AuditSessionService::saveMachineEntry((int) $session['id'], [
            'machine_no'     => '5',
            'machine_status' => 'CO',
            'needle'         => '144',
            'machine_type'   => '',
            'results'        => [
                (int) $perTension['id'] => '0',
            ],
        ], 10);

        $coResults = $this->resultModel->where('entry_id', $coEntryId)->findAll();
        $this->assertCount(1, $coResults);
        $this->assertSame((int) $perTension['id'], (int) $coResults[0]['checklist_item_id']);
        $this->assertSame(0, (int) $coResults[0]['status_value']);
    }

    public function testSubmitSessionFreezesSnapshotAndLocksMutations(): void
    {
        $session = $this->sessionModel->findOrCreateDraft('KK1A', '2026-12-09', null, 'Auditor A');
        $entryId = AuditSessionService::saveMachineEntry((int) $session['id'], [
            'machine_no'     => '1',
            'machine_status' => 'CO',
            'needle'         => '',
            'machine_type'   => '',
            'results'        => [],
        ], 77);

        $columnsBeforeSubmit = AuditSessionService::resolveColumnsForSession($session);
        $this->assertCount(11, $columnsBeforeSubmit);

        AuditSessionService::submitSession((int) $session['id'], 77);

        $submitted = $this->sessionModel->find($session['id']);
        $this->assertSame('SUBMITTED', $submitted['status']);
        $this->assertNotEmpty($submitted['submitted_at']);
        $this->assertNotEmpty($submitted['checklist_snapshot']);
        $this->assertSame(77, (int) $submitted['auditor_user_id']);

        // Deactivate a config item in KK1A AFTER submit -> submitted session still resolves 11 frozen columns
        $this->configModel->where('area_code', 'KK1A')
            ->where('checklist_item_id', $columnsBeforeSubmit[0]['checklist_item_id'])
            ->set(['is_active' => 0])
            ->update();

        $columnsAfterConfigChange = AuditSessionService::resolveColumnsForSession($submitted);
        $this->assertSame($columnsBeforeSubmit, $columnsAfterConfigChange);

        // Mutations on SUBMITTED session must throw DomainException
        foreach ([
            fn () => AuditSessionService::saveMachineEntry((int) $session['id'], [
                'machine_no'     => '2',
                'machine_status' => 'CO',
                'needle'         => '',
                'machine_type'   => '',
                'results'        => [],
            ], 77),
            fn () => AuditSessionService::deleteMachineEntry((int) $session['id'], $entryId),
            fn () => AuditSessionService::updateSessionNotes((int) $session['id'], 'Catatan baru'),
            fn () => AuditSessionService::submitSession((int) $session['id'], 77),
        ] as $mutation) {
            try {
                $mutation();
                $this->fail('Expected DomainException on SUBMITTED session.');
            } catch (\DomainException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }
    }

    public function testReopenToDraftClearsSnapshotAndAllowsEditingAgain(): void
    {
        $session = $this->sessionModel->findOrCreateDraft('KK1A', '2026-12-09', 15, 'Auditor A');
        $entryId = AuditSessionService::saveMachineEntry((int) $session['id'], [
            'machine_no'     => '1',
            'machine_status' => 'STOP',
            'needle'         => '',
            'machine_type'   => '',
            'results'        => [],
        ], 15);

        AuditSessionService::submitSession((int) $session['id'], 15);
        $submitted = $this->sessionModel->find($session['id']);
        $this->assertSame('SUBMITTED', $submitted['status']);

        AuditSessionService::reopenToDraft((int) $session['id']);

        $reopened = $this->sessionModel->find($session['id']);
        $this->assertSame('DRAFT', $reopened['status']);
        $this->assertNull($reopened['submitted_at']);
        $this->assertNull($reopened['checklist_snapshot']);

        AuditSessionService::updateSessionNotes((int) $session['id'], 'Catatan setelah reopen');
        $afterNotes = $this->sessionModel->find($session['id']);
        $this->assertSame('Catatan setelah reopen', $afterNotes['notes']);

        $newEntryId = AuditSessionService::saveMachineEntry((int) $session['id'], [
            'machine_no'     => '2',
            'machine_status' => 'CO',
            'needle'         => '168',
            'machine_type'   => '',
            'results'        => [],
        ], 15);
        $this->assertGreaterThan(0, $newEntryId);

        AuditSessionService::deleteMachineEntry((int) $session['id'], $entryId);
        $this->assertNull($this->entryModel->find($entryId));
    }

    public function testAttachmentCountValidationEditRetentionAndDeleteCleanup(): void
    {
        $session = $this->sessionModel->findOrCreateDraft('KK1A', '2026-12-09', 15, 'Auditor A');
        $sid     = (int) $session['id'];
        $results = $this->buildAllRequiredResults('KK1A');

        // 0 lampiran wajib ditolak untuk RUNNING, CO, maupun STOP
        foreach (['RUNNING', 'CO', 'STOP'] as $status) {
            $caught = false;
            try {
                AuditSessionService::validateMachineBeforeUpload($sid, [
                    'machine_no'     => '10',
                    'machine_status' => $status,
                    'needle'         => '168',
                    'machine_type'   => 'PLAIN',
                    'results'        => $status === 'RUNNING' ? $results : [],
                ], 0, [], null, true);
            } catch (\DomainException $e) {
                $caught = true;
                $this->assertStringContainsString('Minimal 1', $e->getMessage());
            }
            $this->assertTrue($caught, "Status {$status} must reject 0 attachments");
        }

        // > 3 lampiran ditolak
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Maksimal 3');
        try {
            AuditSessionService::validateMachineBeforeUpload($sid, [
                'machine_no'     => '10',
                'machine_status' => 'RUNNING',
                'needle'         => '168',
                'machine_type'   => 'PLAIN',
                'results'        => $results,
            ], 4, [], null, true);
        } finally {
            // Lanjutkan pengujian siklus simpan -> edit -> hapus di test terpisah bila exception tertangkap
        }
    }

    public function testAttachmentEditDeletionAndPhysicalFileCleanup(): void
    {
        $session = $this->sessionModel->findOrCreateDraft('KK1A', '2026-12-09', 15, 'Auditor A');
        $sid     = (int) $session['id'];
        $dir     = WRITEPATH . 'uploads/audit-mc/' . $sid;
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $rel1 = "audit-mc/{$sid}/test_a_" . uniqid() . '.png';
        $rel2 = "audit-mc/{$sid}/test_b_" . uniqid() . '.png';
        $rel3 = "audit-mc/{$sid}/test_c_" . uniqid() . '.pdf';
        $abs1 = WRITEPATH . 'uploads/' . $rel1;
        $abs2 = WRITEPATH . 'uploads/' . $rel2;
        $abs3 = WRITEPATH . 'uploads/' . $rel3;
        file_put_contents($abs1, 'img1');
        file_put_contents($abs2, 'img2');
        file_put_contents($abs3, '%PDF-1.4');
        $this->cleanupFiles = [$abs1, $abs2, $abs3];

        $entryId = AuditSessionService::saveMachineEntry($sid, [
            'machine_no'     => '12',
            'machine_status' => 'CO',
            'needle'         => '144',
            'machine_type'   => '',
            'results'        => [],
        ], 15, null, [
            ['file_path' => $rel1, 'original_name' => 'a.png', 'mime_type' => 'image/png', 'file_size' => 4],
            ['file_path' => $rel2, 'original_name' => 'b.png', 'mime_type' => 'image/png', 'file_size' => 4],
        ], [], true);

        $attModel = new AuditMachineAttachmentModel();
        $initial  = $attModel->getForEntry($entryId);
        $this->assertCount(2, $initial);

        // Hapus semua existing tanpa file baru (sisa 0) -> ditolak, file lama tidak terhapus
        try {
            AuditSessionService::saveMachineEntry($sid, [
                'machine_no'     => '12',
                'machine_status' => 'CO',
                'needle'         => '144',
                'machine_type'   => '',
                'results'        => [],
            ], 15, $entryId, [], [(int) $initial[0]['id'], (int) $initial[1]['id']], true);
            $this->fail('Expected DomainException when deleting all attachments without replacement');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('Minimal 1', $e->getMessage());
        }
        $this->assertFileExists($abs1);
        $this->assertFileExists($abs2);

        // Hapus 1 lama + tambah 1 baru -> sisa 2, file lama ke-1 terhapus dari disk
        AuditSessionService::saveMachineEntry($sid, [
            'machine_no'     => '12',
            'machine_status' => 'CO',
            'needle'         => '144',
            'machine_type'   => '',
            'results'        => [],
        ], 15, $entryId, [
            ['file_path' => $rel3, 'original_name' => 'c.pdf', 'mime_type' => 'application/pdf', 'file_size' => 8],
        ], [(int) $initial[0]['id']], true);

        $this->assertFileDoesNotExist($abs1);
        $this->assertFileExists($abs2);
        $this->assertFileExists($abs3);
        $this->assertCount(2, $attModel->getForEntry($entryId));

        // Hapus entri mesin -> sisa file fisik & baris DB ikut terhapus
        AuditSessionService::deleteMachineEntry($sid, $entryId);
        $this->assertCount(0, $attModel->getForEntry($entryId));
        $this->assertFileDoesNotExist($abs2);
        $this->assertFileDoesNotExist($abs3);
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
