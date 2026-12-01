<?php
// app/Database/Migrations/2026-11-23-100000_CreateLeaveTables.php
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLeaveTables extends Migration
{
    public function up()
    {
        // Jenis cuti (master data)
        $this->forge->addField([
            'id'        => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'name'      => ['type' => 'VARCHAR', 'constraint' => 50],
            'color'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => '#5E72E4'],
            'is_active' => ['type' => 'BOOLEAN', 'default' => true],
            'created_at DATETIME DEFAULT CURRENT_TIMESTAMP',
            'updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('leave_types');

        // Pengajuan / pencatatan cuti, sakit, izin
        $this->forge->addField([
            'id'            => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'user_id'       => ['type' => 'INT', 'unsigned' => true],
            'leave_type_id' => ['type' => 'INT', 'unsigned' => true],
            'start_date'    => ['type' => 'DATE'],
            'end_date'      => ['type' => 'DATE'],
            'reason'        => ['type' => 'TEXT', 'null' => true],
            'status'        => ['type' => 'ENUM', 'constraint' => ['pending', 'approved', 'rejected', 'cancelled'], 'default' => 'pending'],
            'requested_by'  => ['type' => 'INT', 'unsigned' => true],
            'approved_by'   => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'approved_at'   => ['type' => 'DATETIME', 'null' => true],
            'approval_note' => ['type' => 'TEXT', 'null' => true],
            'created_at DATETIME DEFAULT CURRENT_TIMESTAMP',
            'updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['start_date', 'end_date']);
        $this->forge->addKey('status');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('leave_type_id', 'leave_types', 'id', 'RESTRICT', 'CASCADE');
        $this->forge->addForeignKey('requested_by', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('approved_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('leave_requests');

        // Batas cuti bersamaan per tim (kosong = tanpa batas)
        $this->forge->addColumn('teams', [
            'max_leave_per_day' => ['type' => 'INT', 'unsigned' => true, 'null' => true, 'after' => 'sort_order'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('teams', 'max_leave_per_day');
        $this->forge->dropTable('leave_requests');
        $this->forge->dropTable('leave_types');
    }
}
