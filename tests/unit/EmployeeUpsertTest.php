<?php

use App\Models\EmployeeModel;
use CodeIgniter\Database\Forge;
use CodeIgniter\Test\CIUnitTestCase;

final class EmployeeUpsertTest extends CIUnitTestCase
{
    private Forge $forge;

    protected function setUp(): void
    {
        parent::setUp();

        $db          = db_connect();
        $this->forge = \Config\Database::forge($db);

        $this->forge->addField([
            'id'         => ['type' => 'INTEGER', 'auto_increment' => true],
            'name'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'code'       => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => ''],
            'is_active'  => ['type' => 'INTEGER', 'default' => 1],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('teams', true);

        $this->forge->addField([
            'id'              => ['type' => 'INTEGER', 'auto_increment' => true],
            'name'            => ['type' => 'VARCHAR', 'constraint' => 150],
            'nik'             => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'hrs_employee_id' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'card_code'       => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'birth_date'      => ['type' => 'DATE', 'null' => true],
            'hire_date'       => ['type' => 'DATE', 'null' => true],
            'shift'           => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'team_id'         => ['type' => 'INTEGER', 'null' => true],
            'weekly_off_day'  => ['type' => 'INTEGER', 'null' => true],
            'is_active'       => ['type' => 'INTEGER', 'default' => 1],
            'hrs_synced_at'   => ['type' => 'DATETIME', 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('employees', true);
    }

    protected function tearDown(): void
    {
        $this->forge->dropTable('employees', true);
        $this->forge->dropTable('teams', true);

        parent::tearDown();
    }

    public function testUpsertFromHrsPreservesManualTeamWhenBagianUnmapped(): void
    {
        $db = db_connect();
        $db->table('teams')->insert(['id' => 1, 'name' => 'People', 'code' => 'PEOPLE']);
        $db->table('teams')->insert(['id' => 4, 'name' => 'IE', 'code' => 'IE']);

        $db->table('employees')->insert([
            'id'             => 69,
            'nik'            => '23H0138',
            'name'           => 'SHABIRA NURUL HIDAYA',
            'team_id'        => 1,
            'weekly_off_day' => 0,
            'is_active'      => 1,
        ]);

        $model = new EmployeeModel();

        // Bagian HRS tidak ada di tabel teams -> jangan timpa team_id manual dengan NULL.
        $updated = $model->upsertFromHrs([
            'nik'           => '23H0138',
            'nama_karyawan' => 'SHABIRA NURUL HIDAYA',
            'nama_bagian'   => 'BP SYSTEM',
            'libur'         => 'Tidak Dikenal',
            'status_aktif'  => 'Aktif',
        ]);

        $this->assertSame(1, (int) $updated['team_id']);
        $this->assertSame(0, (int) $updated['weekly_off_day']);

        // Mode --only-existing melewatkan team_id/nama_bagian -> tim lokal tetap dipertahankan.
        $preserved = $model->upsertFromHrs([
            'nik'           => '23H0138',
            'nama_karyawan' => 'SHABIRA NURUL HIDAYA',
            'status_aktif'  => 'Aktif',
        ]);

        $this->assertSame(1, (int) $preserved['team_id']);

        // Karyawan yang sudah ada tidak berubah team_id-nya meski nama_bagian cocok dengan tim lokal.
        $mapped = $model->upsertFromHrs([
            'nik'           => '23H0138',
            'nama_karyawan' => 'SHABIRA NURUL HIDAYA',
            'nama_bagian'   => 'IE',
            'status_aktif'  => 'Aktif',
        ]);

        $this->assertSame(1, (int) $mapped['team_id']);

        // Karyawan baru tetap mengisi team_id dari nama_bagian HRS bila cocok.
        $inserted = $model->upsertFromHrs([
            'nik'           => '24A0001',
            'nama_karyawan' => 'KARYAWAN BARU',
            'nama_bagian'   => 'IE',
            'status_aktif'  => 'Aktif',
        ]);

        $this->assertSame(4, (int) $inserted['team_id']);
    }
}
