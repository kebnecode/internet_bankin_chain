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
    <title><?php echo SITE_NAME; ?> - Secure Internet Banking</title>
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

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>Secure & Modern Internet Banking</h1>
            <p>Experience the future of banking with our secure platform integrated with blockchain technology and Ethereum transactions.</p>
            <div>
                <a href="register.php" class="btn btn-outline" style="margin-right: 1rem;">Get Started</a>
                <a href="login.php" class="btn">Login to Account</a>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="container">
        <div class="dashboard-grid">
            <div class="card">
                <div style="text-align: center; margin-bottom: 1rem;">
                    <i class="fas fa-shield-alt fa-3x" style="color: var(--primary-color);"></i>
                </div>
                <h3 class="card-title">Bank-Level Security</h3>
                <p>Advanced encryption and security protocols to keep your financial data safe at all times.</p>
            </div>
            
            <div class="card">
                <div style="text-align: center; margin-bottom: 1rem;">
                    <i class="fab fa-ethereum fa-3x" style="color: var(--primary-color);"></i>
                </div>
                <h3 class="card-title">Ethereum Integration</h3>
                <p>Seamlessly connect with MetaMask wallet for secure cryptocurrency transactions.</p>
            </div>
            
            <div class="card">
                <div style="text-align: center; margin-bottom: 1rem;">
                    <i class="fas fa-bolt fa-3x" style="color: var(--primary-color);"></i>
                </div>
                <h3 class="card-title">Instant Transfers</h3>
                <p>Send and receive money instantly with our fast and reliable transfer system.</p>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section class="container">
        <div class="card">
            <h2 class="card-title" style="text-align: center; margin-bottom: 2rem;">How It Works</h2>
            <div class="dashboard-grid">
                <div style="text-align: center;">
                    <div style="background-color: var(--light-color); width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                        <span style="font-size: 2rem; font-weight: bold; color: var(--primary-color);">1</span>
                    </div>
                    <h3>Create Account</h3>
                    <p>Sign up with your details and connect your Ethereum wallet</p>
                </div>
                
                <div style="text-align: center;">
                    <div style="background-color: var(--light-color); width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                        <span style="font-size: 2rem; font-weight: bold; color: var(--primary-color);">2</span>
                    </div>
                    <h3>Deposit Funds</h3>
                    <p>Add funds to your account through traditional banking or Ethereum</p>
                </div>
                
                <div style="text-align: center;">
                    <div style="background-color: var(--light-color); width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem;">
                        <span style="font-size: 2rem; font-weight: bold; color: var(--primary-color);">3</span>
                    </div>
                    <h3>Start Banking</h3>
                    <p>Transfer money, pay bills, and manage your finances</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div>
                    <h3>InternetBank</h3>
                    <p>Secure, modern banking for the digital age.</p>
                </div>
                <div>
                    <h4>Quick Links</h4>
                    <ul class="footer-links">
                        <li><a href="index.php">Home</a></li>
                        <li><a href="login.php">Login</a></li>
                        <li><a href="register.php">Register</a></li>
                    </ul>
                </div>
                <div>
                    <h4>Support</h4>
                    <ul class="footer-links">
                        <li><a href="#">Help Center</a></li>
                        <li><a href="#">Contact Us</a></li>
                        <li><a href="#">Security</a></li>
                    </ul>
                </div>
            </div>
            <div style="text-align: center; margin-top: 2rem; padding-top: 1rem; border-top: 1px solid #334155;">
                <p>&copy; 2025 InternetBank. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Web3 and Ethereum Integration -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/web3/1.7.0/web3.min.js"></script>
    
    <script>
        // Check for any messages in the URL
        const urlParams = new URLSearchParams(window.location.search);
        const message = urlParams.get('message');
        const type = urlParams.get('type');
        
        if (message) {
            Swal.fire({
                icon: type || 'info',
                title: type === 'success' ? 'Success' : type === 'error' ? 'Error' : 'Info',
                text: decodeURIComponent(message),
                confirmButtonColor: '#2563eb'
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