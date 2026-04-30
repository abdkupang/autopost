<?php
// Persistent session: 30 days
ini_set('session.cookie_lifetime', 60 * 60 * 24 * 30);
ini_set('session.gc_maxlifetime', 60 * 60 * 24 * 30);
session_start();

// ============================================================
// DATABASE CONFIGURATION
// Salin file ini ke config.php dan isi dengan nilai yang sesuai
// ============================================================

// Production (hosting)
// define('DB_HOST', 'localhost');
// define('DB_NAME', 'your_db_name');
// define('DB_USER', 'your_db_user');
// define('DB_PASS', 'your_db_password');

// Localhost (Laragon)
define('DB_HOST', 'localhost');
define('DB_NAME', 'autopost');
define('DB_USER', 'root');
define('DB_PASS', '');

// ============================================================
// APP CONFIGURATION
// ============================================================
define('APP_NAME', 'AutoPost');
define('APP_URL', 'http://localhost/autopost'); // Ganti dengan URL kamu
define('APP_VERSION', '1.0.0');

// ============================================================
// DISCORD API
// Daftar di: https://discord.com/developers/applications
// ============================================================
define('DISCORD_API_BASE', 'https://discord.com/api/v10');
define('DISCORD_CLIENT_ID', 'YOUR_DISCORD_CLIENT_ID');
define('DISCORD_CLIENT_SECRET', 'YOUR_DISCORD_CLIENT_SECRET');
define('DISCORD_REDIRECT_URI', APP_URL . '/auth/discord-callback.php');

// ============================================================
// FONNTE WHATSAPP API
// Daftar di: https://fonnte.com
// ============================================================
define('FONNTE_TOKEN', 'YOUR_FONNTE_TOKEN');

// ============================================================
// MIDTRANS PAYMENT GATEWAY
// Daftar di: https://dashboard.midtrans.com
// ============================================================
define('MIDTRANS_SERVER_KEY', 'YOUR_MIDTRANS_SERVER_KEY');
define('MIDTRANS_CLIENT_KEY', 'YOUR_MIDTRANS_CLIENT_KEY');
define('MIDTRANS_IS_PRODUCTION', false); // false = sandbox, true = production

// ============================================================
// TIMEZONE
// ============================================================
date_default_timezone_set('Asia/Jakarta');
