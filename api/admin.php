<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');
requireSuperadmin();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$db = getDB();

// Read JSON body for POST requests
$data = [];
if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
}

// ========== USERS ==========
if ($action === 'users' && $method === 'GET') {
    $stmt = $db->query("
        SELECT id, username, email, role, premium_until, created_at, discord_id, avatar_url,
        CASE 
            WHEN role = 'superadmin' THEN 1
            WHEN premium_until IS NOT NULL AND premium_until > NOW() THEN 1
            ELSE 0
        END as is_premium
        FROM users ORDER BY created_at DESC
    ");
    echo json_encode($stmt->fetchAll());
    exit;
}

if ($action === 'update-user-role' && $method === 'POST') {
    $id = $data['id'] ?? 0;
    $role = $data['role'] ?? 'user';
    if (!in_array($role, ['user', 'superadmin'])) $role = 'user';
    $db->prepare("UPDATE users SET role = ? WHERE id = ?")->execute([$role, $id]);
    echo json_encode(['success' => true, 'message' => 'Role diperbarui']);
    exit;
}

if ($action === 'delete-user' && $method === 'POST') {
    $id = $data['id'] ?? 0;
    if ($id == getCurrentUserId()) {
        http_response_code(400);
        echo json_encode(['error' => 'Tidak bisa menghapus akun sendiri']);
        exit;
    }
    $db->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
    echo json_encode(['success' => true, 'message' => 'User dihapus']);
    exit;
}

// ========== ALL ACCOUNTS ==========
if ($action === 'accounts' && $method === 'GET') {
    $stmt = $db->query("
        SELECT da.*, u.username as owner, u.email as owner_email,
            (SELECT COUNT(*) FROM autopost_jobs WHERE discord_account_id = da.id) as total_jobs,
            (SELECT COUNT(*) FROM autopost_jobs WHERE discord_account_id = da.id AND is_active = 1) as active_jobs
        FROM discord_accounts da
        JOIN users u ON da.user_id = u.id
        ORDER BY da.created_at DESC
    ");
    echo json_encode($stmt->fetchAll());
    exit;
}

if ($action === 'delete-account' && $method === 'POST') {
    $id = $data['id'] ?? 0;
    $db->prepare("DELETE FROM discord_accounts WHERE id = ?")->execute([$id]);
    echo json_encode(['success' => true, 'message' => 'Akun Discord dihapus']);
    exit;
}

// ========== ALL JOBS ==========
if ($action === 'jobs' && $method === 'GET') {
    $stmt = $db->query("
        SELECT aj.*, da.discord_username, da.discord_global_name, da.discord_avatar, da.discord_id, da.token, u.username as owner, u.email as owner_email
        FROM autopost_jobs aj
        JOIN discord_accounts da ON aj.discord_account_id = da.id
        JOIN users u ON da.user_id = u.id
        ORDER BY aj.created_at DESC
    ");
    echo json_encode($stmt->fetchAll());
    exit;
}

if ($action === 'delete-job' && $method === 'POST') {
    $id = $data['id'] ?? 0;
    $db->prepare("DELETE FROM autopost_jobs WHERE id = ?")->execute([$id]);
    echo json_encode(['success' => true, 'message' => 'Job dihapus']);
    exit;
}

// ========== LOGS ==========
if ($action === 'delete-log' && $method === 'POST') {
    $id = $data['id'] ?? 0;
    $db->prepare("DELETE FROM logs WHERE id = ?")->execute([$id]);
    echo json_encode(['success' => true, 'message' => 'Log dihapus']);
    exit;
}

if ($action === 'delete-all-logs' && $method === 'POST') {
    $db->exec("DELETE FROM logs");
    echo json_encode(['success' => true, 'message' => 'Semua log dihapus']);
    exit;
}

// ========== STATS ==========
if ($action === 'stats' && $method === 'GET') {
    $totalUsers = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $totalAccounts = $db->query("SELECT COUNT(*) FROM discord_accounts")->fetchColumn();
    $totalJobs = $db->query("SELECT COUNT(*) FROM autopost_jobs")->fetchColumn();
    $activeJobs = $db->query("SELECT COUNT(*) FROM autopost_jobs WHERE is_active = 1")->fetchColumn();
    $totalLogs = $db->query("SELECT COUNT(*) FROM logs")->fetchColumn();
    $sentMessages = $db->query("SELECT COUNT(*) FROM logs WHERE status = 'sent'")->fetchColumn();
    $failedMessages = $db->query("SELECT COUNT(*) FROM logs WHERE status = 'failed'")->fetchColumn();

    echo json_encode([
        'total_users' => (int)$totalUsers,
        'total_accounts' => (int)$totalAccounts,
        'total_jobs' => (int)$totalJobs,
        'active_jobs' => (int)$activeJobs,
        'total_logs' => (int)$totalLogs,
        'sent_messages' => (int)$sentMessages,
        'failed_messages' => (int)$failedMessages,
    ]);
    exit;
}

// ========== SET PREMIUM (granular: hours, days, months, years) ==========
if ($action === 'set-premium' && $method === 'POST') {
    $targetUserId = (int)($data['user_id'] ?? 0);
    $minutes = (int)($data['minutes'] ?? 0);
    $hours = (int)($data['hours'] ?? 0);
    $days = (int)($data['days'] ?? 0);
    $months = (int)($data['months'] ?? 0);
    $years = (int)($data['years'] ?? 0);
    
    // Backward compat: if nothing is sent
    if ($minutes === 0 && $hours === 0 && $days === 0 && $months === 0 && $years === 0) {
        $days = 30; // fallback
    }
    
    $stmt = $db->prepare("SELECT premium_until FROM users WHERE id = ?");
    $stmt->execute([$targetUserId]);
    $user = $stmt->fetch();
    if (!$user) {
        http_response_code(404);
        echo json_encode(['error' => 'User tidak ditemukan']);
        exit;
    }
    
    $current = $user['premium_until'];
    $baseTime = ($current && strtotime($current) > time()) ? strtotime($current) : time();
    
    // Build interval string
    $interval = "+{$minutes} minutes +{$hours} hours +{$days} days +{$months} months +{$years} years";
    $newPremium = date('Y-m-d H:i:s', strtotime($interval, $baseTime));
    
    $db->prepare("UPDATE users SET premium_until = ? WHERE id = ?")->execute([$newPremium, $targetUserId]);
    
    // Build label
    $parts = [];
    if ($years > 0) $parts[] = "{$years} tahun";
    if ($months > 0) $parts[] = "{$months} bulan";
    if ($days > 0) $parts[] = "{$days} hari";
    if ($hours > 0) $parts[] = "{$hours} jam";
    if ($minutes > 0) $parts[] = "{$minutes} menit";
    $label = implode(' ', $parts) ?: '0';
    
    echo json_encode(['success' => true, 'message' => 'Premium +' . $label . ' aktif sampai ' . date('d M Y H:i', strtotime($newPremium))]);
    exit;
}

// ========== REMOVE PREMIUM ==========
if ($action === 'remove-premium' && $method === 'POST') {
    $targetUserId = (int)($data['user_id'] ?? 0);
    $db->prepare("UPDATE users SET premium_until = NULL WHERE id = ?")->execute([$targetUserId]);
    echo json_encode(['success' => true, 'message' => 'Premium dihapus']);
    exit;
}

http_response_code(400);
echo json_encode(['error' => 'Invalid action']);
