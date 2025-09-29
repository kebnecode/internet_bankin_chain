// SPDX-License-Identifier: MIT
pragma solidity ^0.8.0;

/**
 * @title InternetBank
 * @dev A comprehensive banking smart contract with account management, transfers, and admin controls
 */
contract InternetBank {
    // State variables
    address public owner;
    uint256 public totalAccounts;
    
    // Account structure
    struct Account {
        uint256 balance;
        string accountName;
        bool isActive;
        uint256 createdAt;
        uint256 lastActive;
    }
    
    // Transaction structure
    struct Transaction {
        address from;
        address to;
        uint256 amount;
        string transactionType;
        uint256 timestamp;
        string description;
    }
    
    // Mappings
    mapping(address => Account) public accounts;
    mapping(address => uint256[]) public userTransactions;
    mapping(uint256 => Transaction) public transactions;
    mapping(address => bool) public isAdmin;
    
    // Events
    event AccountCreated(address indexed accountHolder, string accountName, uint256 timestamp);
    event Deposit(address indexed accountHolder, uint256 amount, uint256 timestamp);
    event Withdrawal(address indexed accountHolder, uint256 amount, uint256 timestamp);
    event Transfer(address indexed from, address indexed to, uint256 amount, uint256 timestamp);
    event AccountActivated(address indexed accountHolder, uint256 timestamp);
    event AccountDeactivated(address indexed accountHolder, uint256 timestamp);
    
    // Modifiers
    modifier onlyOwner() {
        require(msg.sender == owner, "Only owner can perform this action");
        _;
    }
    
    modifier onlyAdmin() {
        require(isAdmin[msg.sender] || msg.sender == owner, "Only admin can perform this action");
        _;
    }
    
    modifier accountExists(address accountHolder) {
        require(accounts[accountHolder].isActive, "Account does not exist");
        _;
    }
    
    modifier accountNotExists(address accountHolder) {
        require(!accounts[accountHolder].isActive, "Account already exists");
        _;
    }
    
    // Constructor
    constructor() {
        owner = msg.sender;
        isAdmin[owner] = true;
        totalAccounts = 0;
    }
    
    // Create a new account
    function createAccount(string memory _accountName) public accountNotExists(msg.sender) {
        accounts[msg.sender] = Account({
            balance: 0,
            accountName: _accountName,
            isActive: true,
            createdAt: block.timestamp,
            lastActive: block.timestamp
        });
        
        totalAccounts++;
        emit AccountCreated(msg.sender, _accountName, block.timestamp);
    }
    
    // Get account balance
    function getBalance(address _accountHolder) public view accountExists(_accountHolder) returns (uint256) {
        return accounts[_accountHolder].balance;
    }
    
    // Deposit funds
    function deposit() public payable accountExists(msg.sender) {
        require(msg.value > 0, "Deposit amount must be greater than 0");
        accounts[msg.sender].balance += msg.value;
        accounts[msg.sender].lastActive = block.timestamp;
        
        emit Deposit(msg.sender, msg.value, block.timestamp);
    }
    
    // Withdraw funds
    function withdraw(uint256 _amount) public accountExists(msg.sender) {
        require(_amount > 0, "Withdrawal amount must be greater than 0");
        require(accounts[msg.sender].balance >= _amount, "Insufficient balance");
        
        accounts[msg.sender].balance -= _amount;
        accounts[msg.sender].lastActive = block.timestamp;
        payable(msg.sender).transfer(_amount);
        
        emit Withdrawal(msg.sender, _amount, block.timestamp);
    }
    
    // Transfer funds to another account
    function transfer(address _to, uint256 _amount, string memory _description) public accountExists(msg.sender) accountExists(_to) {
        require(_amount > 0, "Transfer amount must be greater than 0");
        require(accounts[msg.sender].balance >= _amount, "Insufficient balance");
        
        accounts[msg.sender].balance -= _amount;
        accounts[_to].balance += _amount;
        accounts[msg.sender].lastActive = block.timestamp;
        accounts[_to].lastActive = block.timestamp;
        
        // Record transaction
        uint256 transactionId = userTransactions[msg.sender].length + userTransactions[_to].length;
        transactions[transactionId] = Transaction({
            from: msg.sender,
            to: _to,
            amount: _amount,
            transactionType: "Transfer",
            timestamp: block.timestamp,
            description: _description
        });
        
        userTransactions[msg.sender].push(transactionId);
        userTransactions[_to].push(transactionId);
        
        emit Transfer(msg.sender, _to, _amount, block.timestamp);
    }
    
    // Get user transaction history
    function getTransactionHistory(address _user) public view accountExists(_user) returns (Transaction[] memory) {
        uint256[] memory transactionIds = userTransactions[_user];
        Transaction[] memory userTransactionsHistory = new Transaction[](transactionIds.length);
        
        for (uint256 i = 0; i < transactionIds.length; i++) {
            userTransactionsHistory[i] = transactions[transactionIds[i]];
        }
        
        return userTransactionsHistory;
    }
    
    // Deactivate account
    function deactivateAccount() public accountExists(msg.sender) {
        accounts[msg.sender].isActive = false;
        emit AccountDeactivated(msg.sender, block.timestamp);
    }
    
    // Activate account
    function activateAccount() public accountNotExists(msg.sender) {
        accounts[msg.sender].isActive = true;
        accounts[msg.sender].lastActive = block.timestamp;
        emit AccountActivated(msg.sender, block.timestamp);
    }
    
    // Admin functions
    function addAdmin(address _newAdmin) public onlyOwner {
        isAdmin[_newAdmin] = true;
    }
    
    function removeAdmin(address _admin) public onlyOwner {
        isAdmin[_admin] = false;
    }
    
    // Get total accounts
    function getTotalAccounts() public view returns (uint256) {
        return totalAccounts;
    }
    
    // Get contract balance
    function getContractBalance() public view onlyOwner returns (uint256) {
        return address(this).balance;
    }
    
    // Emergency withdrawal by owner
    function emergencyWithdraw() public onlyOwner {
        payable(owner).transfer(address(this).balance);
    }
    
    // Fallback function to receive Ether
    receive() external payable {}
    
    // Function to check if account exists
    function accountIsActive(address _accountHolder) public view returns (bool) {
        return accounts[_accountHolder].isActive;
    }
}