<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class SupplierProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'company_name',
        'lhdn_tin',
        'brn_ssm',
        'sst_reg_no',
        'msic_code',
        'business_activity',
        'address',
        'postcode',
        'city',
        'state_code',
        'phone',
        'email',
        'default_sst_rate',
        'einvoice_auto_threshold',
        'simulate_validation_error',
        'simulated_error_code',
    ];

    protected function casts(): array
    {
        return [
            'default_sst_rate' => 'decimal:2',
            'einvoice_auto_threshold' => 'decimal:2',
            'simulate_validation_error' => 'boolean',
        ];
    }

    /**
     * Return the persisted supplier profile or a safe default instance when unseeded.
     */
    public static function current(): self
    {
        if (Schema::hasTable('supplier_profiles')) {
            $existing = self::query()->first();
            if ($existing) {
                return $existing;
            }
        }

        return new self([
            'company_name' => 'SME Hardware Hub Sdn Bhd',
            'lhdn_tin' => 'C2584910200',
            'brn_ssm' => '202401012345',
            'sst_reg_no' => null,
            'msic_code' => '47520',
            'business_activity' => 'Retail sale of hardware, paints and glass in specialized stores',
            'address' => 'No. 18, Jalan Perusahaan 2, Senawang Industrial Park',
            'postcode' => '70450',
            'city' => 'Seremban',
            'state_code' => '05',
            'phone' => '06-6778899',
            'email' => 'accounts@smehardware.my',
            'default_sst_rate' => 0.00,
            'einvoice_auto_threshold' => 100.00,
            'simulate_validation_error' => false,
            'simulated_error_code' => null,
        ]);
    }

    /**
     * LHDN MyInvois Malaysian state codes.
     *
     * @return array<string, string>
     */
    public static function stateOptions(): array
    {
        return [
            '01' => '01 - Johor',
            '02' => '02 - Kedah',
            '03' => '03 - Kelantan',
            '04' => '04 - Melaka',
            '05' => '05 - Negeri Sembilan',
            '06' => '06 - Pahang',
            '07' => '07 - Pulau Pinang',
            '08' => '08 - Perak',
            '09' => '09 - Perlis',
            '10' => '10 - Selangor',
            '11' => '11 - Terengganu',
            '12' => '12 - Sabah',
            '13' => '13 - Sarawak',
            '14' => '14 - W.P. Kuala Lumpur',
            '15' => '15 - W.P. Labuan',
            '16' => '16 - W.P. Putrajaya',
        ];
    }

    /**
     * Local MyInvois simulator error presets for Workshop II demonstration.
     *
     * @return array<string, string>
     */
    public static function errorCodeOptions(): array
    {
        return [
            'ERR_INVALID_BUYER_TIN' => 'ERR_INVALID_BUYER_TIN — Buyer TIN/BRN mismatch in MyInvois directory',
            'ERR_INVALID_MSIC_CODE' => 'ERR_INVALID_MSIC_CODE — Supplier MSIC code rejected by schema validator',
            'ERR_TAX_MISMATCH' => 'ERR_TAX_MISMATCH — Line-item SST calculation differs from total tax amount',
            'ERR_DUPLICATE_INVOICE' => 'ERR_DUPLICATE_INVOICE — Duplicate supplier invoice number detected',
        ];
    }
}
