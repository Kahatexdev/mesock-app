<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddHrsIdentityToEmployees extends Migration
{
    public function up()
    {
        $this->forge->addColumn('employees', [
            'nik'             => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'after' => 'id'],
            'hrs_employee_id' => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true, 'after' => 'nik'],
            'card_code'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'after' => 'hrs_employee_id'],
            'birth_date'      => ['type' => 'DATE', 'null' => true, 'after' => 'card_code'],
            'shift'           => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'after' => 'birth_date'],
            'hrs_synced_at'   => ['type' => 'DATETIME', 'null' => true, 'after' => 'shift'],
        ]);

        $db = db_connect();
        $db->query('CREATE UNIQUE INDEX uq_employees_nik ON employees (nik)');
    }

    public function down()
    {
        $db = db_connect();
        $db->query('DROP INDEX uq_employees_nik ON employees');

        foreach (['nik', 'hrs_employee_id', 'card_code', 'birth_date', 'shift', 'hrs_synced_at'] as $column) {
            $this->forge->dropColumn('employees', $column);
        }
    }
}