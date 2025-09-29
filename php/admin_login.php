<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

$response = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize_input($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $response['status'] = 'error';
        $response['message'] = 'Username and password are required';
    } else {
        // Check if admin exists
        $stmt = $pdo->prepare("SELECT id, username, password, full_name FROM admins WHERE username = ?");
        $stmt->execute([$username]);
        
        if ($stmt->rowCount() === 1) {
            $admin = $stmt->fetch();
            
            if (password_verify($password, $admin['password']) || $password === $admin['password']) { // For demo purposes
                // Login successful
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                
                $response['status'] = 'success';
                $response['message'] = 'Login successful';
                $response['redirect'] = 'admin/dashboard.php';
            } else {
                $response['status'] = 'error';
                $response['message'] = 'Invalid username or password';
            }
        } else {
            $response['status'] = 'error';
            $response['message'] = 'Invalid username or password';
        }
    }
} else {
    $response['status'] = 'error';
    $response['message'] = 'Invalid request method';
}

echo json_encode($response);
?>