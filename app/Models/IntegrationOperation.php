<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class IntegrationOperation extends Model
{
    use HasFactory;

    public const TYPES = ['send', 'receive', 'payment'];

    protected $fillable = [
        'integration_id',
        'type',
        'status',
        'opened_by',
        'closed_by',
        'opened_at',
        'closed_at',
        'orders_count',
        'paid_count',
        'delivered_count',
        'returned_count',
        'total_amount',
        'summary',
        'notes',
    ];

    protected $casts = [
        'opened_at' => 'datetime',
        'closed_at' => 'datetime',
        'summary' => 'array',
        'total_amount' => 'decimal:2',
    ];

    public function integration(): BelongsTo
    {
        return $this->belongsTo(Integration::class);
    }

    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by');
    }

    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'integration_operation_order')
            ->withPivot(['stage_status', 'scanned_by', 'scanned_at', 'amount', 'note'])
            ->withTimestamps();
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'send' => 'Envoi',
            'receive' => 'Réception',
            'payment' => 'Paiement',
            default => ucfirst($this->type),
        };
    }
}

