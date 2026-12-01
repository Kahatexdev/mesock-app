<?php
// app/Database/Migrations/2026-11-23-110000_SwitchLeaveToEmployees.php
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SwitchLeaveToEmployees extends Migration
{
    public function up()
    {
        // 1. Daftar karyawan (nama saja, tidak butuh akun)
        $this->forge->addField([
            'id'        => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'name'      => ['type' => 'VARCHAR', 'constraint' => 150],
            'team_id'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'is_active' => ['type' => 'BOOLEAN', 'default' => true],
            'created_at DATETIME DEFAULT CURRENT_TIMESTAMP',
            'updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('team_id', 'teams', 'id', 'SET NULL', 'SET NULL');
        $this->forge->createTable('employees');

        // 2. leave_requests: pakai employee_id, bukan user_id
        $this->forge->dropForeignKey('leave_requests', 'leave_requests_user_id_foreign');
        $this->forge->dropColumn('leave_requests', 'user_id');

        $this->forge->addColumn('leave_requests', [
            'employee_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'id'],
        ]);

        // FK jenis cuti dibuat ulang: menghapus jenis yang sudah dipakai harus DITOLAK,
        // bukan ikut menghapus data cuti
        $this->forge->dropForeignKey('leave_requests', 'leave_requests_leave_type_id_foreign');

        $this->forge->addForeignKey('employee_id', 'employees', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->addForeignKey('leave_type_id', 'leave_types', 'id', 'RESTRICT', 'RESTRICT');
        $this->forge->processIndexes('leave_requests');
    }

    public function down()
    {
        $this->forge->dropForeignKey('leave_requests', 'leave_requests_employee_id_foreign');
        $this->forge->dropColumn('leave_requests', 'employee_id');
        $this->forge->addColumn('leave_requests', [
            'user_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'id'],
        ]);
        $this->forge->dropTable('employees');
    }
}
