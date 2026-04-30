<?php
// Registration is now handled via Discord OAuth.
// Redirect to login page which has the Discord login button.
require_once 'config.php';
if (isset($_SESSION['user_id'])) { header('Location: dashboard'); exit; }
header('Location: /');
exit;
