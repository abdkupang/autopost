-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Waktu pembuatan: 12 Mar 2026 pada 20.18
-- Versi server: 10.6.24-MariaDB-cll-lve
-- Versi PHP: 7.4.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `tkganbdn_autopost`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `autopost_jobs`
--

CREATE TABLE `autopost_jobs` (
  `id` int(11) NOT NULL,
  `discord_account_id` int(11) NOT NULL,
  `channel_id` varchar(30) NOT NULL,
  `channel_name` varchar(100) DEFAULT NULL,
  `guild_name` varchar(100) DEFAULT NULL,
  `message_text` text NOT NULL,
  `interval_seconds` int(11) NOT NULL DEFAULT 60,
  `is_active` tinyint(1) DEFAULT 0,
  `last_sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `error_message` varchar(500) DEFAULT NULL,
  `error_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `autopost_jobs`
--

INSERT INTO `autopost_jobs` (`id`, `discord_account_id`, `channel_id`, `channel_name`, `guild_name`, `message_text`, `interval_seconds`, `is_active`, `last_sent_at`, `created_at`, `updated_at`, `error_message`, `error_at`) VALUES
(14, 8, '1474794487266938972', 'welcome', 'CThesa', 'sayang kusss', 5, 0, '2026-03-11 13:14:56', '2026-03-06 03:27:13', '2026-03-11 13:14:58', NULL, NULL),
(15, 9, '1481009931644702860', '🥶cool', 'CThesa', 'kakakakkak', 10, 0, '2026-03-11 01:43:21', '2026-03-10 20:05:22', '2026-03-11 01:43:28', NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `discord_accounts`
--

CREATE TABLE `discord_accounts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `discord_id` varchar(30) DEFAULT NULL,
  `token` text NOT NULL,
  `discord_username` varchar(100) DEFAULT NULL,
  `discord_discriminator` varchar(10) DEFAULT NULL,
  `discord_avatar` varchar(255) DEFAULT NULL,
  `discord_global_name` varchar(100) DEFAULT NULL,
  `is_valid` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `discord_accounts`
--

INSERT INTO `discord_accounts` (`id`, `user_id`, `discord_id`, `token`, `discord_username`, `discord_discriminator`, `discord_avatar`, `discord_global_name`, `is_valid`, `created_at`) VALUES
(8, 1, '789790219720982552', 'YOUR_DISCORD_TOKEN_HERE', 'abdkupang', '0', '9a6fd6ff52fbb863d66a39175f6b68f1', 'abdkupang', 1, '2026-03-06 03:26:10'),
(9, 9, '1338029275181486180', 'YOUR_DISCORD_TOKEN_HERE', 'kupnk', '0', 'e5cbfa7bf948ca8dd24adb6917a006d4', 'KupNK', 1, '2026-03-10 20:04:56');

-- --------------------------------------------------------

--
-- Struktur dari tabel `logs`
--

CREATE TABLE `logs` (
  `id` int(11) NOT NULL,
  `autopost_job_id` int(11) DEFAULT NULL,
  `discord_account_id` int(11) DEFAULT NULL,
  `channel_id` varchar(30) DEFAULT NULL,
  `channel_name` varchar(100) DEFAULT NULL,
  `guild_name` varchar(100) DEFAULT NULL,
  `message_text` text DEFAULT NULL,
  `status` enum('sent','failed','started','stopped') NOT NULL,
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `package` varchar(30) NOT NULL,
  `amount` int(11) NOT NULL,
  `duration_days` int(11) NOT NULL,
  `status` enum('pending','paid','rejected','expired','cancelled') DEFAULT 'pending',
  `midtrans_order_id` varchar(100) DEFAULT NULL,
  `payment_method` varchar(30) DEFAULT 'snap',
  `notes` text DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `paid_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `role` enum('user','superadmin') DEFAULT 'user',
  `premium_until` datetime DEFAULT NULL,
  `avatar_url` varchar(255) DEFAULT NULL,
  `discord_id` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `role`, `premium_until`, `avatar_url`, `discord_id`, `created_at`) VALUES
(1, 'admin', 'abdkupang46@gmail.com', 'superadmin', NULL, 'https://cdn.discordapp.com/avatars/789790219720982552/9a6fd6ff52fbb863d66a39175f6b68f1.png?size=128', '789790219720982552', '2026-02-26 20:54:08'),
(9, 'kupnk', 'kupnkgt@gmail.com', 'user', '2026-03-11 15:14:46', 'https://cdn.discordapp.com/avatars/1338029275181486180/e5cbfa7bf948ca8dd24adb6917a006d4.png?size=128', '1338029275181486180', '2026-03-10 20:04:21');

-- --------------------------------------------------------

--
-- Struktur dari tabel `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(64) NOT NULL,
  `device_info` varchar(255) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `user_sessions`
--

INSERT INTO `user_sessions` (`id`, `user_id`, `token`, `device_info`, `ip_address`, `created_at`, `expires_at`) VALUES
(38, 9, '276618deb0a954052f0af06718dcd8ccce665ed10acb60d15a7b6dd0bf755ff4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '125.162.210.26', '2026-03-10 20:04:21', '2026-04-10 03:04:21'),
(41, 1, '4c76fdd22e1c177f3d4249616b4c24c48dd386119c911782d5d2f096641398ae', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Safari/537.36', '125.162.210.26', '2026-03-11 12:37:09', '2026-04-10 19:37:09'),
(43, 1, '3a741da2a0b65d68ba6a5cb358d35775da2be2984503bf1836226821a69cef81', 'Mozilla/5.0 (Linux; Android 10; K) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/145.0.0.0 Mobile Safari/537.36', '125.162.210.26', '2026-03-12 12:55:56', '2026-04-11 19:55:56');

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `autopost_jobs`
--
ALTER TABLE `autopost_jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `discord_account_id` (`discord_account_id`);

--
-- Indeks untuk tabel `discord_accounts`
--
ALTER TABLE `discord_accounts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `logs`
--
ALTER TABLE `logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `autopost_job_id` (`autopost_job_id`),
  ADD KEY `discord_account_id` (`discord_account_id`);

--
-- Indeks untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `idx_token` (`token`),
  ADD KEY `idx_user` (`user_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `autopost_jobs`
--
ALTER TABLE `autopost_jobs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT untuk tabel `discord_accounts`
--
ALTER TABLE `discord_accounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `logs`
--
ALTER TABLE `logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=453;

--
-- AUTO_INCREMENT untuk tabel `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `autopost_jobs`
--
ALTER TABLE `autopost_jobs`
  ADD CONSTRAINT `autopost_jobs_ibfk_1` FOREIGN KEY (`discord_account_id`) REFERENCES `discord_accounts` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `discord_accounts`
--
ALTER TABLE `discord_accounts`
  ADD CONSTRAINT `discord_accounts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `logs`
--
ALTER TABLE `logs`
  ADD CONSTRAINT `logs_ibfk_1` FOREIGN KEY (`autopost_job_id`) REFERENCES `autopost_jobs` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `logs_ibfk_2` FOREIGN KEY (`discord_account_id`) REFERENCES `discord_accounts` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD CONSTRAINT `user_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
