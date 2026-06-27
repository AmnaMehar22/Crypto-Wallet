<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wallet;
use App\Services\TatumService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

class WalletController extends Controller
{
    public function create(Request $request, TatumService $tatum)
{
    $user = $request->user();

    // Prevent duplicate wallet creation
    if (Wallet::where('user_id', $user->id)->exists()) {
        return response()->json([
            'message' => 'Wallets already created.',
            'wallets' => Wallet::where('user_id', $user->id)->get(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Ethereum Wallet
    |--------------------------------------------------------------------------
    */

    $ethWallet = $tatum->createEthereumWallet();

    $ethAddress = $tatum->generateEthereumAddress(
        $ethWallet['xpub'],
        0
    );

    $eth = Wallet::create([
        'user_id'       => $user->id,
        'blockchain'    => 'ETH',
        'address'       => $ethAddress['address'],
        'mnemonic'      => Crypt::encryptString($ethWallet['mnemonic']),
        'xpub'          => $ethWallet['xpub'],
        'address_index' => 0,
    ]);

    /*
    |--------------------------------------------------------------------------
    | Bitcoin Wallet
    |--------------------------------------------------------------------------
    */

    $btcWallet = $tatum->createBitcoinWallet();

    $btcAddress = $tatum->generateBitcoinAddress(
        $btcWallet['xpub'],
        0
    );

    $btc = Wallet::create([
        'user_id'       => $user->id,
        'blockchain'    => 'BTC',
        'address'       => $btcAddress['address'],
        'mnemonic'      => Crypt::encryptString($btcWallet['mnemonic']),
        'xpub'          => $btcWallet['xpub'],
        'address_index' => 0,
    ]);

    return response()->json([
        'message' => 'Wallets created successfully.',
        'wallets' => [
            'ETH' => [
                'address' => $eth->address,
            ],
            'BTC' => [
                'address' => $btc->address,
            ],
        ],
    ], 201);
}

    public function index(Request $request)
    {
        return response()->json(
            $request->user()->wallets
        );
    }

    public function balance(Request $request, TatumService $tatum)
    {
        $wallets = $request->user()->wallets;

        $balances = [];

        foreach ($wallets as $wallet) {

            switch ($wallet->blockchain) {

                case 'ETH':

                    $ethBalance = $tatum->getEthereumBalance(
                        $wallet->address
                    );

                    $usdtBalance = $tatum->getUsdtBalance(
                        $wallet->address
                    );

                    $balances['ETH'] = [
                        'balance' => $ethBalance['balance'] ?? '0',
                        'usdt_balance' => $usdtBalance['balance'] ?? '0',
                    ];

                    break;

                case 'BTC':

                    $btcBalance = $tatum->getBitcoinBalance(
                        $wallet->address
                    );

                    $balances['BTC'] = [
                        'incoming' => $btcBalance['incoming'] ?? '0',
                        'outgoing' => $btcBalance['outgoing'] ?? '0',
                    ];

                    break;
            }
        }

        return response()->json($balances);
    }

    public function send(Request $request, TatumService $tatum)
    {
        $request->validate([
            'asset'  => 'required|in:ETH,BTC,USDT',
            'to'     => 'required|string',
            'amount' => 'required|numeric|min:0.00000001',
        ]);

        $user = $request->user();
        $asset = strtoupper($request->asset);

        /*
        |--------------------------------------------------------------------------
        | Select Wallet
        |--------------------------------------------------------------------------
        */

        $wallet = match ($asset) {

            'ETH', 'USDT' => Wallet::where('user_id', $user->id)
                ->where('blockchain', 'ETH')
                ->first(),

            'BTC' => Wallet::where('user_id', $user->id)
                ->where('blockchain', 'BTC')
                ->first(),

            default => null,
        };

        if (!$wallet) {
            return response()->json([
                'message' => 'Wallet not found.'
            ], 404);
        }

        /*
        |--------------------------------------------------------------------------
        | Decrypt Mnemonic
        |--------------------------------------------------------------------------
        */

        $mnemonic = Crypt::decryptString(
            $wallet->mnemonic
        );

        /*
        |--------------------------------------------------------------------------
        | Bitcoin Transfer
        |--------------------------------------------------------------------------
        */

        if ($asset === 'BTC') {

            $privateKeyResponse = $tatum->generateBitcoinPrivateKey(
                $mnemonic,
                $wallet->address_index
            );

            if (!isset($privateKeyResponse['key'])) {

                return response()->json([
                    'message' => 'Unable to generate Bitcoin private key.',
                    'response' => $privateKeyResponse,
                ], 500);
            }

            $transaction = $tatum->sendBitcoinTransaction(
                $wallet->address,
                $request->to,
                $request->amount,
                $privateKeyResponse['key']
            );

            if (!isset($transaction['txId'])) {

                return response()->json([
                    'message' => 'Bitcoin transaction failed.',
                    'response' => $transaction,
                ], 500);
            }

            if ($btcBalance < ($amount + $estimatedFee)) {
                return response()->json([
                    'message' => 'Insufficient BTC balance.'
                ], 422);
            }

            return response()->json([
                'message' => 'Transaction submitted successfully.',
                'asset'   => 'BTC',
                'txId'    => $transaction['txId'],
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | USDT Transfer
        |--------------------------------------------------------------------------
        */

        if ($asset === 'USDT') {

            $privateKeyResponse = $tatum->generateEthereumPrivateKey(
            $mnemonic,
            $wallet->address_index
            );

        if (!isset($privateKeyResponse['key'])) {

            return response()->json([
                'message' => 'Unable to generate Ethereum private key.',
                'response' => $privateKeyResponse,
            ], 500);

        }

        $transaction = $tatum->sendUsdtTransaction(
            $privateKeyResponse['key'],
            $request->to,
            $request->amount
        );

        if (!($transaction['success'] ?? false)) {

        return response()->json([
            'message' => 'USDT transaction failed.',
            'response' => $transaction,
        ], 500);

        }

        return response()->json([
            'message' => 'Transaction submitted successfully.',
            'asset'   => 'USDT',
            'txId'    => $transaction['txId'],
        ]);


    }

        /*
        |--------------------------------------------------------------------------
        | Ethereum Transfer
        |--------------------------------------------------------------------------
        */

        $privateKeyResponse = $tatum->generateEthereumPrivateKey(
            $mnemonic,
            $wallet->address_index
        );

        if (!isset($privateKeyResponse['key'])) {

            return response()->json([
                'message' => 'Unable to generate Ethereum private key.',
                'response' => $privateKeyResponse,
            ], 500);
        }

        $nonce = $tatum->getEthereumNonce(
            $wallet->address
        );

        $transaction = $tatum->sendEthereumTransaction(
            $request->to,
            $request->amount,
            $privateKeyResponse['key'],
            $nonce
        );

        if (!isset($transaction['txId'])) {

            return response()->json([
                'message' => 'Ethereum transaction failed.',
                'response' => $transaction,
            ], 500);
        }

        return response()->json([
            'message' => 'Transaction submitted successfully.',
            'asset'   => $asset,
            'txId'    => $transaction['txId'],
        ]);
    }

    public function transactions(Request $request, TatumService $tatum)
    {
        $asset = strtoupper(
            $request->query('asset', 'ETH')
        );

        $blockchain = match ($asset) {
            'BTC' => 'BTC',
            default => 'ETH',
        };

        $wallet = Wallet::where(
            'user_id',
            $request->user()->id
        )
        ->where(
            'blockchain',
            $blockchain
        )
        ->first();

        if (!$wallet) {
            return response()->json([
                'message' => 'Wallet not found.'
            ], 404);
        }

        /*
        |--------------------------------------------------------------------------
        | Bitcoin Transactions
        |--------------------------------------------------------------------------
        */

        if ($asset === 'BTC') {

            $transactions = $tatum->getBitcoinTransactions(
                $wallet->address
            );

            return response()->json(
                collect($transactions)->map(function ($tx) {

                    return [

                        'asset' => 'BTC',

                        'hash' => $tx['hash'],

                        'from' => $tx['inputs'][0]['coin']['address'] ?? null,

                        'to' => $tx['outputs'][0]['address'] ?? null,

                        'amount' => isset($tx['outputs'][0]['value'])
                            ? $tx['outputs'][0]['value'] / 100000000
                            : 0,

                        'fee' => isset($tx['fee'])
                            ? $tx['fee'] / 100000000
                            : 0,

                        'status' => 'confirmed',

                        'timestamp' => isset($tx['time'])
                            ? date('Y-m-d H:i:s', $tx['time'])
                            : null,

                    ];

                })
            );
        }

        /*
        |--------------------------------------------------------------------------
        | USDT Transactions
        |--------------------------------------------------------------------------
        */

        if ($asset === 'USDT') {

            $transactions = $tatum->getUsdtTransactions(
                $wallet->address
            );

            return response()->json($transactions);

        }

        /*
        |--------------------------------------------------------------------------
        | Ethereum Transactions
        |--------------------------------------------------------------------------
        */

        $transactions = $tatum->getEthereumTransactions(
            $wallet->address
        );

        return response()->json(

            collect($transactions)->map(function ($tx) {

                return [

                    'asset' => 'ETH',

                    'hash' => $tx['transactionHash'] ?? $tx['hash'],

                    'from' => $tx['from'],

                    'to' => $tx['to'],

                    'amount' => isset($tx['value'])
                        ? $tx['value'] / 1000000000000000000
                        : 0,

                    'status' => $tx['status']
                        ? 'confirmed'
                        : 'failed',

                    'timestamp' => $tx['timestamp'] ?? null,

                ];

            })
        );
    }

    public function transactionDetails(
        Request $request,
        string $hash,
        TatumService $tatum
    )
    {
        $asset = strtoupper(
            $request->query('asset', 'ETH')
        );

        /*
        |--------------------------------------------------------------------------
        | Bitcoin Transaction
        |--------------------------------------------------------------------------
        */

        if ($asset === 'BTC') {

            $transaction = $tatum->getBitcoinTransaction($hash);

            return response()->json([

                'asset' => 'BTC',

                'hash' => $transaction['hash'] ?? null,

                'from' => $transaction['inputs'][0]['coin']['address'] ?? null,

                'to' => $transaction['outputs'][0]['address'] ?? null,

                'amount' => isset($transaction['outputs'][0]['value'])
                    ? $transaction['outputs'][0]['value'] / 100000000
                    : 0,

                'fee' => isset($transaction['fee'])
                    ? $transaction['fee'] / 100000000
                    : 0,

                'block_number' => $transaction['blockNumber'] ?? null,

                'status' => 'confirmed',

                'timestamp' => isset($transaction['time'])
                    ? date('Y-m-d H:i:s', $transaction['time'])
                    : null,

            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | USDT Transaction
        |--------------------------------------------------------------------------
        */

        if ($asset === 'USDT') {

            $transaction = $tatum->getUsdtTransaction($hash);

            if (!$transaction) {

                return response()->json([
                    'message' => 'Transaction not found.'
                ], 404);

            }

            return response()->json($transaction);

        }

        /*
        |--------------------------------------------------------------------------
        | Ethereum Transaction
        |--------------------------------------------------------------------------
        */


        $transaction = $tatum->getEthereumTransaction($hash);

        return response()->json([

            'asset' => 'ETH',

            'hash' => $transaction['transactionHash']
                ?? $transaction['hash']
                ?? null,

            'from' => $transaction['from'] ?? null,

            'to' => $transaction['to'] ?? null,

            'amount' => isset($transaction['value'])
                ? $transaction['value'] / 1000000000000000000
                : 0,

            'fee' => (
                ($transaction['gasUsed'] ?? 0)
                * ($transaction['gasPrice'] ?? 0)
            ) / 1000000000000000000,

            'block_number' => $transaction['blockNumber'] ?? null,

            'status' => isset($transaction['status'])
                ? ($transaction['status'] ? 'confirmed' : 'failed')
                : 'unknown',

            'timestamp' => $transaction['timestamp'] ?? null,

        ]);
    }
}
