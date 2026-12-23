<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $allowedFields    = [
        'username',
        'first_name',
        'password_hash',
        'role',
        'branch_id',
        'is_active',
        'owner_marker',
        'created_at',
    ];
    protected $useTimestamps    = false;
}
