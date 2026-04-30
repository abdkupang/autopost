<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');
requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$db = getDB();
$userId = getCurrentUserId();
$isAdmin = isSuperadmin();

// Packages
$packages = [
    '1day'    => ['label' => '1 Hari',   'amount' => 100,   'days' => 1],
    '1week'   => ['label' => '1 Minggu', 'amount' => 5000,   'days' => 7],
    '1month'  => ['label' => '1 Bulan',  'amount' => 15000,  'days' => 30],
    '3months' => ['label' => '3 Bulan',  'amount' => 40000,  'days' => 90],
    '1year'   => ['label' => '1 Tahun',  'amount' => 80000,  'days' => 365],
];

// Midtrans API helper
function midtransRequest($endpoint, $payload) {
    $url = MIDTRANS_IS_PRODUCTION
        ? 'https://app.midtrans.com/snap/v1/' . $endpoint
        : 'https://app.sandbox.midtrans.com/snap/v1/' . $endpoint;
    
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Accept: application/json',
            'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':'),
        ],
    ]);
    $response = curl_exec($ch);
    $error = curl_error($ch);
    curl_close($ch);
    
    if (!$response) return ['error' => 'cURL Error: ' . $error];
    return json_decode($response, true);
}

// GET: list packages
if ($action === 'packages' && $method === 'GET') {
    $list = [];
    foreach ($packages as $key => $pkg) {
        $list[] = array_merge(['key' => $key], $pkg);
    }
    echo json_encode($list);
    exit;
}

function syncMidtransPayment($db, $payment, $userId) {
    if ($payment['status'] !== 'pending' || empty($payment['midtrans_order_id'])) {
        return $payment;
    }
    
    $orderId = $payment['midtrans_order_id'];
    $statusUrl = MIDTRANS_IS_PRODUCTION
        ? 'https://api.midtrans.com/v2/' . $orderId . '/status'
        : 'https://api.sandbox.midtrans.com/v2/' . $orderId . '/status';
    
    $ch = curl_init($statusUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 3,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':'),
        ],
    ]);
    $statusResponse = curl_exec($ch);
    curl_close($ch);
    
    if (!$statusResponse) return $payment;
    $statusData = json_decode($statusResponse, true);
    $txStatus = $statusData['transaction_status'] ?? '';
    $fraudStatus = $statusData['fraud_status'] ?? '';
    
    if (($txStatus === 'capture' || $txStatus === 'settlement') && ($fraudStatus === 'accept' || empty($fraudStatus))) {
        // Activate premium
        $durationDays = (int)$payment['duration_days'];
        $stmt = $db->prepare("SELECT premium_until FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        $currentPremium = $user['premium_until'] ?? null;
        
        if ($currentPremium && strtotime($currentPremium) > time()) {
            $newPremium = date('Y-m-d H:i:s', strtotime($currentPremium . " +{$durationDays} days"));
        } else {
            $newPremium = date('Y-m-d H:i:s', strtotime("+{$durationDays} days"));
        }
        
        $db->prepare("UPDATE payments SET status = 'paid', paid_at = NOW() WHERE id = ?")->execute([$payment['id']]);
        $db->prepare("UPDATE users SET premium_until = ? WHERE id = ?")->execute([$newPremium, $userId]);
        $payment['status'] = 'paid';
        $payment['new_premium'] = $newPremium;
    } elseif ($txStatus === 'expire') {
        $db->prepare("UPDATE payments SET status = 'expired' WHERE id = ?")->execute([$payment['id']]);
        $payment['status'] = 'expired';
    } elseif ($txStatus === 'cancel') {
        $db->prepare("UPDATE payments SET status = 'cancelled' WHERE id = ?")->execute([$payment['id']]);
        $payment['status'] = 'cancelled';
    } elseif ($txStatus === 'deny') {
        $db->prepare("UPDATE payments SET status = 'rejected' WHERE id = ?")->execute([$payment['id']]);
        $payment['status'] = 'rejected';
    }
    
    return $payment;
}

// GET: my payments
if ($action === 'my-payments' && $method === 'GET') {
    // Optimistically sync up to 3 pending payments
    $stmt = $db->prepare("SELECT * FROM payments WHERE user_id = ? AND status = 'pending' ORDER BY created_at DESC LIMIT 3");
    $stmt->execute([$userId]);
    $pendings = $stmt->fetchAll();
    foreach ($pendings as $p) {
        syncMidtransPayment($db, $p, $userId);
    }

    $stmt = $db->prepare("SELECT * FROM payments WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
    $stmt->execute([$userId]);
    echo json_encode($stmt->fetchAll());
    exit;
}

// GET: my premium status
if ($action === 'my-premium' && $method === 'GET') {
    $stmt = $db->prepare("SELECT premium_until, role FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    $premiumUntil = $user['premium_until'] ?? null;
    $isSA = ($user['role'] ?? '') === 'superadmin';
    $isActive = $isSA || ($premiumUntil && strtotime($premiumUntil) > time());
    $secondsLeft = (!$isSA && $isActive) ? max(0, strtotime($premiumUntil) - time()) : 0;
    echo json_encode([
        'premium_until' => $premiumUntil,
        'is_active' => $isActive,
        'is_superadmin' => $isSA,
        'days_left' => $isActive ? max(0, ceil($secondsLeft / 86400)) : 0,
        'seconds_left' => $secondsLeft,
    ]);
    exit;
}

// POST: create Midtrans Snap transaction
if ($action === 'create' && $method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $package = $data['package'] ?? '';
    
    if (!isset($packages[$package])) {
        http_response_code(400);
        echo json_encode(['error' => 'Paket tidak valid']);
        exit;
    }
    
    $pkg = $packages[$package];
    $orderId = 'AP-' . $userId . '-' . time() . '-' . rand(100, 999);
    
    // Get user info
    $stmt = $db->prepare("SELECT username, email FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    // Create Snap transaction with 0.7% service fee
    $serviceFeeRate = 0.007; // 0.7%
    $serviceFee = (int)ceil($pkg['amount'] * $serviceFeeRate);
    $totalAmount = $pkg['amount'] + $serviceFee;

    $snapPayload = [
        'transaction_details' => [
            'order_id' => $orderId,
            'gross_amount' => $totalAmount,
        ],
        'item_details' => [
            [
                'id' => $package,
                'price' => $pkg['amount'],
                'quantity' => 1,
                'name' => 'Premium ' . $pkg['label'],
            ],
            [
                'id' => 'service_fee',
                'price' => $serviceFee,
                'quantity' => 1,
                'name' => 'Biaya Layanan (0.7%)',
            ],
        ],
        'customer_details' => [
            'first_name' => $user['username'] ?? 'User',
            'email' => $user['email'] ?? '',
            'phone' => '',
        ],
        'enabled_payments' => ['gopay', 'shopeepay', 'other_qris'],
        'callbacks' => [
            'finish' => APP_URL . '/payment.php',
        ],
        'expiry' => [
            'start_time' => date('Y-m-d H:i:s O'),
            'unit' => 'minute',
            'duration' => 5
        ],
    ];
    
    $snapResponse = midtransRequest('transactions', $snapPayload);
    
    if (isset($snapResponse['error_messages']) || !isset($snapResponse['token'])) {
        http_response_code(500);
        echo json_encode([
            'error' => 'Gagal membuat transaksi Midtrans',
            'detail' => $snapResponse['error_messages'] ?? ($snapResponse['error'] ?? 'Unknown error'),
        ]);
        exit;
    }
    
    // Save payment to DB (base amount, not including fee) + store snap_token for resuming
    $stmt = $db->prepare("INSERT INTO payments (user_id, package, amount, duration_days, status, midtrans_order_id, payment_method, notes) VALUES (?, ?, ?, ?, 'pending', ?, 'snap', ?)");
    $stmt->execute([$userId, $package, $totalAmount, $pkg['days'], $orderId, $snapResponse['token']]);
    
    echo json_encode([
        'success' => true,
        'snap_token' => $snapResponse['token'],
        'redirect_url' => $snapResponse['redirect_url'] ?? null,
        'order_id' => $orderId,
    ]);
    exit;
}

// POST: verify payment status directly with Midtrans (for localhost without webhook)
if ($action === 'verify' && $method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $orderId = $data['order_id'] ?? '';
    
    if (empty($orderId)) {
        http_response_code(400);
        echo json_encode(['error' => 'Order ID kosong']);
        exit;
    }
    
    // Check if payment exists and belongs to current user
    $stmt = $db->prepare("SELECT * FROM payments WHERE midtrans_order_id = ? AND user_id = ? AND status = 'pending'");
    $stmt->execute([$orderId, $userId]);
    $payment = $stmt->fetch();
    
    if (!$payment) {
        echo json_encode(['success' => false, 'message' => 'Payment tidak ditemukan atau sudah diproses']);
        exit;
    }
    
    // Check status via shared function
    $syncedPayment = syncMidtransPayment($db, $payment, $userId);
    
    if ($syncedPayment['status'] === 'paid') {
        // Update session
        $_SESSION['premium_until'] = $syncedPayment['new_premium'];
        
        echo json_encode([
            'success' => true,
            'status' => 'paid',
            'message' => 'Premium diaktifkan sampai ' . date('d M Y H:i', strtotime($syncedPayment['new_premium'])),
            'premium_until' => $syncedPayment['new_premium'],
        ]);
    } elseif ($syncedPayment['status'] === 'pending') {
        echo json_encode(['success' => true, 'status' => 'pending', 'message' => 'Pembayaran masih pending']);
    } elseif ($syncedPayment['status'] === 'expired') {
        echo json_encode(['success' => true, 'status' => 'expire', 'message' => 'Pembayaran kedaluwarsa']);
    } elseif ($syncedPayment['status'] === 'cancelled') {
        echo json_encode(['success' => true, 'status' => 'cancelled', 'message' => 'Pembayaran dibatalkan']);
    } elseif ($syncedPayment['status'] === 'rejected') {
        echo json_encode(['success' => true, 'status' => 'rejected', 'message' => 'Pembayaran ditolak']);
    } else {
        echo json_encode(['success' => false, 'status' => $syncedPayment['status'], 'message' => 'Status tidak dimengerti']);
    }
    exit;
}

// === SUPERADMIN: list all pending/all payments ===
if ($action === 'all-payments' && $method === 'GET' && $isAdmin) {
    $status = $_GET['status'] ?? 'pending';
    if ($status === 'all') {
        $stmt = $db->query("SELECT p.*, u.username, u.email FROM payments p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC LIMIT 50");
    } else {
        $stmt = $db->prepare("SELECT p.*, u.username, u.email FROM payments p JOIN users u ON p.user_id = u.id WHERE p.status = ? ORDER BY p.created_at DESC LIMIT 50");
        $stmt->execute([$status]);
    }
    echo json_encode($stmt->fetchAll());
    exit;
}

// POST: approve payment (superadmin) — still works for manual approval
if ($action === 'approve' && $method === 'POST' && $isAdmin) {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $paymentId = (int)($data['id'] ?? 0);
    
    $stmt = $db->prepare("SELECT * FROM payments WHERE id = ? AND status = 'pending'");
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch();
    
    if (!$payment) {
        http_response_code(404);
        echo json_encode(['error' => 'Pembayaran tidak ditemukan atau sudah diproses']);
        exit;
    }
    
    $durationDays = (int)$payment['duration_days'];
    $targetUserId = (int)$payment['user_id'];
    
    $stmt = $db->prepare("SELECT premium_until FROM users WHERE id = ?");
    $stmt->execute([$targetUserId]);
    $user = $stmt->fetch();
    $currentPremium = $user['premium_until'] ?? null;
    
    if ($currentPremium && strtotime($currentPremium) > time()) {
        $newPremium = date('Y-m-d H:i:s', strtotime($currentPremium . " +{$durationDays} days"));
    } else {
        $newPremium = date('Y-m-d H:i:s', strtotime("+{$durationDays} days"));
    }
    
    $db->prepare("UPDATE payments SET status = 'paid', paid_at = NOW(), admin_notes = ? WHERE id = ?")->execute(['Disetujui oleh admin', $paymentId]);
    $db->prepare("UPDATE users SET premium_until = ? WHERE id = ?")->execute([$newPremium, $targetUserId]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Premium diaktifkan sampai ' . date('d M Y', strtotime($newPremium)),
        'premium_until' => $newPremium,
    ]);
    exit;
}

// POST: reject payment (superadmin)
if ($action === 'reject' && $method === 'POST' && $isAdmin) {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $paymentId = (int)($data['id'] ?? 0);
    
    // Get payment to cancel on Midtrans
    $stmt = $db->prepare("SELECT midtrans_order_id FROM payments WHERE id = ? AND status = 'pending'");
    $stmt->execute([$paymentId]);
    $payment = $stmt->fetch();
    
    if ($payment) {
        $db->prepare("UPDATE payments SET status = 'rejected', admin_notes = ? WHERE id = ? AND status = 'pending'")->execute(['Ditolak oleh admin', $paymentId]);
        
        $orderId = $payment['midtrans_order_id'];
        if ($orderId) {
            $cancelUrl = MIDTRANS_IS_PRODUCTION
                ? 'https://api.midtrans.com/v2/' . $orderId . '/cancel'
                : 'https://api.sandbox.midtrans.com/v2/' . $orderId . '/cancel';
            
            $ch = curl_init($cancelUrl);
            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':'),
                ],
            ]);
            curl_exec($ch);
            curl_close($ch);
        }
    }

    echo json_encode(['success' => true, 'message' => 'Pembayaran ditolak & dibatalkan']);
    exit;
}

// POST: cancel pending payment
if ($action === 'cancel' && $method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $orderId = $data['order_id'] ?? '';
    
    if (empty($orderId)) {
        http_response_code(400);
        echo json_encode(['error' => 'Order ID kosong']);
        exit;
    }
    
    // Only cancel own pending payments
    $stmt = $db->prepare("SELECT id FROM payments WHERE midtrans_order_id = ? AND user_id = ? AND status = 'pending'");
    $stmt->execute([$orderId, $userId]);
    $payment = $stmt->fetch();
    
    if ($payment) {
        $db->prepare("UPDATE payments SET status = 'cancelled' WHERE id = ?")->execute([$payment['id']]);
        
        // Also cancel on Midtrans side
        $cancelUrl = MIDTRANS_IS_PRODUCTION
            ? 'https://api.midtrans.com/v2/' . $orderId . '/cancel'
            : 'https://api.sandbox.midtrans.com/v2/' . $orderId . '/cancel';
        
        $ch = curl_init($cancelUrl);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':'),
            ],
        ]);
        curl_exec($ch);
        curl_close($ch);
    }
    
    echo json_encode(['success' => true, 'message' => 'Pembayaran dibatalkan']);
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'Invalid action']);
