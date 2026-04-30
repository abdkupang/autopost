<?php
// Public API for landing page stats (no auth required)
header('Content-Type: application/json');
header('Cache-Control: no-cache');

require_once __DIR__ . '/../config.php';

try {
    $db = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER, DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
    
    $userCount = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $totalSent = (int)$db->query("SELECT COUNT(*) FROM logs WHERE status = 'sent'")->fetchColumn();
    $activeJobs = (int)$db->query("SELECT COUNT(*) FROM autopost_jobs WHERE is_active = 1")->fetchColumn();
    
    echo json_encode([
        'users' => $userCount,
        'sent' => $totalSent,
        'active_jobs' => $activeJobs,
    ]);
} catch(Exception $e) {
    echo json_encode(['users' => 0, 'sent' => 0, 'active_jobs' => 0]);
}
