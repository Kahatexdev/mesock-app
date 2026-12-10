<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSummaryFieldsToAuditTables extends Migration
{
    public function up()
    {
        $this->db->resetDataCache();

        if (! $this->db->fieldExists('running_machine_total', 'audit_sessions')) {
            $col = [
                'running_machine_total' => [
                    'type'     => 'INT',
                    'unsigned' => true,
                    'default'  => 0,
                ],
            ];
            if ($this->db->DBDriver === 'MySQLi') {
                $col['running_machine_total']['after'] = 'auditor_name';
            }
            $this->forge->addColumn('audit_sessions', $col);
        }

        if (! $this->db->fieldExists('machine_brand', 'audit_machine_entries')) {
            $col = [
                'machine_brand' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                ],
            ];
            if ($this->db->DBDriver === 'MySQLi') {
                $col['machine_brand']['after'] = 'machine_type';
            }
            $this->forge->addColumn('audit_machine_entries', $col);
        }

        $this->db->resetDataCache();

        // Pastikan item master SUCTION tersedia bila belum ditambahkan manual (aman terhadap data produksi)
        if ($this->db->tableExists('checklist_items')) {
            $existing = $this->db->table('checklist_items')->where('code', 'SUCTION')->get()->getRowArray();
            if ($existing === null) {
                $this->db->table('checklist_items')->insert([
                    'code'       => 'SUCTION',
                    'category'   => 'Tension & Automatic',
                    'label'      => 'Suction',
                    'input_type' => 'CHECK',
                    'sort_order' => 160,
                    'is_active'  => 1,
                ]);
            }
        }
    }

    public function down()
    {
        $this->db->resetDataCache();

        if ($this->db->fieldExists('machine_brand', 'audit_machine_entries')) {
            $this->forge->dropColumn('audit_machine_entries', 'machine_brand');
        }

        if ($this->db->fieldExists('running_machine_total', 'audit_sessions')) {
            $this->forge->dropColumn('audit_sessions', 'running_machine_total');
        }

        $this->db->resetDataCache();
    }
}
