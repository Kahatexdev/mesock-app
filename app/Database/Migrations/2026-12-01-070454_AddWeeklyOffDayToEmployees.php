<?php
// app/Database/Migrations/2026-12-01-120000_AddWeeklyOffDayToEmployees.php
namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddWeeklyOffDayToEmployees extends Migration
{
    public function up()
    {
        // 0 = Minggu, 1 = Senin, ... 6 = Sabtu (sama dengan date('w') di PHP). NULL = belum diatur
        $this->forge->addColumn('employees', [
            'weekly_off_day' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'team_id',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('employees', 'weekly_off_day');
    }
}
