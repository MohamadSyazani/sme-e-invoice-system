<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'phone',
        'email',
        'telegram_chat_id',
        'lhdn_tin',
        'id_type',
        'id_value',
        'sst_reg_no',
        'address_line',
        'postcode',
        'city',
        'state_code',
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

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Check whether all buyer fields required for individual LHDN e-Invoice issuance are populated.
     */
    public function isTaxReady(): bool
    {
        return ! empty($this->lhdn_tin)
            && ! empty($this->id_type)
            && ! empty($this->id_value)
            && ! empty($this->address_line)
            && ! empty($this->postcode)
            && ! empty($this->city)
            && ! empty($this->state_code);
    }

    public function getTradeCodeAttribute(): ?string
    {
        if ($this->isDefaultWalkIn() || empty($this->id)) {
            return null;
        }

        return 'CON-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Determine whether this record represents the protected default Walk-In General Public account.
     */
    public function isDefaultWalkIn(): bool
    {
        if (strtoupper((string) $this->lhdn_tin) === 'EI00000000010') {
            return true;
        }

        return strtoupper((string) $this->customer_type) === 'WALK_IN'
            && ($this->phone === '000-0000000' || strtolower(trim((string) $this->name)) === 'walk-in customer');
    }
}
