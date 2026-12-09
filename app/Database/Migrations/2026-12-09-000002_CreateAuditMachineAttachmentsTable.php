<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAuditMachineAttachmentsTable extends Migration
{
    public function up()
    {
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
            'file_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'original_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'mime_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'file_size' => [
                'type'     => 'INT',
                'unsigned' => true,
                'default'  => 0,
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
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('entry_id', false, false, 'idx_attachment_entry');
        $this->forge->addForeignKey('entry_id', 'audit_machine_entries', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('audit_machine_attachments', true);
    }

    public function down()
    {
        $this->forge->dropTable('audit_machine_attachments', true);
    }
}
