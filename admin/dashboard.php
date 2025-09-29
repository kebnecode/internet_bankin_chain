<?php
require_once '../includes/config.php';

require_admin_login();

// Get admin information
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();

if (!$admin) {
    session_destroy();
    redirect('login.php');
}

// Get statistics
$totalUsersStmt = $pdo->query("SELECT COUNT(*) as count FROM users");
$totalUsers = $totalUsersStmt->fetch()['count'];

$totalTransactionsStmt = $pdo->query("SELECT COUNT(*) as count FROM transactions");
$totalTransactions = $totalTransactionsStmt->fetch()['count'];

$totalAmountStmt = $pdo->query("SELECT SUM(account_balance) as total FROM users");
$totalAmount = $totalAmountStmt->fetch()['total'] ?? 0;

// Get recent users
$recentUsersStmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC LIMIT 5");
$recentUsers = $recentUsersStmt->fetchAll();

// Get recent transactions
$recentTransactionsStmt = $pdo->query("SELECT t.*, u.account_number as sender_account, u2.account_number as recipient_account FROM transactions t LEFT JOIN users u ON t.from_user_id = u.id LEFT JOIN users u2 ON t.to_user_id = u2.id ORDER BY t.created_at DESC LIMIT 5");
$recentTransactions = $recentTransactionsStmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <nav class="navbar">
                <a href="dashboard.php" class="logo">Internet<span>Bank</span> Admin</a>
                <ul class="nav-links">
                    <li><a href="dashboard.php">Dashboard</a></li>
                    <li><a href="users.php">Users</a></li>
                    <li><a href="transactions.php">Transactions</a></li>
                    <li>
                        <button id="connectWalletBtn" class="btn connect-wallet-btn">
                            <img src="../assets/metamask.svg" alt="MetaMask" class="metamask-logo">
                            <span>Connect Wallet</span>
                        </button>
                    </li>
                    <li><a href="../php/logout.php" class="btn btn-outline">Logout</a></li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <section class="container">
        <h1 style="margin-bottom: 1.5rem;">Admin Dashboard</h1>
        
        <!-- Stats Cards -->
        <div class="dashboard-grid">
            <div class="card">
                <h3 class="card-title">Total Users</h3>
                <div class="balance-amount" style="font-size: 2rem;"><?php echo $totalUsers; ?></div>
                <i class="fas fa-users fa-2x" style="color: var(--primary-color);"></i>
            </div>
            
            <div class="card">
                <h3 class="card-title">Total Transactions</h3>
                <div class="balance-amount" style="font-size: 2rem;"><?php echo $totalTransactions; ?></div>
                <i class="fas fa-exchange-alt fa-2x" style="color: var(--primary-color);"></i>
            </div>
            
            <div class="card">
                <h3 class="card-title">Total Balance</h3>
                <div class="balance-amount" style="font-size: 2rem;"><?php echo format_currency($totalAmount); ?></div>
                <i class="fas fa-wallet fa-2x" style="color: var(--primary-color);"></i>
            </div>
        </div>
        
        <!-- Recent Activity -->
        <div class="dashboard-grid">
            <div class="card">
                <h3 class="card-title">Recent Users</h3>
                <?php if (count($recentUsers) > 0): ?>
                    <ul class="transaction-list">
                        <?php foreach ($recentUsers as $user): ?>
                            <li class="transaction-item">
                                <div class="transaction-details">
                                    <div><strong><?php echo $user['full_name']; ?></strong></div>
                                    <div><small><?php echo $user['email']; ?></small></div>
                                </div>
                                <div>
                                    <?php echo $user['account_status'] == 'active' ? 'Active' : 'Inactive'; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <p>No recent users</p>
                <?php endif; ?>
                <div style="margin-top: 1rem;">
                    <a href="users.php" class="btn btn-outline btn-block">View All Users</a>
                </div>
            </div>
            
            <div class="card">
                <h3 class="card-title">Recent Transactions</h3>
                <?php if (count($recentTransactions) > 0): ?>
                    <ul class="transaction-list">
                        <?php foreach ($recentTransactions as $transaction): ?>
                            <li class="transaction-item">
                                <div class="transaction-details">
                                    <div>
                                        <strong>
                                            <?php 
                                            if ($transaction['transaction_type'] == 'deposit') {
                                                echo 'Deposit';
                                            } elseif ($transaction['transaction_type'] == 'withdrawal') {
                                                echo 'Withdrawal';
                                            } elseif ($transaction['transaction_type'] == 'transfer') {
                                                echo 'Transfer';
                                            } elseif ($transaction['transaction_type'] == 'ethereum_deposit') {
                                                echo 'ETH Deposit';
                                            } elseif ($transaction['transaction_type'] == 'ethereum_withdrawal') {
                                                echo 'ETH Withdrawal';
                                            }
                                            ?>
                                        </strong>
                                    </div>
                                    <div>
                                        <small><?php echo date('M j, Y g:i A', strtotime($transaction['created_at'])); ?></small>
                                    </div>
                                </div>
                                <div class="transaction-amount <?php echo ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'ethereum_deposit' || ($transaction['transaction_type'] == 'transfer' && $transaction['to_user_id'])) ? 'positive' : 'negative'; ?>">
                                    <?php 
                                    if ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'ethereum_deposit' || ($transaction['transaction_type'] == 'transfer' && $transaction['to_user_id'])) {
                                        echo '+';
                                    } else {
                                        echo '-';
                                    }
                                    echo format_currency($transaction['amount']); 
                                    ?>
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
        // Connect MetaMask wallet
        document.getElementById('connectWalletBtn').addEventListener('click', async function() {
            if (typeof window.ethereum !== 'undefined') {
                try {
                    // Request account access
                    const accounts = await ethereum.request({ method: 'eth_requestAccounts' });
                    
                    Swal.fire({
                        icon: 'success',
                        title: 'Wallet Connected',
                        text: 'Your Ethereum wallet has been connected successfully!',
                        confirmButtonColor: '#2563eb'
                    }).then(() => {
                        // Update button to show connected wallet
                        const btn = document.getElementById('connectWalletBtn');
                        btn.innerHTML = '<img src="../assets/metamask.svg" alt="MetaMask" class="metamask-logo"><span class="wallet-address">' + accounts[0].substring(0, 6) + '...' + accounts[0].substring(accounts[0].length - 4) + '</span>';
                        btn.classList.add('wallet-info');
                        btn.classList.remove('connect-wallet-btn');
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