<?php
/**
 * Discord OAuth2 Login - Step 1: Redirect to Discord Authorization
 */
require_once __DIR__ . '/../config.php';

// Generate CSRF state token
$state = bin2hex(random_bytes(16));
$_SESSION['oauth_state'] = $state;

// Build Discord authorization URL
$params = http_build_query([
    'client_id'     => DISCORD_CLIENT_ID,
    'redirect_uri'  => DISCORD_REDIRECT_URI,
    'response_type' => 'code',
    'scope'         => 'identify email',
    'state'         => $state,
    'prompt'        => 'consent',
]);

header('Location: https://discord.com/oauth2/authorize?' . $params);
exit;
