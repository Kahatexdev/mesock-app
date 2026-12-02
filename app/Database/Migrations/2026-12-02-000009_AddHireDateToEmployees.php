<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddHireDateToEmployees extends Migration
{
    public function up()
    {
        $this->forge->addColumn('employees', [
            'hire_date' => ['type' => 'DATE', 'null' => true, 'after' => 'birth_date'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('employees', 'hire_date');
    }
}
