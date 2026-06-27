<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;

class TatumService
{
    protected string $baseUrl = 'https://api.tatum.io';

    protected function headers(): array
    {
        return [
            'x-api-key' => env('TATUM_API_KEY'),
            'Accept' => 'application/json',
        ];
    }

    public function createEthereumWallet()
    {
        return Http::withHeaders($this->headers())
            ->get("{$this->baseUrl}/v3/ethereum/wallet")
            ->json();
    }

    public function generateEthereumAddress(string $xpub, int $index = 0)
    {
        return Http::withHeaders($this->headers())
            ->get("{$this->baseUrl}/v3/ethereum/address/{$xpub}/{$index}")
            ->json();
    }
    public function createBitcoinWallet()
    {
        return Http::withHeaders($this->headers())
            ->get("{$this->baseUrl}/v3/bitcoin/wallet")
            ->json();
    }

    public function generateBitcoinAddress(string $xpub, int $index = 0)
    {
        return Http::withHeaders($this->headers())
            ->get("{$this->baseUrl}/v3/bitcoin/address/{$xpub}/{$index}")
            ->json();
    }

    public function getEthereumBalance(string $address)
{
    return Http::withHeaders($this->headers())
        ->get("{$this->baseUrl}/v3/ethereum/account/balance/{$address}")
        ->json();
}

public function getBitcoinBalance(string $address)
{
    return Http::withHeaders($this->headers())
        ->get("{$this->baseUrl}/v3/bitcoin/address/balance/{$address}")
        ->json();
}

public function generateEthereumPrivateKey(string $mnemonic, int $index = 0)
{
    return Http::withHeaders($this->headers())
        ->post("{$this->baseUrl}/v3/ethereum/wallet/priv", [
            'mnemonic' => $mnemonic,
            'index' => $index,
        ])
        ->json();
}

public function getEthereumNonce(string $address)
{
    return Http::withHeaders($this->headers())
        ->get("{$this->baseUrl}/v3/ethereum/transaction/count/{$address}")
        ->json();
}

public function sendEthereumTransaction(
    string $to,
    string $amount,
    string $privateKey,
    int $nonce
)
{
    return Http::withHeaders($this->headers())
        ->post("{$this->baseUrl}/v3/ethereum/transaction", [
            'to' => $to,
            'currency' => 'ETH',
            'amount' => $amount,
            'fee' => [
                'gasLimit' => '21000',
                'gasPrice' => '20',
            ],
            'nonce' => $nonce,
            'fromPrivateKey' => $privateKey,
        ])
        ->json();
}

public function getEthereumTransactions(string $address)
{
    return Http::withHeaders($this->headers())
        ->get("{$this->baseUrl}/v3/ethereum/account/transaction/{$address}", [
            'pageSize' => 50,
        ])
        ->json();
}

public function generateBitcoinPrivateKey(string $mnemonic, int $index = 0)
{
    return Http::withHeaders($this->headers())
        ->post("{$this->baseUrl}/v3/bitcoin/wallet/priv", [
            'mnemonic' => $mnemonic,
            'index' => $index,
        ])
        ->json();
}

public function sendBitcoinTransaction(
    string $fromAddress,
    string $toAddress,
    string $amount,
    string $privateKey
)
{
    return Http::withHeaders($this->headers())
        ->post("{$this->baseUrl}/v3/bitcoin/transaction", [

            'fromAddress' => [
                [
                    'address' => $fromAddress,
                    'privateKey' => $privateKey,
                ]
            ],

            'to' => [
                [
                    'address' => $toAddress,
                    'value' => (float) $amount,
                ]
            ],

            // NEW
            'changeAddress' => $fromAddress,

            // NEW
            'fee' => '0.000005',

        ])
        ->json();
}

public function getBitcoinTransactions(string $address)
{
    return Http::withHeaders($this->headers())
        ->get("{$this->baseUrl}/v3/bitcoin/transaction/address/{$address}", [
            'pageSize' => 50,
        ])
        ->json();
}

public function getUsdtBalance(string $address)
{
    $response = Http::withHeaders($this->headers())
        ->get(
            "{$this->baseUrl}/v3/blockchain/token/balance/ETH/" .
            env('USDT_CONTRACT_ADDRESS') .
            "/{$address}"
        )
        ->json();

    return [
        'balance' => isset($response['balance'])
            ? ((float) $response['balance']) / 1000000
            : 0,
    ];
}

public function getEthereumTransaction(string $hash)
{
    return Http::withHeaders($this->headers())
        ->get("{$this->baseUrl}/v3/ethereum/transaction/{$hash}")
        ->json();
}

public function getBitcoinTransaction(string $hash)
{
    return Http::withHeaders($this->headers())
        ->get("{$this->baseUrl}/v3/bitcoin/transaction/{$hash}")
        ->json();
}

public function sendUsdtTransaction(
    string $privateKey,
    string $to,
    string $amount
)
{
    $formattedPrivateKey = str_starts_with($privateKey, '0x')
        ? $privateKey
        : '0x' . $privateKey;

    $process = new Process([
        '/usr/local/bin/node',
        base_path('blockchain/transfer-usdt.js'),
        env('ALCHEMY_RPC_URL'),
        env('USDT_CONTRACT_ADDRESS'),
        $formattedPrivateKey,
        $to,
        $amount,
    ]);
    $process->run();

if (!$process->isSuccessful()) {
    return [
        'success' => false,
        'message' => $process->getErrorOutput(),
    ];
}

return json_decode(
    $process->getOutput(),
    true
);
}
public function getUsdtTransactions(string $address)
{
    $process = new Process([
        '/usr/local/bin/node',
        base_path('blockchain/usdt-history.js'),
        env('ALCHEMY_API_KEY'),
        $address,
        env('USDT_CONTRACT_ADDRESS'),
    ]);

    $process->run();

    if (!$process->isSuccessful()) {
        return [];
    }

    return json_decode(
        $process->getOutput(),
        true
    );
}
public function getUsdtTransaction(string $hash)
{
    $process = new Process([
        '/usr/local/bin/node',
        base_path('blockchain/usdt-transaction.js'),
        env('ALCHEMY_API_KEY'),
        $hash,
    ]);

    $process->run();

    if (!$process->isSuccessful()) {
        return null;
    }

    return json_decode(
        $process->getOutput(),
        true
    );
}

}


