<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        // Fetch transactions where the user is the initiator (user_id) 
        // OR where the user's wallet is involved via LedgerEntry
        $transactions = Transaction::where('user_id', $userId)
            ->orWhereHas('ledgerEntries', function ($query) use ($userId) {
                // we join ledgerEntries and wallets directly to scope by user_id
                $query->whereHas('wallet', function ($q) use ($userId) {
                    $q->where('user_id', $userId);
                });
            })
            ->orderBy('created_at', 'desc')
            ->distinct()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Transactions fetched successfully',
            'data' => [
                'transactions' => $transactions->map(function ($trx) use ($userId) {
                    $isDebit = true;
                    if ($trx->type === 'transfer') {
                        // If the user is not the initiator, it means they are the recipient
                        if ($trx->user_id !== $userId) {
                            $isDebit = false;
                        }
                    } elseif ($trx->type === 'topup') {
                        $isDebit = false;
                    }

                    return [
                        'id' => $trx->id,
                        'type' => $trx->type,
                        'amount' => $trx->amount,
                        'status' => $trx->status,
                        'reference_code' => $trx->reference_code,
                        'description' => $trx->description,
                        'created_at' => $trx->created_at,
                        'is_debit' => $isDebit,
                    ];
                }),
            ],
        ], 200);
    }
}
