<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'quantity',
        'unit_sold',
        'recorded_cost_price',
        'lhdn_class_code',
        'sst_rate',
        'tax_amount',
        'unit_price',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'recorded_cost_price' => 'decimal:2',
            'sst_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
