<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/discord.php';

header('Content-Type: application/json');
requireLogin();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';
$userId = getCurrentUserId();
$db = getDB();

// GET: List accounts or single account
if ($method === 'GET') {
    if ($action === 'detail' && isset($_GET['id'])) {
        $stmt = $db->prepare("SELECT * FROM discord_accounts WHERE id = ? AND user_id = ?");
        $stmt->execute([$_GET['id'], $userId]);
        $account = $stmt->fetch();
        if (!$account) {
            http_response_code(404);
            echo json_encode(['error' => 'Akun tidak ditemukan']);
            exit;
        }
        // Get jobs count
        $jobStmt = $db->prepare("SELECT COUNT(*) as total, SUM(is_active) as active, SUM(CASE WHEN error_message IS NOT NULL THEN 1 ELSE 0 END) as error_count FROM autopost_jobs WHERE discord_account_id = ?");
        $jobStmt->execute([$account['id']]);
        $jobInfo = $jobStmt->fetch();
        $account['total_jobs'] = (int)$jobInfo['total'];
        $account['active_jobs'] = (int)($jobInfo['active'] ?? 0);
        $account['error_jobs'] = (int)($jobInfo['error_count'] ?? 0);
        $account['avatar_url'] = getAvatarUrl($account['discord_id'], $account['discord_avatar']);
        echo json_encode($account);
        exit;
    }

    // List all
    $stmt = $db->prepare("
        SELECT da.*, 
            (SELECT COUNT(*) FROM autopost_jobs WHERE discord_account_id = da.id) as total_jobs,
            (SELECT SUM(is_active) FROM autopost_jobs WHERE discord_account_id = da.id) as active_jobs,
            (SELECT SUM(CASE WHEN error_message IS NOT NULL THEN 1 ELSE 0 END) FROM autopost_jobs WHERE discord_account_id = da.id) as error_jobs
        FROM discord_accounts da 
        WHERE da.user_id = ? 
        ORDER BY da.created_at DESC
    ");
    $stmt->execute([$userId]);
    $accounts = $stmt->fetchAll();

    foreach ($accounts as &$acc) {
        $acc['active_jobs'] = (int)($acc['active_jobs'] ?? 0);
        $acc['total_jobs'] = (int)$acc['total_jobs'];
        $acc['error_jobs'] = (int)($acc['error_jobs'] ?? 0);
        $acc['avatar_url'] = getAvatarUrl($acc['discord_id'], $acc['discord_avatar']);
    }

    echo json_encode($accounts);
    exit;
}

// POST: Add new account
if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $token = trim($data['token'] ?? '');

    if (empty($token)) {
        http_response_code(400);
        echo json_encode(['error' => 'Token wajib diisi']);
        exit;
    }

    // Validate token
    $result = validateDiscordToken($token);
    if (!$result['valid']) {
        http_response_code(400);
        echo json_encode(['error' => 'Token tidak valid: ' . ($result['error'] ?? 'Unknown error')]);
        exit;
    }

    // Check duplicate
    $stmt = $db->prepare("SELECT id FROM discord_accounts WHERE user_id = ? AND discord_id = ?");
    $stmt->execute([$userId, $result['id']]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['error' => 'Akun Discord ini sudah ditambahkan']);
        exit;
    }

    $stmt = $db->prepare("
        INSERT INTO discord_accounts (user_id, discord_id, token, discord_username, discord_discriminator, discord_avatar, discord_global_name) 
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $userId,
        $result['id'],
        $token,
        $result['username'],
        $result['discriminator'],
        $result['avatar'],
        $result['global_name'],
    ]);

    echo json_encode([
        'success' => true,
        'id' => $db->lastInsertId(),
        'message' => 'Akun Discord berhasil ditambahkan',
        'discord_username' => $result['username'],
    ]);
    exit;
}

// PUT: Update token
if ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? 0;
    $token = trim($data['token'] ?? '');

    $stmt = $db->prepare("SELECT * FROM discord_accounts WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $userId]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['error' => 'Akun tidak ditemukan']);
        exit;
    }

    // Validate new token
    $result = validateDiscordToken($token);
    if (!$result['valid']) {
        http_response_code(400);
        echo json_encode(['error' => 'Token tidak valid: ' . ($result['error'] ?? 'Unknown error')]);
        exit;
    }

    $stmt = $db->prepare("
        UPDATE discord_accounts 
        SET token = ?, discord_id = ?, discord_username = ?, discord_discriminator = ?, discord_avatar = ?, discord_global_name = ?, is_valid = 1
        WHERE id = ? AND user_id = ?
    ");
    $stmt->execute([
        $token, $result['id'], $result['username'], $result['discriminator'],
        $result['avatar'], $result['global_name'], $id, $userId
    ]);

    echo json_encode(['success' => true, 'message' => 'Token berhasil diperbarui']);
    exit;
}

// DELETE: Remove account
if ($method === 'DELETE') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = $data['id'] ?? ($_GET['id'] ?? 0);

    $stmt = $db->prepare("DELETE FROM discord_accounts WHERE id = ? AND user_id = ?");
    $stmt->execute([$id, $userId]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Akun berhasil dihapus']);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Akun tidak ditemukan']);
    }
    exit;
}
