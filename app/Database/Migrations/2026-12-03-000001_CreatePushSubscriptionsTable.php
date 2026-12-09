<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePushSubscriptionsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type'     => 'INT',
                'unsigned' => true,
            ],
            'endpoint' => [
                'type' => 'TEXT',
            ],
            'endpoint_hash' => [
                'type'       => 'CHAR',
                'constraint' => 64,
            ],
            'public_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'auth_token' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'content_encoding' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'aes128gcm',
            ],
            'user_agent' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'created_at DATETIME DEFAULT CURRENT_TIMESTAMP',
            'updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id');
        $this->forge->addUniqueKey('endpoint_hash', 'uq_push_subscriptions_endpoint');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('push_subscriptions');
    }

    public function down()
    {
        $this->forge->dropTable('push_subscriptions');
    }
}
