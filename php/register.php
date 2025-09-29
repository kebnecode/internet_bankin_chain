<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

$response = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ethereum_address = sanitize_input($_POST['ethereum_address']);
    $full_name = sanitize_input($_POST['full_name']);
    $email = sanitize_input($_POST['email']);
    $phone = sanitize_input($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validation
    if (empty($ethereum_address) || empty($full_name) || empty($email) || empty($password)) {
        $response['status'] = 'error';
        $response['message'] = 'All fields are required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $response['status'] = 'error';
        $response['message'] = 'Invalid email format';
    } elseif ($password !== $confirm_password) {
        $response['status'] = 'error';
        $response['message'] = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $response['status'] = 'error';
        $response['message'] = 'Password must be at least 6 characters';
    } else {
        // Check if email or ethereum address already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR ethereum_address = ?");
        $stmt->execute([$email, $ethereum_address]);
        
        if ($stmt->rowCount() > 0) {
            $response['status'] = 'error';
            $response['message'] = 'Email or Ethereum address already registered';
        } else {
            // Generate account number
            $account_number = generate_account_number();
            
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $pdo->prepare("INSERT INTO users (ethereum_address, full_name, email, phone, password, account_number) VALUES (?, ?, ?, ?, ?, ?)");
            
            if ($stmt->execute([$ethereum_address, $full_name, $email, $phone, $hashed_password, $account_number])) {
                $response['status'] = 'success';
                $response['message'] = 'Registration successful. You can now login.';
            } else {
                $response['status'] = 'error';
                $response['message'] = 'Registration failed. Please try again.';
            }
        }
    }
} else {
    $response['status'] = 'error';
    $response['message'] = 'Invalid request method';
}

echo json_encode($response);
?>