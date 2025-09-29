<?php
require_once '../includes/config.php';

header('Content-Type: application/json');

require_login();

$response = array();

// Get recent transactions (last 5)
$stmt = $pdo->prepare("SELECT t.*, u.account_number as recipient_account, u2.account_number as sender_account FROM transactions t LEFT JOIN users u ON t.to_user_id = u.id LEFT JOIN users u2 ON t.from_user_id = u2.id WHERE t.from_user_id = ? OR t.to_user_id = ? ORDER BY t.created_at DESC LIMIT 5");
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
$transactions = $stmt->fetchAll();

$transfers = array();

foreach ($transactions as $transaction) {
    if ($transaction['transaction_type'] == 'transfer') {
        $transfers[] = array(
            'type' => ($transaction['from_user_id'] == $_SESSION['user_id']) ? 'sent' : 'received',
            'account' => ($transaction['from_user_id'] == $_SESSION['user_id']) ? ($transaction['recipient_account'] ?? 'N/A') : ($transaction['sender_account'] ?? 'N/A'),
            'amount' => format_currency($transaction['amount']),
            'date' => date('M j, Y g:i A', strtotime($transaction['created_at']))
        );
    }
}

$response['status'] = 'success';
$response['transfers'] = $transfers;

echo json_encode($response);
?>