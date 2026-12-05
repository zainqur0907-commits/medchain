// SPDX-License-Identifier: MIT
pragma solidity ^0.8.20;

/// @title MedChain - Medicine Supply Chain Tracker
/// @notice Manufacturer -> Distributor -> Pharmacy -> Sold
/// Analogy: har medicine ke dabbe ke saath aik "digital register" hai jisme
/// har haath badalne ki entry ho jati hai, aur koi entry mita nahi sakta.
contract MedChain {
    // ---------- Roles ----------
    enum Role { None, Manufacturer, Distributor, Pharmacy }

    // ---------- Product stages ----------
    enum Stage { Manufactured, WithDistributor, AtPharmacy, Sold }

    struct Product {
        uint256 id;
        string name;
        string batchNo;
        address manufacturer;
        address currentOwner;
        Stage stage;
        uint256 createdAt;
    }

    struct HistoryItem {
        Stage stage;
        address actor;
        string location;
        uint256 time;
    }

    address public admin;
    uint256 public productCount;

    mapping(address => Role) public roles;
    mapping(uint256 => Product) private products;
    mapping(uint256 => HistoryItem[]) private histories;

    // ---------- Events (frontend / PHP inhein sun sakte hain) ----------
    event RoleAssigned(address indexed user, Role role);
    event ProductCreated(uint256 indexed id, string name, string batchNo, address indexed manufacturer);
    event ProductTransferred(uint256 indexed id, address indexed from, address indexed to, Stage stage);
    event ProductSold(uint256 indexed id, address indexed pharmacy);

    // ---------- Modifiers ----------
    modifier onlyAdmin() {
        require(msg.sender == admin, "Only admin");
        _;
    }

    modifier onlyRole(Role r) {
        require(roles[msg.sender] == r, "Wrong role for this action");
        _;
    }

    modifier productExists(uint256 id) {
        require(id > 0 && id <= productCount, "Product does not exist");
        _;
    }

    constructor() {
        admin = msg.sender;
    }

    // ---------- Admin ----------
    function assignRole(address user, Role role) external onlyAdmin {
        require(user != address(0), "Bad address");
        roles[user] = role;
        emit RoleAssigned(user, role);
    }

    // ---------- Step 1: Manufacturer banata hai ----------
    function createProduct(
        string calldata name,
        string calldata batchNo,
        string calldata location
    ) external onlyRole(Role.Manufacturer) returns (uint256) {
        productCount++;
        uint256 id = productCount;

        products[id] = Product({
            id: id,
            name: name,
            batchNo: batchNo,
            manufacturer: msg.sender,
            currentOwner: msg.sender,
            stage: Stage.Manufactured,
            createdAt: block.timestamp
        });

        histories[id].push(HistoryItem(Stage.Manufactured, msg.sender, location, block.timestamp));

        emit ProductCreated(id, name, batchNo, msg.sender);
        return id;
    }

    // ---------- Step 2 & 3: agle bande ko dena ----------
    // Manufacturer -> Distributor, Distributor -> Pharmacy
    function transferProduct(
        uint256 id,
        address to,
        string calldata location
    ) external productExists(id) {
        Product storage p = products[id];
        require(p.currentOwner == msg.sender, "You do not own this product");

        if (p.stage == Stage.Manufactured) {
            require(roles[msg.sender] == Role.Manufacturer, "Only manufacturer");
            require(roles[to] == Role.Distributor, "Receiver must be a distributor");
            p.stage = Stage.WithDistributor;
        } else if (p.stage == Stage.WithDistributor) {
            require(roles[msg.sender] == Role.Distributor, "Only distributor");
            require(roles[to] == Role.Pharmacy, "Receiver must be a pharmacy");
            p.stage = Stage.AtPharmacy;
        } else {
            revert("Cannot transfer at this stage");
        }

        address from = p.currentOwner;
        p.currentOwner = to;
        histories[id].push(HistoryItem(p.stage, to, location, block.timestamp));

        emit ProductTransferred(id, from, to, p.stage);
    }

    // ---------- Step 4: Pharmacy customer ko bech deti hai ----------
    function markSold(uint256 id, string calldata location)
        external
        productExists(id)
        onlyRole(Role.Pharmacy)
    {
        Product storage p = products[id];
        require(p.currentOwner == msg.sender, "You do not own this product");
        require(p.stage == Stage.AtPharmacy, "Not at pharmacy stage");

        p.stage = Stage.Sold;
        histories[id].push(HistoryItem(Stage.Sold, msg.sender, location, block.timestamp));

        emit ProductSold(id, msg.sender);
    }

    // ---------- Read functions (free, gas nahi lagta) ----------
    // Simple types return kiye hain taake PHP (web3.php) aasani se decode kar sake.
    function getProduct(uint256 id)
        external
        view
        productExists(id)
        returns (
            uint256,
            string memory,
            string memory,
            address,
            address,
            uint8,
            uint256
        )
    {
        Product storage p = products[id];
        return (p.id, p.name, p.batchNo, p.manufacturer, p.currentOwner, uint8(p.stage), p.createdAt);
    }

    function getHistoryCount(uint256 id) external view productExists(id) returns (uint256) {
        return histories[id].length;
    }

    function getHistoryItem(uint256 id, uint256 index)
        external
        view
        productExists(id)
        returns (uint8, address, string memory, uint256)
    {
        require(index < histories[id].length, "Bad index");
        HistoryItem storage h = histories[id][index];
        return (uint8(h.stage), h.actor, h.location, h.time);
    }
}
