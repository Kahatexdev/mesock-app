<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEmployeeLinkIndexToUserProfiles extends Migration
{
    public function up()
    {
        db_connect()->query('CREATE INDEX idx_user_profiles_employee_id ON user_profiles (employee_id)');
    }

    public function down()
    {
        db_connect()->query('DROP INDEX idx_user_profiles_employee_id ON user_profiles');
    }
}