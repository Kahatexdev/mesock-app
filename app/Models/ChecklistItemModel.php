<?php

namespace App\Models;

use CodeIgniter\Model;

class ChecklistItemModel extends Model
{
    protected $table            = 'checklist_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;

    protected $allowedFields = [
        'code',
        'category',
        'label',
        'input_type',
        'sort_order',
        'is_active',
    ];

    /**
     * Ambil seluruh master item terurut untuk halaman konfigurasi.
     *
     * @return list<array<string, mixed>>
     */
    public function getAllOrdered(): array
    {
        return $this->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();
    }
}
