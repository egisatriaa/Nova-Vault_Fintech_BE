<?php

namespace App\Http\Controllers;

use App\Http\Requests\TopupRequest;
use App\Services\TopupService;
use Illuminate\Http\JsonResponse;

class TopupController extends Controller
{
    protected TopupService $topupService;

    public function __construct(TopupService $topupService)
    {
        $this->topupService = $topupService;
    }

    public function process(TopupRequest $request): JsonResponse
    {
        try {
            $user = $request->user();
            $transaction = $this->topupService->processTopup(
                $user,
                $request->amount,
                $request->idempotency_key
            );

            return response()->json([
                'success' => true,
                'message' => 'Topup successful',
                'data' => [
                    'transaction' => [
                        'id' => $transaction->id,
                        'reference_code' => $transaction->reference_code,
                        'amount' => $transaction->amount,
                        'status' => $transaction->status,
                    ],
                ],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Topup failed: '.$e->getMessage(),
            ], 500);
        }
    }
}
