<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class LeaveTypeSeeder extends Seeder
{
    public function run()
    {
        $types = [
            [
                'name'                => 'Cuti Tahunan',
                'color'               => '#cb0c9f',
                'is_active'           => 1,
                'deducts_quota'       => 1,
                'requires_attachment' => 0,
                'max_days'            => null,
            ],
            [
                'name'                => 'Sakit',
                'color'               => '#ea0606',
                'is_active'           => 1,
                'deducts_quota'       => 0,
                'requires_attachment' => 1,
                'max_days'            => null,
            ],
            [
                'name'                => 'Izin Khusus',
                'color'               => '#fbcf33',
                'is_active'           => 1,
                'deducts_quota'       => 0,
                'requires_attachment' => 0,
                'max_days'            => null,
            ],
            [
                'name'                => 'Melahirkan',
                'color'               => '#17c1e8',
                'is_active'           => 1,
                'deducts_quota'       => 0,
                'requires_attachment' => 0,
                'max_days'            => null,
            ],
        ];

        foreach ($types as $type) {
            $exists = $this->db->table('leave_types')->where('name', $type['name'])->countAllResults();

            if ($exists === 0) {
                $this->db->table('leave_types')->insert($type);
            }
        }
    }
}