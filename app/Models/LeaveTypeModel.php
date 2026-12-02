<?php
// app/Models/LeaveTypeModel.php
namespace App\Models;

use CodeIgniter\Model;

class LeaveTypeModel extends Model
{
    protected $table            = 'leave_types';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = ['name', 'color', 'is_active', 'deducts_quota', 'requires_attachment', 'max_days'];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'name' => 'required|max_length[50]',
    ];
}
