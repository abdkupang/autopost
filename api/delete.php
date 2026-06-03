<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json');
requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $data['action'] ?? '';
$id = (int)($data['id'] ?? 0);
$db = getDB();
$userId = getCurrentUserId();
$isAdmin = isSuperadmin();

switch ($action) {

    case 'delete-job':
        // Verify ownership (or superadmin)
        if ($isAdmin) {
            $job = $db->prepare("SELECT id FROM autopost_jobs WHERE id = ?");
            $job->execute([$id]);
        } else {
            $job = $db->prepare("SELECT aj.id FROM autopost_jobs aj JOIN discord_accounts da ON aj.discord_account_id = da.id WHERE aj.id = ? AND da.user_id = ?");
            $job->execute([$id, $userId]);
        }
        if (!$job->fetch()) {
            http_response_code(404);
            echo json_encode(['error' => 'Job tidak ditemukan']);
            exit;
        }
        // Delete logs for this job first
        $db->prepare("DELETE FROM logs WHERE autopost_job_id = ?")->execute([$id]);
        // Delete job
        $db->prepare("DELETE FROM autopost_jobs WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Job dan log terkait berhasil dihapus']);
        break;

    case 'delete-account':
        // Verify ownership (or superadmin)
        if ($isAdmin) {
            $acc = $db->prepare("SELECT id FROM discord_accounts WHERE id = ?");
            $acc->execute([$id]);
        } else {
            $acc = $db->prepare("SELECT id FROM discord_accounts WHERE id = ? AND user_id = ?");
            $acc->execute([$id, $userId]);
        }
        if (!$acc->fetch()) {
            http_response_code(404);
            echo json_encode(['error' => 'Akun Discord tidak ditemukan']);
            exit;
        }
        // Cascade: logs → jobs → account
        $db->prepare("DELETE FROM logs WHERE discord_account_id = ?")->execute([$id]);
        $db->prepare("DELETE FROM autopost_jobs WHERE discord_account_id = ?")->execute([$id]);
        $db->prepare("DELETE FROM discord_accounts WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Akun Discord, semua jobs, dan log terkait berhasil dihapus']);
        break;

    case 'delete-user':
        if (!$isAdmin) {
            http_response_code(403);
            echo json_encode(['error' => 'Hanya superadmin yang bisa menghapus user']);
            exit;
        }
        if ($id == $userId) {
            http_response_code(400);
            echo json_encode(['error' => 'Tidak bisa menghapus akun sendiri']);
            exit;
        }
        // Get all accounts for this user
        $accounts = $db->prepare("SELECT id FROM discord_accounts WHERE user_id = ?");
        $accounts->execute([$id]);
        $accIds = $accounts->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($accIds)) {
            $placeholders = implode(',', array_fill(0, count($accIds), '?'));
            // Delete logs
            $db->prepare("DELETE FROM logs WHERE discord_account_id IN ($placeholders)")->execute($accIds);
            // Delete jobs
            $db->prepare("DELETE FROM autopost_jobs WHERE discord_account_id IN ($placeholders)")->execute($accIds);
            // Delete accounts
            $db->prepare("DELETE FROM discord_accounts WHERE user_id = ?")->execute([$id]);
        }
        // Delete payments
        $db->prepare("DELETE FROM payments WHERE user_id = ?")->execute([$id]);
        // Delete user
        $db->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'User dan semua data terkait berhasil dihapus']);
        break;

    case 'delete-log':
        if ($isAdmin) {
            $db->prepare("DELETE FROM logs WHERE id = ?")->execute([$id]);
        } else {
            $db->prepare("DELETE FROM logs WHERE id = ? AND discord_account_id IN (SELECT id FROM discord_accounts WHERE user_id = ?)")->execute([$id, $userId]);
        }
        echo json_encode(['success' => true, 'message' => 'Log dihapus']);
        break;

    case 'delete-all-logs':
        if (!$isAdmin) {
            http_response_code(403);
            echo json_encode(['error' => 'Hanya superadmin yang bisa menghapus semua log']);
            exit;
        }
        $db->exec("DELETE FROM logs");
        echo json_encode(['success' => true, 'message' => 'Semua log berhasil dihapus']);
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid action']);
        break;
}
