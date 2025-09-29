<?php
require_once 'includes/config.php';

// Check if user is already logged in
if (is_logged_in()) {
    redirect('dashboard.php');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo SITE_NAME; ?></title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <nav class="navbar">
                <a href="index.php" class="logo">Internet<span>Bank</span></a>
                <ul class="nav-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                    <li>
                        <button id="connectWalletBtn" class="btn connect-wallet-btn">
                            <img src="assets/metamask.svg" alt="MetaMask" class="metamask-logo">
                            <span>Connect Wallet</span>
                        </button>
                    </li>
                </ul>
            </nav>
        </div>
    </header>

    <!-- Login Form -->
    <section class="container" style="max-width: 500px; margin: 2rem auto;">
        <div class="card">
            <h2 class="card-title" style="text-align: center; margin-bottom: 1.5rem;">Login to Your Account</h2>
            
            <form id="loginForm">
                <div class="form-group">
                    <label class="form-label" for="email">Email Address</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="john@example.com" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-block">Login</button>
                </div>
            </form>
            
            <div style="text-align: center; margin-top: 1rem;">
                <p>Don't have an account? <a href="register.php">Register here</a></p>
                <p><a href="admin/login.php">Admin Login</a></p>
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
        // Handle form submission
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            
            fetch('php/login.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'Login Successful!',
                        text: data.message,
                        confirmButtonColor: '#2563eb'
                    }).then(() => {
                        window.location.href = data.redirect;
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Login Failed',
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
                        btn.innerHTML = '<img src="assets/metamask.svg" alt="MetaMask" class="metamask-logo"><span class="wallet-address">' + accounts[0].substring(0, 6) + '...' + accounts[0].substring(accounts[0].length - 4) + '</span>';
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