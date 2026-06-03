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

// Helper: verify account ownership
function verifyAccountOwnership($db, $accountId, $userId) {
    $stmt = $db->prepare("SELECT id FROM discord_accounts WHERE id = ? AND user_id = ?");
    $stmt->execute([$accountId, $userId]);
    return $stmt->fetch() !== false;
}

// Helper: trigger worker asynchronously
function triggerWorkerAsync() {
    $url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]/worker.php?key=autopost_secret";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_TIMEOUT_MS, 100); 
    curl_setopt($ch, CURLOPT_NOSIGNAL, 1);     
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_exec($ch);
    curl_close($ch);
}

// Helper: check if user is premium or superadmin
function checkPremiumOrAdmin($db, $userId) {
    $stmt = $db->prepare("SELECT role, premium_until FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) return false;
    if ($user['role'] === 'superadmin') return true;
    if (!empty($user['premium_until']) && strtotime($user['premium_until']) > time()) return true;
    return false;
}

// GET: List jobs for an account
if ($method === 'GET') {
    $accountId = $_GET['account_id'] ?? 0;

    if (!verifyAccountOwnership($db, $accountId, $userId)) {
        http_response_code(403);
        echo json_encode(['error' => 'Akses ditolak']);
        exit;
    }

    $stmt = $db->prepare("SELECT * FROM autopost_jobs WHERE discord_account_id = ? ORDER BY created_at DESC");
    $stmt->execute([$accountId]);
    echo json_encode($stmt->fetchAll());
    exit;
}

// POST: Create job, toggle, bulk toggle, or send now
if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    // Toggle single start/stop
    if ($action === 'toggle') {
        $jobId = $data['id'] ?? 0;
        $stmt = $db->prepare("
            SELECT aj.*, da.token, da.discord_username 
            FROM autopost_jobs aj 
            JOIN discord_accounts da ON aj.discord_account_id = da.id 
            WHERE aj.id = ? AND da.user_id = ?
        ");
        $stmt->execute([$jobId, $userId]);
        $job = $stmt->fetch();

        if (!$job) {
            http_response_code(404);
            echo json_encode(['error' => 'Job tidak ditemukan']);
            exit;
        }

        $newStatus = $job['is_active'] ? 0 : 1;
        
        // Premium check when STARTING a job
        if ($newStatus && !checkPremiumOrAdmin($db, $userId)) {
            http_response_code(403);
            echo json_encode(['error' => ' Fitur autopost hanya tersedia untuk pengguna Premium. Upgrade ke Premium untuk menggunakannya.']);
            exit;
        }
        
        // When starting: reset last_sent_at so first message sends immediately, and clear errors
        if ($newStatus) {
            $db->prepare("UPDATE autopost_jobs SET is_active = 1, last_sent_at = NULL, error_message = NULL, error_at = NULL WHERE id = ?")->execute([$jobId]);
        } else {
            $db->prepare("UPDATE autopost_jobs SET is_active = 0 WHERE id = ?")->execute([$jobId]);
        }

        $logStatus = $newStatus ? 'started' : 'stopped';
        $db->prepare("
            INSERT INTO logs (autopost_job_id, discord_account_id, channel_id, message_text, status) 
            VALUES (?, ?, ?, ?, ?)
        ")->execute([$jobId, $job['discord_account_id'], $job['channel_id'], $job['message_text'], $logStatus]);

        if ($newStatus) {
            triggerWorkerAsync(); // Start sending immediately
        }

        echo json_encode([
            'success' => true,
            'is_active' => $newStatus,
            'message' => $newStatus ? 'Autopost dimulai' : 'Autopost dihentikan'
        ]);
        exit;
    }

    // Bulk start all jobs for an account
    if ($action === 'start-all') {
        $accountId = $data['account_id'] ?? 0;
        if (!verifyAccountOwnership($db, $accountId, $userId)) {
            http_response_code(403);
            echo json_encode(['error' => 'Akses ditolak']);
            exit;
        }

        // Premium check for start-all
        if (!checkPremiumOrAdmin($db, $userId)) {
            http_response_code(403);
            echo json_encode(['error' => ' Fitur autopost hanya tersedia untuk pengguna Premium. Upgrade ke Premium untuk menggunakannya.']);
            exit;
        }

        $stmt = $db->prepare("SELECT id, channel_id, message_text FROM autopost_jobs WHERE discord_account_id = ? AND is_active = 0");
        $stmt->execute([$accountId]);
        $jobs = $stmt->fetchAll();

        $db->prepare("UPDATE autopost_jobs SET is_active = 1, last_sent_at = NULL WHERE discord_account_id = ?")->execute([$accountId]);

        foreach ($jobs as $job) {
            $db->prepare("INSERT INTO logs (autopost_job_id, discord_account_id, channel_id, message_text, status) VALUES (?, ?, ?, ?, 'started')")
                ->execute([$job['id'], $accountId, $job['channel_id'], $job['message_text']]);
        }

        triggerWorkerAsync(); // Start sending immediately

        echo json_encode(['success' => true, 'message' => count($jobs) . ' job dimulai']);
        exit;
    }

    // Bulk stop all jobs for an account
    if ($action === 'stop-all') {
        $accountId = $data['account_id'] ?? 0;
        if (!verifyAccountOwnership($db, $accountId, $userId)) {
            http_response_code(403);
            echo json_encode(['error' => 'Akses ditolak']);
            exit;
        }

        $stmt = $db->prepare("SELECT id, channel_id, message_text FROM autopost_jobs WHERE discord_account_id = ? AND is_active = 1");
        $stmt->execute([$accountId]);
        $jobs = $stmt->fetchAll();

        $db->prepare("UPDATE autopost_jobs SET is_active = 0 WHERE discord_account_id = ?")->execute([$accountId]);

        foreach ($jobs as $job) {
            $db->prepare("INSERT INTO logs (autopost_job_id, discord_account_id, channel_id, message_text, status) VALUES (?, ?, ?, ?, 'stopped')")
                ->execute([$job['id'], $accountId, $job['channel_id'], $job['message_text']]);
        }

        echo json_encode(['success' => true, 'message' => count($jobs) . ' job dihentikan']);
        exit;
    }

    // Send Now - immediately send one message for a job
    if ($action === 'send-now') {
        $jobId = $data['id'] ?? 0;
        $stmt = $db->prepare("
            SELECT aj.*, da.token, da.discord_username 
            FROM autopost_jobs aj 
            JOIN discord_accounts da ON aj.discord_account_id = da.id 
            WHERE aj.id = ? AND da.user_id = ?
        ");
        $stmt->execute([$jobId, $userId]);
        $job = $stmt->fetch();

        if (!$job) {
            http_response_code(404);
            echo json_encode(['error' => 'Job tidak ditemukan']);
            exit;
        }

        // Premium check for send-now
        if (!checkPremiumOrAdmin($db, $userId)) {
            http_response_code(403);
            echo json_encode(['error' => ' Fitur autopost hanya tersedia untuk pengguna Premium. Upgrade ke Premium untuk menggunakannya.']);
            exit;
        }

        $result = sendDiscordMessage($job['token'], $job['channel_id'], $job['message_text']);

        if ($result['success']) {
            $db->prepare("UPDATE autopost_jobs SET last_sent_at = NOW() WHERE id = ?")->execute([$jobId]);
            $db->prepare("INSERT INTO logs (autopost_job_id, discord_account_id, channel_id, message_text, status) VALUES (?, ?, ?, ?, 'sent')")
                ->execute([$jobId, $job['discord_account_id'], $job['channel_id'], $job['message_text']]);
            echo json_encode(['success' => true, 'message' => 'Pesan berhasil dikirim!']);
        } else {
            $db->prepare("INSERT INTO logs (autopost_job_id, discord_account_id, channel_id, message_text, status, error_message) VALUES (?, ?, ?, ?, 'failed', ?)")
                ->execute([$jobId, $job['discord_account_id'], $job['channel_id'], $job['message_text'], $result['error'] ?? 'Unknown']);
            echo json_encode(['success' => false, 'error' => $result['error'] ?? 'Gagal mengirim pesan']);
        }
        exit;
    }

    // Create new job
    $accountId = $data['discord_account_id'] ?? 0;
    $channelId = trim($data['channel_id'] ?? '');
    $messageText = trim($data['message_text'] ?? '');
    $intervalSeconds = (int)($data['interval_seconds'] ?? 60);

    if (!verifyAccountOwnership($db, $accountId, $userId)) {
        http_response_code(403);
        echo json_encode(['error' => 'Akses ditolak']);
        exit;
    }

    if (empty($channelId) || empty($messageText)) {
        http_response_code(400);
        echo json_encode(['error' => 'Channel ID dan pesan wajib diisi']);
        exit;
    }
    if ($intervalSeconds < 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Durasi tidak boleh negatif']);
        exit;
    }

    // Fetch Channel & Guild details from Discord API
    $stmt = $db->prepare("SELECT token FROM discord_accounts WHERE id = ?");
    $stmt->execute([$accountId]);
    $account = $stmt->fetch();
    $token = $account['token'] ?? '';
    
    $channelName = null;
    $guildName = null;
    
    if ($token) {
        $chData = getDiscordChannel($token, $channelId);
        if (isset($chData['name'])) {
            $channelName = $chData['name'];
        }
        // Auto-follow slowmode: if interval is 0, use channel's rate_limit_per_user
        if ($intervalSeconds === 0 && isset($chData['rate_limit_per_user']) && $chData['rate_limit_per_user'] > 0) {
            $intervalSeconds = (int)$chData['rate_limit_per_user'];
        } elseif ($intervalSeconds === 0) {
            $intervalSeconds = 10; // Default minimum if no slowmode set
        }
        if (isset($chData['guild_id'])) {
            $gData = getDiscordGuild($token, $chData['guild_id']);
            if (isset($gData['name'])) {
                $guildName = $gData['name'];
            }
        }
    } elseif ($intervalSeconds === 0) {
        $intervalSeconds = 10; // Default if no token to check
    }

    $stmt = $db->prepare("
        INSERT INTO autopost_jobs (discord_account_id, channel_id, channel_name, guild_name, message_text, interval_seconds) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$accountId, $channelId, $channelName, $guildName, $messageText, $intervalSeconds]);

    echo json_encode([
        'success' => true,
        'id' => $db->lastInsertId(),
        'message' => 'Autopost job berhasil dibuat'
    ]);
    exit;
}

// PUT: Update job
if ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    $jobId = $data['id'] ?? 0;
    $channelId = trim($data['channel_id'] ?? '');
    $messageText = trim($data['message_text'] ?? '');
    $intervalSeconds = (int)($data['interval_seconds'] ?? 60);

    $stmt = $db->prepare("
        SELECT aj.id FROM autopost_jobs aj 
        JOIN discord_accounts da ON aj.discord_account_id = da.id 
        WHERE aj.id = ? AND da.user_id = ?
    ");
    $stmt->execute([$jobId, $userId]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['error' => 'Job tidak ditemukan']);
        exit;
    }

    if (empty($channelId) || empty($messageText)) {
        http_response_code(400);
        echo json_encode(['error' => 'Channel ID dan pesan wajib diisi']);
        exit;
    }
    if ($intervalSeconds < 0) {
        http_response_code(400);
        echo json_encode(['error' => 'Durasi tidak boleh negatif']);
        exit;
    }

    // Fetch Channel & Guild details from Discord API
    $stmt = $db->prepare("
        SELECT da.token FROM autopost_jobs aj 
        JOIN discord_accounts da ON aj.discord_account_id = da.id 
        WHERE aj.id = ?
    ");
    $stmt->execute([$jobId]);
    $jobAcc = $stmt->fetch();
    $token = $jobAcc['token'] ?? '';
    
    $channelName = null;
    $guildName = null;
    
    if ($token) {
        $chData = getDiscordChannel($token, $channelId);
        if (isset($chData['name'])) {
            $channelName = $chData['name'];
        }
        // Auto-follow slowmode: if interval is 0, use channel's rate_limit_per_user
        if ($intervalSeconds === 0 && isset($chData['rate_limit_per_user']) && $chData['rate_limit_per_user'] > 0) {
            $intervalSeconds = (int)$chData['rate_limit_per_user'];
        } elseif ($intervalSeconds === 0) {
            $intervalSeconds = 10; // Default minimum if no slowmode set
        }
        if (isset($chData['guild_id'])) {
            $gData = getDiscordGuild($token, $chData['guild_id']);
            if (isset($gData['name'])) {
                $guildName = $gData['name'];
            }
        }
    } elseif ($intervalSeconds === 0) {
        $intervalSeconds = 10;
    }

    $stmt = $db->prepare("UPDATE autopost_jobs SET channel_id = ?, channel_name = ?, guild_name = ?, message_text = ?, interval_seconds = ?, error_message = NULL, error_at = NULL WHERE id = ?");
    $stmt->execute([$channelId, $channelName, $guildName, $messageText, $intervalSeconds, $jobId]);

    echo json_encode(['success' => true, 'message' => 'Job berhasil diperbarui']);
    exit;
}

// DELETE: Remove job
if ($method === 'DELETE') {
    $data = json_decode(file_get_contents('php://input'), true);
    $jobId = $data['id'] ?? ($_GET['id'] ?? 0);

    $stmt = $db->prepare("
        SELECT aj.id FROM autopost_jobs aj 
        JOIN discord_accounts da ON aj.discord_account_id = da.id 
        WHERE aj.id = ? AND da.user_id = ?
    ");
    $stmt->execute([$jobId, $userId]);
    if (!$stmt->fetch()) {
        http_response_code(404);
        echo json_encode(['error' => 'Job tidak ditemukan']);
        exit;
    }

    $db->prepare("DELETE FROM autopost_jobs WHERE id = ?")->execute([$jobId]);
    echo json_encode(['success' => true, 'message' => 'Job berhasil dihapus']);
    exit;
}
