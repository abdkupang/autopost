<?php
// Persistent session: 30 days
ini_set('session.cookie_lifetime', 60 * 60 * 24 * 30);
ini_set('session.gc_maxlifetime', 60 * 60 * 24 * 30);
session_start();

// Database configuration
// Production (hosting)
// define('DB_HOST', 'localhost');
// define('DB_NAME', 'tkganbdn_autopost');
// define('DB_USER', 'tkganbdn_autopost');
// define('DB_PASS', '4h[X5u5Wu@lU7P');

// Localhost (Laragon)
define('DB_HOST', 'localhost');
define('DB_NAME', 'autopost');
define('DB_USER', 'root');
define('DB_PASS', '');

// App configuration
define('APP_NAME', 'AutoPost');
define('APP_URL', 'http://localhost/autopost'); // Localhost
define('APP_VERSION', '1.0.0');

// Discord API
define('DISCORD_API_BASE', 'https://discord.com/api/v10');

// Discord OAuth2
define('DISCORD_CLIENT_ID', 'YOUR_DISCORD_CLIENT_ID');
define('DISCORD_CLIENT_SECRET', 'YOUR_DISCORD_CLIENT_SECRET');
define('DISCORD_REDIRECT_URI', APP_URL . '/auth/discord-callback.php');

// Fonnte WhatsApp API (connect WA number 981524809044)
define('FONNTE_TOKEN', 'YOUR_FONNTE_TOKEN'); // Paste your Fonnte API token here

// Midtrans Payment Gateway
define('MIDTRANS_SERVER_KEY', 'YOUR_MIDTRANS_SERVER_KEY');
define('MIDTRANS_CLIENT_KEY', 'YOUR_MIDTRANS_CLIENT_KEY');
define('MIDTRANS_IS_PRODUCTION', false); // Sandbox mode by default

// Timezone
date_default_timezone_set('Asia/Jakarta');
