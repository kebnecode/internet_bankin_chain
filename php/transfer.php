<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

require_login();

$response = array();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $to_account = sanitize_input($_POST['to_account']);
    $amount = floatval($_POST['amount']);
    $description = sanitize_input($_POST['description']);
    
    if (empty($to_account) || $amount <= 0) {
        $response['status'] = 'error';
        $response['message'] = 'Valid account number and amount are required';
    } else {
        // Get current user info
        $stmt = $pdo->prepare("SELECT id, account_balance FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if (!$user) {
            $response['status'] = 'error';
            $response['message'] = 'User not found';
        } elseif ($user['account_balance'] < $amount) {
            $response['status'] = 'error';
            $response['message'] = 'Insufficient balance';
        } else {
            // Get recipient info
            $stmt = $pdo->prepare("SELECT id FROM users WHERE account_number = ?");
            $stmt->execute([$to_account]);
            $recipient = $stmt->fetch();
            
            if (!$recipient) {
                $response['status'] = 'error';
                $response['message'] = 'Recipient account not found';
            } elseif ($recipient['id'] == $user['id']) {
                $response['status'] = 'error';
                $response['message'] = 'Cannot transfer to your own account';
            } else {
                // Begin transaction
                $pdo->beginTransaction();
                
                try {
                    // Deduct from sender
                    $stmt = $pdo->prepare("UPDATE users SET account_balance = account_balance - ? WHERE id = ?");
                    $stmt->execute([$amount, $user['id']]);
                    
                    // Add to recipient
                    $stmt = $pdo->prepare("UPDATE users SET account_balance = account_balance + ? WHERE id = ?");
                    $stmt->execute([$amount, $recipient['id']]);
                    
                    // Record transaction
                    $stmt = $pdo->prepare("INSERT INTO transactions (from_user_id, to_user_id, transaction_type, amount, description, status) VALUES (?, ?, 'transfer', ?, ?, 'completed')");
                    $stmt->execute([$user['id'], $recipient['id'], $amount, $description]);
                    
                    // Commit transaction
                    $pdo->commit();
                    
                    $response['status'] = 'success';
                    $response['message'] = 'Transfer successful';
                } catch (Exception $e) {
                    // Rollback transaction
                    $pdo->rollback();
                    $response['status'] = 'error';
                    $response['message'] = 'Transfer failed. Please try again.';
                }
            }
        }
    }
} else {
    $response['status'] = 'error';
    $response['message'] = 'Invalid request method';
}

echo json_encode($response);
?>