<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransferRequest;
use App\Services\TransferService;
use Exception;
use Illuminate\Http\JsonResponse;

class TransferController extends Controller
{
    protected TransferService $transferService;

    public function __construct(TransferService $transferService)
    {
        $this->transferService = $transferService;
    }

    public function process(TransferRequest $request): JsonResponse
    {
        try {
            $sender = $request->user();

            $transaction = $this->transferService->processTransfer(
                $sender,
                $request->to_account_number,
                $request->amount,
                $request->idempotency_key,
                $request->description
            );

            return response()->json([
                'success' => true,
                'message' => 'Transfer successful',
                'data' => [
                    'transaction' => [
                        'id' => $transaction->id,
                        'reference_code' => $transaction->reference_code,
                        'amount' => $transaction->amount,
                        'status' => $transaction->status,
                    ],
                ],
            ], 200);

        } catch (Exception $e) {
            $statusCode = $e->getMessage() === 'Insufficient balance.' ? 400 : 500;

            return response()->json([
                'success' => false,
                'message' => 'Transfer failed: '.$e->getMessage(),
            ], $statusCode);
        }
    }
}
