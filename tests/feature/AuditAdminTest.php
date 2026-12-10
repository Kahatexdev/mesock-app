<?php

use App\Database\Migrations\AddSummaryFieldsToAuditTables;
use App\Database\Migrations\CreateAuditKnittingTables;
use App\Database\Seeds\AuditKnittingSeeder;
use App\Libraries\AuditSessionService;
use App\Models\AreaChecklistConfigModel;
use App\Models\AuditEntryResultModel;
use App\Models\AuditMachineEntryModel;
use App\Models\AuditSessionModel;
use App\Models\ChecklistItemModel;
use CodeIgniter\Database\Forge;
use CodeIgniter\Shield\Auth;
use CodeIgniter\Shield\Authentication\AuthenticatorInterface;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Shield\Result;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Services;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

final class AuditAdminTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private Forge $forge;

    /** @var array<string, mixed> */
    private array $testSession = [];

    protected function setUp(): void
    {
        parent::setUp();

        helper(['access', 'auth', 'leave', 'setting', 'form']);

        $db          = \Config\Database::connect();
        $this->forge = \Config\Database::forge($db);

        $this->createSupportingTables();

        require_once APPPATH . 'Database/Migrations/2026-12-09-000001_CreateAuditKnittingTables.php';
        require_once APPPATH . 'Database/Migrations/2026-12-10-000001_AddSummaryFieldsToAuditTables.php';
        (new CreateAuditKnittingTables())->up();
        (new AuditKnittingSeeder(new \Config\Database(), $db))->run();
        (new AddSummaryFieldsToAuditTables())->up();

        $this->testSession = [];
        $this->withSession($this->testSession);
    }

    protected function tearDown(): void
    {
        Services::resetSingle('auth');
        Services::resetSingle('security');
        Services::resetSingle('settings');
        $_SESSION = [];

        foreach ([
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

    public function testKaryawanIsBlockedFromAdminRoutesAndCannotReopenSubmittedSession(): void
    {
        $this->loginAsKaryawan(101, 'budi_karyawan', 'Budi Santoso');

        $sessionModel = new AuditSessionModel();
        $session      = $sessionModel->findOrCreateDraft('KK1A', '2026-12-09', 101, 'Budi Santoso');
        $sid          = (int) $session['id'];
        AuditSessionService::submitSession($sid, 101);

        $adminIndex = $this->get('audit-mc/admin');
        $adminIndex->assertRedirect();
        $this->assertStringEndsWith('/cuti', $adminIndex->response()->getHeaderLine('Location'));
        $this->assertSame('Akun karyawan hanya dapat mengakses portal cuti.', session()->getFlashdata('error'));

        $adminConfig = $this->get('audit-mc/admin/config');
        $adminConfig->assertRedirect();
        $this->assertStringEndsWith('/cuti', $adminConfig->response()->getHeaderLine('Location'));

        $reopenAttempt = $this->postWithCsrf("audit-mc/admin/sesi/{$sid}/reopen");
        $reopenAttempt->assertRedirect();
        $this->assertStringEndsWith('/cuti', $reopenAttempt->response()->getHeaderLine('Location'));

        // User internal biasa (bukan staff & bukan tim IE) juga ditolak oleh AuditAdminAccessFilter
        $this->mockAuthUser($this->makeFakeUser(199, ['user'], 'plain_user'));
        $plainAttempt = $this->get('audit-mc/admin');
        $plainAttempt->assertRedirect();
        $this->assertStringEndsWith('/dashboard', $plainAttempt->response()->getHeaderLine('Location'));
        $this->assertSame('Kamu tidak punya akses ke halaman admin audit.', session()->getFlashdata('error'));

        $unchanged = $sessionModel->find($sid);
        $this->assertSame('SUBMITTED', $unchanged['status']);
        $this->assertNotEmpty($unchanged['checklist_snapshot']);
    }

    public function testStaffCanViewAdminDashboardWithFiltersFindingsRecapAndSidebarLink(): void
    {
        $this->mockAuthUser($this->makeFakeUser(201, ['staff'], 'staff_qc'));

        $sessionModel = new AuditSessionModel();
        $entryModel   = new AuditMachineEntryModel();
        $resultModel  = new AuditEntryResultModel();
        $itemModel    = new ChecklistItemModel();

        $itemSensor = $itemModel->where('code', 'SENSOR_KAKI')->first();
        $itemPer    = $itemModel->where('code', 'PER_TENSION')->first();

        $s1 = $sessionModel->findOrCreateDraft('KK1A', '2026-12-08', 101, 'Budi');
        $e1 = $entryModel->insert([
            'session_id'     => $s1['id'],
            'machine_no'     => '1',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
        ], true);
        $resultModel->insert(['entry_id' => $e1, 'checklist_item_id' => $itemSensor['id'], 'status_value' => 0]);
        $resultModel->insert(['entry_id' => $e1, 'checklist_item_id' => $itemPer['id'], 'status_value' => 0]);
        AuditSessionService::submitSession((int) $s1['id'], 101);

        $s2 = $sessionModel->findOrCreateDraft('KK7', '2026-12-09', 102, 'Sari');
        $e2 = $entryModel->insert([
            'session_id'     => $s2['id'],
            'machine_no'     => '5',
            'machine_status' => 'CO',
            'needle'         => '144',
            'machine_type'   => '',
        ], true);
        $entryModel->insert([
            'session_id'     => $s2['id'],
            'machine_no'     => '6',
            'machine_status' => 'STOP',
            'needle'         => '144',
            'machine_type'   => '',
        ]);
        $resultModel->insert(['entry_id' => $e2, 'checklist_item_id' => $itemSensor['id'], 'status_value' => 0]);

        $dashboard = $this->get('audit-mc/admin');
        $dashboard->assertStatus(200);
        $dashboard->assertSee('Audit Knitting (MC)');
        $dashboard->assertSee('audit-mc/admin');
        $dashboard->assertSee('Rekap Temuan');
        $dashboard->assertSee('SENSOR_KAKI');
        $dashboard->assertSee('Buka Kembali ke DRAFT');
        $dashboard->assertSee('KK1A');
        $dashboard->assertSee('KK7');

        $filtered = $this->get('audit-mc/admin?date_from=2026-12-08&date_to=2026-12-08&area_code=KK1A&status=SUBMITTED');
        $filtered->assertStatus(200);
        $filtered->assertSee('Budi');
        $filtered->assertDontSee('Sari');
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testSuperTeamIeUserCanAccessAdminDashboardAndSeeSidebarLink(): void
    {
        $db = \Config\Database::connect();
        $db->table('teams')->insert([
            'id'        => 1,
            'name'      => 'Industrial Engineering',
            'code'      => 'IE',
            'is_active' => 1,
        ]);
        $db->table('user_profiles')->insert([
            'user_id'   => 301,
            'team_id'   => 1,
            'fullname'  => 'IE Lead',
            'is_active' => 1,
        ]);

        // User berada di grup user biasa namun tergabung dalam tim IE (super team)
        $this->mockAuthUser($this->makeFakeUser(301, ['user'], 'ie_lead'));

        $response = $this->get('audit-mc/admin');
        $response->assertStatus(200);
        $response->assertSee('Audit Knitting (MC)');
        $response->assertSee('audit-mc/admin');
        $response->assertSee('Konfigurasi Checklist');
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testSuperTeamIeUserWithKaryawanGroupCanAccessAdminDashboard(): void
    {
        $db = \Config\Database::connect();
        $db->table('teams')->insert([
            'id'        => 1,
            'name'      => 'Industrial Engineering',
            'code'      => 'IE',
            'is_active' => 1,
        ]);
        $db->table('user_profiles')->insert([
            'user_id'   => 302,
            'team_id'   => 1,
            'fullname'  => 'IE Karyawan Lead',
            'is_active' => 1,
        ]);

        // User punya grup karyawan (mis. provisioned dari /cuti/masuk) sekaligus tim IE (super team)
        $this->mockAuthUser($this->makeFakeUser(302, ['karyawan'], 'ie_karyawan'));

        $response = $this->get('audit-mc/admin');
        $response->assertStatus(200);
        $response->assertSee('Audit Knitting (MC)');
        $response->assertSee('audit-mc/admin');
        $response->assertSee('Konfigurasi Checklist');
    }

    public function testReopenSubmittedSessionMovesStatusToDraftAndClearsSnapshot(): void
    {
        $this->mockAuthUser($this->makeFakeUser(202, ['staff'], 'staff_reopen'));

        $sessionModel = new AuditSessionModel();
        $session      = $sessionModel->findOrCreateDraft('KK1A', '2026-12-09', 105, 'Agus');
        $sid          = (int) $session['id'];

        AuditSessionService::submitSession($sid, 105);
        $submitted = $sessionModel->find($sid);
        $this->assertSame('SUBMITTED', $submitted['status']);
        $this->assertNotEmpty($submitted['checklist_snapshot']);

        $reopen = $this->postWithCsrf("audit-mc/admin/sesi/{$sid}/reopen");
        $reopen->assertRedirect();
        $this->assertNotEmpty(session()->getFlashdata('success'));

        $reopened = $sessionModel->find($sid);
        $this->assertSame('DRAFT', $reopened['status']);
        $this->assertNull($reopened['submitted_at']);
        $this->assertNull($reopened['checklist_snapshot']);

        // Reopen ID tidak ada -> redirect dengan flash error
        $missing = $this->postWithCsrf('audit-mc/admin/sesi/999999/reopen', [], [
            'Referer' => 'http://example.com/audit-mc/admin',
        ]);
        $missing->assertRedirect();
        $this->assertSame('Sesi audit tidak ditemukan.', session()->getFlashdata('error'));
    }

    public function testStoreItemAndSaveAreaConfigUpdateActiveConfigWithoutMutatingSubmittedSnapshot(): void
    {
        $this->mockAuthUser($this->makeFakeUser(203, ['staff'], 'staff_config'));

        $sessionModel = new AuditSessionModel();
        $submitted    = $sessionModel->findOrCreateDraft('KK1A', '2026-12-08', 106, 'Dina');
        $submittedId  = (int) $submitted['id'];
        AuditSessionService::submitSession($submittedId, 106);

        $frozenBefore = AuditSessionService::resolveColumnsForSession($sessionModel->find($submittedId));
        $this->assertCount(11, $frozenBefore);

        $configPage = $this->get('audit-mc/admin/config?area=KK1A');
        $configPage->assertStatus(200);
        $configPage->assertSee('Konfigurasi Checklist');
        $configPage->assertSee('SENSOR_KAKI');

        // Tambah parameter master baru (huruf kecil dinormalisasi uppercase)
        $storeRes = $this->postWithCsrf('audit-mc/admin/items/store', [
            'area_code'  => 'KK1A',
            'code'       => 'kebersihan_jarum',
            'category'   => 'Kebersihan',
            'label'      => 'Kebersihan Jarum',
            'input_type' => 'CHECK',
        ]);
        $storeRes->assertRedirect();
        $this->assertNotEmpty(session()->getFlashdata('success'));

        $itemModel = new ChecklistItemModel();
        $newItem   = $itemModel->where('code', 'KEBERSIHAN_JARUM')->first();
        $this->assertNotNull($newItem);
        $this->assertSame('Kebersihan', $newItem['category']);
        $this->assertSame('Kebersihan Jarum', $newItem['label']);
        $this->assertSame('CHECK', $newItem['input_type']);

        // Duplikat kode ditolak
        $dupRes = $this->postWithCsrf('audit-mc/admin/items/store', [
            'area_code'  => 'KK1A',
            'code'       => 'KEBERSIHAN_JARUM',
            'category'   => 'Kebersihan',
            'label'      => 'Duplikat',
            'input_type' => 'CHECK',
        ], ['Referer' => 'http://example.com/audit-mc/admin/config?area=KK1A']);
        $dupRes->assertRedirect();
        $this->assertNotEmpty(session()->getFlashdata('error'));

        // Simpan konfigurasi area KK1A: aktifkan KEBERSIHAN_JARUM, wajibkan OLI_STANDAR_WAKTU, nonaktifkan SENSOR_KAKI
        $configModel   = new AreaChecklistConfigModel();
        $currentItems  = $configModel->getActiveItemsForArea('KK1A');
        $itemsPayload  = [];
        foreach ($currentItems as $row) {
            $itemId                = (int) $row['checklist_item_id'];
            $isSensorKaki          = $row['code'] === 'SENSOR_KAKI';
            $isOliWaktu            = $row['code'] === 'OLI_STANDAR_WAKTU';
            $itemsPayload[$itemId] = [
                'is_active'   => $isSensorKaki ? '0' : '1',
                'is_required' => $isOliWaktu ? '1' : (string) $row['is_required'],
                'sort_order'  => (string) $row['sort_order'],
            ];
        }
        $itemsPayload[(int) $newItem['id']] = [
            'is_active'   => '1',
            'is_required' => '1',
            'sort_order'  => '160',
        ];

        $saveConfigRes = $this->postWithCsrf('audit-mc/admin/config/save', [
            'area_code' => 'KK1A',
            'items'     => $itemsPayload,
        ]);
        $saveConfigRes->assertRedirect();
        $this->assertNotEmpty(session()->getFlashdata('success'));

        $updatedItems = $configModel->getActiveItemsForArea('KK1A');
        $updatedCodes = array_column($updatedItems, 'code');
        $this->assertNotContains('SENSOR_KAKI', $updatedCodes);
        $this->assertContains('KEBERSIHAN_JARUM', $updatedCodes);

        $oliRow = array_values(array_filter(
            $updatedItems,
            static fn (array $r): bool => $r['code'] === 'OLI_STANDAR_WAKTU'
        ))[0] ?? null;
        $this->assertNotNull($oliRow);
        $this->assertSame(1, (int) $oliRow['is_required']);

        // Sesi SUBMITTED sebelumnya tetap memakai snapshot beku (11 kolom termasuk SENSOR_KAKI)
        $frozenAfter = AuditSessionService::resolveColumnsForSession($sessionModel->find($submittedId));
        $this->assertSame($frozenBefore, $frozenAfter);

        // Sesi DRAFT baru di KK1A memakai konfigurasi terbaru
        $newDraft        = $sessionModel->findOrCreateDraft('KK1A', '2026-12-10', 106, 'Dina');
        $newDraftColumns = AuditSessionService::resolveColumnsForSession($newDraft);
        $this->assertContains('KEBERSIHAN_JARUM', array_column($newDraftColumns, 'code'));
        $this->assertNotContains('SENSOR_KAKI', array_column($newDraftColumns, 'code'));
    }

    public function testAdminSummaryExportEnforcesAccessControlAndGeneratesMonthlyWorkbook(): void
    {
        $sessionModel = new AuditSessionModel();
        $s1           = $sessionModel->findOrCreateDraft('KK1A', '2026-12-09', 101, 'Budi', 120);
        AuditSessionService::saveMachineEntry((int) $s1['id'], [
            'machine_no'     => '1',
            'machine_status' => 'CO',
            'needle'         => '168',
            'machine_type'   => '',
            'machine_brand'  => 'Lonati',
            'results'        => [],
        ], 101);
        AuditSessionService::submitSession((int) $s1['id'], 101);

        // Karyawan biasa diblokir dari /audit-mc/admin/summary-export
        $this->loginAsKaryawan(101, 'budi_karyawan', 'Budi');
        $blocked = $this->get('audit-mc/admin/summary-export?month=2026-12');
        $blocked->assertRedirect();
        $this->assertStringEndsWith('/cuti', $blocked->response()->getHeaderLine('Location'));

        // Staff berhasil mengunduh summary bulanan
        $this->mockAuthUser($this->makeFakeUser(201, ['staff'], 'staff_qc'));
        $ok = $this->get('audit-mc/admin/summary-export?month=2026-12&status=SUBMITTED');
        $ok->assertStatus(200);
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $ok->response()->getHeaderLine('Content-Type')
        );
        $this->assertStringStartsWith('PK', $ok->response()->getBody());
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
