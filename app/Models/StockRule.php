<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'name',
        'icon',
        'is_active',
        'view_roles',
        'execute_roles',
        'allowed_statuses',
        'requires_depot',
        'target_status',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'view_roles' => 'array',
        'execute_roles' => 'array',
        'allowed_statuses' => 'array',
        'requires_depot' => 'boolean',
    ];

    public function allowsRole(?string $role, string $type = 'view'): bool
    {
        $roles = $type === 'execute'
            ? ($this->execute_roles ?? [])
            : ($this->view_roles ?? []);

        if ($roles === [] || $role === null || $role === '') {
            return true;
        }

        return in_array($role, $roles, true);
    }
}

