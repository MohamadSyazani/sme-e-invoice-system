<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConsolidatedBatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'batch_period',
        'batch_uin',
        'lhdn_uuid',
        'lhdn_long_id',
        'buyer_tin',
        'classification_code',
        'receipt_count',
        'total_subtotal',
        'total_tax',
        'total_grand',
        'status',
        'submitted_by',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'receipt_count' => 'integer',
            'total_subtotal' => 'decimal:2',
            'total_tax' => 'decimal:2',
            'total_grand' => 'decimal:2',
            'submitted_at' => 'datetime',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'consolidated_batch_id');
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}
