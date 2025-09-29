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

// Get all transactions
$stmt = $pdo->prepare("SELECT t.*, u.account_number as recipient_account, u2.account_number as sender_account FROM transactions t LEFT JOIN users u ON t.to_user_id = u.id LEFT JOIN users u2 ON t.from_user_id = u2.id WHERE t.from_user_id = ? OR t.to_user_id = ? ORDER BY t.created_at DESC");
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
$transactions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaction History - <?php echo SITE_NAME; ?></title>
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
        <div class="card">
            <h2 class="card-title">Transaction History</h2>
            
            <?php if (count($transactions) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Description</th>
                                <th>Account</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $transaction): ?>
                                <tr>
                                    <td><?php echo date('M j, Y', strtotime($transaction['created_at'])); ?></td>
                                    <td>
                                        <?php 
                                        if ($transaction['transaction_type'] == 'deposit') {
                                            echo 'Deposit';
                                        } elseif ($transaction['transaction_type'] == 'withdrawal') {
                                            echo 'Withdrawal';
                                        } elseif ($transaction['transaction_type'] == 'transfer') {
                                            if ($transaction['from_user_id'] == $_SESSION['user_id']) {
                                                echo 'Sent';
                                            } else {
                                                echo 'Received';
                                            }
                                        } elseif ($transaction['transaction_type'] == 'ethereum_deposit') {
                                            echo 'ETH Deposit';
                                        } elseif ($transaction['transaction_type'] == 'ethereum_withdrawal') {
                                            echo 'ETH Withdrawal';
                                        }
                                        ?>
                                    </td>
                                    <td><?php echo $transaction['description'] ?? 'N/A'; ?></td>
                                    <td>
                                        <?php 
                                        if ($transaction['transaction_type'] == 'transfer') {
                                            if ($transaction['from_user_id'] == $_SESSION['user_id']) {
                                                echo $transaction['recipient_account'] ?? 'N/A';
                                            } else {
                                                echo $transaction['sender_account'] ?? 'N/A';
                                            }
                                        } else {
                                            echo 'N/A';
                                        }
                                        ?>
                                    </td>
                                    <td class="<?php echo ($transaction['from_user_id'] == $_SESSION['user_id'] && $transaction['transaction_type'] == 'transfer') ? 'transaction-amount negative' : 'transaction-amount positive'; ?>">
                                        <?php 
                                        if ($transaction['from_user_id'] == $_SESSION['user_id'] && $transaction['transaction_type'] == 'transfer') {
                                            echo '-';
                                        } elseif ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'ethereum_deposit') {
                                            echo '+';
                                        } elseif ($transaction['transaction_type'] == 'withdrawal' || $transaction['transaction_type'] == 'ethereum_withdrawal') {
                                            echo '-';
                                        } elseif ($transaction['to_user_id'] == $_SESSION['user_id']) {
                                            echo '+';
                                        }
                                        echo format_currency($transaction['amount']); 
                                        ?>
                                    </td>
                                    <td>
                                        <span class="status-badge <?php echo $transaction['status']; ?>">
                                            <?php 
                                            echo ucfirst($transaction['status']); 
                                            ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>No transactions found.</p>
            <?php endif; ?>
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
    
    <style>
        .status-badge {
            padding: 0.25rem 0.5rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .status-badge.completed {
            background-color: #d1fae5;
            color: #065f46;
        }
        
        .status-badge.pending {
            background-color: #fef3c7;
            color: #92400e;
        }
        
        .status-badge.failed {
            background-color: #fee2e2;
            color: #991b1b;
        }
        
        .table-responsive {
            overflow-x: auto;
        }
    </style>
</body>
</html>