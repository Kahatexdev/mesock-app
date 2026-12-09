<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class AuditKnittingSeeder extends Seeder
{
    public function run()
    {
        $this->seedAreas();
        $itemIdsByCode = $this->seedChecklistItems();
        $this->seedAreaConfigs($itemIdsByCode);
    }

    private function seedAreas(): void
    {
        $now = date('Y-m-d H:i:s');

        $managedAreas = [
            ['name' => 'KK1A', 'code' => 'KK1A', 'group_area' => 'Knitting', 'is_active' => 1],
            ['name' => 'KK7K', 'code' => 'KK7K', 'group_area' => 'Knitting', 'is_active' => 1],
        ];

        foreach ($managedAreas as $area) {
            $existing = $this->db->table('areas')->where('code', $area['code'])->get()->getRowArray();

            if ($existing === null) {
                $this->db->table('areas')->insert($area + [
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                $this->db->table('areas')->where('id', $existing['id'])->update([
                    'name'       => $area['name'],
                    'group_area' => $area['group_area'],
                    'is_active'  => $area['is_active'],
                    'updated_at' => $now,
                ]);
            }
        }

        // Pastikan KK7 tersedia pada environment baru tanpa menimpa baris KK7 yang sudah ada
        $kk7 = $this->db->table('areas')->where('code', 'KK7')->get()->getRowArray();
        if ($kk7 === null) {
            $this->db->table('areas')->insert([
                'name'       => 'KK7',
                'code'       => 'KK7',
                'group_area' => 'Knitting',
                'is_active'  => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * @return array<string, int>
     */
    private function seedChecklistItems(): array
    {
        $items = [
            ['code' => 'SENSOR_KAKI', 'category' => 'Sensor Jarum', 'label' => 'Kaki', 'input_type' => 'CHECK', 'sort_order' => 10, 'is_active' => 1],
            ['code' => 'SENSOR_LATCH_HOOK', 'category' => 'Sensor Jarum', 'label' => 'Latch & Hook', 'input_type' => 'CHECK', 'sort_order' => 20, 'is_active' => 1],
            ['code' => 'TENSION_RUBBER', 'category' => 'Tension & Automatic', 'label' => 'Rubber', 'input_type' => 'CHECK', 'sort_order' => 30, 'is_active' => 1],
            ['code' => 'TENSION_FACE_YARN', 'category' => 'Tension & Automatic', 'label' => 'Face Yarn', 'input_type' => 'CHECK', 'sort_order' => 40, 'is_active' => 1],
            ['code' => 'TENSION_BACK_YARN', 'category' => 'Tension & Automatic', 'label' => 'Back Yarn', 'input_type' => 'CHECK', 'sort_order' => 50, 'is_active' => 1],
            ['code' => 'TENSION_DESIGN', 'category' => 'Tension & Automatic', 'label' => 'Design', 'input_type' => 'CHECK', 'sort_order' => 60, 'is_active' => 1],
            ['code' => 'TENSION_UPPER_CUTTER', 'category' => 'Tension & Automatic', 'label' => 'Sensor Upper Cutter', 'input_type' => 'CHECK', 'sort_order' => 70, 'is_active' => 1],
            ['code' => 'BENANG_TUMPUK_SAMBUNG', 'category' => 'Benang', 'label' => 'Benang Di Tumpuk & Di Sambung', 'input_type' => 'CHECK', 'sort_order' => 80, 'is_active' => 1],
            ['code' => 'OLI_STANDAR_WAKTU', 'category' => 'Oli', 'label' => 'Standar Waktu Pengaturan Oli', 'input_type' => 'TEXT', 'sort_order' => 90, 'is_active' => 1],
            ['code' => 'OLI_BERFUNGSI_NORMAL', 'category' => 'Oli', 'label' => 'Berfungsi Normal', 'input_type' => 'CHECK', 'sort_order' => 100, 'is_active' => 1],
            ['code' => 'FEEDER_LILIN_HABIS', 'category' => 'Yarn Feeder', 'label' => 'Lilin Habis Tidak Di Pasang', 'input_type' => 'CHECK', 'sort_order' => 110, 'is_active' => 1],
            ['code' => 'FEEDER_POSISI_BENANG', 'category' => 'Yarn Feeder', 'label' => 'Posisi Benang Tidak Di Lilin / Tidak Benar', 'input_type' => 'CHECK', 'sort_order' => 120, 'is_active' => 1],
            ['code' => 'FEEDER_LILIN_MIRING', 'category' => 'Yarn Feeder', 'label' => 'Lilin Miring', 'input_type' => 'CHECK', 'sort_order' => 130, 'is_active' => 1],
            ['code' => 'FEEDER_LILIN_DITUMPUK', 'category' => 'Yarn Feeder', 'label' => 'Lilin Di Tumpuk', 'input_type' => 'CHECK', 'sort_order' => 140, 'is_active' => 1],
            ['code' => 'PER_TENSION', 'category' => 'Per Tension', 'label' => 'Per Tension', 'input_type' => 'CHECK', 'sort_order' => 150, 'is_active' => 1],
        ];

        $itemIdsByCode = [];

        foreach ($items as $item) {
            $existing = $this->db->table('checklist_items')->where('code', $item['code'])->get()->getRowArray();

            if ($existing === null) {
                $this->db->table('checklist_items')->insert($item);
                $itemIdsByCode[$item['code']] = (int) $this->db->insertID();
            } else {
                $this->db->table('checklist_items')->where('id', $existing['id'])->update([
                    'category'   => $item['category'],
                    'label'      => $item['label'],
                    'input_type' => $item['input_type'],
                    'sort_order' => $item['sort_order'],
                    'is_active'  => $item['is_active'],
                ]);
                $itemIdsByCode[$item['code']] = (int) $existing['id'];
            }
        }

        return $itemIdsByCode;
    }

    /**
     * @param array<string, int> $itemIdsByCode
     */
    private function seedAreaConfigs(array $itemIdsByCode): void
    {
        $kk1aCodes = [
            'SENSOR_KAKI'           => ['is_required' => 1, 'sort_order' => 10],
            'SENSOR_LATCH_HOOK'     => ['is_required' => 1, 'sort_order' => 20],
            'TENSION_RUBBER'        => ['is_required' => 1, 'sort_order' => 30],
            'TENSION_FACE_YARN'     => ['is_required' => 1, 'sort_order' => 40],
            'TENSION_BACK_YARN'     => ['is_required' => 1, 'sort_order' => 50],
            'TENSION_DESIGN'        => ['is_required' => 1, 'sort_order' => 60],
            'TENSION_UPPER_CUTTER'  => ['is_required' => 1, 'sort_order' => 70],
            'BENANG_TUMPUK_SAMBUNG' => ['is_required' => 1, 'sort_order' => 80],
            'OLI_STANDAR_WAKTU'     => ['is_required' => 0, 'sort_order' => 90],
            'OLI_BERFUNGSI_NORMAL'  => ['is_required' => 1, 'sort_order' => 100],
            'PER_TENSION'           => ['is_required' => 1, 'sort_order' => 150],
        ];

        $allItemConfigs = [];
        $sort           = 10;
        foreach ($itemIdsByCode as $code => $id) {
            $allItemConfigs[$code] = ['is_required' => 1, 'sort_order' => $sort];
            $sort += 10;
        }

        $areaMap = [
            'KK1A' => $kk1aCodes,
            'KK7'  => $allItemConfigs,
            'KK7K' => $allItemConfigs,
        ];

        foreach ($areaMap as $areaCode => $configs) {
            foreach ($configs as $itemCode => $cfg) {
                $itemId   = $itemIdsByCode[$itemCode];
                $existing = $this->db->table('area_checklist_configs')
                    ->where('area_code', $areaCode)
                    ->where('checklist_item_id', $itemId)
                    ->get()
                    ->getRowArray();

                $payload = [
                    'area_code'         => $areaCode,
                    'checklist_item_id' => $itemId,
                    'is_required'       => $cfg['is_required'],
                    'sort_order'        => $cfg['sort_order'],
                    'is_active'         => 1,
                ];

                if ($existing === null) {
                    $this->db->table('area_checklist_configs')->insert($payload);
                } else {
                    $this->db->table('area_checklist_configs')
                        ->where('id', $existing['id'])
                        ->update($payload);
                }
            }
        }
    }
}
