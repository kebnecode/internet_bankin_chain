<?php
require_once 'includes/config.php';

require_login();

// Get user information
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    redirect('login.php');
}

// Get recent transactions
$stmt = $pdo->prepare("SELECT t.*, u.account_number as recipient_account FROM transactions t LEFT JOIN users u ON t.to_user_id = u.id WHERE t.from_user_id = ? OR t.to_user_id = ? ORDER BY t.created_at DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
$transactions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <nav class="navbar">
                <a href="dashboard.php" class="logo">Internet<span>Bank</span></a>
                <ul class="nav-links">
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="transfer.php">Transfer</a></li>
                    <li><a href="transactions.php">Transactions</a></li>
                    <li>
                        <div class="wallet-info">
                            <img src="assets/metamask.svg" alt="MetaMask" class="metamask-logo">
                            <span class="wallet-address"><?php echo substr($user['ethereum_address'], 0, 6) . '...' . substr($user['ethereum_address'], -4); ?></span>
                        </div>
                    </li>
                    <li><a href="php/logout.php" class="btn btn-outline">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <section class="container">
        <div class="card balance-card">
            <h3>Account Balance</h3>
            <div class="balance-amount"><?php echo format_currency($user['account_balance']); ?></div>
            <p>Account Number: <?php echo $user['account_number']; ?></p>
            <div style="margin-top: 1rem;">
                <button id="depositBtn" class="btn" style="margin-right: 0.5rem;">
                    <i class="fas fa-arrow-down"></i> Deposit
                </button>
                <button id="withdrawBtn" class="btn btn-outline">
                    <i class="fas fa-arrow-up"></i> Withdraw
                </button>
            </div>
        </div>

        <div class="dashboard-grid">
            <div class="card">
                <h3 class="card-title">Quick Actions</h3>
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; margin-top: 1rem;">
                    <a href="transfer.php" class="btn btn-outline" style="text-align: center;">
                        <i class="fas fa-exchange-alt fa-2x"></i>
                        <p>Transfer Money</p>
                    </a>
                    <button id="connectWalletBtn" class="btn btn-outline" style="text-align: center;">
                        <i class="fas fa-wallet fa-2x"></i>
                        <p>Connect Wallet</p>
                    </button>
                </div>
            </div>

            <div class="card">
                <h3 class="card-title">Recent Transactions</h3>
                <?php if (count($transactions) > 0): ?>
                    <ul class="transaction-list">
                        <?php foreach ($transactions as $transaction): ?>
                            <li class="transaction-item">
                                <div class="transaction-details">
                                    <div>
                                        <?php if ($transaction['from_user_id'] == $_SESSION['user_id']): ?>
                                            <strong>Sent to <?php echo $transaction['recipient_account'] ?? 'N/A'; ?></strong>
                                        <?php else: ?>
                                            <strong>Received from <?php echo $transaction['from_user_id']; ?></strong>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <small><?php echo date('M j, Y g:i A', strtotime($transaction['created_at'])); ?></small>
                                    </div>
                                </div>
                                <div class="transaction-amount <?php echo ($transaction['from_user_id'] == $_SESSION['user_id']) ? 'negative' : 'positive'; ?>">
                                    <?php echo ($transaction['from_user_id'] == $_SESSION['user_id']) ? '-' : '+'; ?>
                                    <?php echo format_currency($transaction['amount']); ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>No recent transactions</p>
                <?php endif; ?>
                <div style="margin-top: 1rem;">
                    <a href="transactions.php" class="btn btn-outline btn-block">View All Transactions</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Deposit Modal -->
    <div id="depositModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Deposit Funds</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="depositForm">
                    <div class="form-group">
                        <label class="form-label">Amount</label>
                        <input type="number" step="0.01" min="0.01" class="form-control" id="depositAmount" placeholder="Enter amount" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Payment Method</label>
                        <select class="form-control" id="paymentMethod" required>
                            <option value="">Select payment method</option>
                            <option value="bank">Bank Transfer</option>
                            <option value="ethereum">Ethereum</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-block">Deposit</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Withdraw Modal -->
    <div id="withdrawModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Withdraw Funds</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="withdrawForm">
                    <div class="form-group">
                        <label class="form-label">Amount</label>
                        <input type="number" step="0.01" min="0.01" max="<?php echo $user['account_balance']; ?>" class="form-control" id="withdrawAmount" placeholder="Enter amount" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Withdrawal Method</label>
                        <select class="form-control" id="withdrawMethod" required>
                            <option value="">Select withdrawal method</option>
                            <option value="bank">Bank Transfer</option>
                            <option value="ethereum">Ethereum</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-block btn-danger">Withdraw</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div style="text-align: center; padding-top: 1rem; border-top: 1px solid #334155;">
                <p>&copy; 2025 InternetBank. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- Web3 and Ethereum Integration -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/web3/1.7.0/web3.min.js"></script>
    
    <script>
        // Modal functionality
        const depositModal = document.getElementById('depositModal');
        const withdrawModal = document.getElementById('withdrawModal');
        const depositBtn = document.getElementById('depositBtn');
        const withdrawBtn = document.getElementById('withdrawBtn');
        const closeButtons = document.querySelectorAll('.close-modal');
        
        depositBtn.addEventListener('click', () => {
            depositModal.style.display = 'flex';
        });
        
        withdrawBtn.addEventListener('click', () => {
            withdrawModal.style.display = 'flex';
        });
        
        closeButtons.forEach(button => {
            button.addEventListener('click', () => {
                depositModal.style.display = 'none';
                withdrawModal.style.display = 'none';
            });
        });
        
        window.addEventListener('click', (event) => {
            if (event.target === depositModal) {
                depositModal.style.display = 'none';
            }
            if (event.target === withdrawModal) {
                withdrawModal.style.display = 'none';
            }
        });
        
        // Handle deposit form submission
        document.getElementById('depositForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const amount = document.getElementById('depositAmount').value;
            const method = document.getElementById('paymentMethod').value;
            
            if (method === 'ethereum') {
                connectAndDeposit(amount);
            } else {
                Swal.fire({
                    icon: 'info',
                    title: 'Bank Transfer',
                    text: 'Bank transfer feature will be implemented in the full version.',
                    confirmButtonColor: '#2563eb'
                });
                depositModal.style.display = 'none';
            }
        });
        
        // Handle withdrawal form submission
        document.getElementById('withdrawForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const amount = document.getElementById('withdrawAmount').value;
            const method = document.getElementById('withdrawMethod').value;
            
            if (method === 'ethereum') {
                connectAndWithdraw(amount);
            } else {
                Swal.fire({
                    icon: 'info',
                    title: 'Bank Transfer',
                    text: 'Bank transfer feature will be implemented in the full version.',
                    confirmButtonColor: '#2563eb'
                });
                withdrawModal.style.display = 'none';
            }
        });
        
        // Connect MetaMask and deposit
        async function connectAndDeposit(amount) {
            if (typeof window.ethereum !== 'undefined') {
                try {
                    // Request account access
                    const accounts = await ethereum.request({ method: 'eth_requestAccounts' });
                    const account = accounts[0];
                    
                    // Initialize Web3
                    const web3 = new Web3(window.ethereum);
                    
                    // Convert amount to wei
                    const amountInWei = web3.utils.toWei(amount, 'ether');
                    
                    // Send transaction
                    const transactionParameters = {
                        nonce: '0x00',
                        gasPrice: '0x09184e72a000',
                        gasLimit: '0x2710',
                        to: '<?php echo CONTRACT_ADDRESS; ?>',
                        from: account,
                        value: amountInWei,
                        data: '0x'
                    };
                    
                    const txHash = await ethereum.request({
                        method: 'eth_sendTransaction',
                        params: [transactionParameters]
                    });
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Deposit Initiated',
                        text: 'Transaction submitted. Hash: ' + txHash.substring(0, 20) + '...',
                        confirmButtonColor: '#2563eb'
                    });
                    
                    depositModal.style.display = 'none';
                } catch (error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Transaction Failed',
                        text: error.message,
                        confirmButtonColor: '#2563eb'
                    });
                }
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'MetaMask Not Found',
                    text: 'Please install MetaMask to connect your wallet.',
                    confirmButtonColor: '#2563eb'
                });
            }
        }
        
        // Connect MetaMask and withdraw
        async function connectAndWithdraw(amount) {
            if (typeof window.ethereum !== 'undefined') {
                try {
                    // Request account access
                    const accounts = await ethereum.request({ method: 'eth_requestAccounts' });
                    const account = accounts[0];
                    
                    // Initialize Web3
                    const web3 = new Web3(window.ethereum);
                    
                    // Convert amount to wei
                    const amountInWei = web3.utils.toWei(amount, 'ether');
                    
                    // For demo purposes, we'll just show a success message
                    // In a real implementation, you would interact with your smart contract
                    Swal.fire({
                        icon: 'success',
                        title: 'Withdrawal Initiated',
                        text: 'Withdrawal request for ' + amount + ' ETH has been submitted.',
                        confirmButtonColor: '#2563eb'
                    });
                    
                    withdrawModal.style.display = 'none';
                } catch (error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Transaction Failed',
                        text: error.message,
                        confirmButtonColor: '#2563eb'
                    });
                }
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'MetaMask Not Found',
                    text: 'Please install MetaMask to connect your wallet.',
                    confirmButtonColor: '#2563eb'
                });
            }
        }
        
        // Connect wallet button
        document.getElementById('connectWalletBtn').addEventListener('click', async function() {
            if (typeof window.ethereum !== 'undefined') {
                try {
                    const accounts = await ethereum.request({ method: 'eth_requestAccounts' });
                    Swal.fire({
                        icon: 'success',
                        title: 'Wallet Connected',
                        text: 'Your wallet ' + accounts[0].substring(0, 10) + '... is now connected.',
                        confirmButtonColor: '#2563eb'
                    });
                } catch (error) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Connection Failed',
                        text: 'Could not connect to MetaMask. Please try again.',
                        confirmButtonColor: '#2563eb'
                    });
                }
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'MetaMask Not Found',
                    text: 'Please install MetaMask to connect your wallet.',
                    confirmButtonColor: '#2563eb'
                });
            }
        });
    </script>
</body>
</html>