<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'actor_id',
        'audience_role',
        'audience_user_id',
        'type',
        'title',
        'message',
        'barcode',
        'order_status',
        'sub_status',
        'color',
        'icon',
        'action_url',
        'context',
        'read_at',
    ];

    protected $casts = [
        'read_at' => 'datetime',
        'context' => 'array',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function audienceUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'audience_user_id');
    }

    public function getIsReadAttribute(): bool
    {
        return $this->read_at !== null;
    }
}
