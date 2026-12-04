<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Depot extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'region',
        'location',
        'phone',
        'email',
        'address',
        'capacity_sqm',
        'responsible_user_id',
        'responsible_name',
        'responsible_email',
        'responsible_phone',
        'created_by',
        'opening_time',
        'closing_time',
        'opening_days',
        'description',
        'max_couriers',
        'max_vehicles',
        'coverage_km',
        'depot_type',
        'delivery_zone',
        'avg_processing_minutes',
        'status',
        'is_default',
        'is_sunday_open',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_sunday_open' => 'boolean',
        'opening_days' => 'array',
        'capacity_sqm' => 'decimal:2',
        'coverage_km' => 'decimal:2',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function drivers(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withTimestamps();
    }

    public function images(): HasMany
    {
        return $this->hasMany(DepotImage::class)
            ->orderByDesc('is_cover')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(DepotAlert::class)
            ->latest('created_at')
            ->latest('id');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(HrAttendanceRecord::class)
            ->latest('attendance_date')
            ->latest('id');
    }

    public function displayLabel(): string
    {
        return trim($this->code . ' - ' . $this->name);
    }

    public function primaryImage(): ?DepotImage
    {
        if ($this->relationLoaded('images')) {
            return $this->images->first();
        }

        return $this->images()->first();
    }
}

