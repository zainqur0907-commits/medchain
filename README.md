MedChain: Medicine Supply Chain on Blockchain

Counterfeit medicine is a serious problem in Pakistan. MedChain keeps a tamper-proof digital record of every medicine batch as it moves Manufacturer → Distributor → Pharmacy → Customer. Each hand-over is stored on the Ethereum Sepolia testnet and nobody can edit or delete it.

How it works
Smart contract (Solidity): defines roles (Admin, Manufacturer, Distributor, Pharmacy) and enforces the stage order, so no step can be skipped and only the right role can act.
Frontend (HTML + ethers.js + MetaMask): users sign transactions with their wallet to create, transfer and sell products, and anyone can verify a product by its ID.
PHP backend + SQLite: stores extra details (price, description, expiry) off-chain and reads the blockchain for verification. This is a hybrid design: the blockchain holds what must be trusted, the database holds the rest.
Browser (MetaMask) --signs--> Sepolia blockchain      (write, needs gas)
Browser ----------> PHP API --> SQLite                (extra details)
Browser ----------> PHP verify.php --> Sepolia        (read only, free)
Project structure
medchain/
├── contracts/MedChain.sol   smart contract
├── backend/
│   ├── config.php           RPC URL and contract address
│   ├── db.php               SQLite database
│   ├── chain.php            reads data from the blockchain
│   └── api/                 config.php, products.php, verify.php
└── frontend/
    ├── index.html           web interface
    └── abi.json             contract ABI
Setup

Requirements: MetaMask, Sepolia test ETH (from a faucet), PHP 8+ with curl and pdo_sqlite (included in XAMPP). No Composer needed.

Compile: open https://remix.ethereum.org, create MedChain.sol, paste the code from contracts/MedChain.sol, compile with Solidity 0.8.20 or higher.
Deploy: in "Deploy & run transactions" choose Injected Provider - MetaMask (Sepolia, Admin account), deploy MedChain, and copy the contract address.
Assign roles: with the Admin account call assignRole(address, role) where role is 1 = Manufacturer, 2 = Distributor, 3 = Pharmacy.
Configure backend: put the contract address in backend/config.php (CONTRACT_ADDRESS). RPC_URL can stay as the free public Sepolia RPC.
Run: from the project folder run php -S localhost:8000, then open http://localhost:8000/frontend/index.html (with XAMPP, place the folder in htdocs and open http://localhost/medchain/frontend/index.html).
Demo flow
Connect MetaMask as Admin and assign roles to the Manufacturer, Distributor and Pharmacy accounts.
As Manufacturer, create a product (name, batch number, location).
Transfer it Manufacturer → Distributor → Pharmacy, then Pharmacy marks it as sold.
Enter the product ID in Verify to see the full history timeline, read from the blockchain through the PHP API.
Common errors
Error	Meaning / fix
Wrong role for this action	Wrong account selected or role not assigned
insufficient funds	Account has no Sepolia ETH, use a faucet
Receiver must be a distributor	Assign the receiver a role first
"Product does not exist" on verify	Wrong ID or wrong CONTRACT_ADDRESS
CORS / fetch error	Do not open with file://, use the php -S URL
Future work

QR code on every package, product images on IPFS, temperature sensors (IoT), and deployment on Ethereum mainnet or a Layer-2 network.
