<?php
/**
 * Server-Sent Events (SSE) Endpoint
 * Maintains a persistent connection and pushes realtime data to the client.
 */
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// SSE headers
header('Content-Type: text/event-stream');
header('Cache-Control: no-cache');
header('Connection: keep-alive');
header('X-Accel-Buffering: no'); // Disable nginx buffering

// Disable Apache mod_deflate for this response (it buffers SSE)
if (function_exists('apache_setenv')) {
    @apache_setenv('no-gzip', '1');
}
@ini_set('zlib.output_compression', '0');
@ini_set('output_buffering', '0');

// Prevent PHP from timing out too quickly
set_time_limit(0);
ignore_user_abort(false);
ob_implicit_flush(true);
// Clear ALL output buffers
while (ob_get_level()) ob_end_clean();

$scope = $_GET['scope'] ?? 'global'; // global, account, logs, admin, public
$accountId = (int)($_GET['account_id'] ?? 0);

// Auth check — if not logged in, send error and close (unless scope is public)
if ($scope !== 'public' && !isset($_SESSION['user_id'])) {
    echo "event: error\ndata: {\"message\":\"Unauthorized\"}\n\n";
    flush();
    exit;
}

$userId = $_SESSION['user_id'] ?? null;
$userRole = $_SESSION['role'] ?? 'user';
// CRITICAL: Release session lock so other requests aren't blocked
session_write_close();

// Track previous state for change detection
$prevHash = [];

function sendEvent($event, $data) {
    echo "event: {$event}\n";
    echo "data: " . json_encode($data) . "\n\n";
    flush();
}

function getDataHash($data) {
    return md5(json_encode($data));
}

// Initial keepalive
sendEvent('connected', ['time' => date('Y-m-d H:i:s'), 'scope' => $scope]);

$iteration = 0;
$maxIterations = 300; // ~5 minutes (1s sleep), then client reconnects

while ($iteration < $maxIterations) {
    if (connection_aborted()) break;
    
    try {
        $db = getDB();
        
        // ===== PUBLIC STATS (Landing Page) =====
        if ($scope === 'public') {
            $userCount = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
            $totalSent = (int)$db->query("SELECT COUNT(*) FROM logs WHERE status = 'sent'")->fetchColumn();
            $activeJobs = (int)$db->query("SELECT COUNT(*) FROM autopost_jobs WHERE is_active = 1")->fetchColumn();
            
            $publicStats = [
                'users' => $userCount,
                'sent' => $totalSent,
                'active_jobs' => $activeJobs
            ];
            
            $hash = getDataHash($publicStats);
            if (!isset($prevHash['public_stats']) || $prevHash['public_stats'] !== $hash) {
                sendEvent('public_stats', $publicStats);
                $prevHash['public_stats'] = $hash;
            }
        }

        // ===== ACCOUNTS + ERROR DATA (always sent, if authenticated) =====
        if ($userId) {
            $stmt = $db->prepare("
                SELECT da.id, da.discord_username, da.discord_global_name, da.discord_avatar, da.discord_id, da.is_valid,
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
            }
            
            $hash = getDataHash($accounts);
            if (!isset($prevHash['accounts']) || $prevHash['accounts'] !== $hash) {
                sendEvent('accounts', $accounts);
                $prevHash['accounts'] = $hash;
            }
        }
        
        // ===== PREMIUM STATUS =====
        if ($userId) {
            $stmt = $db->prepare("SELECT role, premium_until FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            $premiumData = [
                'role' => $user['role'] ?? 'user',
                'premium_until' => $user['premium_until'] ?? null,
                'is_active' => ($user['role'] === 'superadmin') || (!empty($user['premium_until']) && strtotime($user['premium_until']) > time()),
            ];
            $hash = getDataHash($premiumData);
            if (!isset($prevHash['premium']) || $prevHash['premium'] !== $hash) {
                sendEvent('premium', $premiumData);
                $prevHash['premium'] = $hash;
            }
        }
        
        // ===== JOBS (if viewing specific account) =====
        if ($scope === 'account' && $accountId > 0) {
            // Verify ownership
            $stmt = $db->prepare("SELECT id FROM discord_accounts WHERE id = ? AND user_id = ?");
            $stmt->execute([$accountId, $userId]);
            if ($stmt->fetch()) {
                $stmt = $db->prepare("SELECT * FROM autopost_jobs WHERE discord_account_id = ? ORDER BY created_at DESC");
                $stmt->execute([$accountId]);
                $jobs = $stmt->fetchAll();
                
                $hash = getDataHash($jobs);
                if (!isset($prevHash['jobs']) || $prevHash['jobs'] !== $hash) {
                    sendEvent('jobs', $jobs);
                    $prevHash['jobs'] = $hash;
                }
            }
        }
        
        // ===== RECENT LOGS =====
        if ($scope === 'logs' || $scope === 'global') {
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
            $recentLogs = $stmt->fetchAll();
            
            $hash = getDataHash($recentLogs);
            if (!isset($prevHash['logs']) || $prevHash['logs'] !== $hash) {
                sendEvent('logs', $recentLogs);
                $prevHash['logs'] = $hash;
            }
        }

        // ===== PAYMENTS =====
        if ($scope === 'payment' || $scope === 'global') {
            $stmt = $db->prepare("SELECT * FROM payments WHERE user_id = ? ORDER BY created_at DESC LIMIT 10");
            $stmt->execute([$userId]);
            $payments = $stmt->fetchAll();
            
            $hash = getDataHash($payments);
            if (!isset($prevHash['payments']) || $prevHash['payments'] !== $hash) {
                sendEvent('payments', $payments);
                $prevHash['payments'] = $hash;
            }
        }

        // ===== ADMIN SCOPE (superadmin only) =====
        if ($scope === 'admin' && $userRole === 'superadmin') {
            // Admin stats
            $stats = [];
            $stats['total_users'] = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
            $stats['total_accounts'] = (int)$db->query("SELECT COUNT(*) FROM discord_accounts")->fetchColumn();
            $stats['total_jobs'] = (int)$db->query("SELECT COUNT(*) FROM autopost_jobs")->fetchColumn();
            $stats['active_jobs'] = (int)$db->query("SELECT COUNT(*) FROM autopost_jobs WHERE is_active = 1")->fetchColumn();
            $stats['total_logs'] = (int)$db->query("SELECT COUNT(*) FROM logs")->fetchColumn();
            $stats['pending_payments'] = (int)$db->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn();

            $hash = getDataHash($stats);
            if (!isset($prevHash['admin_stats']) || $prevHash['admin_stats'] !== $hash) {
                sendEvent('admin_stats', $stats);
                $prevHash['admin_stats'] = $hash;
            }

            // Admin users
            $stmt = $db->query("
                SELECT u.*, 
                    CASE WHEN u.role = 'superadmin' THEN 1
                         WHEN u.premium_until IS NOT NULL AND u.premium_until > NOW() THEN 1
                         ELSE 0 END as is_premium
                FROM users u ORDER BY u.created_at DESC
            ");
            $adminUsers = $stmt->fetchAll();
            $hash = getDataHash($adminUsers);
            if (!isset($prevHash['admin_users']) || $prevHash['admin_users'] !== $hash) {
                sendEvent('admin_users', $adminUsers);
                $prevHash['admin_users'] = $hash;
            }

            // Admin accounts
            $stmt = $db->query("
                SELECT da.*, u.email as owner_email, u.username as owner,
                    (SELECT COUNT(*) FROM autopost_jobs WHERE discord_account_id = da.id) as total_jobs,
                    (SELECT SUM(is_active) FROM autopost_jobs WHERE discord_account_id = da.id) as active_jobs
                FROM discord_accounts da
                JOIN users u ON da.user_id = u.id
                ORDER BY da.created_at DESC
            ");
            $adminAccounts = $stmt->fetchAll();
            $hash = getDataHash($adminAccounts);
            if (!isset($prevHash['admin_accounts']) || $prevHash['admin_accounts'] !== $hash) {
                sendEvent('admin_accounts', $adminAccounts);
                $prevHash['admin_accounts'] = $hash;
            }

            // Admin jobs
            $stmt = $db->query("
                SELECT j.*, da.discord_username, da.discord_global_name, u.email as owner_email, u.username as owner
                FROM autopost_jobs j
                JOIN discord_accounts da ON j.discord_account_id = da.id
                JOIN users u ON da.user_id = u.id
                ORDER BY j.created_at DESC
            ");
            $adminJobs = $stmt->fetchAll();
            $hash = getDataHash($adminJobs);
            if (!isset($prevHash['admin_jobs']) || $prevHash['admin_jobs'] !== $hash) {
                sendEvent('admin_jobs', $adminJobs);
                $prevHash['admin_jobs'] = $hash;
            }

            // Admin logs (recent 50)
            $stmt = $db->query("
                SELECT l.*, da.discord_username, da.discord_global_name
                FROM logs l
                JOIN discord_accounts da ON l.discord_account_id = da.id
                ORDER BY l.created_at DESC
                LIMIT 50
            ");
            $adminLogs = $stmt->fetchAll();
            $hash = getDataHash($adminLogs);
            if (!isset($prevHash['admin_logs']) || $prevHash['admin_logs'] !== $hash) {
                sendEvent('admin_logs', $adminLogs);
                $prevHash['admin_logs'] = $hash;
            }

            // Admin payments (pending)
            $stmt = $db->query("
                SELECT p.*, u.email, u.username
                FROM payments p
                JOIN users u ON p.user_id = u.id
                WHERE p.status = 'pending'
                ORDER BY p.created_at DESC
            ");
            $adminPayments = $stmt->fetchAll();
            $hash = getDataHash($adminPayments);
            if (!isset($prevHash['admin_payments']) || $prevHash['admin_payments'] !== $hash) {
                sendEvent('admin_payments', $adminPayments);
                $prevHash['admin_payments'] = $hash;
            }
        }
        
    } catch (Exception $e) {
        sendEvent('error', ['message' => $e->getMessage()]);
    }
    
    // Keepalive comment every 15 iterations
    if ($iteration % 15 === 0 && $iteration > 0) {
        echo ": keepalive\n\n";
        flush();
    }
    
    $iteration++;
    sleep(1); // Check every 1 second for changes
}

// Connection expired — client will auto-reconnect
sendEvent('reconnect', ['reason' => 'timeout']);
