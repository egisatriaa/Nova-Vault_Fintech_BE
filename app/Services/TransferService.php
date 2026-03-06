<?php

namespace App\Services;

use App\Models\LedgerEntry;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Wallet;
use App\Notifications\TransferNotification;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TransferService
{
    /**
     * Process a transfer between two users securely using DB transactions, pessimistic row locking, and idempotency.
     *
     * @throws Exception
     */
    public function processTransfer(User $sender, string $toAccountNumber, int $amount, string $idempotencyKey, ?string $description): ?Transaction
    {
        // 1. Double spend / Idempotency check
        $existing = Transaction::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        if ($sender->account_number === $toAccountNumber) {
            throw new Exception('Tidak dapat mentransfer ke diri sendiri.');
        }

        $receiver = User::where('account_number', $toAccountNumber)->firstOrFail();

        return DB::transaction(function () use ($sender, $receiver, $amount, $idempotencyKey, $description) {

            // Sort IDs to prevent Deadlocks when locking multiple rows
            $firstLockId = min($sender->id, $receiver->id);
            $secondLockId = max($sender->id, $receiver->id);

            // Fetch and lock the wallets in a consistent order
            $firstLockedWallet = Wallet::where('user_id', $firstLockId)->lockForUpdate()->firstOrFail();
            $secondLockedWallet = Wallet::where('user_id', $secondLockId)->lockForUpdate()->firstOrFail();

            // Assign back to sender and receiver variables correctly
            $senderWallet = $sender->id === $firstLockId ? $firstLockedWallet : $secondLockedWallet;
            $receiverWallet = $receiver->id === $firstLockId ? $firstLockedWallet : $secondLockedWallet;

            // Balance Check
            if ($senderWallet->balance < $amount) {
                throw new Exception('Saldo tidak mencukupi.');
            }

            // Create Transaction record
            $transaction = Transaction::create([
                'user_id' => $sender->id,
                'type' => 'transfer',
                'amount' => $amount,
                'status' => 'success',
                'reference_code' => 'TRX-TR-'.date('YmdHis').'-'.Str::random(6),
                'idempotency_key' => $idempotencyKey,
                'description' => $description ?? 'Transfer ke '.$receiver->username,
            ]);

            // Update Sender Wallet (Debit)
            $senderWallet->balance -= $amount;
            $senderWallet->save();

            LedgerEntry::create([
                'transaction_id' => $transaction->id,
                'wallet_id' => $senderWallet->id,
                'entry_type' => 'debit',
                'amount' => $amount,
                'balance_after' => $senderWallet->balance,
                'description' => 'Transfer keluar ke '.$receiver->username,
            ]);

            // Update Receiver Wallet (Credit)
            $receiverWallet->balance += $amount;
            $receiverWallet->save();

            LedgerEntry::create([
                'transaction_id' => $transaction->id,
                'wallet_id' => $receiverWallet->id,
                'entry_type' => 'credit',
                'amount' => $amount,
                'balance_after' => $receiverWallet->balance,
                'description' => 'Transfer masuk dari '.$sender->username,
            ]);

            // Dispatch Notifications
            $sender->notify(new TransferNotification($transaction, 'sender', $receiver));
            $receiver->notify(new TransferNotification($transaction, 'receiver', $sender));

            return $transaction;
        });
    }
}
