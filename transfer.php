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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer Money - <?php echo SITE_NAME; ?></title>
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
            <h2 class="card-title">Transfer Money</h2>
            
            <form id="transferForm">
                <div class="form-group">
                    <label class="form-label" for="to_account">Recipient Account Number</label>
                    <input type="text" id="to_account" name="to_account" class="form-control" placeholder="ACC1234567890" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="amount">Amount (₦)</label>
                    <input type="number" step="0.01" min="0.01" max="<?php echo $user['account_balance']; ?>" id="amount" name="amount" class="form-control" placeholder="0.00" required>
                    <small>Available balance: <?php echo format_currency($user['account_balance']); ?></small>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="description">Description (Optional)</label>
                    <textarea id="description" name="description" class="form-control" placeholder="What's this transfer for?"></textarea>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-block">Send Money</button>
                </div>
            </form>
        </div>
        
        <div class="card">
            <h3 class="card-title">Recent Transfers</h3>
            <div id="recentTransfers">
                <!-- Recent transfers will be loaded here -->
                <p>Loading recent transfers...</p>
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
    
    <script>
        // Handle form submission
        document.getElementById('transferForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('php/transfer.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Transfer Successful!',
                        text: data.message,
                        confirmButtonColor: '#2563eb'
                    }).then(() => {
                        // Reset form
                        document.getElementById('transferForm').reset();
                        // Reload recent transfers
                        loadRecentTransfers();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Transfer Failed',
                        text: data.message,
                        confirmButtonColor: '#2563eb'
                    });
                }
            })
            .catch(error => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'An error occurred. Please try again.',
                    confirmButtonColor: '#2563eb'
                });
            });
        });
        
        // Load recent transfers
        function loadRecentTransfers() {
            fetch('php/get_recent_transfers.php')
            .then(response => response.json())
            .then(data => {
                const container = document.getElementById('recentTransfers');
                if (data.status === 'success' && data.transfers.length > 0) {
                    let html = '<ul class="transaction-list">';
                    data.transfers.forEach(transfer => {
                        html += `
                            <li class="transaction-item">
                                <div class="transaction-details">
                                    <div><strong>${transfer.type === 'sent' ? 'To' : 'From'}: ${transfer.account}</strong></div>
                                    <div><small>${transfer.date}</small></div>
                                </div>
                                <div class="transaction-amount ${transfer.type}">
                                    ${transfer.type === 'sent' ? '-' : '+'}${transfer.amount}
                                </div>
                            </li>
                        `;
                    });
                    html += '</ul>';
                    container.innerHTML = html;
                } else {
                    container.innerHTML = '<p>No recent transfers</p>';
                }
            })
            .catch(error => {
                document.getElementById('recentTransfers').innerHTML = '<p>Error loading transfers</p>';
            });
        }
        
        // Load recent transfers on page load
        document.addEventListener('DOMContentLoaded', function() {
            loadRecentTransfers();
        });
    </script>
</body>
</html>