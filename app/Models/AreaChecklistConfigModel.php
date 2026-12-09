<?php

namespace App\Models;

use CodeIgniter\Model;

class AreaChecklistConfigModel extends Model
{
    protected $table            = 'area_checklist_configs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'area_code',
        'checklist_item_id',
        'is_required',
        'sort_order',
        'is_active',
    ];

    /**
     * Ambil parameter checklist aktif untuk area tertentu, terurut sesuai konfigurasi.
     *
     * @return list<array<string, mixed>>
     */
    public function getActiveItemsForArea(string $areaCode): array
    {
        return $this->select('
                area_checklist_configs.id as config_id,
                area_checklist_configs.area_code,
                area_checklist_configs.checklist_item_id,
                area_checklist_configs.is_required,
                area_checklist_configs.sort_order,
                checklist_items.code,
                checklist_items.category,
                checklist_items.label,
                checklist_items.input_type
            ')
            ->join('checklist_items', 'checklist_items.id = area_checklist_configs.checklist_item_id')
            ->where('area_checklist_configs.area_code', trim($areaCode))
            ->where('area_checklist_configs.is_active', 1)
            ->where('checklist_items.is_active', 1)
            ->orderBy('area_checklist_configs.sort_order', 'ASC')
            ->orderBy('checklist_items.sort_order', 'ASC')
            ->findAll();
    }

    /**
     * Ambil daftar area aktif yang memiliki minimal 1 konfigurasi checklist aktif.
     *
     * @return list<array<string, mixed>>
     */
    public function getConfiguredAreas(): array
    {
        $activeConfigs = $this->db->table('area_checklist_configs acc')
            ->select('acc.area_code')
            ->join('checklist_items ci', 'ci.id = acc.checklist_item_id')
            ->where('acc.is_active', 1)
            ->where('ci.is_active', 1)
            ->distinct()
            ->get()
            ->getResultArray();

        $areaCodes = array_values(array_filter(array_column($activeConfigs, 'area_code')));

        if ($areaCodes === []) {
            return [];
        }

        return $this->db->table('areas')
            ->where('is_active', 1)
            ->whereIn('code', $areaCodes)
            ->orderBy('code', 'ASC')
            ->get()
            ->getResultArray();
    }
}
