<?php

use App\Database\Migrations\AddSummaryFieldsToAuditTables;
use App\Database\Migrations\CreateAuditKnittingTables;
use App\Database\Seeds\AuditKnittingSeeder;
use App\Filters\AuditAdminAccessFilter;
use App\Filters\KaryawanAreaFilter;
use App\Models\AreaChecklistConfigModel;
use App\Models\AuditEntryResultModel;
use App\Models\AuditMachineEntryModel;
use App\Models\AuditSessionModel;
use App\Models\ChecklistItemModel;
use CodeIgniter\Database\Forge;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Shield\Auth;
use CodeIgniter\Shield\Entities\User;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;
use Config\Services;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

final class AuditModelsAndFilterTest extends CIUnitTestCase
{
    private Forge $forge;

    protected function setUp(): void
    {
        parent::setUp();

        helper('access');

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
            'id'          => ['type' => 'INTEGER', 'auto_increment' => true],
            'user_id'     => ['type' => 'INTEGER'],
            'team_id'     => ['type' => 'INTEGER', 'null' => true],
            'employee_id' => ['type' => 'INTEGER', 'null' => true],
            'fullname'    => ['type' => 'VARCHAR', 'constraint' => 150],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('user_profiles', true);

        require_once APPPATH . 'Database/Migrations/2026-12-09-000001_CreateAuditKnittingTables.php';
        require_once APPPATH . 'Database/Migrations/2026-12-10-000001_AddSummaryFieldsToAuditTables.php';
        (new CreateAuditKnittingTables())->up();
        (new AuditKnittingSeeder(new \Config\Database(), $db))->run();
        (new AddSummaryFieldsToAuditTables())->up();
    }

    protected function tearDown(): void
    {
        Services::resetSingle('auth');
        session()->destroy();

        foreach ([
            'audit_entry_results',
            'audit_machine_entries',
            'area_checklist_configs',
            'checklist_items',
            'audit_sessions',
            'user_profiles',
            'teams',
            'areas',
        ] as $table) {
            $this->forge->dropTable($table, true);
        }

        parent::tearDown();
    }

    public function testAreaChecklistConfigReturnsOrderedActiveItemsAndConfiguredAreas(): void
    {
        $configModel = new AreaChecklistConfigModel();

        $kk1aItems = $configModel->getActiveItemsForArea('KK1A');
        $this->assertCount(11, $kk1aItems);
        $this->assertSame([
            'SENSOR_KAKI',
            'SENSOR_LATCH_HOOK',
            'TENSION_RUBBER',
            'TENSION_FACE_YARN',
            'TENSION_BACK_YARN',
            'TENSION_DESIGN',
            'TENSION_UPPER_CUTTER',
            'BENANG_TUMPUK_SAMBUNG',
            'OLI_STANDAR_WAKTU',
            'OLI_BERFUNGSI_NORMAL',
            'PER_TENSION',
        ], array_column($kk1aItems, 'code'));
        $this->assertSame(0, (int) $kk1aItems[8]['is_required']);

        // Nonaktifkan salah satu item pada config KK1A -> tidak ikut terambil
        $configModel->where('area_code', 'KK1A')
            ->where('checklist_item_id', $kk1aItems[0]['checklist_item_id'])
            ->set(['is_active' => 0])
            ->update();
        $this->assertCount(10, $configModel->getActiveItemsForArea('KK1A'));

        // Tambah area tidak terkonfigurasi & area non-aktif di areas -> tidak ikut terambil
        $db = \Config\Database::connect();
        $db->table('areas')->insert([
            'name'       => 'KK9',
            'code'       => 'KK9',
            'group_area' => 'Knitting',
            'is_active'  => 1,
        ]);

        $areas = $configModel->getConfiguredAreas();
        $this->assertSame(['KK1A', 'KK7', 'KK7K'], array_column($areas, 'code'));
    }

    public function testAuditSessionFindOrCreateDraftAndFilteredSessionsSummary(): void
    {
        $sessionModel = new AuditSessionModel();

        $first  = $sessionModel->findOrCreateDraft('KK1A', '2026-12-09', 12, 'Budi');
        $second = $sessionModel->findOrCreateDraft('KK1A', '2026-12-09', 99, 'Orang Lain');

        $this->assertSame((int) $first['id'], (int) $second['id']);
        $this->assertSame('DRAFT', $second['status']);
        $this->assertSame('Budi', $second['auditor_name']);

        $other = $sessionModel->findOrCreateDraft('KK7', '2026-12-08', 12, 'Budi');
        $sessionModel->update($other['id'], ['status' => 'SUBMITTED']);

        $entryModel  = new AuditMachineEntryModel();
        $resultModel = new AuditEntryResultModel();
        $itemModel   = new ChecklistItemModel();
        $item        = $itemModel->where('code', 'SENSOR_KAKI')->first();
        $item2       = $itemModel->where('code', 'PER_TENSION')->first();

        $e1 = $entryModel->insert([
            'session_id'     => $first['id'],
            'machine_no'     => '1',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
        ], true);
        $entryModel->insert([
            'session_id'     => $first['id'],
            'machine_no'     => '2',
            'machine_status' => 'CO',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
        ]);
        $e3 = $entryModel->insert([
            'session_id'     => $first['id'],
            'machine_no'     => '3',
            'machine_status' => 'STOP',
            'needle'         => '144',
            'machine_type'   => '',
        ], true);

        $resultModel->insert(['entry_id' => $e1, 'checklist_item_id' => $item['id'], 'status_value' => 0]);
        $resultModel->insert(['entry_id' => $e1, 'checklist_item_id' => $item2['id'], 'status_value' => 1]);
        $resultModel->insert(['entry_id' => $e3, 'checklist_item_id' => $item2['id'], 'status_value' => 0]);

        $filtered = $sessionModel->getFilteredSessions([
            'area_code' => 'KK1A',
            'status'    => 'DRAFT',
            'date_from' => '2026-12-09',
            'date_to'   => '2026-12-09',
        ]);

        $this->assertCount(1, $filtered);
        $row = $filtered[0];
        $this->assertSame(3, (int) $row['machine_count']);
        $this->assertSame(1, (int) $row['running_count']);
        $this->assertSame(1, (int) $row['co_count']);
        $this->assertSame(1, (int) $row['stop_count']);
        $this->assertSame(2, (int) $row['finding_count']);

        $kk7Only = $sessionModel->getFilteredSessions(['area_code' => 'KK7']);
        $this->assertCount(1, $kk7Only);
        $this->assertSame(0, (int) $kk7Only[0]['machine_count']);
        $this->assertSame(0, (int) $kk7Only[0]['finding_count']);
    }

    public function testAuditMachineEntryOrdersNeedlesAndNumericMachineNumbersPortably(): void
    {
        $sessionModel = new AuditSessionModel();
        $session      = $sessionModel->findOrCreateDraft('KK1A', '2026-12-09', 1, 'Auditor');
        $entryModel   = new AuditMachineEntryModel();

        // Sisipkan urutan acak termasuk '' , '144', '120', '168', dan nomor '10' sebelum '2'
        $entryModel->insert([
            'session_id'     => $session['id'],
            'machine_no'     => '5',
            'machine_status' => 'CO',
            'needle'         => '',
            'machine_type'   => '',
        ]);
        $entryModel->insert([
            'session_id'     => $session['id'],
            'machine_no'     => '10',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
        ]);
        $entryModel->insert([
            'session_id'     => $session['id'],
            'machine_no'     => '1',
            'machine_status' => 'RUNNING',
            'needle'         => '144',
            'machine_type'   => 'PLAIN',
        ]);
        $entryModel->insert([
            'session_id'     => $session['id'],
            'machine_no'     => '4',
            'machine_status' => 'RUNNING',
            'needle'         => '120',
            'machine_type'   => 'TERRY',
        ]);
        $entryModel->insert([
            'session_id'     => $session['id'],
            'machine_no'     => '2B',
            'machine_status' => 'RUNNING',
            'needle'         => '120',
            'machine_type'   => 'PLAIN',
        ]);
        $entryModel->insert([
            'session_id'     => $session['id'],
            'machine_no'     => '2',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
        ]);

        $ordered = $entryModel->getOrderedForSession((int) $session['id']);

        $summary = array_map(
            static fn (array $r): string => $r['needle'] . ':' . $r['machine_no'],
            $ordered
        );

        $this->assertSame([
            '144:1',
            '168:2',
            '120:2B',
            '120:4',
            ':5',
            '168:10',
        ], $summary);
    }

    public function testAuditEntryResultMapAndFindingsRecap(): void
    {
        $sessionModel = new AuditSessionModel();
        $entryModel   = new AuditMachineEntryModel();
        $resultModel  = new AuditEntryResultModel();
        $itemModel    = new ChecklistItemModel();

        $s1 = $sessionModel->findOrCreateDraft('KK1A', '2026-12-08', 1, 'Auditor');
        $s2 = $sessionModel->findOrCreateDraft('KK7', '2026-12-09', 1, 'Auditor');
        $sessionModel->update($s2['id'], ['status' => 'SUBMITTED']);

        $itemA = $itemModel->where('code', 'SENSOR_KAKI')->first();
        $itemB = $itemModel->where('code', 'PER_TENSION')->first();
        $itemC = $itemModel->where('code', 'OLI_STANDAR_WAKTU')->first();

        $e1 = $entryModel->insert([
            'session_id'     => $s1['id'],
            'machine_no'     => '1',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
        ], true);
        $e2 = $entryModel->insert([
            'session_id'     => $s1['id'],
            'machine_no'     => '2',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'PLAIN',
        ], true);
        $e3 = $entryModel->insert([
            'session_id'     => $s2['id'],
            'machine_no'     => '8',
            'machine_status' => 'RUNNING',
            'needle'         => '168',
            'machine_type'   => 'TERRY',
        ], true);

        $resultModel->insert(['entry_id' => $e1, 'checklist_item_id' => $itemA['id'], 'status_value' => 0]);
        $resultModel->insert(['entry_id' => $e1, 'checklist_item_id' => $itemB['id'], 'status_value' => 0]);
        $resultModel->insert(['entry_id' => $e1, 'checklist_item_id' => $itemC['id'], 'status_value' => null, 'value_text' => '3/40']);
        $resultModel->insert(['entry_id' => $e2, 'checklist_item_id' => $itemB['id'], 'status_value' => 0]);
        $resultModel->insert(['entry_id' => $e2, 'checklist_item_id' => $itemA['id'], 'status_value' => 1]);
        $resultModel->insert(['entry_id' => $e3, 'checklist_item_id' => $itemA['id'], 'status_value' => 0]);

        $map = $resultModel->getMapForSession((int) $s1['id']);
        $this->assertArrayHasKey((int) $e1, $map);
        $this->assertArrayHasKey((int) $e2, $map);
        $this->assertArrayNotHasKey((int) $e3, $map);
        $this->assertSame('3/40', $map[(int) $e1][(int) $itemC['id']]['value_text']);
        $this->assertSame(0, (int) $map[(int) $e1][(int) $itemA['id']]['status_value']);

        $recapAll = $resultModel->getFindingsRecap([]);
        $this->assertCount(2, $recapAll);
        $this->assertSame('PER_TENSION', $recapAll[0]['code']);
        $this->assertSame(2, (int) $recapAll[0]['total_temuan']);
        $this->assertSame('SENSOR_KAKI', $recapAll[1]['code']);
        $this->assertSame(2, (int) $recapAll[1]['total_temuan']);

        $recapKk7 = $resultModel->getFindingsRecap([
            'area_code' => 'KK7',
            'status'    => 'SUBMITTED',
            'date_from' => '2026-12-09',
            'date_to'   => '2026-12-09',
        ]);
        $this->assertCount(1, $recapKk7);
        $this->assertSame('SENSOR_KAKI', $recapKk7[0]['code']);
        $this->assertSame(1, (int) $recapKk7[0]['total_temuan']);
    }

    public function testKaryawanAreaFilterAllowsAuditMcRoutesAndBlocksAdmin(): void
    {
        $user = $this->makeFakeUser(10, ['karyawan']);
        $this->mockAuthUser($user);

        $filter = new KaryawanAreaFilter();

        $this->assertNull($filter->before($this->makeRequest('audit-mc')));
        $this->assertNull($filter->before($this->makeRequest('audit-mc/sesi/1/export')));
        $this->assertNull($filter->before($this->makeRequest('audit-mc/riwayat')));

        $adminResponse = $filter->before($this->makeRequest('audit-mc/admin'));
        $this->assertInstanceOf(RedirectResponse::class, $adminResponse);
        $this->assertStringEndsWith('/cuti', $adminResponse->getHeaderLine('Location'));

        $adminConfigResponse = $filter->before($this->makeRequest('audit-mc/admin/config'));
        $this->assertInstanceOf(RedirectResponse::class, $adminConfigResponse);
        $this->assertStringEndsWith('/cuti', $adminConfigResponse->getHeaderLine('Location'));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testAuditAdminAccessFilterBlocksPlainKaryawanAndRedirectsToCuti(): void
    {
        $filtersConfig = new \Config\Filters();
        $this->assertArrayHasKey('auditadmin', $filtersConfig->aliases);
        $this->assertSame(AuditAdminAccessFilter::class, $filtersConfig->aliases['auditadmin']);

        $user = $this->makeFakeUser(21, ['karyawan']);
        $this->mockAuthUser($user);

        $filter   = new AuditAdminAccessFilter();
        $response = $filter->before($this->makeRequest('audit-mc/admin'));

        $this->assertInstanceOf(RedirectResponse::class, $response);
        $this->assertStringEndsWith('/cuti', $response->getHeaderLine('Location'));
        $this->assertSame('Kamu tidak punya akses ke halaman admin audit.', session()->getFlashdata('error'));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testAuditAdminAccessFilterAllowsStaffAndSuperTeamAndRedirectsOtherUsersToDashboard(): void
    {
        $filter = new AuditAdminAccessFilter();

        // Guest -> delegate to session filter
        $this->mockAuthUser(null);
        $this->assertNull($filter->before($this->makeRequest('audit-mc/admin')));

        // Plain non-karyawan user -> redirect to /dashboard
        $this->mockAuthUser($this->makeFakeUser(31, ['user']));
        $resp = $filter->before($this->makeRequest('audit-mc/admin'));
        $this->assertInstanceOf(RedirectResponse::class, $resp);
        $this->assertStringEndsWith('/dashboard', $resp->getHeaderLine('Location'));
        $this->assertSame('Kamu tidak punya akses ke halaman admin audit.', session()->getFlashdata('error'));

        // Staff user -> allowed
        $this->mockAuthUser($this->makeFakeUser(32, ['staff']));
        $this->assertNull($filter->before($this->makeRequest('audit-mc/admin')));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testAuditAdminAccessFilterAllowsSuperTeamIeEvenWithoutStaffGroup(): void
    {
        $db = \Config\Database::connect();
        $db->table('teams')->insert([
            'id'        => 1,
            'name'      => 'Industrial Engineering',
            'code'      => 'IE',
            'is_active' => 1,
        ]);
        $db->table('user_profiles')->insert([
            'user_id'   => 45,
            'team_id'   => 1,
            'fullname'  => 'IE Lead',
            'is_active' => 1,
        ]);

        $this->mockAuthUser($this->makeFakeUser(45, ['karyawan']));

        $filter = new AuditAdminAccessFilter();
        $this->assertNull($filter->before($this->makeRequest('audit-mc/admin')));
    }

    /**
     * @param list<string> $groups
     */
    private function makeFakeUser(int $id, array $groups): User
    {
        return new class ($id, $groups) extends User {
            /** @var list<string> */
            private array $fakeGroups;

            /**
             * @param list<string> $groups
             */
            public function __construct(int $id, array $groups)
            {
                parent::__construct(['id' => $id, 'username' => 'user_' . $id]);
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
        };
    }

    private function mockAuthUser(?User $user): void
    {
        $auth = new class ($user) extends Auth {
            private ?User $mockUser;

            public function __construct(?User $user)
            {
                parent::__construct(new \Config\Auth());
                $this->mockUser = $user;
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

            public function setAuthenticator(?string $alias = null): self
            {
                return $this;
            }
        };

        Services::injectMock('auth', $auth);
    }

    private function makeRequest(string $path): IncomingRequest
    {
        return new IncomingRequest(
            new App(),
            new URI('http://example.com/' . ltrim($path, '/')),
            null,
            new UserAgent()
        );
    }
}
