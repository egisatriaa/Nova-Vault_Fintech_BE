<?php

namespace App\Services;

use App\Models\LedgerEntry;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TopupService
{
    /**
     * Process a top-up transaction securely using database transactions and row locking.
     *
     * @param  float|int  $amount
     *
     * @throws \Exception
     */
    public function processTopup(User $user, $amount, string $idempotencyKey): ?Transaction
    {
        // 1. Double spend / Idempotency check
        $existing = Transaction::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing; // Return the explicitly handled identical request
        }

        return DB::transaction(function () use ($user, $amount, $idempotencyKey) {
            // 2. Fetch target user wallet with FOR UPDATE lock
            $userWallet = Wallet::where('user_id', $user->id)->lockForUpdate()->firstOrFail();

            // 3. Create Transaction record
            $transaction = Transaction::create([
                'user_id' => $user->id,
                'type' => 'topup',
                'amount' => $amount,
                'status' => 'success',
                'reference_code' => 'TRX-TP-'.date('YmdHis').'-'.Str::random(6),
                'idempotency_key' => $idempotencyKey,
                'description' => 'Topup Saldo IDR '.number_format($amount, 0, ',', '.'),
            ]);

            // 4. Update User Wallet (Credit external funding)
            $userWallet->balance += $amount;
            $userWallet->save();

            LedgerEntry::create([
                'transaction_id' => $transaction->id,
                'wallet_id' => $userWallet->id,
                'entry_type' => 'credit',
                'amount' => $amount,
                'balance_after' => $userWallet->balance,
                'description' => 'Penerimaan Topup',
            ]);

            return $transaction;
        });
    }
}
