<?php
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

/**
 * Helper: Create a device session and set cookie
 */
function createDeviceSession($db, $userId) {
    $token = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
    $deviceInfo = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    
    $db->prepare("INSERT INTO user_sessions (user_id, token, device_info, ip_address, expires_at) VALUES (?, ?, ?, ?, ?)")
        ->execute([$userId, $token, substr($deviceInfo, 0, 255), $ip, $expiresAt]);
    
    // Set persistent cookie (30 days) — secure flag true for HTTPS
    setcookie('remember_token', $token, time() + (86400 * 30), '/', '', true, true);
    
    return $token;
}

/**
 * Helper: Set session variables
 */
function setUserSession($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'] ?? null;
    $_SESSION['role'] = $user['role'] ?? 'user';
    $_SESSION['premium_until'] = $user['premium_until'] ?? null;
    $_SESSION['avatar_url'] = $user['avatar_url'] ?? null;
}

// ===== AUTO-LOGIN via remember_token cookie =====
if ($method === 'GET' && $action === 'check') {
    if (isset($_SESSION['user_id'])) {
        echo json_encode([
            'loggedIn' => true,
            'user' => [
                'id' => $_SESSION['user_id'],
                'username' => $_SESSION['username'],
                'role' => $_SESSION['role'] ?? 'user',
            ]
        ]);
    } elseif (isset($_COOKIE['remember_token'])) {
        // Try auto-login via remember token from user_sessions
        $db = getDB();
        $stmt = $db->prepare("
            SELECT u.* FROM users u 
            JOIN user_sessions s ON u.id = s.user_id 
            WHERE s.token = ? AND s.expires_at > NOW()
        ");
        $stmt->execute([$_COOKIE['remember_token']]);
        $user = $stmt->fetch();
        
        if ($user) {
            setUserSession($user);
            echo json_encode([
                'loggedIn' => true,
                'user' => [
                    'id' => $user['id'],
                    'username' => $user['username'],
                    'role' => $user['role'] ?? 'user',
                ]
            ]);
        } else {
            setcookie('remember_token', '', time() - 3600, '/');
            echo json_encode(['loggedIn' => false]);
        }
    } else {
        echo json_encode(['loggedIn' => false]);
    }
    exit;
}

// ===== CHECK PREMIUM (fresh from DB) =====
if ($method === 'GET' && $action === 'check-premium') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['premium_until' => null]);
        exit;
    }
    $db = getDB();
    $stmt = $db->prepare("SELECT premium_until, role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if ($user) {
        // Also update session so future page loads are fresh
        $_SESSION['premium_until'] = $user['premium_until'];
        echo json_encode([
            'premium_until' => $user['premium_until'],
            'role' => $user['role'],
        ]);
    } else {
        echo json_encode(['premium_until' => null]);
    }
    exit;
}

if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    // ===== LOGOUT (only destroys current device session) =====
    if ($action === 'logout') {
        $db = getDB();
        
        // Delete only this device's session
        if (isset($_COOKIE['remember_token'])) {
            $db->prepare("DELETE FROM user_sessions WHERE token = ?")->execute([$_COOKIE['remember_token']]);
        }
        
        // Clear cookie
        setcookie('remember_token', '', time() - 3600, '/');
        
        session_destroy();
        echo json_encode(['success' => true]);
        exit;
    }
}

http_response_code(400);
echo json_encode(['error' => 'Invalid action']);
