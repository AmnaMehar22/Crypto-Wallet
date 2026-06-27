import { ethers } from "ethers";

const rpcUrl = process.argv[2];
const contractAddress = process.argv[3];
const privateKey = process.argv[4];
const receiver = process.argv[5];
const amount = process.argv[6];

const provider = new ethers.JsonRpcProvider(rpcUrl);

const formattedPrivateKey = privateKey.startsWith("0x")
    ? privateKey
    : "0x" + privateKey;

const wallet = new ethers.Wallet(
    formattedPrivateKey,
    provider
);

const abi = [
    "function transfer(address to,uint256 amount) returns(bool)"
];

const contract = new ethers.Contract(
    contractAddress,
    abi,
    wallet
);

async function main() {

    const tx = await contract.transfer(
        receiver,
        ethers.parseUnits(amount, 6)
    );

    await tx.wait();

    console.log(
        JSON.stringify({
            success: true,
            txId: tx.hash
        })
    );

}

main().catch(error => {

    console.log(
        JSON.stringify({
            success: false,
            message: error.message
        })
    );

});
