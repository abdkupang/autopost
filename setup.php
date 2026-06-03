<?php
require_once 'config.php';

try {
    $pdo = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `" . DB_NAME . "`");

    // Users
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) NULL DEFAULT NULL,
            role ENUM('user', 'superadmin') DEFAULT 'user',
            premium_until DATETIME NULL DEFAULT NULL,
            discord_id VARCHAR(100) NULL DEFAULT NULL,
            avatar_url VARCHAR(255) NULL DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB
    ");

    // Add columns if upgrading
    $cols = ['premium_until DATETIME NULL DEFAULT NULL AFTER role', 'discord_id VARCHAR(100) NULL DEFAULT NULL AFTER premium_until', 'avatar_url VARCHAR(255) NULL DEFAULT NULL AFTER discord_id'];
    foreach ($cols as $col) {
        try { $pdo->exec("ALTER TABLE users ADD COLUMN $col"); } catch (PDOException $e) {}
    }
    try { $pdo->exec("ALTER TABLE users ADD COLUMN role ENUM('user', 'superadmin') DEFAULT 'user' AFTER password"); } catch (PDOException $e) {}

    // Discord accounts
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS discord_accounts (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            discord_id VARCHAR(30),
            token TEXT NOT NULL,
            discord_username VARCHAR(100),
            discord_discriminator VARCHAR(10),
            discord_avatar VARCHAR(255),
            discord_global_name VARCHAR(100),
            is_valid TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB
    ");

    // Autopost jobs
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS autopost_jobs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            discord_account_id INT NOT NULL,
            channel_id VARCHAR(30) NOT NULL,
            channel_name VARCHAR(100) DEFAULT NULL,
            message_text TEXT NOT NULL,
            interval_seconds INT NOT NULL DEFAULT 60,
            is_active TINYINT(1) DEFAULT 0,
            last_sent_at TIMESTAMP NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (discord_account_id) REFERENCES discord_accounts(id) ON DELETE CASCADE
        ) ENGINE=InnoDB
    ");

    // Logs
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            autopost_job_id INT,
            discord_account_id INT,
            channel_id VARCHAR(30),
            message_text TEXT,
            status ENUM('sent', 'failed', 'started', 'stopped') NOT NULL,
            error_message TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (autopost_job_id) REFERENCES autopost_jobs(id) ON DELETE SET NULL,
            FOREIGN KEY (discord_account_id) REFERENCES discord_accounts(id) ON DELETE SET NULL
        ) ENGINE=InnoDB
    ");

    // Payments
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS payments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            package VARCHAR(30) NOT NULL,
            amount INT NOT NULL,
            duration_days INT NOT NULL,
            status ENUM('pending', 'paid', 'rejected', 'expired') DEFAULT 'pending',
            payment_method VARCHAR(30) DEFAULT 'dana',
            notes TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            paid_at DATETIME NULL,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB
    ");

    // Default superadmin
    $existing = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($existing == 0) {
        $pdo->prepare("INSERT INTO users (username, email, role, premium_until) VALUES (?, ?, 'superadmin', '2099-12-31 23:59:59')")
            ->execute(['admin', 'admin@leza-autopost.my.id']);
    } else {
        $pdo->exec("UPDATE users SET role = 'superadmin', premium_until = '2099-12-31 23:59:59' WHERE username = 'admin'");
    }

    echo json_encode([
        'success' => true,
        'message' => 'Database setup completed!',
        'default_user' => 'admin / admin123 (superadmin, premium permanent)'
    ]);

} catch (PDOException $e) {
    echo json_encode(['error' => true, 'message' => 'Setup failed: ' . $e->getMessage()]);
}
