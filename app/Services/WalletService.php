<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;

class WalletService
{
    /**
     * Fetch wallet details for the active user
     */
    public function getWallet(User $user): ?Wallet
    {
        return Wallet::where('user_id', $user->id)->first();
    }
}
