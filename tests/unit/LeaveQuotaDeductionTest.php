<?php

use App\Database\Migrations\DisableQuotaDeductionForIzin;
use App\Libraries\LeaveCalculator;
use App\Models\LeaveRequestModel;
use CodeIgniter\Database\Forge;
use CodeIgniter\Test\CIUnitTestCase;

final class LeaveQuotaDeductionTest extends CIUnitTestCase
{
    private Forge $forge;

    protected function setUp(): void
    {
        parent::setUp();

        $db          = db_connect();
        $this->forge = \Config\Database::forge($db);

        $this->forge->addField([
            'id'                  => ['type' => 'INTEGER', 'auto_increment' => true],
            'name'                => ['type' => 'VARCHAR', 'constraint' => 50],
            'color'               => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => '#5E72E4'],
            'deducts_quota'       => ['type' => 'INTEGER', 'default' => 1],
            'requires_attachment' => ['type' => 'INTEGER', 'default' => 0],
            'max_days'            => ['type' => 'INTEGER', 'null' => true],
            'is_active'           => ['type' => 'INTEGER', 'default' => 1],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('leave_types', true);

        $this->forge->addField([
            'id'             => ['type' => 'INTEGER', 'auto_increment' => true],
            'employee_id'    => ['type' => 'INTEGER'],
            'leave_type_id'  => ['type' => 'INTEGER'],
            'start_date'     => ['type' => 'DATE'],
            'end_date'       => ['type' => 'DATE'],
            'effective_days' => ['type' => 'INTEGER', 'null' => true],
            'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'],
            'requested_by'   => ['type' => 'INTEGER', 'default' => 1],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('leave_requests', true);

        $this->forge->addField([
            'id'          => ['type' => 'INTEGER', 'auto_increment' => true],
            'employee_id' => ['type' => 'INTEGER'],
            'year'        => ['type' => 'INTEGER'],
            'quota'       => ['type' => 'INTEGER', 'default' => 8],
            'carry_over'  => ['type' => 'INTEGER', 'default' => 0],
            'note'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('employee_leave_quotas', true);
    }

    protected function tearDown(): void
    {
        $this->forge->dropTable('employee_leave_quotas', true);
        $this->forge->dropTable('leave_requests', true);
        $this->forge->dropTable('leave_types', true);

        parent::tearDown();
    }

    public function testIzinAndSakitDoNotDeductLeaveQuota(): void
    {
        $db = db_connect();

        $db->table('leave_types')->insertBatch([
            ['id' => 1, 'name' => 'CUTI', 'deducts_quota' => 1, 'is_active' => 1],
            ['id' => 2, 'name' => 'IZIN', 'deducts_quota' => 1, 'is_active' => 1],
            ['id' => 3, 'name' => 'SAKIT', 'deducts_quota' => 0, 'is_active' => 1],
        ]);

        require_once APPPATH . 'Database/Migrations/2026-12-02-000009_DisableQuotaDeductionForIzin.php';
        (new DisableQuotaDeductionForIzin())->up();

        $izin = $db->table('leave_types')->where('id', 2)->get()->getRowArray();
        $this->assertSame(0, (int) $izin['deducts_quota']);

        $db->table('leave_requests')->insertBatch([
            ['employee_id' => 1, 'leave_type_id' => 1, 'start_date' => '2026-01-05', 'end_date' => '2026-01-06', 'effective_days' => 2, 'status' => 'approved'],
            ['employee_id' => 1, 'leave_type_id' => 1, 'start_date' => '2026-02-10', 'end_date' => '2026-02-10', 'effective_days' => 1, 'status' => 'pending'],
            ['employee_id' => 1, 'leave_type_id' => 2, 'start_date' => '2026-03-02', 'end_date' => '2026-03-04', 'effective_days' => 3, 'status' => 'approved'],
            ['employee_id' => 1, 'leave_type_id' => 2, 'start_date' => '2026-04-01', 'end_date' => '2026-04-02', 'effective_days' => 2, 'status' => 'pending'],
            ['employee_id' => 1, 'leave_type_id' => 3, 'start_date' => '2026-05-04', 'end_date' => '2026-05-07', 'effective_days' => 4, 'status' => 'approved'],
        ]);

        $model = new LeaveRequestModel();
        $this->assertSame(2, $model->sumEffectiveDays(1, 2026, ['approved']));
        $this->assertSame(1, $model->sumEffectiveDays(1, 2026, ['pending']));

        $summary = (new LeaveCalculator())->summary(1, 2026);
        $this->assertSame(2, $summary['used']);
        $this->assertSame(1, $summary['pending']);
        $this->assertSame(5, $summary['remaining']);

        // Setelah masa berlaku 8 bulan habis (bulan ke-9 s/d 12), sisa cuti menjadi 0 sampai reset tgl masuk.
        $emp     = ['id' => 1, 'nik' => '', 'hire_date' => '2026-01-01'];
        $active  = (new LeaveCalculator())->summaryForEmployee($emp, null, '2026-08-31');
        $expired = (new LeaveCalculator())->summaryForEmployee($emp, null, '2026-09-01');
        $this->assertFalse($active['is_expired']);
        $this->assertSame(5, $active['remaining']);
        $this->assertTrue($expired['is_expired']);
        $this->assertSame(0, $expired['remaining']);
    }
}
