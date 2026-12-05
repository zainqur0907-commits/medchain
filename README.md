# MedChain — Medicine Supply Chain on Blockchain

**Idea:** Pakistan me jaali (fake) dawaiyan aik bara masla hain. Is project me har dawai ke dabbe ka
"digital register" blockchain par hota hai: Manufacturer → Distributor → Pharmacy → Customer.
Har haath badalne ki entry ban jati hai aur koi usay mita ya badal nahi sakta.

> Analogy: Blockchain = aisi copybook jo hazaron computers ke paas hai. Jo likh gaya, wo sab ko nazar
> aata hai aur mita nahi sakte. Smart contract = us copybook ke qaide ("sirf manufacturer naya item likh sakta hai").

## Project ka structure
```
medchain/
├── contracts/MedChain.sol     <- smart contract (Remix me paste karna hai)
├── backend/                   <- PHP backend
│   ├── config.php             <- RPC URL + contract address yahan daalo
│   ├── db.php                 <- SQLite database
│   ├── chain.php              <- PHP se blockchain padhna
│   └── api/ (config.php, products.php, verify.php)
└── frontend/
    ├── index.html             <- website (MetaMask + ethers.js)
    └── abi.json               <- contract ka "manual" (frontend ko chahiye)
```

## Poora flow (ek nazar me)
```
Browser (index.html) --MetaMask se sign--> Sepolia blockchain   (likhna: gas lagta hai)
Browser --------------------------------> PHP API --> SQLite     (extra details: price, expiry)
Browser --> PHP verify.php --> Sepolia (sirf padhna, free)       (verify karna)
```
**Kyun do jagah data?** Blockchain par likhna mehnga hai, is liye sirf zaroori cheezein (naam, batch, owner, history)
wahan hain. Baqi (price, description) PHP database me. Yehi real projects me hota hai.

---
## Step 1 — MetaMask aur Sepolia ETH
1. MetaMask extension install karo, wallet banao, **seed phrase kisi ko mat batao**.
2. MetaMask me "Show test networks" on karo aur **Sepolia** select karo.
3. Test ETH (faucet) lo — koi aik: Google Cloud Web3 Sepolia faucet, Alchemy Sepolia faucet,
   ya Infura Sepolia faucet (naam search karo). Wallet address paste karo, 1-2 minute me ETH aa jata hai.
4. Testing ke liye **3-4 accounts** banao (MetaMask → Add account): Admin, Manufacturer, Distributor, Pharmacy.
   Har account ko thora sa faucet ETH chahiye (gas ke liye). Faucet limit ho to Admin se
   "Send" kar do (0.01 ETH kaafi hai).

## Step 2 — Remix me contract compile
1. https://remix.ethereum.org kholo.
2. `contracts` folder me nayi file `MedChain.sol` banao, `contracts/MedChain.sol` ka poora code paste karo.
3. Left me "Solidity compiler" tab → Compiler version **0.8.20 ya usse upar** → **Compile MedChain.sol**.
   Green tick aana chahiye.

## Step 3 — Sepolia par deploy
1. "Deploy & run transactions" tab.
2. **Environment: "Injected Provider - MetaMask"** (MetaMask popup me *Admin* account connect karo).
3. Contract dropdown me **MedChain** → **Deploy** → MetaMask me Confirm.
4. Neeche "Deployed Contracts" me address aayega. **Copy** karo (0x...). Yehi contract address hai.
5. Sepolia explorer (sepolia.etherscan.io) par address search karke dekho — aapka contract live hai.

## Step 4 — Remix me contract test karo (website se pehle)
Isi account (Admin) se:
1. `assignRole` → `user` = Manufacturer account ka address, `role` = **1** → transact.
   (1 = Manufacturer, 2 = Distributor, 3 = Pharmacy). Isi tarah Distributor ko 2, Pharmacy ko 3.
2. MetaMask me **Manufacturer account** select karo (Remix account change dikhata hai) →
   `createProduct("Panadol","B-101","Karachi")`.
3. `getProduct(1)` call karo — data wapas aayega.
4. `transferProduct(1, <distributor address>, "Hyderabad")` → phir Distributor account se
   `transferProduct(1, <pharmacy address>, "Latifabad")` → phir Pharmacy se `markSold(1,"Shop 5")`.
5. `getHistoryCount(1)` = 4 hona chahiye. Galat role se try karo — transaction revert hogi (ye security hai!).

## Step 5 — PHP backend chalao
1. PHP 8+ chahiye (XAMPP me hota hai, ya `php -v` check karo). **Composer ki zaroorat nahi.**
   `curl` extension on honi chahiye (XAMPP me default on) aur `pdo_sqlite` (XAMPP me default on).
2. `backend/config.php` kholo:
   - `CONTRACT_ADDRESS` = Step 3 wala address.
   - `RPC_URL` = jo hai wahi rehne do (free public Sepolia RPC), ya Alchemy/Infura ki apni key wali URL.
3. Terminal me **medchain ke main folder** me jao aur:
   ```
   php -S localhost:8000
   ```
4. Browser me kholo: **http://localhost:8000/frontend/index.html**
   (XAMPP use karo to folder `htdocs/medchain` me rakho aur http://localhost/medchain/frontend/index.html kholo.)

## Step 6 — Website se poora demo
1. **Connect MetaMask** (Admin account) → role section me Manufacturer/Distributor/Pharmacy ko role do.
2. MetaMask me Manufacturer account select karo, page refresh, connect → **Create product** form bharo.
   Product ID screen par dikhegi.
3. **Transfer** (Manufacturer → Distributor), phir Distributor se (→ Pharmacy), phir Pharmacy se **Mark as Sold**.
4. **Verify** box me ID daalo — ye PHP ke zariye blockchain padhta hai aur poori timeline dikhata hai.

## Common errors
| Error | Matlab / hal |
|---|---|
| `Wrong role for this action` | Galat account select hai ya role assign nahi hua |
| `insufficient funds` | Us account me Sepolia ETH nahi, faucet se lo |
| `Receiver must be a distributor` | Receiver ko pehle `assignRole` se role do |
| Verify me "Product does not exist" | ID galat ya CONTRACT_ADDRESS galat |
| Page par CORS / fetch error | `file://` se mat kholo, `php -S` wala URL use karo |

## Presentation ke liye points
- Problem: fake dawaiyan; solution: tamper-proof history.
- Smart contract ke 3 roles + stage rules (koi step skip nahi kar sakta).
- Hybrid design: blockchain (trust) + PHP/SQLite (extra data).
- Future work: QR code har dabbe par, IPFS par images, temperature sensors (IoT), Ethereum mainnet/Layer-2.
