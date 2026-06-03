<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');
requireLogin();

$userId = getCurrentUserId();
$db = getDB();

// Total accounts
$stmt = $db->prepare("SELECT COUNT(*) FROM discord_accounts WHERE user_id = ?");
$stmt->execute([$userId]);
$totalAccounts = $stmt->fetchColumn();

// Total jobs / active jobs
$stmt = $db->prepare("
    SELECT COUNT(*) as total, SUM(is_active) as active 
    FROM autopost_jobs aj 
    JOIN discord_accounts da ON aj.discord_account_id = da.id 
    WHERE da.user_id = ?
");
$stmt->execute([$userId]);
$jobs = $stmt->fetch();

// Sent / Failed counts
$stmt = $db->prepare("
    SELECT 
        SUM(CASE WHEN l.status = 'sent' THEN 1 ELSE 0 END) as total_sent,
        SUM(CASE WHEN l.status = 'failed' THEN 1 ELSE 0 END) as total_failed
    FROM logs l 
    JOIN discord_accounts da ON l.discord_account_id = da.id 
    WHERE da.user_id = ?
");
$stmt->execute([$userId]);
$logStats = $stmt->fetch();

// Recent activity (last 10)
$stmt = $db->prepare("
    SELECT l.*, da.discord_username, da.discord_global_name, aj.channel_name, aj.guild_name
    FROM logs l 
    JOIN discord_accounts da ON l.discord_account_id = da.id 
    LEFT JOIN autopost_jobs aj ON l.autopost_job_id = aj.id
    WHERE da.user_id = ? 
    ORDER BY l.created_at DESC 
    LIMIT 50
");
$stmt->execute([$userId]);
$recentActivity = $stmt->fetchAll();

// Activity chart data (last 7 days)
$stmt = $db->prepare("
    SELECT DATE(l.created_at) as date, 
        SUM(CASE WHEN l.status = 'sent' THEN 1 ELSE 0 END) as sent,
        SUM(CASE WHEN l.status = 'failed' THEN 1 ELSE 0 END) as failed
    FROM logs l 
    JOIN discord_accounts da ON l.discord_account_id = da.id 
    WHERE da.user_id = ? AND l.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY DATE(l.created_at)
    ORDER BY date ASC
");
$stmt->execute([$userId]);
$chartData = $stmt->fetchAll();

echo json_encode([
    'total_accounts' => (int)$totalAccounts,
    'total_jobs' => (int)($jobs['total'] ?? 0),
    'active_jobs' => (int)($jobs['active'] ?? 0),
    'total_sent' => (int)($logStats['total_sent'] ?? 0),
    'total_failed' => (int)($logStats['total_failed'] ?? 0),
    'recent_activity' => $recentActivity,
    'chart_data' => $chartData,
]);
