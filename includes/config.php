<?php
session_start();

// Site configuration
define('SITE_NAME', 'Internet Banking');
define('SITE_URL', 'http://localhost/internet_bankin_chain');

// Ethereum configuration
define('ETHEREUM_NETWORK', 'rinkeby'); // or 'mainnet', 'ropsten', 'kovan'
define('CONTRACT_ADDRESS', '0xYourContractAddressHere');
define('INFURA_ENDPOINT', 'https://rinkeby.infura.io/v3/YOUR_INFURA_PROJECT_ID');

// Include database connection
require_once 'db.php';

// Helper functions
function redirect($url) {
    header("Location: $url");
    exit();
}

function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function generate_account_number() {
    return 'ACC' . str_pad(rand(0, 9999999999), 10, '0', STR_PAD_LEFT);
}

function format_currency($amount) {
    return '₦' . number_format($amount, 2);
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_admin_logged_in() {
    return isset($_SESSION['admin_id']);
}

function require_login() {
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

function require_admin_login() {
    if (!is_admin_logged_in()) {
        redirect('admin/login.php');
    }
}

function get_user_balance($user_id, $pdo) {
    $stmt = $pdo->prepare("SELECT account_balance FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch();
    return $result ? $result['account_balance'] : 0;
}

function update_user_balance($user_id, $amount, $pdo) {
    $stmt = $pdo->prepare("UPDATE users SET account_balance = account_balance + ? WHERE id = ?");
    return $stmt->execute([$amount, $user_id]);
}
?>