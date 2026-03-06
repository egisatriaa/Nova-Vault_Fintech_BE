<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\WalletController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'data' => $request->user(),
        ]);
    });

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/wallet', [WalletController::class, 'getBalance']);
    Route::post('/topup', [App\Http\Controllers\TopupController::class, 'process']);
    Route::post('/transfer', [App\Http\Controllers\TransferController::class, 'process']);
    Route::get('/transactions', [App\Http\Controllers\TransactionController::class, 'index']);
});

Route::post('/midtrans/notification', [App\Http\Controllers\MidtransWebhookController::class, 'handle']);
