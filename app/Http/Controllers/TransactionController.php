<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $transactions = Transaction::where('user_id', $request->user()->id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Transactions fetched successfully',
            'data' => [
                'transactions' => $transactions->map(function ($trx) {
                    return [
                        'id' => $trx->id,
                        'type' => $trx->type,
                        'amount' => $trx->amount,
                        'status' => $trx->status,
                        'reference_code' => $trx->reference_code,
                        'description' => $trx->description,
                        'created_at' => $trx->created_at,
                    ];
                }),
            ],
        ], 200);
    }
}
