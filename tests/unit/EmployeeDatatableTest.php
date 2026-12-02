<?php

use App\Models\EmployeeModel;
use CodeIgniter\Database\Forge;
use CodeIgniter\Test\CIUnitTestCase;

final class EmployeeDatatableTest extends CIUnitTestCase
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
            'id'             => ['type' => 'INTEGER', 'auto_increment' => true],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'nik'            => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'birth_date'     => ['type' => 'DATE', 'null' => true],
            'hire_date'      => ['type' => 'DATE', 'null' => true],
            'card_code'      => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'shift'          => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'team_id'        => ['type' => 'INTEGER', 'null' => true],
            'is_active'      => ['type' => 'INTEGER', 'default' => 1],
            'weekly_off_day' => ['type' => 'INTEGER', 'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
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

    public function testDatatableSearchPaginationAndSorting(): void
    {
        $db = db_connect();
        $db->table('teams')->insertBatch([
            ['id' => 1, 'name' => 'Produksi', 'code' => 'PRD'],
            ['id' => 2, 'name' => 'Packing', 'code' => 'PCK'],
        ]);

        $db->table('employees')->insertBatch([
            ['name' => 'Budi Santoso', 'nik' => '1001', 'card_code' => 'C01', 'shift' => 'Pagi', 'team_id' => 1, 'is_active' => 1, 'weekly_off_day' => 0],
            ['name' => 'Ani Wijaya', 'nik' => '1002', 'card_code' => 'C02', 'shift' => 'Siang', 'team_id' => 2, 'is_active' => 1, 'weekly_off_day' => 1],
            ['name' => 'Citra Lestari', 'nik' => '1003', 'card_code' => 'C03', 'shift' => 'Pagi', 'team_id' => 1, 'is_active' => 0, 'weekly_off_day' => null],
        ]);

        $model = new EmployeeModel();

        // Pencarian berdasarkan nama tim
        $byTeam = $model->datatable([
            'draw'      => 2,
            'start'     => 0,
            'length'    => 10,
            'search'    => 'Produksi',
            'order_col' => 0,
            'order_dir' => 'desc',
        ]);

        $this->assertSame(2, $byTeam['draw']);
        $this->assertSame(3, $byTeam['recordsTotal']);
        $this->assertSame(2, $byTeam['recordsFiltered']);
        $this->assertSame(['Citra Lestari', 'Budi Santoso'], array_column($byTeam['data'], 'name'));

        // Paginasi limit 1 offset 1
        $paged = $model->datatable([
            'draw'      => 3,
            'start'     => 1,
            'length'    => 1,
            'order_col' => 0,
            'order_dir' => 'asc',
        ]);

        $this->assertSame(3, $paged['recordsTotal']);
        $this->assertSame(3, $paged['recordsFiltered']);
        $this->assertCount(1, $paged['data']);
        $this->assertSame('Budi Santoso', $paged['data'][0]['name']);
        $this->assertSame(0, $paged['data'][0]['weekly_off_day']);
    }
}
