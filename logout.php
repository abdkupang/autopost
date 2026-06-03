<?php
// Logout: only destroys current device session, not all sessions
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/db.php';

$db = getDB();

// Delete only this device's session from user_sessions
if (isset($_COOKIE['remember_token'])) {
    $db->prepare("DELETE FROM user_sessions WHERE token = ?")->execute([$_COOKIE['remember_token']]);
}

// Clear cookie
setcookie('remember_token', '', time() - 3600, '/');

session_unset();
session_destroy();
header('Location: /');
exit;
