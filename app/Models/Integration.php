<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Integration extends Model
{
    use HasFactory;

    public const TYPES = ['XDELIVERY', 'COSMOS', 'CIBLEX', 'AXESS', 'ZED', 'NAVEX', 'FIABILO'];

    protected $fillable = [
        'name',
        'short_name',
        'type',
        'logo_path',
        'status',
        'auth_username',
        'auth_password',
        'delivery_rate',
        'return_rate',
        'trigger_cities',
        'send_allowed_statuses',
        'send_allowed_payment_statuses',
        'receive_allowed_statuses',
        'payment_allowed_statuses',
        'requires_barcode',
        'notes',
    ];

    protected $casts = [
        'delivery_rate' => 'decimal:2',
        'return_rate' => 'decimal:2',
        'trigger_cities' => 'array',
        'send_allowed_statuses' => 'array',
        'send_allowed_payment_statuses' => 'array',
        'receive_allowed_statuses' => 'array',
        'payment_allowed_statuses' => 'array',
        'requires_barcode' => 'boolean',
        'auth_password' => 'encrypted',
    ];

    public function depots(): BelongsToMany
    {
        return $this->belongsToMany(Depot::class)
            ->withTimestamps();
    }

    public function operations(): HasMany
    {
        return $this->hasMany(IntegrationOperation::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function label(): string
    {
        return $this->name . ' (' . $this->short_name . ')';
    }
}

