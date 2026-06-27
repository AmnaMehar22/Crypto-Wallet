import fetch from "node-fetch";

const apiKey = process.argv[2];
const walletAddress = process.argv[3];
const contractAddress = process.argv[4];

const url = `https://eth-sepolia.g.alchemy.com/v2/${apiKey}`;

async function getTransfers(category) {

    const response = await fetch(url, {

        method: "POST",

        headers: {
            "Content-Type": "application/json"
        },

        body: JSON.stringify({

            id: 1,

            jsonrpc: "2.0",

            method: "alchemy_getAssetTransfers",

            params: [{

                fromBlock: "0x0",

                category: ["erc20"],

                contractAddresses: [
                    contractAddress
                ],

                withMetadata: true,

                excludeZeroValue: false,

                maxCount: "0x64",

                ...(category === "from"
                    ? { fromAddress: walletAddress }
                    : { toAddress: walletAddress })

            }]

        })

    });

    const json = await response.json();

    return json.result.transfers ?? [];

}

async function main() {

    const sent = await getTransfers("from");

    const received = await getTransfers("to");

    const history = [...sent, ...received]
    .sort(
        (a, b) =>
            new Date(b.metadata.blockTimestamp) -
            new Date(a.metadata.blockTimestamp)
    )
    .map(tx => ({

        asset: "USDT",

        type:
            tx.from.toLowerCase() === walletAddress.toLowerCase()
                ? "sent"
                : "received",

        hash: tx.hash,

        from: tx.from,

        to: tx.to,

        amount: tx.value,

        timestamp: tx.metadata?.blockTimestamp ?? null,

    }));

    console.log(
        JSON.stringify(history)
    );

}

main().catch(error => {

    console.error(error);

    process.exit(1);

});
