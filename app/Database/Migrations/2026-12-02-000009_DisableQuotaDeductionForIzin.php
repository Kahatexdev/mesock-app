<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class DisableQuotaDeductionForIzin extends Migration
{
    public function up()
    {
        $table = $this->db->prefixTable('leave_types');
        $this->db->query("UPDATE {$table} SET deducts_quota = 0 WHERE LOWER(TRIM(name)) IN ('izin', 'ijin', 'izin khusus')");
    }

    public function down()
    {
        $table = $this->db->prefixTable('leave_types');
        $this->db->query("UPDATE {$table} SET deducts_quota = 1 WHERE LOWER(TRIM(name)) IN ('izin', 'ijin')");
    }
}
