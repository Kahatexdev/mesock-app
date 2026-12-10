<?php

use App\Database\Migrations\AddSummaryFieldsToAuditTables;
use App\Database\Migrations\CreateAuditKnittingTables;
use App\Database\Migrations\CreateAuditMachineAttachmentsTable;
use App\Database\Seeds\AuditKnittingSeeder;
use App\Models\AreaChecklistConfigModel;
use App\Models\AuditEntryResultModel;
use App\Models\AuditMachineAttachmentModel;
use App\Models\AuditMachineEntryModel;
use App\Models\AuditSessionModel;
use CodeIgniter\Database\Forge;
use CodeIgniter\HTTP\Files\FileCollection;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\Shield\Auth;
use CodeIgniter\Shield\Authentication\AuthenticatorInterface;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Result;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use PhpOffice\PhpSpreadsheet\IOFactory;

final class AuditPwaFlowTest extends CIUnitTestCase
{
    use FeatureTestTrait {
        setupRequest as traitSetupRequest;
    }

    private Forge $forge;
    private array $testSession = [];
    /** @var list<UploadedFile> */
    private array $pendingAttachments = [];
    /** @var list<string> */
    private array $tempFixtures = [];
    /** @var list<int> */
    private array $cleanupSessionIds = [];

    protected function setUp(): void
    {
        parent::setUp();

        helper(['access', 'auth', 'leave', 'setting', 'form']);

        $db          = \Config\Database::connect();
        $this->forge = \Config\Database::forge($db);

        $this->createSupportingTables();

        require_once APPPATH . 'Database/Migrations/2026-12-09-000001_CreateAuditKnittingTables.php';
        require_once APPPATH . 'Database/Migrations/2026-12-09-000002_CreateAuditMachineAttachmentsTable.php';
        require_once APPPATH . 'Database/Migrations/2026-12-10-000001_AddSummaryFieldsToAuditTables.php';
        (new CreateAuditKnittingTables())->up();
        (new CreateAuditMachineAttachmentsTable())->up();
        (new AuditKnittingSeeder(new \Config\Database(), $db))->run();
        (new AddSummaryFieldsToAuditTables())->up();

        $this->testSession        = [];
        $this->pendingAttachments = [];
        $this->tempFixtures       = [];
        $this->cleanupSessionIds  = [];
        $this->withSession($this->testSession);
    }

    protected function tearDown(): void
    {
        Services::resetSingle('auth');
        Services::resetSingle('security');
        Services::resetSingle('settings');
        $_SESSION = [];

        foreach ($this->tempFixtures as $tmp) {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
        $this->tempFixtures = [];

        foreach (array_unique($this->cleanupSessionIds) as $sid) {
            $dir = WRITEPATH . 'uploads/audit-mc/' . $sid;
            if (is_dir($dir)) {
                foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                    if (is_file($file)) {
                        @unlink($file);
                    }
                }
                @rmdir($dir);
            }
        }
        $this->cleanupSessionIds = [];

        foreach ([
            'audit_machine_attachments',
            'audit_entry_results',
            'audit_machine_entries',
            'area_checklist_configs',
            'checklist_items',
            'audit_sessions',
            'leave_notifications',
            'leave_requests',
            'user_profiles',
            'employees',
            'teams',
            'areas',
            'settings',
        ] as $table) {
            $this->forge->dropTable($table, true);
        }

        parent::tearDown();
    }

    public function testOpenSessionCreatesDraftAndRedirectsToSessionPage(): void
    {
        $this->loginAsKaryawan(101, 'budi_karyawan', 'Budi Santoso');

        $home = $this->get('audit-mc');
        $home->assertStatus(200);
        $home->assertSee('Audit Checklist MC');
        $home->assertSee('KK1A');

        $response = $this->postWithCsrf('audit-mc/buka', [
            'area_code'  => 'KK1A',
            'audit_date' => '2026-12-09',
        ]);

        $response->assertRedirect();
        $location = $response->response()->getHeaderLine('Location');
        $this->assertMatchesRegularExpression('#/audit-mc/sesi/\d+$#', $location);

        $session = (new AuditSessionModel())
            ->where('area_code', 'KK1A')
            ->where('audit_date', '2026-12-09')
            ->first();

        $this->assertNotNull($session);
        $this->assertSame('DRAFT', $session['status']);
        $this->assertSame(101, (int) $session['auditor_user_id']);
        $this->assertSame('Budi Santoso', $session['auditor_name']);

        $sessionPage = $this->get('audit-mc/sesi/' . $session['id']);
        $sessionPage->assertStatus(200);
        $sessionPage->assertSee('Sesi KK1A');
        $sessionPage->assertSee('DRAFT');
        $sessionPage->assertSee('Cuti');
        $sessionPage->assertSee('Audit MC');
    }

    public function testSaveMachineSupportsAfterRedirectsValidationAndDuplicateRejection(): void
    {
        $this->loginAsKaryawan(102, 'sari_karyawan', 'Sari');

        $session = (new AuditSessionModel())->findOrCreateDraft('KK1A', '2026-12-09', 102, 'Sari');
        $sid     = (int) $session['id'];
        $this->cleanupSessionIds[] = $sid;

        $formPage = $this->get("audit-mc/sesi/{$sid}/mesin");
        $formPage->assertStatus(200);
        $formPage->assertSee('Tandai Semua');
        $formPage->assertSee('168');
        $formPage->assertSee('PLAIN');
        $formPage->assertSee('Lampiran Foto / File');

        $results = $this->buildAllCheckResults('KK1A');

        // 1. Simpan & Tambah Mesin Lagi (after=next) dengan 1 foto wajib
        $this->pendingAttachments = [$this->makeFakePngUpload('mesin1.png')];
        $resNext = $this->postWithCsrf("audit-mc/sesi/{$sid}/mesin/simpan", [
            'machine_no'     => '1',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
            'machine_brand'  => 'Lonati',
            'keterangan'     => 'Normal',
            'results'        => $results,
            'after'          => 'next',
        ]);

        $resNext->assertRedirect();
        $this->assertStringEndsWith("/audit-mc/sesi/{$sid}/mesin", $resNext->response()->getHeaderLine('Location'));

        $entryModel = new AuditMachineEntryModel();
        $entries    = $entryModel->getOrderedForSession($sid);
        $this->assertCount(1, $entries);
        $this->assertSame('1', $entries[0]['machine_no']);
        $this->assertSame('168', $entries[0]['needle']);
        $this->assertSame('PLAIN', $entries[0]['machine_type']);
        $this->assertSame('Lonati', $entries[0]['machine_brand']);

        // 2. Duplikat (1, 168, PLAIN) ditolak dengan flash error & redirect
        $this->pendingAttachments = [$this->makeFakePngUpload('dup.png')];
        $resDup = $this->postWithCsrf("audit-mc/sesi/{$sid}/mesin/simpan", [
            'machine_no'     => '1',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
            'results'        => $results,
            'after'          => 'session',
        ], ['Referer' => "http://example.com/audit-mc/sesi/{$sid}/mesin"]);

        $resDup->assertRedirect();
        $this->assertNotEmpty(session()->getFlashdata('error'));
        $this->assertCount(1, $entryModel->getOrderedForSession($sid));

        // 3. Simpan mesin kedua (CO dengan jenis kosong) + 1 foto & Kembali ke Sesi (after=session)
        $this->pendingAttachments = [$this->makeFakePngUpload('co.png')];
        $resSession = $this->postWithCsrf("audit-mc/sesi/{$sid}/mesin/simpan", [
            'machine_no'     => '5',
            'machine_status' => 'CO',
            'needle'         => '144',
            'machine_type'   => '',
            'keterangan'     => 'Change Over',
            'results'        => [],
            'after'          => 'session',
        ]);

        $resSession->assertRedirect();
        $this->assertStringEndsWith("/audit-mc/sesi/{$sid}", $resSession->response()->getHeaderLine('Location'));
        $this->assertCount(2, $entryModel->getOrderedForSession($sid));

        // 4. Edit & update mesin pertama tanpa upload baru tetap valid karena masih punya 1 foto existing
        $firstId  = (int) $entries[0]['id'];
        $editPage = $this->get("audit-mc/sesi/{$sid}/mesin/{$firstId}");
        $editPage->assertStatus(200);
        $editPage->assertSee('Edit Mesin 1');
        $editPage->assertSee('mesin1.png');

        $resUpdate = $this->postWithCsrf("audit-mc/sesi/{$sid}/mesin/{$firstId}/update", [
            'machine_no'     => '1',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
            'keterangan'     => 'Sudah dicek ulang',
            'results'        => $results,
        ]);
        $resUpdate->assertRedirect();
        $updated = $entryModel->find($firstId);
        $this->assertSame('Sudah dicek ulang', $updated['keterangan']);
    }

    public function testSubmitSessionLocksAndBlocksSubsequentMutations(): void
    {
        $this->loginAsKaryawan(103, 'andi_karyawan', 'Andi');

        $sessionModel = new AuditSessionModel();
        $session      = $sessionModel->findOrCreateDraft('KK1A', '2026-12-09', 103, 'Andi');
        $sid          = (int) $session['id'];
        $this->cleanupSessionIds[] = $sid;
        $results      = $this->buildAllCheckResults('KK1A');

        $this->pendingAttachments = [$this->makeFakePngUpload('submit_proof.png')];
        $this->postWithCsrf("audit-mc/sesi/{$sid}/mesin/simpan", [
            'machine_no'     => '1',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
            'results'        => $results,
            'after'          => 'session',
        ])->assertRedirect();

        $entry   = (new AuditMachineEntryModel())->where('session_id', $sid)->first();
        $entryId = (int) $entry['id'];

        $notesRes = $this->postWithCsrf("audit-mc/sesi/{$sid}/catatan", [
            'notes' => 'Perhatian pada mesin 1',
        ]);
        $notesRes->assertRedirect();
        $this->assertSame('Perhatian pada mesin 1', $sessionModel->find($sid)['notes']);

        $submitRes = $this->postWithCsrf("audit-mc/sesi/{$sid}/submit");
        $submitRes->assertRedirect();

        $submitted = $sessionModel->find($sid);
        $this->assertSame('SUBMITTED', $submitted['status']);
        $this->assertNotEmpty($submitted['checklist_snapshot']);

        // Form tambah/edit mesin pada sesi SUBMITTED tidak boleh bisa diakses
        $lockedForm = $this->get("audit-mc/sesi/{$sid}/mesin");
        $lockedForm->assertRedirect();

        // Mutasi POST setelah SUBMITTED harus ditolak
        $blockedSave = $this->postWithCsrf("audit-mc/sesi/{$sid}/mesin/simpan", [
            'machine_no'     => '2',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
            'results'        => $results,
        ], ['Referer' => "http://example.com/audit-mc/sesi/{$sid}"]);
        $blockedSave->assertRedirect();
        $this->assertNotEmpty(session()->getFlashdata('error'));

        $blockedUpdate = $this->postWithCsrf("audit-mc/sesi/{$sid}/mesin/{$entryId}/update", [
            'machine_no'     => '1',
            'machine_status' => 'CO',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
            'results'        => [],
        ], ['Referer' => "http://example.com/audit-mc/sesi/{$sid}"]);
        $blockedUpdate->assertRedirect();
        $this->assertNotEmpty(session()->getFlashdata('error'));

        $blockedDelete = $this->postWithCsrf("audit-mc/sesi/{$sid}/mesin/{$entryId}/hapus", [], [
            'Referer' => "http://example.com/audit-mc/sesi/{$sid}",
        ]);
        $blockedDelete->assertRedirect();
        $this->assertNotEmpty(session()->getFlashdata('error'));

        $blockedNotes = $this->postWithCsrf("audit-mc/sesi/{$sid}/catatan", [
            'notes' => 'Coba ubah setelah submit',
        ], ['Referer' => "http://example.com/audit-mc/sesi/{$sid}"]);
        $blockedNotes->assertRedirect();
        $this->assertNotEmpty(session()->getFlashdata('error'));

        $this->assertCount(1, (new AuditMachineEntryModel())->where('session_id', $sid)->findAll());
        $this->assertSame('Perhatian pada mesin 1', $sessionModel->find($sid)['notes']);
        $this->assertSame('SUBMITTED', $sessionModel->find($sid)['status']);
    }

    public function testKaryawanAndStaffWithoutEmployeeProfileCanViewHistoryAndDownloadXlsx(): void
    {
        $this->loginAsKaryawan(104, 'rina_karyawan', 'Rina');

        $sessionModel = new AuditSessionModel();
        $s1           = $sessionModel->findOrCreateDraft('KK1A', '2026-12-09', 104, 'Rina');
        $s2           = $sessionModel->findOrCreateDraft('KK7', '2026-12-09', 104, 'Rina');
        $sid1         = (int) $s1['id'];
        $this->cleanupSessionIds[] = $sid1;

        $this->pendingAttachments = [$this->makeFakePngUpload('export_proof.png')];
        $this->postWithCsrf("audit-mc/sesi/{$sid1}/mesin/simpan", [
            'machine_no'     => '1',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
            'results'        => $this->buildAllCheckResults('KK1A'),
            'after'          => 'session',
        ])->assertRedirect();

        $history = $this->get('audit-mc/riwayat');
        $history->assertStatus(200);
        $history->assertSee('Riwayat Audit MC');
        $history->assertSee('KK1A');

        // Export 1 sesi oleh user karyawan
        $singleExport = $this->get("audit-mc/sesi/{$sid1}/export");
        $singleExport->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $singleExport->response()->getHeaderLine('Content-Type')
        );
        $this->assertStringContainsString(
            'Audit Knitting KK1A 2026-12-09.xlsx',
            $singleExport->response()->getHeaderLine('Content-Disposition')
        );
        $body = $singleExport->response()->getBody();
        $this->assertStringStartsWith('PK', $body);

        // Export multi-sheet per tanggal
        $dateExport = $this->get('audit-mc/export?date=2026-12-09');
        $dateExport->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $dateExport->response()->getHeaderLine('Content-Type')
        );
        $dateBody = $dateExport->response()->getBody();
        $this->assertStringStartsWith('PK', $dateBody);

        $tmpFile = tempnam(sys_get_temp_dir(), 'audit_pwa_') . '.xlsx';
        file_put_contents($tmpFile, $dateBody);
        try {
            $loaded = IOFactory::load($tmpFile);
            $this->assertSame(['KK1A', 'Foto KK1A 9 Des 26', 'KK7'], $loaded->getSheetNames());
            $photoSheet = $loaded->getSheetByName('Foto KK1A 9 Des 26');
            $this->assertNotNull($photoSheet);
            $this->assertCount(1, $photoSheet->getDrawingCollection());
        } finally {
            @unlink($tmpFile);
        }

        // Export tanggal kosong -> redirect back + flash error
        $emptyExport = $this->withHeaders(['Referer' => 'http://example.com/audit-mc/riwayat'])
            ->get('audit-mc/export?date=2099-01-01');
        $emptyExport->assertRedirect();
        $this->assertSame('Belum ada sesi audit pada tanggal tersebut.', session()->getFlashdata('error'));

        // Export Summary Bulanan (SUMARRY AUDIT TENSION) dari PWA oleh karyawan
        $this->postWithCsrf("audit-mc/sesi/{$sid1}/catatan", [
            'running_machine_total' => '285',
            'notes'                 => 'Catatan summary',
        ])->assertRedirect();

        $summaryRes = $this->get('audit-mc/summary-export?month=2026-12');
        $summaryRes->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $summaryRes->response()->getHeaderLine('Content-Type')
        );
        $this->assertStringStartsWith('PK', $summaryRes->response()->getBody());

        // Staff tanpa row di employees tetap bisa akses & download .xlsx
        $this->mockAuthUser($this->makeFakeUser(205, ['staff'], 'staff_tanpa_profil'));
        $staffHome = $this->get('audit-mc');
        $staffHome->assertStatus(200);
        $staffHome->assertSee('staff_tanpa_profil');

        $staffExport = $this->get("audit-mc/sesi/{$sid1}/export");
        $staffExport->assertStatus(200);
        $this->assertStringStartsWith('PK', $staffExport->response()->getBody());
    }

    public function testAttachmentsEnforceMin1Max3MimeSizeEditDeleteAndProtectedStream(): void
    {
        $this->loginAsKaryawan(105, 'dewi_karyawan', 'Dewi');

        $session = (new AuditSessionModel())->findOrCreateDraft('KK1A', '2026-12-09', 105, 'Dewi');
        $sid     = (int) $session['id'];
        $this->cleanupSessionIds[] = $sid;

        $entryModel = new AuditMachineEntryModel();
        $attModel   = new AuditMachineAttachmentModel();
        $results    = $this->buildAllCheckResults('KK1A');

        // 1. 0 lampiran diperbolehkan (opsional) untuk RUNNING, CO, dan STOP
        foreach (['RUNNING', 'CO', 'STOP'] as $idx => $status) {
            $this->pendingAttachments = [];
            $machineNo = (string) (30 + $idx);
            $resZero   = $this->postWithCsrf("audit-mc/sesi/{$sid}/mesin/simpan", [
                'machine_no'     => $machineNo,
                'machine_status' => $status,
                'needle'         => '168',
                'machine_type'   => 'PLAIN',
                'results'        => $status === 'RUNNING' ? $results : [],
                'after'          => 'session',
            ], ['Referer' => "http://example.com/audit-mc/sesi/{$sid}/mesin"]);

            $resZero->assertRedirect();
            $this->assertNull(session()->getFlashdata('error'));
        }
        $createdWithoutAtts = $entryModel->getOrderedForSession($sid);
        $this->assertCount(3, $createdWithoutAtts);
        foreach ($createdWithoutAtts as $created) {
            $this->postWithCsrf("audit-mc/sesi/{$sid}/mesin/{$created['id']}/hapus")->assertRedirect();
        }
        $this->assertCount(0, $entryModel->getOrderedForSession($sid));

        // 2. 4 lampiran ditolak & tidak meninggalkan file di disk
        $this->pendingAttachments = [
            $this->makeFakePngUpload('p1.png'),
            $this->makeFakePngUpload('p2.png'),
            $this->makeFakePngUpload('p3.png'),
            $this->makeFakePngUpload('p4.png'),
        ];
        $resFour = $this->postWithCsrf("audit-mc/sesi/{$sid}/mesin/simpan", [
            'machine_no'     => '20',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
            'results'        => $results,
        ], ['Referer' => "http://example.com/audit-mc/sesi/{$sid}/mesin"]);
        $resFour->assertRedirect();
        $this->assertStringContainsString('Maksimal 3', (string) session()->getFlashdata('error'));
        $this->assertCount(0, $entryModel->getOrderedForSession($sid));
        $this->assertSame([], glob(WRITEPATH . "uploads/audit-mc/{$sid}/*") ?: []);

        // 3. MIME terlarang (.txt) & > 5MB ditolak
        $this->pendingAttachments = [$this->makeFakeUploadedFile('note.txt', 'hello plain text', 'text/plain')];
        $resMime = $this->postWithCsrf("audit-mc/sesi/{$sid}/mesin/simpan", [
            'machine_no'     => '20',
            'machine_status' => 'CO',
            'needle'         => '144',
            'machine_type'   => '',
            'results'        => [],
        ], ['Referer' => "http://example.com/audit-mc/sesi/{$sid}/mesin"]);
        $resMime->assertRedirect();
        $this->assertStringContainsString('Format lampiran', (string) session()->getFlashdata('error'));
        $this->assertCount(0, $entryModel->getOrderedForSession($sid));

        $this->pendingAttachments = [$this->makeFakePngUpload('huge.png', 5242881)];
        $resBig = $this->postWithCsrf("audit-mc/sesi/{$sid}/mesin/simpan", [
            'machine_no'     => '20',
            'machine_status' => 'CO',
            'needle'         => '144',
            'machine_type'   => '',
            'results'        => [],
        ], ['Referer' => "http://example.com/audit-mc/sesi/{$sid}/mesin"]);
        $resBig->assertRedirect();
        $this->assertStringContainsString('5 MB', (string) session()->getFlashdata('error'));

        // 4. Upload 3 lampiran valid (2 PNG + 1 PDF) pada status STOP berhasil
        $this->pendingAttachments = [
            $this->makeFakePngUpload('foto_a.png'),
            $this->makeFakePngUpload('foto_b.png'),
            $this->makeFakePdfUpload('surat_stop.pdf'),
        ];
        $this->postWithCsrf("audit-mc/sesi/{$sid}/mesin/simpan", [
            'machine_no'     => '20',
            'machine_status' => 'STOP',
            'needle'         => '120',
            'machine_type'   => '',
            'keterangan'     => 'Motor trouble',
            'results'        => [],
            'after'          => 'session',
        ])->assertRedirect();

        $entries = $entryModel->getOrderedForSession($sid);
        $this->assertCount(1, $entries);
        $entryId = (int) $entries[0]['id'];
        $atts    = $attModel->getForEntry($entryId);
        $this->assertCount(3, $atts);

        // Ringkasan sesi menampilkan badge jumlah lampiran & preview PDF/foto
        $sessionView = $this->get("audit-mc/sesi/{$sid}");
        $sessionView->assertStatus(200);
        $sessionView->assertSee('Lampiran (3):');
        $sessionView->assertSee('PDF: surat_stop.pdf');

        // 5. Endpoint GET audit-mc/lampiran/{id} aman: butuh login & stream isi asli
        $firstAttId = (int) $atts[0]['id'];
        $streamOk   = $this->get("audit-mc/lampiran/{$firstAttId}");
        $streamOk->assertStatus(200);
        $this->assertSame('image/png', $streamOk->response()->getHeaderLine('Content-Type'));
        $this->assertSame(
            file_get_contents(WRITEPATH . 'uploads/' . $atts[0]['file_path']),
            $streamOk->response()->getBody()
        );

        // User belum login ditolak redirect ke login
        $this->mockAuthUser(null);
        $guestStream = $this->get("audit-mc/lampiran/{$firstAttId}");
        $guestStream->assertRedirect();

        // Login kembali sebagai karyawan untuk uji edit & delete
        $this->loginAsKaryawan(105, 'dewi_karyawan', 'Dewi');

        // 6. Hapus 2 lampiran lama + upload 1 foto baru -> sisa 2 lampiran, 2 file lama terhapus dari disk
        $removedAbs0 = WRITEPATH . 'uploads/' . $atts[0]['file_path'];
        $removedAbs1 = WRITEPATH . 'uploads/' . $atts[1]['file_path'];
        $keptAbs2    = WRITEPATH . 'uploads/' . $atts[2]['file_path'];

        $this->pendingAttachments = [$this->makeFakePngUpload('foto_baru.png')];
        $this->postWithCsrf("audit-mc/sesi/{$sid}/mesin/{$entryId}/update", [
            'machine_no'            => '20',
            'machine_status'        => 'STOP',
            'needle'                => '120',
            'machine_type'          => '',
            'results'               => [],
            'delete_attachment_ids' => [(int) $atts[0]['id'], (int) $atts[1]['id']],
        ])->assertRedirect();

        $this->assertFileDoesNotExist($removedAbs0);
        $this->assertFileDoesNotExist($removedAbs1);
        $this->assertFileExists($keptAbs2);
        $afterEditAtts = $attModel->getForEntry($entryId);
        $this->assertCount(2, $afterEditAtts);

        // 7. Hapus semua sisa lampiran pada mode edit tanpa upload pengganti -> diperbolehkan (sisa 0)
        $remainingAbsPaths = array_map(
            static fn (array $a): string => WRITEPATH . 'uploads/' . $a['file_path'],
            $afterEditAtts
        );
        $this->postWithCsrf("audit-mc/sesi/{$sid}/mesin/{$entryId}/update", [
            'machine_no'            => '20',
            'machine_status'        => 'STOP',
            'needle'                => '120',
            'machine_type'          => '',
            'results'               => [],
            'delete_attachment_ids' => array_map(static fn (array $a): int => (int) $a['id'], $afterEditAtts),
        ])->assertRedirect();
        $this->assertCount(0, $attModel->getForEntry($entryId));
        foreach ($remainingAbsPaths as $path) {
            $this->assertFileDoesNotExist($path);
        }

        // 8. Hapus entri mesin berjalan bersih saat lampiran 0
        $this->postWithCsrf("audit-mc/sesi/{$sid}/mesin/{$entryId}/hapus")->assertRedirect();
        $this->assertCount(0, $entryModel->getOrderedForSession($sid));
    }

    /**
     * Inject mock UploadedFile instances into CI4 IncomingRequest during FeatureTestTrait calls.
     */
    protected function setupRequest(string $method, string $path)
    {
        $request = $this->traitSetupRequest($method, $path);

        if ($this->pendingAttachments !== [] && $request instanceof IncomingRequest) {
            $collection = new FileCollection();
            $prop       = new \ReflectionProperty(FileCollection::class, 'files');
            $prop->setAccessible(true);
            $prop->setValue($collection, ['attachments' => $this->pendingAttachments]);

            $reqFilesProp = new \ReflectionProperty(IncomingRequest::class, 'files');
            $reqFilesProp->setAccessible(true);
            $reqFilesProp->setValue($request, $collection);

            $this->pendingAttachments = [];
        }

        return $request;
    }

    private function makeFakePngUpload(string $originalName, ?int $fakeSize = null): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'up_png_');
        $img = imagecreatetruecolor(8, 8);
        imagepng($img, $tmp);
        $bytes = (string) file_get_contents($tmp);

        return $this->wrapTestUploadedFile($tmp, $originalName, 'image/png', $fakeSize ?? strlen($bytes));
    }

    private function makeFakePdfUpload(string $originalName): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'up_pdf_');
        $raw = "%PDF-1.4\n1 0 obj <<>> endobj\ntrailer <<>>\n%%EOF";
        file_put_contents($tmp, $raw);

        return $this->wrapTestUploadedFile($tmp, $originalName, 'application/pdf', strlen($raw));
    }

    private function makeFakeUploadedFile(string $originalName, string $content, string $clientMime): UploadedFile
    {
        $tmp = tempnam(sys_get_temp_dir(), 'up_raw_');
        file_put_contents($tmp, $content);

        return $this->wrapTestUploadedFile($tmp, $originalName, $clientMime, strlen($content));
    }

    private function wrapTestUploadedFile(string $tmpPath, string $originalName, string $clientMime, int $size): UploadedFile
    {
        $this->tempFixtures[] = $tmpPath;

        return new class ($tmpPath, $originalName, $clientMime, $size, UPLOAD_ERR_OK) extends UploadedFile {
            public function isValid(): bool
            {
                return $this->error === UPLOAD_ERR_OK && is_file($this->path);
            }

            public function move(string $targetPath, ?string $name = null, bool $overwrite = false)
            {
                $targetPath = $this->setPath(rtrim($targetPath, '/\\') . DIRECTORY_SEPARATOR);
                $name ??= $this->getName();
                $destination = $targetPath . basename($name);

                if (! @copy($this->path, $destination)) {
                    return false;
                }

                @unlink($this->path);
                $this->hasMoved = true;
                $this->path     = $destination;
                $this->name     = basename($destination);

                return true;
            }
        };
    }

    /**
     * @param array<string, mixed> $params
     * @param array<string, string> $headers
     */
    private function postWithCsrf(string $path, array $params = [], array $headers = [])
    {
        $tokenName = config('Security')->tokenName;
        $tokenHash = bin2hex(random_bytes(16));

        $this->testSession[$tokenName] = $tokenHash;
        Services::resetSingle('security');

        $this->withSession($this->testSession);
        if ($headers !== []) {
            $this->withHeaders($headers);
        } else {
            $this->withHeaders([]);
        }

        return $this->post($path, $params + [$tokenName => $tokenHash]);
    }

    /**
     * @return array<int, string>
     */
    private function buildAllCheckResults(string $areaCode): array
    {
        $items   = (new AreaChecklistConfigModel())->getActiveItemsForArea($areaCode);
        $results = [];
        foreach ($items as $item) {
            if (strtoupper((string) $item['input_type']) === 'CHECK') {
                $results[(int) $item['checklist_item_id']] = '1';
            } elseif ((int) $item['is_required'] === 1) {
                $results[(int) $item['checklist_item_id']] = '3/40';
            }
        }

        return $results;
    }

    private function loginAsKaryawan(int $userId, string $username, string $employeeName): void
    {
        $db  = \Config\Database::connect();
        $nik = 'NIK-' . $userId;

        $db->table('employees')->insert([
            'nik'       => $nik,
            'name'      => $employeeName,
            'is_active' => 1,
        ]);
        $db->table('user_profiles')->insert([
            'user_id'     => $userId,
            'employee_id' => $nik,
            'fullname'    => $employeeName,
            'is_active'   => 1,
        ]);

        $this->mockAuthUser($this->makeFakeUser($userId, ['karyawan'], $username));
    }

    /**
     * @param list<string> $groups
     */
    private function makeFakeUser(int $id, array $groups, string $username): User
    {
        return new class ($id, $groups, $username) extends User {
            /** @var list<string> */
            private array $fakeGroups;

            /**
             * @param list<string> $groups
             */
            public function __construct(int $id, array $groups, string $username)
            {
                parent::__construct([
                    'id'       => $id,
                    'username' => $username,
                    'active'   => 1,
                ]);
                $this->fakeGroups = $groups;
            }

            public function inGroup(string ...$groups): bool
            {
                foreach ($groups as $group) {
                    if (in_array($group, $this->fakeGroups, true)) {
                        return true;
                    }
                }

                return false;
            }

            public function isBanned(): bool
            {
                return false;
            }

            public function isActivated(): bool
            {
                return true;
            }
        };
    }

    private function mockAuthUser(?User $user): void
    {
        $authenticator = new class ($user) implements AuthenticatorInterface {
            public function __construct(private ?User $user)
            {
            }

            public function attempt(array $credentials): Result
            {
                return new Result(['success' => false]);
            }

            public function check(array $credentials): Result
            {
                return new Result(['success' => false]);
            }

            public function loggedIn(): bool
            {
                return $this->user !== null;
            }

            public function login(User $user): void
            {
                $this->user = $user;
            }

            public function loginById($userId): void
            {
            }

            public function logout(): void
            {
                $this->user = null;
            }

            public function getUser(): ?User
            {
                return $this->user;
            }

            public function recordActiveDate(): void
            {
            }

            public function isPending(): bool
            {
                return false;
            }

            public function getPendingMessage(): string
            {
                return '';
            }
        };

        $auth = new class ($user, $authenticator) extends Auth {
            public function __construct(private ?User $mockUser, private AuthenticatorInterface $mockAuthenticator)
            {
                parent::__construct(new \Config\Auth());
            }

            public function setAuthenticator(?string $alias = null): self
            {
                return $this;
            }

            public function getAuthenticator(): AuthenticatorInterface
            {
                return $this->mockAuthenticator;
            }

            public function loggedIn(): bool
            {
                return $this->mockUser !== null;
            }

            public function user(): ?User
            {
                return $this->mockUser;
            }

            public function id()
            {
                return $this->mockUser?->id;
            }
        };

        Services::injectMock('auth', $auth);
    }

    private function createSupportingTables(): void
    {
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

        $this->forge->addField([
            'id'         => ['type' => 'INTEGER', 'auto_increment' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'code'       => ['type' => 'VARCHAR', 'constraint' => 30],
            'is_active'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('teams', true);

        $this->forge->addField([
            'id'             => ['type' => 'INTEGER', 'auto_increment' => true],
            'nik'            => ['type' => 'VARCHAR', 'constraint' => 50],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'team_id'        => ['type' => 'INTEGER', 'null' => true],
            'weekly_off_day' => ['type' => 'INTEGER', 'null' => true],
            'hire_date'      => ['type' => 'DATE', 'null' => true],
            'shift'          => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('employees', true);

        $this->forge->addField([
            'id'          => ['type' => 'INTEGER', 'auto_increment' => true],
            'user_id'     => ['type' => 'INTEGER'],
            'team_id'     => ['type' => 'INTEGER', 'null' => true],
            'employee_id' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'fullname'    => ['type' => 'VARCHAR', 'constraint' => 150],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('user_profiles', true);

        $this->forge->addField([
            'id'               => ['type' => 'INTEGER', 'auto_increment' => true],
            'user_id'          => ['type' => 'INTEGER'],
            'leave_request_id' => ['type' => 'INTEGER', 'null' => true],
            'type'             => ['type' => 'VARCHAR', 'constraint' => 50],
            'title'            => ['type' => 'VARCHAR', 'constraint' => 150],
            'message'          => ['type' => 'TEXT'],
            'is_read'          => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('leave_notifications', true);

        $this->forge->addField([
            'id'     => ['type' => 'INTEGER', 'auto_increment' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('leave_requests', true);

        $this->forge->addField([
            'id'         => ['type' => 'INTEGER', 'auto_increment' => true],
            'class'      => ['type' => 'VARCHAR', 'constraint' => 255],
            'key'        => ['type' => 'VARCHAR', 'constraint' => 255],
            'value'      => ['type' => 'TEXT', 'null' => true],
            'type'       => ['type' => 'VARCHAR', 'constraint' => 31, 'default' => 'string'],
            'context'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('settings', true);
    }
}
