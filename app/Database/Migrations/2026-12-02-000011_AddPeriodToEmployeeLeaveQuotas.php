<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPeriodToEmployeeLeaveQuotas extends Migration
{
    public function up()
    {
        $this->forge->addColumn('employee_leave_quotas', [
            'period_start' => ['type' => 'DATE', 'null' => true, 'after' => 'year'],
            'period_end'   => ['type' => 'DATE', 'null' => true, 'after' => 'period_start'],
        ]);

        $db = db_connect();
        $db->query("UPDATE employee_leave_quotas SET period_start = CONCAT(year, '-01-01'), period_end = CONCAT(year, '-12-31') WHERE period_start IS NULL");

        // Buat index baru dulu sebelum melepas index lama agar FK employee_id tetap terpenuhi.
        $db->query('CREATE UNIQUE INDEX uq_quota_employee_period ON employee_leave_quotas (employee_id, period_start)');
        $db->query('DROP INDEX uq_employee_leave_quotas ON employee_leave_quotas');
    }

    public function down()
    {
        $db = db_connect();
        $db->query('CREATE UNIQUE INDEX uq_employee_leave_quotas ON employee_leave_quotas (employee_id, year)');
        $db->query('DROP INDEX uq_quota_employee_period ON employee_leave_quotas');

        $this->forge->dropColumn('employee_leave_quotas', ['period_start', 'period_end']);
    }
}
