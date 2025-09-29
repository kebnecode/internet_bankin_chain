<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

$response = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $response['status'] = 'error';
        $response['message'] = 'Email and password are required';
    } else {
        // Check if user exists
        $stmt = $pdo->prepare("SELECT id, email, password, full_name, account_status FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() === 1) {
            $user = $stmt->fetch();
            
            if ($user['account_status'] !== 'active') {
                $response['status'] = 'error';
                $response['message'] = 'Account is not active. Please contact support.';
            } elseif (password_verify($password, $user['password'])) {
                // Login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                
                $response['status'] = 'success';
                $response['message'] = 'Login successful';
                $response['redirect'] = 'dashboard.php';
            } else {
                $response['status'] = 'error';
                $response['message'] = 'Invalid email or password';
            }
        } else {
            $response['status'] = 'error';
            $response['message'] = 'Invalid email or password';
        }
    }
} else {
    $response['status'] = 'error';
    $response['message'] = 'Invalid request method';
}

echo json_encode($response);
?>