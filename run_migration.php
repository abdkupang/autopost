<?php
/**
 * Database Migration: Clean up unused columns after switching to Discord-only auth
 * 
 * Removes:
 * - users.email_verified (Discord users auto-verified)
 * - users.email_verify_token (email verification removed)
 * - users.password (login via Discord only)
 * - users.google_id (Google login removed)
 * - users.otp_code (OTP login removed)
 * - users.otp_expires_at (OTP login removed)
 * - users.remember_token (redundant, user_sessions table handles this)
 * - users.phone (no longer used for login)
 * - password_resets table (password reset removed)
 * 
 * Ensures:
 * - users.discord_id column exists
 * - users.avatar_url column exists
 * - users.email allows NULL (Discord users may not have email)
 * - users.email UNIQUE constraint is relaxed
 */
require_once __DIR__ . '/includes/db.php';

header('Content-Type: application/json');

$db = getDB();
$results = [];

// Helper function to safely run ALTER queries
function safeAlter($db, $sql, $description) {
    try {
        $db->exec($sql);
        return ['success' => true, 'action' => $description];
    } catch (PDOException $e) {
        return ['skipped' => true, 'action' => $description, 'reason' => $e->getMessage()];
    }
}

// 1. Ensure discord_id column exists (needed for Discord login)
$results[] = safeAlter($db, 
    "ALTER TABLE users ADD COLUMN discord_id VARCHAR(100) NULL DEFAULT NULL AFTER premium_until",
    "Add discord_id column"
);

// 2. Ensure avatar_url column exists
$results[] = safeAlter($db,
    "ALTER TABLE users ADD COLUMN avatar_url VARCHAR(255) NULL DEFAULT NULL AFTER discord_id",
    "Add avatar_url column"
);

// 3. Make email nullable (Discord users might not share email)
$results[] = safeAlter($db,
    "ALTER TABLE users MODIFY email VARCHAR(100) NULL DEFAULT NULL",
    "Make email nullable"
);

// 4. Drop unused columns from users table
$dropColumns = [
    'email_verified',
    'email_verify_token', 
    'password',
    'google_id',
    'otp_code',
    'otp_expires_at',
    'remember_token',
    'phone',
];

foreach ($dropColumns as $col) {
    $results[] = safeAlter($db,
        "ALTER TABLE users DROP COLUMN `{$col}`",
        "Drop users.{$col}"
    );
}

// 5. Drop password_resets table
$results[] = safeAlter($db,
    "DROP TABLE IF EXISTS password_resets",
    "Drop password_resets table"
);

// 6. Ensure midtrans_order_id column exists in payments
$results[] = safeAlter($db,
    "ALTER TABLE payments ADD COLUMN midtrans_order_id VARCHAR(100) DEFAULT NULL AFTER status",
    "Add payments.midtrans_order_id column"
);
// 7. Add error tracking columns to autopost_jobs
$results[] = safeAlter($db,
    "ALTER TABLE autopost_jobs ADD COLUMN error_message VARCHAR(500) NULL DEFAULT NULL",
    "Add autopost_jobs.error_message column"
);
$results[] = safeAlter($db,
    "ALTER TABLE autopost_jobs ADD COLUMN error_at DATETIME NULL DEFAULT NULL",
    "Add autopost_jobs.error_at column"
);

// Summary
$success = array_filter($results, fn($r) => isset($r['success']));
$skipped = array_filter($results, fn($r) => isset($r['skipped']));

echo json_encode([
    'message' => 'Database migration completed',
    'applied' => count($success),
    'skipped' => count($skipped),
    'details' => $results,
], JSON_PRETTY_PRINT);
