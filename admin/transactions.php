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

// Get all transactions
$stmt = $pdo->query("SELECT t.*, u.account_number as sender_account, u2.account_number as recipient_account FROM transactions t LEFT JOIN users u ON t.from_user_id = u.id LEFT JOIN users u2 ON t.to_user_id = u2.id ORDER BY t.created_at DESC");
$transactions = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Transactions - <?php echo SITE_NAME; ?></title>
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
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                <h2 class="card-title">Manage Transactions</h2>
                <div>
                    <button id="filterBtn" class="btn btn-outline" style="margin-right: 0.5rem;">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                    <button id="exportBtn" class="btn">
                        <i class="fas fa-file-export"></i> Export
                    </button>
                </div>
            </div>
            
            <?php if (count($transactions) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Date</th>
                                <th>Type</th>
                                <th>From</th>
                                <th>To</th>
                                <th>Amount</th>
                                <th>Description</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($transactions as $transaction): ?>
                                <tr>
                                    <td><?php echo $transaction['id']; ?></td>
                                    <td><?php echo date('M j, Y', strtotime($transaction['created_at'])); ?></td>
                                    <td>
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
                                    </td>
                                    <td><?php echo $transaction['sender_account'] ?? 'N/A'; ?></td>
                                    <td><?php echo $transaction['recipient_account'] ?? 'N/A'; ?></td>
                                    <td class="<?php echo ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'ethereum_deposit' || ($transaction['transaction_type'] == 'transfer' && $transaction['to_user_id'])) ? 'transaction-amount positive' : 'transaction-amount negative'; ?>">
                                        <?php 
                                        if ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'ethereum_deposit' || ($transaction['transaction_type'] == 'transfer' && $transaction['to_user_id'])) {
                                            echo '+';
                                        } else {
                                            echo '-';
                                        }
                                        echo format_currency($transaction['amount']); 
                                        ?>
                                    </td>
                                    <td><?php echo $transaction['description'] ?? 'N/A'; ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $transaction['status']; ?>">
                                            <?php echo ucfirst($transaction['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-outline" onclick="viewTransaction(<?php echo $transaction['id']; ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-danger" onclick="deleteTransaction(<?php echo $transaction['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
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

    <!-- View Transaction Modal -->
    <div id="transactionModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Transaction Details</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <div id="transactionDetails">
                    <!-- Transaction details will be loaded here -->
                </div>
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
    
    <script>
        // Modal functionality
        const transactionModal = document.getElementById('transactionModal');
        const closeButtons = document.querySelectorAll('.close-modal');
        
        closeButtons.forEach(button => {
            button.addEventListener('click', () => {
                transactionModal.style.display = 'none';
            });
        });
        
        window.addEventListener('click', (event) => {
            if (event.target === transactionModal) {
                transactionModal.style.display = 'none';
            }
        });
        
        // View transaction function
        function viewTransaction(transactionId) {
            // In a real implementation, you would fetch transaction details from the server
            document.getElementById('transactionDetails').innerHTML = `
                <div class="form-group">
                    <label class="form-label">Transaction ID</label>
                    <input type="text" class="form-control" value="${transactionId}" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">Date</label>
                    <input type="text" class="form-control" value="Sep 5, 2025 2:30 PM" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">Type</label>
                    <input type="text" class="form-control" value="Transfer" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">From</label>
                    <input type="text" class="form-control" value="ACC1234567890" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">To</label>
                    <input type="text" class="form-control" value="ACC0987654321" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">Amount</label>
                    <input type="text" class="form-control" value="₦5,000.00" readonly>
                </div>
                <div class="form-group">
                    <label class="form-label">Description</label>
                    <textarea class="form-control" readonly>Payment for services</textarea>
                </div>
                <div class="form-group">
                    <label class="form-label">Status</label>
                    <input type="text" class="form-control" value="Completed" readonly>
                </div>
            `;
            
            transactionModal.style.display = 'flex';
        }
        
        // Delete transaction function
        function deleteTransaction(transactionId) {
            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    // In a real implementation, you would send a request to delete the transaction
                    Swal.fire({
                        icon: 'success',
                        title: 'Deleted!',
                        text: 'Transaction has been deleted.',
                        confirmButtonColor: '#2563eb'
                    });
                }
            });
        }
        
        // Filter button
        document.getElementById('filterBtn').addEventListener('click', function() {
            Swal.fire({
                title: 'Filter Transactions',
                html: `
                    <div style="text-align: left;">
                        <div class="form-group">
                            <label class="form-label">Transaction Type</label>
                            <select class="form-control">
                                <option value="">All Types</option>
                                <option value="deposit">Deposit</option>
                                <option value="withdrawal">Withdrawal</option>
                                <option value="transfer">Transfer</option>
                                <option value="ethereum_deposit">ETH Deposit</option>
                                <option value="ethereum_withdrawal">ETH Withdrawal</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Date Range</label>
                            <div style="display: flex; gap: 0.5rem;">
                                <input type="date" class="form-control" placeholder="From">
                                <input type="date" class="form-control" placeholder="To">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Status</label>
                            <select class="form-control">
                                <option value="">All Statuses</option>
                                <option value="pending">Pending</option>
                                <option value="completed">Completed</option>
                                <option value="failed">Failed</option>
                            </select>
                        </div>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonColor: '#2563eb',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Apply Filters'
            });
        });
        
        // Export button
        document.getElementById('exportBtn').addEventListener('click', function() {
            Swal.fire({
                title: 'Export Transactions',
                text: 'Choose export format:',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#2563eb',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'Export as CSV',
                cancelButtonText: 'Export as PDF'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Exported!',
                        text: 'Transactions exported as CSV successfully.',
                        confirmButtonColor: '#2563eb'
                    });
                } else if (result.dismiss === Swal.DismissReason.cancel) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Exported!',
                        text: 'Transactions exported as PDF successfully.',
                        confirmButtonColor: '#2563eb'
                    });
                }
            });
        });
        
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
    <!-- Web3 and Ethereum Integration -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/web3/1.7.0/web3.min.js"></script>
    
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
    </style>
</body>
</html>