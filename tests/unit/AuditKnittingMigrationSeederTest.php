<?php

use CodeIgniter\Database\Forge;
use CodeIgniter\Test\CIUnitTestCase;

final class AuditKnittingMigrationSeederTest extends CIUnitTestCase
{
    private Forge $forge;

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

        $now = date('Y-m-d H:i:s');
        $db->table('areas')->insert([
            'name'       => 'KK7',
            'code'       => 'KK7',
            'group_area' => 'Knitting',
            'is_active'  => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        require_once APPPATH . 'Database/Migrations/2026-12-09-000001_CreateAuditKnittingTables.php';
        (new \App\Database\Migrations\CreateAuditKnittingTables())->up();
        (new \App\Database\Seeds\AuditKnittingSeeder(new \Config\Database(), $db))->run();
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

    public function testAuditTablesAndSeededAreaConfigsExistAndAreIdempotent(): void
    {
        $this->assertTrue(class_exists(\PhpOffice\PhpSpreadsheet\Spreadsheet::class));

        $db = \Config\Database::connect();

        foreach ([
            'audit_sessions',
            'checklist_items',
            'area_checklist_configs',
            'audit_machine_entries',
            'audit_entry_results',
        ] as $table) {
            $this->assertTrue($db->tableExists($table), "Tabel {$table} harus ada");
        }

        $this->assertSame(15, $db->table('checklist_items')->countAllResults());
        $this->assertSame(11, $db->table('area_checklist_configs')->where('area_code', 'KK1A')->countAllResults());
        $this->assertSame(15, $db->table('area_checklist_configs')->where('area_code', 'KK7')->countAllResults());
        $this->assertSame(15, $db->table('area_checklist_configs')->where('area_code', 'KK7K')->countAllResults());

        $kk1aOli = $db->table('area_checklist_configs ac')
            ->select('ac.is_required')
            ->join('checklist_items ci', 'ci.id = ac.checklist_item_id')
            ->where('ac.area_code', 'KK1A')
            ->where('ci.code', 'OLI_STANDAR_WAKTU')
            ->get()
            ->getRowArray();
        $this->assertNotNull($kk1aOli);
        $this->assertSame(0, (int) $kk1aOli['is_required']);

        $kk7RequiredCount = $db->table('area_checklist_configs')
            ->where('area_code', 'KK7')
            ->where('is_required', 1)
            ->countAllResults();
        $this->assertSame(15, $kk7RequiredCount);

        $kk7kRequiredCount = $db->table('area_checklist_configs')
            ->where('area_code', 'KK7K')
            ->where('is_required', 1)
            ->countAllResults();
        $this->assertSame(15, $kk7kRequiredCount);

        $this->assertNotNull($db->table('areas')->where('code', 'KK1A')->get()->getRowArray());
        $this->assertNotNull($db->table('areas')->where('code', 'KK7')->get()->getRowArray());
        $this->assertNotNull($db->table('areas')->where('code', 'KK7K')->get()->getRowArray());

        // Seeder dijalankan ulang harus tetap idempoten
        (new \App\Database\Seeds\AuditKnittingSeeder(new \Config\Database(), $db))->run();

        $this->assertSame(15, $db->table('checklist_items')->countAllResults());
        $this->assertSame(11, $db->table('area_checklist_configs')->where('area_code', 'KK1A')->countAllResults());
        $this->assertSame(15, $db->table('area_checklist_configs')->where('area_code', 'KK7')->countAllResults());
        $this->assertSame(15, $db->table('area_checklist_configs')->where('area_code', 'KK7K')->countAllResults());
        $this->assertSame(1, $db->table('areas')->where('code', 'KK1A')->countAllResults());
        $this->assertSame(1, $db->table('areas')->where('code', 'KK7')->countAllResults());
        $this->assertSame(1, $db->table('areas')->where('code', 'KK7K')->countAllResults());

        $kk1aCodes = array_column(
            $db->table('area_checklist_configs ac')
                ->select('ci.code')
                ->join('checklist_items ci', 'ci.id = ac.checklist_item_id')
                ->where('ac.area_code', 'KK1A')
                ->orderBy('ac.sort_order', 'ASC')
                ->get()
                ->getResultArray(),
            'code'
        );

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
        ], $kk1aCodes);
    }

    public function testMigrationDownDropsAllFiveAuditTables(): void
    {
        $db = \Config\Database::connect();
        (new \App\Database\Migrations\CreateAuditKnittingTables())->down();

        foreach ([
            'audit_entry_results',
            'audit_machine_entries',
            'area_checklist_configs',
            'checklist_items',
            'audit_sessions',
        ] as $table) {
            $this->assertFalse($db->tableExists($table), "Tabel {$table} harus terhapus oleh down()");
        }
    }
}
