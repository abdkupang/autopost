<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');
requireLogin();

$userId = getCurrentUserId();
$db = getDB();

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = min(200, max(10, (int)($_GET['limit'] ?? 20)));
$offset = ($page - 1) * $limit;
$status = $_GET['status'] ?? '';
$accountId = $_GET['account_id'] ?? '';

$where = "WHERE 1=1";
$params = [];

// Superadmin with all=1 can see all logs
$showAll = ($_GET['all'] ?? '') === '1' && ($_SESSION['role'] ?? '') === 'superadmin';
if (!$showAll) {
    $where .= " AND da.user_id = ?";
    $params[] = $userId;
}

if ($status && in_array($status, ['sent', 'failed', 'started', 'stopped'])) {
    $where .= " AND l.status = ?";
    $params[] = $status;
}

if ($accountId) {
    $where .= " AND l.discord_account_id = ?";
    $params[] = $accountId;
}

// Count total
$countStmt = $db->prepare("
    SELECT COUNT(*) FROM logs l 
    LEFT JOIN discord_accounts da ON l.discord_account_id = da.id 
    $where
");
$countStmt->execute($params);
$total = $countStmt->fetchColumn();

// Get logs
$params[] = $limit;
$params[] = $offset;
$stmt = $db->prepare("
    SELECT l.*, da.discord_username, da.discord_global_name, aj.channel_name, aj.guild_name
    FROM logs l 
    LEFT JOIN discord_accounts da ON l.discord_account_id = da.id 
    LEFT JOIN autopost_jobs aj ON l.autopost_job_id = aj.id
    $where
    ORDER BY l.created_at DESC 
    LIMIT ? OFFSET ?
");
$stmt->execute($params);
$logs = $stmt->fetchAll();

echo json_encode([
    'logs' => $logs,
    'total' => (int)$total,
    'page' => $page,
    'limit' => $limit,
    'total_pages' => ceil($total / $limit),
]);
