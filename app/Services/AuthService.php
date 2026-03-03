<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    /**
     * Register a new user and create their wallet.
     *
     * @throws \Exception
     */
    public function register(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $accountNumber = (string) random_int(1000000000, 9999999999);
            while (User::where('account_number', $accountNumber)->exists()) {
                $accountNumber = (string) random_int(1000000000, 9999999999);
            }

            $user = User::create([
                'account_number' => $accountNumber,
                'full_name' => $data['full_name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password_hash' => Hash::make($data['password']),
                'pin_hash' => Hash::make($data['pin']),
                'status' => 'active',
            ]);

            Wallet::create([
                'user_id' => $user->id,
                'currency' => 'IDR',
                'balance' => 0,
                'locked_balance' => 0,
            ]);

            return $user;
        });
    }

    /**
     * Verify user credentials
     */
    public function verifyCredentials(string $email, string $password): ?User
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password_hash)) {
            return null;
        }

        return $user;
    }
}
