<?php
/**
 * Discord OAuth2 Callback - Step 2: Exchange code for token, login/register user
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/db.php';

/**
 * Set session variables for user
 */
function setUserSessionOAuth($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'] ?? null;
    $_SESSION['role'] = $user['role'] ?? 'user';
    $_SESSION['premium_until'] = $user['premium_until'] ?? null;
    $_SESSION['avatar_url'] = $user['avatar_url'] ?? null;
}

/**
 * Create a persistent device session
 */
function createDeviceSessionOAuth($db, $userId) {
    $token = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
    $deviceInfo = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    
    $db->prepare("INSERT INTO user_sessions (user_id, token, device_info, ip_address, expires_at) VALUES (?, ?, ?, ?, ?)")
        ->execute([$userId, $token, substr($deviceInfo, 0, 255), $ip, $expiresAt]);
    
    setcookie('remember_token', $token, time() + (86400 * 30), '/', '', true, true);
    return $token;
}

// --- Error helper ---
function oauthError($msg) {
    $_SESSION['oauth_error'] = $msg;
    header('Location: ../');
    exit;
}

// 1. Validate state (CSRF protection)
if (empty($_GET['state']) || empty($_SESSION['oauth_state']) || $_GET['state'] !== $_SESSION['oauth_state']) {
    oauthError('Invalid state token. Silakan coba lagi.');
}
unset($_SESSION['oauth_state']);

// 2. Check for error from Discord
if (!empty($_GET['error'])) {
    oauthError('Discord login dibatalkan: ' . ($_GET['error_description'] ?? $_GET['error']));
}

// 3. Exchange authorization code for access token
$code = $_GET['code'] ?? '';
if (empty($code)) {
    oauthError('Kode otorisasi tidak ditemukan.');
}

$tokenResponse = @file_get_contents('https://discord.com/api/oauth2/token', false, stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => http_build_query([
            'client_id'     => DISCORD_CLIENT_ID,
            'client_secret' => DISCORD_CLIENT_SECRET,
            'grant_type'    => 'authorization_code',
            'code'          => $code,
            'redirect_uri'  => DISCORD_REDIRECT_URI,
        ]),
        'ignore_errors' => true,
    ],
]));

if ($tokenResponse === false) {
    // Try cURL as fallback
    $ch = curl_init('https://discord.com/api/oauth2/token');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'client_id'     => DISCORD_CLIENT_ID,
            'client_secret' => DISCORD_CLIENT_SECRET,
            'grant_type'    => 'authorization_code',
            'code'          => $code,
            'redirect_uri'  => DISCORD_REDIRECT_URI,
        ]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded'],
    ]);
    $tokenResponse = curl_exec($ch);
    $curlError = curl_error($ch);
    curl_close($ch);
    
    if (!$tokenResponse) {
        oauthError('Gagal menghubungi Discord API: ' . $curlError);
    }
}

$tokenData = json_decode($tokenResponse, true);
if (empty($tokenData['access_token'])) {
    oauthError('Gagal mendapatkan token dari Discord. ' . ($tokenData['error_description'] ?? ''));
}

$accessToken = $tokenData['access_token'];

// 4. Fetch Discord user info
$userResponse = @file_get_contents('https://discord.com/api/users/@me', false, stream_context_create([
    'http' => [
        'header' => "Authorization: Bearer {$accessToken}\r\n",
        'ignore_errors' => true,
    ],
]));

if ($userResponse === false) {
    $ch = curl_init('https://discord.com/api/users/@me');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ["Authorization: Bearer {$accessToken}"],
    ]);
    $userResponse = curl_exec($ch);
    curl_close($ch);
}

$discordUser = json_decode($userResponse, true);
if (empty($discordUser['id'])) {
    oauthError('Gagal mendapatkan data user dari Discord.');
}

$discordId = $discordUser['id'];
$discordUsername = $discordUser['username'];
$discordGlobalName = $discordUser['global_name'] ?? $discordUsername;
$discordEmail = $discordUser['email'] ?? null;
$discordAvatar = null;
if (!empty($discordUser['avatar'])) {
    $ext = strpos($discordUser['avatar'], 'a_') === 0 ? 'gif' : 'png';
    $discordAvatar = "https://cdn.discordapp.com/avatars/{$discordId}/{$discordUser['avatar']}.{$ext}?size=128";
}

// 5. Find or create user
$db = getDB();

// Check if discord_id already linked
$stmt = $db->prepare("SELECT * FROM users WHERE discord_id = ?");
$stmt->execute([$discordId]);
$user = $stmt->fetch();

if ($user) {
    // Existing user with linked Discord → login directly
    // Update avatar if changed
    if ($discordAvatar && $discordAvatar !== $user['avatar_url']) {
        $db->prepare("UPDATE users SET avatar_url = ? WHERE id = ?")->execute([$discordAvatar, $user['id']]);
        $user['avatar_url'] = $discordAvatar;
    }
    
    setUserSessionOAuth($user);
    createDeviceSessionOAuth($db, $user['id']);
    header('Location: ../dashboard');
    exit;
}

// Check if Discord email matches existing user
if (!empty($discordEmail)) {
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$discordEmail]);
    $existingUser = $stmt->fetch();
    
    if ($existingUser) {
        // Link Discord to existing account
        $db->prepare("UPDATE users SET discord_id = ?, avatar_url = COALESCE(avatar_url, ?) WHERE id = ?")
            ->execute([$discordId, $discordAvatar, $existingUser['id']]);
        $existingUser['discord_id'] = $discordId;
        
        setUserSessionOAuth($existingUser);
        createDeviceSessionOAuth($db, $existingUser['id']);
        header('Location: ../dashboard');
        exit;
    }
}

// New user → auto-register
$username = $discordUsername;

// Ensure unique username
$stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
$stmt->execute([$username]);
if ($stmt->fetch()) {
    $username = $username . '_' . substr($discordId, -4);
}

$trialUntil = date('Y-m-d H:i:s', strtotime('+12 hours'));

$stmt = $db->prepare("
    INSERT INTO users (username, email, role, premium_until, discord_id, avatar_url) 
    VALUES (?, ?, 'user', ?, ?, ?)
");
$stmt->execute([$username, $discordEmail, $trialUntil, $discordId, $discordAvatar]);

$newUserId = $db->lastInsertId();

// Fetch the newly created user
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$newUserId]);
$newUser = $stmt->fetch();

setUserSessionOAuth($newUser);
createDeviceSessionOAuth($db, $newUserId);

header('Location: ../dashboard');
exit;
