<?php

namespace Database\Seeders;

use App\Models\Customer;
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

        Customer::firstOrCreate(
            ['phone' => '000-0000000'],
            [
                'name' => 'Walk-In Customer',
                'email' => null,
                'telegram_chat_id' => null,
                'customer_type' => 'WALK_IN',
                'credit_limit' => 0.00,
                'current_debt' => 0.00,
                'loyalty_points' => 0,
            ]
        );
    }
}
