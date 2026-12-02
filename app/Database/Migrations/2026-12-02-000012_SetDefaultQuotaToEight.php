<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SetDefaultQuotaToEight extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('employee_leave_quotas', [
            'quota' => [
                'type'     => 'SMALLINT',
                'unsigned' => true,
                'default'  => 8,
            ],
        ]);

        $table = $this->db->prefixTable('employee_leave_quotas');
        $this->db->query("UPDATE {$table} SET quota = 8 WHERE quota = 12 AND (note IS NULL OR note = '')");
    }

    public function down()
    {
        $this->forge->modifyColumn('employee_leave_quotas', [
            'quota' => [
                'type'     => 'SMALLINT',
                'unsigned' => true,
                'default'  => 12,
            ],
        ]);
    }
}
