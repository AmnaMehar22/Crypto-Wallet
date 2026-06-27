<?php

// use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\WalletController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::post('/wallet/create/{blockchain}', [WalletController::class, 'create']);
    Route::get('/wallets', [WalletController::class, 'index']);

    Route::post('/wallet/create', [WalletController::class, 'create']);
    Route::get('/wallets', [WalletController::class, 'index']);

    Route::get('/wallet/balance', [WalletController::class, 'balance']);

    Route::post('/wallet/send', [WalletController::class, 'send']);

    Route::get('/wallet/transactions', [WalletController::class, 'transactions']);

    Route::get(
        '/wallet/transaction/{hash}',
        [WalletController::class, 'transactionDetails']
    );
});

Route::get('/test-key', function () {
    return response()->json([
        'key' => env('TATUM_API_KEY')
    ]);
});
