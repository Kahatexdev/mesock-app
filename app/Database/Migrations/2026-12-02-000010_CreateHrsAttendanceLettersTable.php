<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateHrsAttendanceLettersTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'hrs_letter_id' => [
                'type'     => 'BIGINT',
                'unsigned' => true,
            ],
            'hrs_employee_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'nik' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'letter_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'date_from' => [
                'type' => 'DATE',
            ],
            'date_to' => [
                'type' => 'DATE',
            ],
            'total_days' => [
                'type'     => 'SMALLINT',
                'unsigned' => true,
                'default'  => 1,
            ],
            'reason' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'source_month' => [
                'type'       => 'CHAR',
                'constraint' => 7,
            ],
            'synced_at' => [
                'type' => 'DATETIME',
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('hrs_letter_id', 'uq_hrs_letter_id');
        $this->forge->addKey(['nik', 'date_from', 'date_to'], false, false, 'idx_hrs_letters_nik_date');
        $this->forge->addKey(['letter_type', 'date_from'], false, false, 'idx_hrs_letters_type_date');
        $this->forge->addKey('source_month', false, false, 'idx_hrs_letters_source_month');
        $this->forge->createTable('hrs_attendance_letters');
    }

    public function down()
    {
        $this->forge->dropTable('hrs_attendance_letters');
    }
}
