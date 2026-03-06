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
            $result = $this->topupService->processTopup(
                $user,
                $request->amount,
                $request->idempotency_key
            );

            return response()->json([
                'success' => true,
                'message' => 'Silakan lanjutkan pembayaran',
                'data' => [
                    'transaction' => [
                        'id' => $result['transaction']->id,
                        'reference_code' => $result['transaction']->reference_code,
                        'amount' => $result['transaction']->amount,
                        'status' => $result['transaction']->status,
                    ],
                    'snap_token' => $result['snap_token'],
                ],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Topup gagal: '.$e->getMessage(),
            ], 500);
        }
    }
}
