<?php

namespace App\Http\Controllers;

use App\Models\LedgerEntry;
use App\Models\Transaction;
use App\Models\Wallet;
use App\Models\User;
use App\Notifications\TopupNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MidtransWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $serverKey = config('midtrans.server_key');
        $hashed = hash("sha512", $request->order_id . $request->status_code . $request->gross_amount . $serverKey);

        if ($hashed !== $request->signature_key) {
            Log::warning('Midtrans Webhook: Invalid Signature', $request->all());
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $orderId = $request->order_id;
        $transactionStatus = $request->transaction_status;
        $type = $request->payment_type;
        $fraudStatus = $request->fraud_status;

        $transaction = Transaction::where('reference_code', $orderId)->first();

        if (!$transaction) {
            Log::error('Midtrans Webhook: Transaction not found', ['order_id' => $orderId]);
            return response()->json(['message' => 'Transaction not found'], 404);
        }

        if ($transaction->status !== 'pending') {
            return response()->json(['message' => 'Transaction already processed'], 200);
        }

        DB::transaction(function () use ($transaction, $transactionStatus, $fraudStatus) {
            if ($transactionStatus == 'capture') {
                if ($fraudStatus == 'challenge') {
                    $transaction->update(['status' => 'challenge']);
                } else if ($fraudStatus == 'accept') {
                    $this->finalizeTransaction($transaction);
                }
            } else if ($transactionStatus == 'settlement') {
                $this->finalizeTransaction($transaction);
            } else if ($transactionStatus == 'cancel' || $transactionStatus == 'deny' || $transactionStatus == 'expire') {
                $transaction->update(['status' => 'failed']);
            } else if ($transactionStatus == 'pending') {
                $transaction->update(['status' => 'pending']);
            }
        });

        return response()->json(['message' => 'Notification processed'], 200);
    }

    private function finalizeTransaction(Transaction $transaction)
    {
        $transaction->update(['status' => 'success']);

        $userWallet = Wallet::where('user_id', $transaction->user_id)->lockForUpdate()->firstOrFail();
        $userWallet->balance += $transaction->amount;
        $userWallet->save();

        LedgerEntry::create([
            'transaction_id' => $transaction->id,
            'wallet_id' => $userWallet->id,
            'entry_type' => 'credit',
            'amount' => $transaction->amount,
            'balance_after' => $userWallet->balance,
            'description' => 'Penerimaan Topup (Midtrans)',
        ]);

        // Trigger Notification
        $user = User::find($transaction->user_id);
        if ($user) {
            $user->notify(new TopupNotification($transaction));
        }
    }
}
