<?php
/**
 * Midtrans Payment Notification (Webhook) Handler
 * This endpoint receives POST from Midtrans when payment status changes.
 * URL: https://yourdomain.com/api/midtrans-webhook.php
 * Set this URL in Midtrans Dashboard → Settings → Payment Notification URL
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';

// Midtrans sends JSON payload
$rawBody = file_get_contents('php://input');
$notification = json_decode($rawBody, true);

if (!$notification) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid payload']);
    exit;
}

$orderId = $notification['order_id'] ?? '';
$transactionStatus = $notification['transaction_status'] ?? '';
$fraudStatus = $notification['fraud_status'] ?? '';
$signatureKey = $notification['signature_key'] ?? '';

// Verify signature
$expectedSignature = hash('sha512',
    $orderId .
    $notification['status_code'] .
    $notification['gross_amount'] .
    MIDTRANS_SERVER_KEY
);

if ($signatureKey !== $expectedSignature) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid signature']);
    exit;
}

$db = getDB();

// Find payment by midtrans_order_id
$stmt = $db->prepare("SELECT * FROM payments WHERE midtrans_order_id = ?");
$stmt->execute([$orderId]);
$payment = $stmt->fetch();

if (!$payment) {
    http_response_code(404);
    echo json_encode(['error' => 'Payment not found']);
    exit;
}

// Only process if still pending
if ($payment['status'] !== 'pending') {
    echo json_encode(['message' => 'Already processed']);
    exit;
}

// Handle transaction status
if ($transactionStatus === 'capture' || $transactionStatus === 'settlement') {
    if ($fraudStatus === 'accept' || empty($fraudStatus)) {
        // Payment successful! Activate premium
        $durationDays = (int)$payment['duration_days'];
        $targetUserId = (int)$payment['user_id'];
        
        // Get current premium
        $stmt = $db->prepare("SELECT premium_until FROM users WHERE id = ?");
        $stmt->execute([$targetUserId]);
        $user = $stmt->fetch();
        $currentPremium = $user['premium_until'] ?? null;
        
        // Calculate new premium (extend if currently active)
        if ($currentPremium && strtotime($currentPremium) > time()) {
            $newPremium = date('Y-m-d H:i:s', strtotime($currentPremium . " +{$durationDays} days"));
        } else {
            $newPremium = date('Y-m-d H:i:s', strtotime("+{$durationDays} days"));
        }
        
        // Update payment status
        $db->prepare("UPDATE payments SET status = 'paid', paid_at = NOW() WHERE id = ?")
            ->execute([$payment['id']]);
        
        // Activate premium
        $db->prepare("UPDATE users SET premium_until = ? WHERE id = ?")
            ->execute([$newPremium, $targetUserId]);
        
        echo json_encode(['message' => 'Payment success, premium activated']);
    }
} elseif ($transactionStatus === 'deny' || $transactionStatus === 'cancel' || $transactionStatus === 'failure') {
    $db->prepare("UPDATE payments SET status = 'rejected' WHERE id = ?")->execute([$payment['id']]);
    echo json_encode(['message' => 'Payment ' . $transactionStatus]);
} elseif ($transactionStatus === 'expire') {
    $db->prepare("UPDATE payments SET status = 'expired' WHERE id = ?")->execute([$payment['id']]);
    echo json_encode(['message' => 'Payment expired']);
} elseif ($transactionStatus === 'pending') {
    echo json_encode(['message' => 'Payment pending']);
} else {
    echo json_encode(['message' => 'Unhandled status: ' . $transactionStatus]);
}
