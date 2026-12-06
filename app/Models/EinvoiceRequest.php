<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EinvoiceRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'claim_token',
        'buyer_name',
        'buyer_tin',
        'id_type',
        'id_value',
        'buyer_email',
        'buyer_phone',
        'buyer_address',
        'postcode',
        'city',
        'state_code',
        'status',
        'rejection_reason',
        'processed_by',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'processed_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
