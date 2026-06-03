<?php
require_once 'config.php';
if (isset($_SESSION['user_id'])) { header('Location: dashboard'); exit; }

// Get registered user count
try {
    $db = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $userCount = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $totalSent = (int)$db->query("SELECT COUNT(*) FROM logs WHERE status = 'sent'")->fetchColumn();
} catch(Exception $e) {
    $userCount = 0;
    $totalSent = 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AutoPost - Discord Bot Auto Messaging</title>
    <meta name="description" content="Atur pesan otomatis ke channel Discord dengan mudah. Kelola banyak akun, atur jadwal, dan pantau aktivitas secara realtime.">
    <link rel="manifest" href="manifest.json">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        /* Landing page specific styles */
        .landing-body { overflow-x: hidden; }
        
        /* Navbar */
        .landing-nav {
            position: fixed; top: 0; left: 0; right: 0; z-index: 100;
            padding: 16px 0;
            background: rgba(10, 14, 23, 0.8);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid rgba(255,255,255,0.05);
            transition: all 0.3s ease;
        }
        .landing-nav.scrolled { background: rgba(10, 14, 23, 0.95); padding: 10px 0; }
        .nav-inner {
            max-width: 1200px; margin: 0 auto; padding: 0 24px;
            display: flex; align-items: center; justify-content: space-between;
        }
        .nav-brand {
            display: flex; align-items: center; gap: 10px;
            font-size: 20px; font-weight: 800; text-decoration: none;
            background: var(--accent-gradient);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
        }
        .nav-brand svg { stroke: var(--accent-primary); }
        .nav-cta {
            background: #5865F2; color: #fff; padding: 10px 22px; border-radius: 8px;
            font-weight: 600; font-size: 14px; text-decoration: none;
            display: flex; align-items: center; gap: 8px;
            transition: all 0.2s ease;
        }
        .nav-cta:hover { transform: translateY(-1px); box-shadow: 0 4px 20px rgba(88,101,242,0.4); color: #fff; }
        
        /* Hero */
        .hero {
            min-height: 100vh; display: flex; align-items: center; justify-content: center;
            text-align: center; padding: 120px 24px 80px; position: relative;
        }
        .hero::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background:
                radial-gradient(ellipse at 30% 20%, rgba(99, 102, 241, 0.15) 0%, transparent 50%),
                radial-gradient(ellipse at 70% 60%, rgba(139, 92, 246, 0.1) 0%, transparent 50%),
                radial-gradient(ellipse at 50% 90%, rgba(59, 130, 246, 0.08) 0%, transparent 40%);
            animation: heroGlow 8s ease-in-out infinite alternate;
        }
        @keyframes heroGlow { 0% { opacity: 0.7; } 100% { opacity: 1; } }
        .hero-content { position: relative; z-index: 1; max-width: 800px; }
        .hero-badge {
            display: inline-flex; align-items: center; gap: 8px;
            background: rgba(99,102,241,0.12); border: 1px solid rgba(99,102,241,0.25);
            padding: 6px 16px; border-radius: 20px; font-size: 13px; color: var(--accent-primary-hover);
            font-weight: 500; margin-bottom: 24px;
        }
        .hero-badge .pulse { width: 8px; height: 8px; background: var(--success); border-radius: 50%; animation: pulse 2s infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.5; transform: scale(1.3); } }
        .hero h1 {
            font-size: clamp(36px, 6vw, 64px); font-weight: 800;
            line-height: 1.1; letter-spacing: -1.5px; margin-bottom: 20px;
        }
        .hero h1 .gradient-text {
            background: var(--accent-gradient);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
        }
        .hero .subtitle {
            font-size: clamp(16px, 2.5vw, 20px); color: var(--text-secondary);
            max-width: 600px; margin: 0 auto 40px; line-height: 1.7;
        }
        .hero-actions { display: flex; gap: 16px; justify-content: center; flex-wrap: wrap; }
        .btn-hero {
            padding: 16px 36px; border-radius: 12px; font-size: 16px; font-weight: 600;
            text-decoration: none; display: flex; align-items: center; gap: 10px;
            transition: all 0.3s ease; border: none; cursor: pointer;
        }
        .btn-hero-primary {
            background: #5865F2; color: #fff;
            box-shadow: 0 4px 24px rgba(88,101,242,0.4);
        }
        .btn-hero-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 32px rgba(88,101,242,0.5); color: #fff; }
        .btn-hero-outline {
            background: rgba(255,255,255,0.05); color: var(--text-primary);
            border: 1px solid rgba(255,255,255,0.12);
        }
        .btn-hero-outline:hover { background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.2); color: var(--text-primary); }
        
        /* Stats bar */
        .stats-bar {
            display: flex; gap: 48px; justify-content: center; align-items: center;
            margin-top: 60px; flex-wrap: wrap;
        }
        .stat-item { text-align: center; }
        .stat-number {
            font-size: 32px; font-weight: 800; letter-spacing: -1px;
            background: var(--accent-gradient);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text;
        }
        .stat-text { font-size: 13px; color: var(--text-muted); margin-top: 4px; }
        
        /* Section */
        .section { padding: 100px 24px; max-width: 1200px; margin: 0 auto; }
        .section-header { text-align: center; margin-bottom: 60px; }
        .section-header h2 { font-size: clamp(28px, 4vw, 42px); font-weight: 800; letter-spacing: -1px; margin-bottom: 12px; }
        .section-header p { color: var(--text-secondary); font-size: 16px; max-width: 500px; margin: 0 auto; }
        
        /* Features */
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 24px;
        }
        .feature-card {
            background: var(--bg-card); border: 1px solid var(--border-color);
            border-radius: 16px; padding: 32px; transition: all 0.3s ease;
            position: relative; overflow: hidden;
        }
        .feature-card:hover { transform: translateY(-4px); border-color: rgba(99,102,241,0.3); box-shadow: 0 12px 40px rgba(0,0,0,0.3); }
        .feature-card::after {
            content: ''; position: absolute; top: 0; right: 0; width: 50%; height: 50%;
            background: radial-gradient(ellipse at top right, var(--feat-color, rgba(99,102,241,0.08)), transparent 70%);
            pointer-events: none;
        }
        .feature-icon {
            width: 52px; height: 52px; border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 24px; margin-bottom: 20px;
        }
        .feature-card h3 { font-size: 18px; font-weight: 700; margin-bottom: 10px; }
        .feature-card p { color: var(--text-secondary); font-size: 14px; line-height: 1.7; }
        
        .fc-1 { --feat-color: rgba(99,102,241,0.1); }
        .fc-1 .feature-icon { background: var(--accent-glow); color: var(--accent-primary); }
        .fc-2 { --feat-color: rgba(16,185,129,0.1); }
        .fc-2 .feature-icon { background: var(--success-bg); color: var(--success); }
        .fc-3 { --feat-color: rgba(245,158,11,0.1); }
        .fc-3 .feature-icon { background: var(--warning-bg); color: var(--warning); }
        .fc-4 { --feat-color: rgba(59,130,246,0.1); }
        .fc-4 .feature-icon { background: var(--info-bg); color: var(--info); }
        .fc-5 { --feat-color: rgba(139,92,246,0.1); }
        .fc-5 .feature-icon { background: rgba(139,92,246,0.12); color: #8b5cf6; }
        .fc-6 { --feat-color: rgba(239,68,68,0.1); }
        .fc-6 .feature-icon { background: var(--danger-bg); color: var(--danger); }
        
        /* Showcase / Video */
        .showcase-section { background: rgba(255,255,255,0.02); border-top: 1px solid var(--border-color); border-bottom: 1px solid var(--border-color); }
        .video-wrapper {
            max-width: 800px; margin: 0 auto;
            border-radius: 16px; overflow: hidden;
            border: 1px solid var(--border-color);
            box-shadow: 0 20px 60px rgba(0,0,0,0.4);
            position: relative; padding-top: 56.25%; /* 16:9 */
        }
        .video-wrapper iframe {
            position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            border: none;
        }
        .video-placeholder {
            position: absolute; top: 0; left: 0; width: 100%; height: 100%;
            background: var(--bg-secondary);
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            color: var(--text-muted); gap: 12px;
        }
        .video-placeholder svg { opacity: 0.4; }
        
        /* CTA */
        .cta-section {
            text-align: center; padding: 100px 24px;
            position: relative;
        }
        .cta-section::before {
            content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0;
            background: radial-gradient(ellipse at 50% 50%, rgba(99,102,241,0.12) 0%, transparent 60%);
        }
        .cta-content { position: relative; z-index: 1; max-width: 600px; margin: 0 auto; }
        .cta-content h2 { font-size: clamp(28px, 4vw, 40px); font-weight: 800; letter-spacing: -1px; margin-bottom: 16px; }
        .cta-content p { color: var(--text-secondary); font-size: 16px; margin-bottom: 32px; }
        
        /* Footer */
        .landing-footer {
            border-top: 1px solid var(--border-color);
            padding: 32px 24px; text-align: center;
            color: var(--text-muted); font-size: 13px;
        }
        
        /* Animations */
        .reveal { opacity: 0; transform: translateY(30px); transition: all 0.6s cubic-bezier(0.4, 0, 0.2, 1); }
        .reveal.visible { opacity: 1; transform: translateY(0); }
        
        @media (max-width: 768px) {
            .stats-bar { gap: 32px; }
            .stat-number { font-size: 24px; }
            .hero-actions { flex-direction: column; align-items: center; }
            .btn-hero { width: 100%; max-width: 320px; justify-content: center; }
            .section { padding: 60px 16px; }
        }
    </style>
</head>
<body class="landing-body">
    <?php if (!empty($_SESSION['oauth_error'])): ?>
    <div style="position:fixed;top:80px;left:50%;transform:translateX(-50%);z-index:9999;background:rgba(239,68,68,0.15);border:1px solid rgba(239,68,68,0.4);border-radius:10px;padding:12px 24px;max-width:90%;">
        <p style="color:#ef4444;font-size:13px;margin:0;text-align:center;"><?= htmlspecialchars($_SESSION['oauth_error']) ?></p>
    </div>
    <?php unset($_SESSION['oauth_error']); endif; ?>

    <!-- Navbar -->
    <nav class="landing-nav" id="landingNav">
        <div class="nav-inner">
            <a href="#" class="nav-brand">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                AutoPost
            </a>
            <a href="auth/discord-login.php" class="nav-cta">
                <svg width="16" height="16" viewBox="0 0 71 55" fill="white"><path d="M60.1 4.9A58.5 58.5 0 0045.4.2a.2.2 0 00-.2.1 40.8 40.8 0 00-1.8 3.7 54 54 0 00-16.2 0A37.4 37.4 0 0025.4.3a.2.2 0 00-.2-.1A58.4 58.4 0 0010.5 4.9a.2.2 0 00-.1.1C1.5 18.7-.9 32 .3 45.2v.1a58.8 58.8 0 0017.9 9.1.2.2 0 00.3-.1 42.1 42.1 0 003.6-5.9.2.2 0 00-.1-.3 38.8 38.8 0 01-5.5-2.7.2.2 0 01 0-.4l1.1-.9a.2.2 0 01.2 0 42 42 0 0035.6 0 .2.2 0 01.2 0l1.1.9a.2.2 0 010 .4 36.4 36.4 0 01-5.5 2.7.2.2 0 00-.1.3 47.3 47.3 0 003.6 5.9.2.2 0 00.3.1A58.6 58.6 0 0070.3 45.3v-.1c1.4-15-2.3-28-9.8-39.6a.2.2 0 00-.1-.1zM23.7 37.1c-3.4 0-6.2-3.1-6.2-7s2.7-7 6.2-7 6.3 3.2 6.2 7-2.8 7-6.2 7zm22.9 0c-3.4 0-6.2-3.1-6.2-7s2.7-7 6.2-7 6.3 3.2 6.2 7-2.8 7-6.2 7z"/></svg>
                Login
            </a>
        </div>
    </nav>

    <!-- Hero -->
    <section class="hero">
        <div class="hero-content">
            <div class="hero-badge">
                <span class="pulse"></span>
                Platform Auto Messaging Discord
            </div>
            <h1>Kirim Pesan Otomatis ke <span class="gradient-text">Discord Channel</span></h1>
            <p class="subtitle">Atur pesan otomatis ke channel Discord mana pun. Kelola banyak akun, atur jadwal fleksibel, dan pantau aktivitas secara realtime — semua dalam satu dashboard.</p>
            <div class="hero-actions">
                <a href="auth/discord-login.php" class="btn-hero btn-hero-primary">
                    <svg width="20" height="20" viewBox="0 0 71 55" fill="white"><path d="M60.1 4.9A58.5 58.5 0 0045.4.2a.2.2 0 00-.2.1 40.8 40.8 0 00-1.8 3.7 54 54 0 00-16.2 0A37.4 37.4 0 0025.4.3a.2.2 0 00-.2-.1A58.4 58.4 0 0010.5 4.9a.2.2 0 00-.1.1C1.5 18.7-.9 32 .3 45.2v.1a58.8 58.8 0 0017.9 9.1.2.2 0 00.3-.1 42.1 42.1 0 003.6-5.9.2.2 0 00-.1-.3 38.8 38.8 0 01-5.5-2.7.2.2 0 01 0-.4l1.1-.9a.2.2 0 01.2 0 42 42 0 0035.6 0 .2.2 0 01.2 0l1.1.9a.2.2 0 010 .4 36.4 36.4 0 01-5.5 2.7.2.2 0 00-.1.3 47.3 47.3 0 003.6 5.9.2.2 0 00.3.1A58.6 58.6 0 0070.3 45.3v-.1c1.4-15-2.3-28-9.8-39.6a.2.2 0 00-.1-.1zM23.7 37.1c-3.4 0-6.2-3.1-6.2-7s2.7-7 6.2-7 6.3 3.2 6.2 7-2.8 7-6.2 7zm22.9 0c-3.4 0-6.2-3.1-6.2-7s2.7-7 6.2-7 6.3 3.2 6.2 7-2.8 7-6.2 7z"/></svg>
                    Mulai Gratis dengan Discord
                </a>
                <a href="#showcase" class="btn-hero btn-hero-outline">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                    Lihat Demo
                </a>
            </div>
            
            <div class="stats-bar">
                <div class="stat-item">
                    <div class="stat-number" id="landingUsers"><?= number_format($userCount) ?>+</div>
                    <div class="stat-text">Pengguna Terdaftar</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number" id="landingSent"><?= number_format($totalSent) ?>+</div>
                    <div class="stat-text">Pesan Terkirim</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">24/7</div>
                    <div class="stat-text">Uptime Sistem</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features -->
    <section class="section">
        <div class="section-header reveal">
            <h2>Fitur Unggulan</h2>
            <p>Semua yang Anda butuhkan untuk mengelola pesan otomatis Discord</p>
        </div>
        <div class="features-grid">
            <div class="feature-card fc-1 reveal">
                <div class="feature-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                </div>
                <h3>Auto Posting</h3>
                <p>Kirim pesan otomatis ke channel Discord sesuai jadwal. Atur interval dari detik hingga jam dengan mudah.</p>
            </div>
            <div class="feature-card fc-2 reveal">
                <div class="feature-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>
                </div>
                <h3>Multi Akun</h3>
                <p>Kelola banyak akun Discord dalam satu dashboard. Setiap akun memiliki jobs dan log terpisah.</p>
            </div>
            <div class="feature-card fc-3 reveal">
                <div class="feature-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <h3>Auto Slowmode</h3>
                <p>Set interval ke 0 detik dan sistem otomatis mengikuti slowmode channel. Adaptif terhadap perubahan pengaturan.</p>
            </div>
            <div class="feature-card fc-4 reveal">
                <div class="feature-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg>
                </div>
                <h3>Realtime Dashboard</h3>
                <p>Pantau semua aktivitas secara realtime via SSE. Log terkirim, error, dan statistik terupdate otomatis.</p>
            </div>
            <div class="feature-card fc-5 reveal">
                <div class="feature-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <h3>Error Detection</h3>
                <p>Deteksi otomatis saat jobs mengalami error. Notifikasi langsung ke browser Anda dan auto-stop untuk mencegah spam.</p>
            </div>
            <div class="feature-card fc-6 reveal">
                <div class="feature-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                </div>
                <h3>Premium System</h3>
                <p>Sistem pembayaran terintegrasi dengan QRIS. Upgrade ke premium untuk mengaktifkan autopost tanpa batas.</p>
            </div>
        </div>
    </section>

    <!-- Showcase Video -->
    <section class="showcase-section" id="showcase">
        <div class="section" style="max-width: 900px;">
            <div class="section-header reveal">
                <h2>Lihat Cara Kerjanya</h2>
                <p>Tutorial singkat cara menggunakan AutoPost dari awal hingga akhir</p>
            </div>
            <div class="video-wrapper reveal">
                <!-- Ganti VIDEO_ID dengan ID YouTube yang sesuai -->
                <div class="video-placeholder" id="videoPlaceholder">
                    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                    <p style="font-size:14px;">Video showcase segera hadir</p>
                    <p style="font-size:12px;opacity:0.6;">Ganti dengan URL YouTube Anda di kode sumber</p>
                </div>
                <!-- Uncomment dan ganti VIDEO_ID: -->
                <!-- <iframe src="https://www.youtube.com/embed/VIDEO_ID" title="AutoPost Demo" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe> -->
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="cta-section">
        <div class="cta-content reveal">
            <h2>Siap Mengotomasi Discord Anda?</h2>
            <p>Bergabung dengan <span id="ctaUserCount"><?= number_format($userCount) ?>+</span> pengguna yang sudah menggunakan AutoPost. Gratis untuk memulai, cukup login dengan Discord.</p>
            <a href="auth/discord-login.php" class="btn-hero btn-hero-primary" style="display:inline-flex; margin: 0 auto;">
                <svg width="20" height="20" viewBox="0 0 71 55" fill="white"><path d="M60.1 4.9A58.5 58.5 0 0045.4.2a.2.2 0 00-.2.1 40.8 40.8 0 00-1.8 3.7 54 54 0 00-16.2 0A37.4 37.4 0 0025.4.3a.2.2 0 00-.2-.1A58.4 58.4 0 0010.5 4.9a.2.2 0 00-.1.1C1.5 18.7-.9 32 .3 45.2v.1a58.8 58.8 0 0017.9 9.1.2.2 0 00.3-.1 42.1 42.1 0 003.6-5.9.2.2 0 00-.1-.3 38.8 38.8 0 01-5.5-2.7.2.2 0 01 0-.4l1.1-.9a.2.2 0 01.2 0 42 42 0 0035.6 0 .2.2 0 01.2 0l1.1.9a.2.2 0 010 .4 36.4 36.4 0 01-5.5 2.7.2.2 0 00-.1.3 47.3 47.3 0 003.6 5.9.2.2 0 00.3.1A58.6 58.6 0 0070.3 45.3v-.1c1.4-15-2.3-28-9.8-39.6a.2.2 0 00-.1-.1zM23.7 37.1c-3.4 0-6.2-3.1-6.2-7s2.7-7 6.2-7 6.3 3.2 6.2 7-2.8 7-6.2 7zm22.9 0c-3.4 0-6.2-3.1-6.2-7s2.7-7 6.2-7 6.3 3.2 6.2 7-2.8 7-6.2 7z"/></svg>
                Login dengan Discord — Gratis
            </a>
            <p style="color:var(--text-muted);font-size:12px;margin-top:16px;">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="vertical-align:middle;"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg>
                Akun baru otomatis terdaftar saat pertama kali login
            </p>
        </div>
    </section>

    <!-- Footer -->
    <footer class="landing-footer">
        <div style="max-width:600px;margin:0 auto;">
            <p style="margin-bottom:12px;color:var(--text-secondary);font-size:14px;">Dibuat oleh <strong style="color:var(--text-primary);">Abdillah Mukhair Ismail</strong></p>
            <div style="display:flex;gap:16px;justify-content:center;align-items:center;margin-bottom:16px;flex-wrap:wrap;">
                <a href="https://github.com/abdkupang" target="_blank" id="socialGithub" style="color:var(--text-muted);display:flex;align-items:center;gap:6px;font-size:13px;transition:color 0.2s;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='var(--text-muted)'">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 0C5.37 0 0 5.37 0 12c0 5.31 3.435 9.795 8.205 11.385.6.105.825-.255.825-.57 0-.285-.015-1.23-.015-2.235-3.015.555-3.795-.735-4.035-1.41-.135-.345-.72-1.41-1.23-1.695-.42-.225-1.02-.78-.015-.795.945-.015 1.62.87 1.845 1.23 1.08 1.815 2.805 1.305 3.495.99.105-.78.42-1.305.765-1.605-2.67-.3-5.46-1.335-5.46-5.925 0-1.305.465-2.385 1.23-3.225-.12-.3-.54-1.53.12-3.18 0 0 1.005-.315 3.3 1.23.96-.27 1.98-.405 3-.405s2.04.135 3 .405c2.295-1.56 3.3-1.23 3.3-1.23.66 1.65.24 2.88.12 3.18.765.84 1.23 1.905 1.23 3.225 0 4.605-2.805 5.625-5.475 5.925.435.375.81 1.095.81 2.22 0 1.605-.015 2.895-.015 3.3 0 .315.225.69.825.57A12.02 12.02 0 0024 12c0-6.63-5.37-12-12-12z"/></svg>
                    GitHub
                </a>
                <a href="https://www.facebook.com/profile.php?id=100067903944019" target="_blank" id="socialFacebook" style="color:var(--text-muted);display:flex;align-items:center;gap:6px;font-size:13px;transition:color 0.2s;" onmouseover="this.style.color='#1877F2'" onmouseout="this.style.color='var(--text-muted)'">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                    Facebook
                </a>
                <a href="https://www.instagram.com/abdkupang_?utm_source=ig_web_button_share_sheet&igsh=ZDNlZDc0MzIxNw==" target="_blank" id="socialInstagram" style="color:var(--text-muted);display:flex;align-items:center;gap:6px;font-size:13px;transition:color 0.2s;" onmouseover="this.style.color='#E4405F'" onmouseout="this.style.color='var(--text-muted)'">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1112.63 8 4 4 0 0116 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
                    Instagram
                </a>
                <a href="https://www.youtube.com/@abdkupang" target="_blank" id="socialYoutube" style="color:var(--text-muted);display:flex;align-items:center;gap:6px;font-size:13px;transition:color 0.2s;" onmouseover="this.style.color='#FF0000'" onmouseout="this.style.color='var(--text-muted)'">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M23.498 6.186a3.016 3.016 0 00-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 00.502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 002.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 002.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                    YouTube
                </a>
                <a href="https://www.tiktok.com/@abdkupang?is_from_webapp=1&sender_device=pc" target="_blank" id="socialTiktok" style="color:var(--text-muted);display:flex;align-items:center;gap:6px;font-size:13px;transition:color 0.2s;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='var(--text-muted)'">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M19.59 6.69a4.83 4.83 0 01-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 01-2.88 2.5 2.89 2.89 0 01-2.89-2.89 2.89 2.89 0 012.89-2.89c.28 0 .54.04.79.1v-3.5a6.37 6.37 0 00-.79-.05A6.34 6.34 0 003.15 15.2a6.34 6.34 0 0010.86 4.48v-7.13a8.16 8.16 0 004.77 1.53v-3.44a4.85 4.85 0 01-.81-.07 4.86 4.86 0 01-2.38-.88v-2z"/></svg>
                    TikTok
                </a>
                <a href="https://discord.com/users/789790219720982552" target="_blank" id="socialDiscord" style="color:var(--text-muted);display:flex;align-items:center;gap:6px;font-size:13px;transition:color 0.2s;" onmouseover="this.style.color='#5865F2'" onmouseout="this.style.color='var(--text-muted)'">
                    <svg width="16" height="16" viewBox="0 0 71 55" fill="currentColor"><path d="M60.1 4.9A58.5 58.5 0 0045.4.2a.2.2 0 00-.2.1 40.8 40.8 0 00-1.8 3.7 54 54 0 00-16.2 0A37.4 37.4 0 0025.4.3a.2.2 0 00-.2-.1A58.4 58.4 0 0010.5 4.9a.2.2 0 00-.1.1C1.5 18.7-.9 32 .3 45.2v.1a58.8 58.8 0 0017.9 9.1.2.2 0 00.3-.1 42.1 42.1 0 003.6-5.9.2.2 0 00-.1-.3 38.8 38.8 0 01-5.5-2.7.2.2 0 01 0-.4l1.1-.9a.2.2 0 01.2 0 42 42 0 0035.6 0 .2.2 0 01.2 0l1.1.9a.2.2 0 010 .4 36.4 36.4 0 01-5.5 2.7.2.2 0 00-.1.3 47.3 47.3 0 003.6 5.9.2.2 0 00.3.1A58.6 58.6 0 0070.3 45.3v-.1c1.4-15-2.3-28-9.8-39.6a.2.2 0 00-.1-.1zM23.7 37.1c-3.4 0-6.2-3.1-6.2-7s2.7-7 6.2-7 6.3 3.2 6.2 7-2.8 7-6.2 7zm22.9 0c-3.4 0-6.2-3.1-6.2-7s2.7-7 6.2-7 6.3 3.2 6.2 7-2.8 7-6.2 7z"/></svg>
                    Discord
                </a>
            </div>
            <p>© <?= date('Y') ?> AutoPost — Discord Bot Auto Messaging Platform</p>
        </div>
    </footer>

    <script>
        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            document.getElementById('landingNav').classList.toggle('scrolled', window.scrollY > 50);
        });
        
        // Reveal on scroll
        const revealElements = document.querySelectorAll('.reveal');
        const revealObserver = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('visible');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15 });
        revealElements.forEach(function(el) { revealObserver.observe(el); });
        
        // Smooth scroll
        document.querySelectorAll('a[href^="#"]').forEach(function(a) {
            a.addEventListener('click', function(e) {
                e.preventDefault();
                var target = document.querySelector(this.getAttribute('href'));
                if (target) target.scrollIntoView({ behavior: 'smooth' });
            });
        });

        // Realtime stats via SSE
        function formatNum(n) { return n.toLocaleString('id-ID'); }
        if (window.EventSource) {
            const source = new EventSource('api/sse.php?scope=public');
            source.addEventListener('public_stats', function(e) {
                try {
                    const d = JSON.parse(e.data);
                    var usersEl = document.getElementById('landingUsers');
                    var sentEl = document.getElementById('landingSent');
                    var ctaEl = document.getElementById('ctaUserCount');
                    if (usersEl) usersEl.textContent = formatNum(d.users) + '+';
                    if (sentEl) sentEl.textContent = formatNum(d.sent) + '+';
                    if (ctaEl) ctaEl.textContent = formatNum(d.users) + '+';
                } catch(err) {}
            });
        }
    </script>
</body>
</html>
