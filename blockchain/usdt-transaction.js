import fetch from "node-fetch";
import { ethers } from "ethers";

const apiKey = process.argv[2];
const txHash = process.argv[3];

const url = `https://eth-sepolia.g.alchemy.com/v2/${apiKey}`;

const abi = [
    "function transfer(address to, uint256 amount)"
];

const iface = new ethers.Interface(abi);

async function main() {

    const response = await fetch(url, {

        method: "POST",

        headers: {
            "Content-Type": "application/json",
        },

        body: JSON.stringify({

            id: 1,

            jsonrpc: "2.0",

            method: "eth_getTransactionByHash",

            params: [txHash]

        })

    });

    const json = await response.json();

    const tx = json.result;

    if (!tx) {
        console.log(JSON.stringify(null));
        return;
    }

    const decoded = iface.parseTransaction({
        data: tx.input,
        value: tx.value
    });

    console.log(JSON.stringify({

        asset: "USDT",

        hash: tx.hash,

        from: tx.from,

        to: decoded.args.to,

        amount: ethers.formatUnits(
            decoded.args.amount,
            6
        ),

        gasPrice: ethers.formatUnits(
            tx.gasPrice,
            "gwei"
        ),

        gasLimit: tx.gas,

        blockNumber: parseInt(
            tx.blockNumber,
            16
        ),

        status: "confirmed"

    }));

}

main().catch(error => {

    console.error(error);

    process.exit(1);

});
