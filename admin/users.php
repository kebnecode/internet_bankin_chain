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

// Get all users
$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - <?php echo SITE_NAME; ?></title>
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
                <h2 class="card-title">Manage Users</h2>
                <button id="addUserBtn" class="btn">
                    <i class="fas fa-plus"></i> Add User
                </button>
            </div>
            
            <?php if (count($users) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Account Number</th>
                                <th>Balance</th>
                                <th>Status</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td><?php echo $user['full_name']; ?></td>
                                    <td><?php echo $user['email']; ?></td>
                                    <td><?php echo $user['account_number']; ?></td>
                                    <td><?php echo format_currency($user['account_balance']); ?></td>
                                    <td>
                                        <span class="status-badge <?php echo $user['account_status']; ?>">
                                            <?php echo ucfirst($user['account_status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <button class="btn btn-outline" onclick="editUser(<?php echo $user['id']; ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-danger" onclick="deleteUser(<?php echo $user['id']; ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>No users found.</p>
            <?php endif; ?>
        </div>
    </section>

    <!-- Add/Edit User Modal -->
    <div id="userModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modalTitle">Add User</h3>
                <button class="close-modal">&times;</button>
            </div>
            <div class="modal-body">
                <form id="userForm">
                    <input type="hidden" id="userId" name="user_id">
                    <div class="form-group">
                        <label class="form-label" for="fullName">Full Name</label>
                        <input type="text" id="fullName" name="full_name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="email">Email</label>
                        <input type="email" id="email" name="email" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="accountNumber">Account Number</label>
                        <input type="text" id="accountNumber" name="account_number" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="accountBalance">Account Balance</label>
                        <input type="number" step="0.01" id="accountBalance" name="account_balance" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="accountStatus">Account Status</label>
                        <select id="accountStatus" name="account_status" class="form-control" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="suspended">Suspended</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <button type="submit" class="btn btn-block">Save User</button>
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
    
    <script>
        // Modal functionality
        const userModal = document.getElementById('userModal');
        const addUserBtn = document.getElementById('addUserBtn');
        const closeButtons = document.querySelectorAll('.close-modal');
        
        addUserBtn.addEventListener('click', () => {
            // Reset form
            document.getElementById('userForm').reset();
            document.getElementById('userId').value = '';
            document.getElementById('modalTitle').textContent = 'Add User';
            userModal.style.display = 'flex';
        });
        
        closeButtons.forEach(button => {
            button.addEventListener('click', () => {
                userModal.style.display = 'none';
            });
        });
        
        window.addEventListener('click', (event) => {
            if (event.target === userModal) {
                userModal.style.display = 'none';
            }
        });
        
        // Handle form submission
        document.getElementById('userForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            const userId = document.getElementById('userId').value;
            
            // In a real implementation, you would send this to a PHP endpoint
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: userId ? 'User updated successfully!' : 'User added successfully!',
                confirmButtonColor: '#2563eb'
            });
            
            userModal.style.display = 'none';
        });
        
        // Edit user function
        function editUser(userId) {
            // In a real implementation, you would fetch user data from the server
            document.getElementById('userId').value = userId;
            document.getElementById('modalTitle').textContent = 'Edit User';
            
            // Populate form with user data (in a real implementation)
            document.getElementById('fullName').value = 'John Doe';
            document.getElementById('email').value = 'john@example.com';
            document.getElementById('accountNumber').value = 'ACC1234567890';
            document.getElementById('accountBalance').value = '1000.00';
            document.getElementById('accountStatus').value = 'active';
            
            userModal.style.display = 'flex';
        }
        
        // Delete user function
        function deleteUser(userId) {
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
                    // In a real implementation, you would send a request to delete the user
                    Swal.fire({
                        icon: 'success',
                        title: 'Deleted!',
                        text: 'User has been deleted.',
                        confirmButtonColor: '#2563eb'
                    });
                }
            });
        }
        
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
        
        .status-badge.active {
            background-color: #d1fae5;
            color: #065f46;
        }
        
        .status-badge.inactive {
            background-color: #fef3c7;
            color: #92400e;
        }
        
        .status-badge.suspended {
            background-color: #fee2e2;
            color: #991b1b;
        }
    </style>
</body>
</html>