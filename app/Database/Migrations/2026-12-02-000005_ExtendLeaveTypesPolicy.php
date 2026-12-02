<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExtendLeaveTypesPolicy extends Migration
{
    public function up()
    {
        $this->forge->addColumn('leave_types', [
            'deducts_quota'       => ['type' => 'BOOLEAN', 'default' => true, 'after' => 'color'],
            'requires_attachment' => ['type' => 'BOOLEAN', 'default' => false, 'after' => 'deducts_quota'],
            'max_days'            => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true, 'after' => 'requires_attachment'],
        ]);

        // Kebijakan default untuk jenis yang sudah ada sebelum migrasi.
        $db = db_connect();
        $db->query("UPDATE leave_types SET deducts_quota = 0, requires_attachment = 1 WHERE LOWER(name) = 'sakit'");
        $db->query("UPDATE leave_types SET deducts_quota = 0 WHERE LOWER(name) IN ('izin khusus', 'melahirkan')");
    }

    public function down()
    {
        foreach (['deducts_quota', 'requires_attachment', 'max_days'] as $column) {
            $this->forge->dropColumn('leave_types', $column);
        }
    }
}