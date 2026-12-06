<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\SupplierProfile;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['username' => 'owner'],
            [
                'name' => 'Shop Owner',
                'password' => Hash::make('password123'),
                'role' => 'OWNER',
                'status' => 'ACTIVE',
            ]
        );

        User::firstOrCreate(
            ['username' => 'cashier'],
            [
                'name' => 'POS Cashier',
                'password' => Hash::make('password123'),
                'role' => 'CASHIER',
                'status' => 'ACTIVE',
            ]
        );

        Customer::updateOrCreate(
            ['phone' => '000-0000000'],
            [
                'name' => 'Walk-In Customer',
                'email' => null,
                'telegram_chat_id' => null,
                'lhdn_tin' => 'EI00000000010',
                'customer_type' => 'WALK_IN',
                'credit_limit' => 0.00,
                'current_debt' => 0.00,
                'loyalty_points' => 0,
                'status' => 'ACTIVE',
            ]
        );

        if (SupplierProfile::query()->doesntExist()) {
            SupplierProfile::create([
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
    }
}
