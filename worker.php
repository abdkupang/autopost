<?php
/**
 * AutoPost Worker - Background Process
 * 
 * Jalankan via CLI: php worker.php
 * Atau via web: https://leza-autopost.my.id/worker.php?key=autopost_secret
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/discord.php';

// Allow both CLI and web access (with secret key)
$isCli = php_sapi_name() === 'cli';
$isWeb = !$isCli;

if ($isWeb) {
    // Web mode: run one cycle and return results
    $key = $_GET['key'] ?? '';
    if ($key !== 'autopost_secret') {
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Invalid key. Use ?key=autopost_secret']);
        exit;
    }
    header('Content-Type: application/json');
}

if ($isCli) {
    echo "=== AutoPost Worker Started ===\n";
    echo "Time: " . date('Y-m-d H:i:s') . "\n";
    echo "Press Ctrl+C to stop.\n\n";
}

function getWorkerDB() {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER, DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    }
    return $pdo;
}

function logMsg($text, $isCli) {
    if ($isCli) echo "[" . date('H:i:s') . "] " . $text . "\n";
}

function getBufferedInterval($seconds) {
    // Hidden buffer to prevent Discord rate limits
    if ($seconds <= 0) return $seconds; 
    
    // Hanya tambah buffer 2 detik jika interval di bawah 60 detik (mencegah auto-ban Discord API)
    if ($seconds < 60) {
        return $seconds + 2;
    }
    
    // Interval menit/jam berjalan murni tanpa tambahan
    return $seconds;
}

function processJobs($isCli = true) {
    $results = [];
    try {
        $db = getWorkerDB();

        // Auto-stop jobs for expired premium users (not superadmin)
        $db->exec("
            UPDATE autopost_jobs aj
            JOIN discord_accounts da ON aj.discord_account_id = da.id
            JOIN users u ON da.user_id = u.id
            SET aj.is_active = 0
            WHERE aj.is_active = 1
            AND u.role != 'superadmin'
            AND (u.premium_until IS NULL OR u.premium_until < NOW())
        ");

        // Use transaction with FOR UPDATE to prevent concurrent processing
        $db->beginTransaction();
        
        // Fetch all active jobs that need processing
        // last_sent_at IS NULL = first message (send immediately)
        // For timed jobs: use a generous SQL filter, precise buffer check happens in PHP
        $stmt = $db->prepare("
            SELECT aj.*, da.token, da.discord_username 
            FROM autopost_jobs aj 
            JOIN discord_accounts da ON aj.discord_account_id = da.id 
            JOIN users u ON da.user_id = u.id
            WHERE aj.is_active = 1 
            AND da.is_valid = 1
            AND (u.role = 'superadmin' OR (u.premium_until IS NOT NULL AND u.premium_until > NOW()))
            AND (
                aj.last_sent_at IS NULL 
                OR (aj.interval_seconds > 0 AND TIMESTAMPDIFF(SECOND, aj.last_sent_at, NOW()) >= aj.interval_seconds)
                OR (aj.interval_seconds = 0 AND TIMESTAMPDIFF(SECOND, aj.last_sent_at, NOW()) >= 3)
            )
            FOR UPDATE
        ");
        $stmt->execute();
        $candidates = $stmt->fetchAll();

        // Apply precise buffer check in PHP
        $jobs = [];
        foreach ($candidates as $job) {
            // First message: always send immediately
            if (empty($job['last_sent_at'])) {
                $jobs[] = $job;
                continue;
            }
            
            $interval = (int)$job['interval_seconds'];
            if ($interval > 0) {
                // Terapkan buffer khusus (hanya berlaku untuk < 60s)
                $buffered = getBufferedInterval($interval);
                $elapsed = time() - strtotime($job['last_sent_at']);
                if ($elapsed >= $buffered) {
                    $jobs[] = $job;
                } else {
                    logMsg("Skipping job {$job['id']}: waiting ({$elapsed}s / {$buffered}s)", $isCli);
                }
            } else {
                // interval=0: will be checked after fetching slowmode
                $jobs[] = $job;
            }
        }

        if (count($jobs) > 0) {
            logMsg("Found " . count($jobs) . " job(s) to process", $isCli);
            // Immediately mark all picked jobs as sent to prevent double-pickup
            $ids = array_column($jobs, 'id');
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $db->prepare("UPDATE autopost_jobs SET last_sent_at = NOW() WHERE id IN ($placeholders)")->execute($ids);
        }
        
        $db->commit();

        foreach ($jobs as $job) {
            logMsg("Sending message to channel {$job['channel_id']} via {$job['discord_username']}...", $isCli);

            // Handle interval_seconds = 0 (auto-follow slowmode)
            $effectiveInterval = (int)$job['interval_seconds'];
            if ($effectiveInterval === 0 && !empty($job['last_sent_at'])) {
                // Fetch channel info to get slowmode_per_user
                $channelInfo = getDiscordChannel($job['token'], $job['channel_id']);
                $slowmode = (int)($channelInfo['rate_limit_per_user'] ?? 0);
                $effectiveInterval = $slowmode > 0 ? $slowmode : 5; // fallback 5s if no slowmode
                
                // Berlakukan pelindung buffer pada slowmode
                $bufferedSlowmode = getBufferedInterval($effectiveInterval);
                logMsg("Auto-detected slowmode: {$effectiveInterval}s (+buffer) for channel {$job['channel_id']}", $isCli);

                // Check if enough time has passed since last send
                $elapsed = time() - strtotime($job['last_sent_at']);
                if ($elapsed < $bufferedSlowmode) {
                    logMsg("Skipping job {$job['id']}: waiting for slowmode ({$elapsed}s / {$bufferedSlowmode}s)", $isCli);
                    continue;
                }
            }

            $result = sendDiscordMessage($job['token'], $job['channel_id'], $job['message_text']);

            if ($result['success']) {
                logMsg("Message sent successfully!", $isCli);
                $db->prepare("UPDATE autopost_jobs SET last_sent_at = NOW(), error_message = NULL, error_at = NULL WHERE id = ?")->execute([$job['id']]);
                $db->prepare("INSERT INTO logs (autopost_job_id, discord_account_id, channel_id, message_text, status) VALUES (?, ?, ?, ?, 'sent')")
                    ->execute([$job['id'], $job['discord_account_id'], $job['channel_id'], $job['message_text']]);
                $results[] = ['job_id' => $job['id'], 'channel' => $job['channel_id'], 'status' => 'sent'];
            } else {
                $errorMsg = $result['error'] ?? 'Unknown error';
                $errorCode = $result['code'] ?? 0;
                $retryAfter = $result['retry_after'] ?? 0;
                logMsg("Failed: " . $errorMsg, $isCli);
                
                $db->prepare("INSERT INTO logs (autopost_job_id, discord_account_id, channel_id, message_text, status, error_message) VALUES (?, ?, ?, ?, 'failed', ?)")
                    ->execute([$job['id'], $job['discord_account_id'], $job['channel_id'], $job['message_text'], $errorMsg]);

                // Auto-stop on critical errors
                $autoStopCodes = [
                    20016,  // Slowmode rate limit
                    50013,  // Missing permissions
                    50001,  // Missing access
                    10003,  // Unknown channel
                    50035,  // Invalid form body
                ];
                
                $shouldAutoStop = in_array($errorCode, $autoStopCodes) || $retryAfter > 0;
                
                if ($shouldAutoStop) {
                    $stopReason = $errorMsg;
                    if ($retryAfter > 0) {
                        $stopReason = 'Slowmode aktif (' . $retryAfter . ' detik). ' . $errorMsg;
                    }
                    $db->prepare("UPDATE autopost_jobs SET is_active = 0, error_message = ?, error_at = NOW() WHERE id = ?")
                        ->execute([$stopReason, $job['id']]);
                    $db->prepare("INSERT INTO logs (autopost_job_id, discord_account_id, channel_id, message_text, status) VALUES (?, ?, ?, ?, 'stopped')")
                        ->execute([$job['id'], $job['discord_account_id'], $job['channel_id'], 'Auto-stop: ' . $stopReason]);
                    logMsg("Auto-stopped job {$job['id']}: $stopReason", $isCli);
                }

                if (isset($result['code']) && in_array($result['code'], [0, 40001, 40002])) {
                    $db->prepare("UPDATE discord_accounts SET is_valid = 0 WHERE id = ?")->execute([$job['discord_account_id']]);
                }
                $results[] = ['job_id' => $job['id'], 'channel' => $job['channel_id'], 'status' => 'failed', 'error' => $errorMsg];
            }

            usleep(500000); // Kembalikan ke 0.5 detik
        }
    } catch (Exception $e) {
        logMsg("Error: " . $e->getMessage(), $isCli);
        $results[] = ['error' => $e->getMessage()];
    }
    return $results;
}

if ($isWeb) {
    // Web: run one cycle and return JSON
    $results = processJobs(false);
    echo json_encode([
        'success' => true,
        'processed' => count($results),
        'results' => $results,
        'time' => date('Y-m-d H:i:s'),
    ]);
    exit;
}

// CLI: infinite loop
while (true) {
    processJobs(true);
    sleep(2); // Kembalikan ke 2 detik
}
