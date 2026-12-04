<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class IzoNetworkPost extends Model
{
    protected $fillable = [
        'created_by',
        'title',
        'message',
        'category',
        'color',
        'direction',
        'target_roles',
        'is_published',
        'published_at',
    ];

    protected $casts = [
        'target_roles' => 'array',
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('is_published', true)
            ->whereNotNull('published_at');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->published()
            ->where('published_at', '>=', now()->subDay());
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->is_published
            && $this->published_at instanceof Carbon
            && $this->published_at->greaterThanOrEqualTo(now()->subDay());
    }

    public function getExpiresAtAttribute(): ?Carbon
    {
        return $this->published_at?->copy()->addDay();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
