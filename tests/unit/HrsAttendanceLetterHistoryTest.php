<?php

use App\Models\HrsAttendanceLetterModel;
use CodeIgniter\Database\Forge;
use CodeIgniter\Test\CIUnitTestCase;

final class HrsAttendanceLetterHistoryTest extends CIUnitTestCase
{
    private Forge $forge;

    protected function setUp(): void
    {
        parent::setUp();

        $db          = db_connect();
        $this->forge = \Config\Database::forge($db);

        $this->forge->addField([
            'id'              => ['type' => 'INTEGER', 'auto_increment' => true],
            'hrs_letter_id'   => ['type' => 'INTEGER'],
            'hrs_employee_id' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'nik'             => ['type' => 'VARCHAR', 'constraint' => 20],
            'letter_type'     => ['type' => 'VARCHAR', 'constraint' => 30],
            'date_from'       => ['type' => 'DATE'],
            'date_to'         => ['type' => 'DATE'],
            'total_days'      => ['type' => 'INTEGER', 'default' => 1],
            'reason'          => ['type' => 'TEXT', 'null' => true],
            'source_month'    => ['type' => 'VARCHAR', 'constraint' => 7],
            'synced_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('hrs_letter_id');
        $this->forge->createTable('hrs_attendance_letters', true);
    }

    protected function tearDown(): void
    {
        $this->forge->dropTable('hrs_attendance_letters', true);
        parent::tearDown();
    }

    public function testGetForEmployeeHistoryReturnsAllTypesSortedDescending(): void
    {
        $model = new HrsAttendanceLetterModel();
        $model->upsertBatchFromHrs([
            [
                'id_letter'   => 101,
                'employee_id' => '2360',
                'nik'         => '23H0138',
                'letter_type' => 'T',
                'date_from'   => '2026-11-10',
                'date_to'     => '2026-11-10',
                'total_days'  => 1,
                'reason'      => 'CUTI TAHUNAN',
            ],
            [
                'id_letter'   => 102,
                'employee_id' => '2360',
                'nik'         => '23H0138',
                'letter_type' => 'M',
                'date_from'   => '2026-11-24',
                'date_to'     => '2026-11-24',
                'total_days'  => 1,
                'reason'      => 'MANGKIR',
            ],
            [
                'id_letter'   => 103,
                'employee_id' => '2360',
                'nik'         => '23H0138',
                'letter_type' => 'Lain-lain',
                'date_from'   => '2026-11-18',
                'date_to'     => '2026-11-18',
                'total_days'  => 1,
                'reason'      => 'IJIN JAM MASUK 07.45',
            ],
            [
                'id_letter'   => 104,
                'employee_id' => '9999',
                'nik'         => 'OTHER01',
                'letter_type' => 'T',
                'date_from'   => '2026-11-20',
                'date_to'     => '2026-11-20',
                'total_days'  => 1,
                'reason'      => 'MILIK ORANG LAIN',
            ],
        ], '2026-11');

        $rows = $model->getForEmployeeHistory(' 23H0138 ');

        $this->assertCount(3, $rows);
        $this->assertSame(['M', 'Lain-lain', 'T'], array_column($rows, 'letter_type'));
        $this->assertSame([], $model->getForEmployeeHistory(''));
    }
}
