<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'customer_id',
        'subtotal',
        'discount_amount',
        'tax_amount',
        'total_amount',
        'points_earned',
        'points_redeemed',
        'payment_method',
        'payment_status',
        'delivery_type',
        'delivery_address',
        'invoice_type',
        'document_type_code',
        'original_order_id',
        'original_lhdn_uuid',
        'adjustment_reason',
        'consolidated_batch_id',
        'lhdn_status',
        'lhdn_uin',
        'lhdn_uuid',
        'lhdn_long_id',
        'lhdn_validated_at',
        'lhdn_cancelled_at',
        'cancellation_reason',
        'lhdn_errors',
        'claim_token',
        'is_paperless',
        'telegram_dispatched_at',
        'telegram_dispatch_count',
        'pdf_download_count',
        'raw_ai_prompt',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'points_earned' => 'integer',
            'points_redeemed' => 'integer',
            'lhdn_errors' => 'array',
            'lhdn_validated_at' => 'datetime',
            'lhdn_cancelled_at' => 'datetime',
            'telegram_dispatched_at' => 'datetime',
            'is_paperless' => 'boolean',
            'telegram_dispatch_count' => 'integer',
            'pdf_download_count' => 'integer',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function originalOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'original_order_id');
    }

    public function adjustmentNotes(): HasMany
    {
        return $this->hasMany(Order::class, 'original_order_id')->orderByDesc('created_at');
    }

    public function einvoiceRequests(): HasMany
    {
        return $this->hasMany(EinvoiceRequest::class);
    }

    public function einvoiceRequest(): HasOne
    {
        return $this->hasOne(EinvoiceRequest::class)->latestOfMany();
    }

    public function consolidatedBatch(): BelongsTo
    {
        return $this->belongsTo(ConsolidatedBatch::class, 'consolidated_batch_id');
    }

    /**
     * LHDN MyInvois permits cancellation only within 72 hours of validation.
     */
    public function canBeCancelled(): bool
    {
        if (! in_array($this->lhdn_status, ['VALID', 'VALIDATED'], true)) {
            return false;
        }

        if ($this->lhdn_validated_at === null) {
            return false;
        }

        return now()->lessThanOrEqualTo($this->lhdn_validated_at->copy()->addHours(72));
    }

    /**
     * Whole hours remaining inside the 72-hour LHDN cancellation window.
     */
    public function remainingCancellationHours(): int
    {
        if (! $this->canBeCancelled() || $this->lhdn_validated_at === null) {
            return 0;
        }

        $deadline = $this->lhdn_validated_at->copy()->addHours(72);

        return max(0, (int) floor(now()->diffInMinutes($deadline, false) / 60));
    }
}
