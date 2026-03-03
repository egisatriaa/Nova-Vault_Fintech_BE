<?php

namespace App\Http\Controllers;

use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    protected WalletService $walletService;

    public function __construct(WalletService $walletService)
    {
        $this->walletService = $walletService;
    }

    public function getBalance(Request $request): JsonResponse
    {
        $wallet = $this->walletService->getWallet($request->user());

        if (! $wallet) {
            return response()->json([
                'success' => false,
                'message' => 'Wallet not found',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Wallet fetched successfully',
            'data' => [
                'wallet' => [
                    'id' => $wallet->id,
                    'currency' => $wallet->currency,
                    'balance' => $wallet->balance,
                    'locked_balance' => $wallet->locked_balance,
                ],
            ],
        ], 200);
    }
}
