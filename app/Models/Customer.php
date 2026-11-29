<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $table = 'customers';

    protected $fillable = [
        'name',
        'phone',
        'email',
        'tin',
        'brn',
        'customer_type',
        'credit_limit',
        'current_debt',
        'loyalty_points',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'credit_limit' => 'decimal:2',
            'current_debt' => 'decimal:2',
            'loyalty_points' => 'integer',
        ];
    }

    public function isContractor(): bool
    {
        return $this->customer_type === 'CONTRACTOR';
    }

    public function isActive(): bool
    {
        return $this->status === 'ACTIVE';
    }
}
