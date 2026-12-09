<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAuditKnittingTables extends Migration
{
    public function up()
    {
        $snapshotType = $this->db->DBDriver === 'SQLite3' ? 'TEXT' : 'LONGTEXT';

        // 1. Header Sesi Audit (Per Tanggal x Per Area)
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'area_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'audit_date' => [
                'type' => 'DATE',
            ],
            'auditor_user_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
            'auditor_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'notes' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'DRAFT',
            ],
            'checklist_snapshot' => [
                'type' => $snapshotType,
                'null' => true,
            ],
            'submitted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['area_code', 'audit_date'], 'uq_session_area_date');
        $this->forge->addKey('audit_date', false, false, 'idx_session_date');
        $this->forge->createTable('audit_sessions', true);

        // 2. Katalog Master Item Pemeriksaan (Dinamis)
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 60,
            ],
            'category' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'label' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'input_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'CHECK',
            ],
            'sort_order' => [
                'type'    => 'INT',
                'default' => 0,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('code', 'uq_item_code');
        $this->forge->createTable('checklist_items', true);

        // 3. Konfigurasi Parameter Aktif & Wajib per Area
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'area_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'checklist_item_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'is_required' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'sort_order' => [
                'type'    => 'INT',
                'default' => 0,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['area_code', 'checklist_item_id'], 'uq_area_item');
        $this->forge->addKey(['area_code', 'is_active', 'sort_order'], false, false, 'idx_area_active_sort');
        $this->forge->addForeignKey('checklist_item_id', 'checklist_items', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('area_checklist_configs', true);

        // 4. Baris Entri Mesin per Sesi Audit
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'session_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'machine_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'machine_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'RUNNING',
            ],
            'needle' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => '',
            ],
            'machine_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => '',
            ],
            'keterangan' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_by_user_id' => [
                'type'     => 'INT',
                'unsigned' => true,
                'null'     => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['session_id', 'machine_no', 'needle', 'machine_type'], 'uq_session_mc_spec');
        $this->forge->addKey('machine_no', false, false, 'idx_machine_no');
        $this->forge->addForeignKey('session_id', 'audit_sessions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('audit_machine_entries', true);

        // 5. Detail Hasil Pengecekan per Parameter
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'entry_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'checklist_item_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'status_value' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'null'       => true,
            ],
            'value_text' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['entry_id', 'checklist_item_id'], 'uq_entry_item');
        $this->forge->addKey(['checklist_item_id', 'status_value'], false, false, 'idx_item_status');
        $this->forge->addForeignKey('entry_id', 'audit_machine_entries', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('checklist_item_id', 'checklist_items', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('audit_entry_results', true);
    }

    public function down()
    {
        $this->forge->dropTable('audit_entry_results', true);
        $this->forge->dropTable('audit_machine_entries', true);
        $this->forge->dropTable('area_checklist_configs', true);
        $this->forge->dropTable('checklist_items', true);
        $this->forge->dropTable('audit_sessions', true);
    }
}
