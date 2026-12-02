<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExtendLeaveRequestsForCuti extends Migration
{
    public function up()
    {
        $this->forge->addColumn('leave_requests', [
            'effective_days'   => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true, 'after' => 'end_date'],
            'attachment_path'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'approval_note'],
            'attachment_mime'  => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'attachment_path'],
            'attachment_name'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'attachment_mime'],
        ]);

        db_connect()->query('CREATE INDEX idx_leave_requests_employee_status ON leave_requests (employee_id, status)');
    }

    public function down()
    {
        db_connect()->query('DROP INDEX idx_leave_requests_employee_status ON leave_requests');

        foreach (['effective_days', 'attachment_path', 'attachment_mime', 'attachment_name'] as $column) {
            $this->forge->dropColumn('leave_requests', $column);
        }
    }
}