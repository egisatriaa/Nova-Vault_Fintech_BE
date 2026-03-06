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
     * Process a top-up transaction using Midtrans Snap.
     *
     * @param  float|int  $amount
     *
     * @throws \Exception
     */
    public function processTopup(User $user, $amount, string $idempotencyKey): array
    {
        // 1. Double spend / Idempotency check
        $existing = Transaction::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            // If already has snap_token, return it. Otherwise, return the transaction.
            return [
                'transaction' => $existing,
                'snap_token' => $existing->snap_token ?? null
            ];
        }

        return DB::transaction(function () use ($user, $amount, $idempotencyKey) {
            $referenceCode = 'TRX-TP-'.date('YmdHis').'-'.Str::random(6);

            // 2. Create Transaction record with 'pending' status
            $transaction = Transaction::create([
                'user_id' => $user->id,
                'type' => 'topup',
                'amount' => $amount,
                'status' => 'pending', // Waiting for payment
                'reference_code' => $referenceCode,
                'idempotency_key' => $idempotencyKey,
                'description' => 'Topup Saldo IDR '.number_format($amount, 0, ',', '.'),
            ]);

            // 3. Configure Midtrans
            \Midtrans\Config::$serverKey = config('midtrans.server_key');
            \Midtrans\Config::$isProduction = config('midtrans.is_production');
            \Midtrans\Config::$isSanitized = config('midtrans.is_sanitized');
            \Midtrans\Config::$is3ds = config('midtrans.is_3ds');

            // 4. Create Midtrans Snap Token
            $params = [
                'transaction_details' => [
                    'order_id' => $referenceCode,
                    'gross_amount' => (int) $amount,
                ],
                'customer_details' => [
                    'first_name' => $user->name,
                    'email' => $user->email,
                ],
                'callbacks' => [
                    'finish' => config('app.frontend_url') . '/dashboard?status=success',
                ],
                'expiry' => [
                    'unit' => 'minutes',
                    'duration' => 60
                ]
            ];

            // Use override notification URL to handle shared account issue
            if (config('midtrans.notification_url')) {
                \Midtrans\Config::$overrideNotifUrl = config('midtrans.notification_url');
            }

            $snapToken = \Midtrans\Snap::getSnapToken($params);

            // Store snap token in transaction for recovery
            $transaction->update(['snap_token' => $snapToken]);

            return [
                'transaction' => $transaction,
                'snap_token' => $snapToken
            ];
        });
    }
}
