<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SystemUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $systemUser = User::firstOrCreate(
            ['email' => 'system@novawallet.local'],
            [
                'account_number' => '0000000000',
                'full_name' => 'System Auto Wallet',
                'username' => 'system_wallet',
                'phone' => '0000000000',
                'password_hash' => Hash::make(Str::random(32)),
                'pin_hash' => Hash::make(Str::random(6)),
                'status' => 'system',
            ]
        );

        Wallet::firstOrCreate(
            ['user_id' => $systemUser->id],
            [
                'currency' => 'IDR',
                'balance' => 1000000000000, // 1 Trillion initial balance for infinite system top-ups
                'locked_balance' => 0,
            ]
        );
    }
}
