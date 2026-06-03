<?php
require_once 'config.php';
require_once 'includes/auth.php';
requireLogin();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium - AutoPost</title>
    <link rel="manifest" href="manifest.json">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<?php $displayName = $_SESSION['username'] ?: ($_SESSION['email'] ?? $_SESSION['phone'] ?? 'User'); ?>
<body data-username="<?= htmlspecialchars($displayName) ?>" data-role="<?= htmlspecialchars($_SESSION['role'] ?? 'user') ?>" data-premium="<?= htmlspecialchars($_SESSION['premium_until'] ?? '') ?>">
    <div class="app-layout">
        <div id="sidebar-slot" data-page="payment"></div>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="vertical-align:middle;margin-right:8px;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>Premium</h1>
                    <p>Aktifkan worker otomatis untuk autopost</p>
                </div>
            </div>

            <div class="page-body">
                <!-- Premium Status -->
                <div class="card mb-4 fade-in" id="premiumStatusCard">
                    <div class="card-body" style="text-align:center;padding:32px;">
                        <div id="premiumStatus" style="font-size:14px;color:var(--text-secondary);">Memuat status premium...</div>
                    </div>
                </div>

                <!-- Packages -->
                <h2 style="font-size:18px;margin-bottom:16px;color:var(--text-primary);"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="vertical-align:middle;margin-right:6px;"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>Pilih Paket</h2>
                <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:24px;" id="packagesGrid">
                    <div class="stat-card fade-in" style="text-align:center;padding:24px;"><span class="spinner"></span></div>
                </div>

                <!-- WhatsApp Contact Info -->
                <div class="card mb-4 fade-in" style="border:1px solid rgba(37,211,102,0.3);">
                    <div class="card-body" style="text-align:center;padding:28px;">
                        <div style="font-size:40px;margin-bottom:12px;">
                            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#25D366" stroke-width="1.5" stroke-linecap="round">
                                <path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/>
                            </svg>
                        </div>
                        <h3 style="color:var(--text-primary);font-size:16px;margin-bottom:8px;">Hubungi Admin via WhatsApp</h3>
                        <p style="color:var(--text-secondary);font-size:13px;margin-bottom:16px;">Untuk melakukan pembayaran premium, silakan hubungi admin melalui WhatsApp. Admin akan membantu proses pembayaran dan aktivasi premium Anda.</p>
                        <a href="https://wa.me/6282196481822?text=Halo%20Admin%2C%20saya%20ingin%20membeli%20paket%20premium%20AutoPost.%20Username%3A%20<?= urlencode($displayName) ?>" 
                           target="_blank" 
                           class="btn btn-success" 
                           style="display:inline-flex;align-items:center;gap:8px;padding:12px 24px;font-size:14px;background:#25D366;border-color:#25D366;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                <path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/>
                            </svg>
                            Chat Admin Sekarang
                        </a>
                        <p style="color:var(--text-muted);font-size:11px;margin-top:12px;">No. WhatsApp: 0821-9648-1822</p>
                    </div>
                </div>

                <!-- Payment History -->
                <div class="card fade-in">
                    <div class="card-header"><h3><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="vertical-align:middle;margin-right:6px;"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>Riwayat Pembayaran</h3></div>
                    <div class="card-body" style="padding:0;">
                        <div class="table-wrapper desktop-only">
                            <table>
                                <thead><tr><th>Paket</th><th>Nominal</th><th>Status</th><th>Tanggal</th></tr></thead>
                                <tbody id="paymentHistory"><tr><td colspan="4" class="text-center" style="padding:24px;color:var(--text-muted);">Memuat...</td></tr></tbody>
                            </table>
                        </div>
                        <div class="mobile-only" id="paymentCards" style="padding:16px;"></div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/app.js?v=<?=time()?>"></script>
    <script>
        // Helper: format seconds into granular duration string
        function formatDurationGranular(totalSeconds) {
            if (totalSeconds <= 0) return '0 detik';
            const years = Math.floor(totalSeconds / (365.25 * 86400));
            totalSeconds %= Math.floor(365.25 * 86400);
            const months = Math.floor(totalSeconds / (30 * 86400));
            totalSeconds %= (30 * 86400);
            const days = Math.floor(totalSeconds / 86400);
            totalSeconds %= 86400;
            const hours = Math.floor(totalSeconds / 3600);
            totalSeconds %= 3600;
            const minutes = Math.floor(totalSeconds / 60);
            const seconds = totalSeconds % 60;
            const parts = [];
            if (years > 0) parts.push(years + ' tahun');
            if (months > 0) parts.push(months + ' bulan');
            if (days > 0) parts.push(days + ' hari');
            if (hours > 0) parts.push(hours + ' jam');
            if (minutes > 0) parts.push(minutes + ' menit');
            if (seconds > 0 && parts.length < 3) parts.push(seconds + ' detik');
            return parts.join(' ') || '0 detik';
        }

        let premiumSecondsLeft = 0;
        let premiumCountdownTimer = null;

        function renderPremiumCountdown() {
            const el = document.getElementById('premiumCountdownValue');
            if (!el) return;
            if (premiumSecondsLeft <= 0) {
                el.textContent = 'Expired';
                if (premiumCountdownTimer) { clearInterval(premiumCountdownTimer); premiumCountdownTimer = null; }
                // Re-fetch status from server
                setTimeout(() => loadPremiumStatus(), 1000);
                return;
            }
            el.textContent = formatDurationGranular(premiumSecondsLeft);
        }

        async function loadPremiumStatus() {
            try {
                const data = await apiGet(API.payment + '?action=my-premium');
                const el = document.getElementById('premiumStatus');
                if (premiumCountdownTimer) { clearInterval(premiumCountdownTimer); premiumCountdownTimer = null; }
                
                const userRole = document.body.dataset.role || 'user';
                
                if (userRole === 'superadmin') {
                    el.innerHTML = '<div style="font-size:48px;margin-bottom:12px;"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--success)" stroke-width="1.5" stroke-linecap="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></div>' +
                        '<h3 style="color:var(--success);font-size:20px;">Premium Permanent!</h3>' +
                        '<p style="color:var(--text-muted);margin-top:8px;">Akun Anda memiliki akses <strong style="color:var(--text-primary);">Superadmin</strong></p>' +
                        '<p style="color:var(--success);font-size:14px;margin-top:4px;"><svg width="12" height="12" viewBox="0 0 24 24" fill="var(--success)" style="vertical-align:middle;margin-right:4px;"><path d="M18.178 8c5.096 0 5.096 8 0 8-5.095 0-7.133-8-12.739-8-4.585 0-4.585 8 0 8 5.606 0 7.644-8 12.74-8z"/></svg>Akses Tak Terbatas</p>' +
                        '<p style="color:var(--text-muted);font-size:12px;margin-top:12px;">Worker autopost berjalan otomatis. Anda tidak perlu memperpanjang paket.</p>';
                } else if (data.is_active) {
                    premiumSecondsLeft = data.seconds_left || 0;
                    el.innerHTML = '<div style="font-size:48px;margin-bottom:12px;"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--success)" stroke-width="1.5" stroke-linecap="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></div>' +
                        '<h3 style="color:var(--success);font-size:20px;">Premium Aktif!</h3>' +
                        '<p style="color:var(--text-muted);margin-top:8px;">Berlaku sampai: <strong style="color:var(--text-primary);">' +
                        serverDate(data.premium_until).toLocaleDateString('id-ID', {day:'numeric',month:'long',year:'numeric',hour:'2-digit',minute:'2-digit'}) +
                        '</strong></p>' +
                        '<p style="color:var(--success);font-size:14px;margin-top:4px;"><svg width="12" height="12" viewBox="0 0 24 24" fill="var(--success)" style="vertical-align:middle;margin-right:4px;"><circle cx="12" cy="12" r="10"/></svg><span id="premiumCountdownValue">' + formatDurationGranular(premiumSecondsLeft) + '</span> tersisa</p>' +
                        '<p style="color:var(--text-muted);font-size:12px;margin-top:12px;">Worker autopost berjalan otomatis. Anda dapat memperpanjang kapan saja.</p>';
                    
                    // Start real-time countdown
                    premiumCountdownTimer = setInterval(() => {
                        premiumSecondsLeft--;
                        renderPremiumCountdown();
                    }, 1000);
                } else {
                    el.innerHTML = '<div style="font-size:48px;margin-bottom:12px;"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--text-muted)" stroke-width="1.5" stroke-linecap="round"><path d="M17 18a5 5 0 00-10 0"/><line x1="12" y1="2" x2="12" y2="9"/><line x1="4.22" y1="10.22" x2="5.64" y2="11.64"/><line x1="1" y1="18" x2="3" y2="18"/><line x1="21" y1="18" x2="23" y2="18"/><line x1="18.36" y1="11.64" x2="19.78" y2="10.22"/><line x1="23" y1="22" x2="1" y2="22"/><polyline points="8 6 12 2 16 6"/></svg></div>' +
                        '<h3 style="color:var(--text-muted);font-size:20px;">Belum Premium</h3>' +
                        '<p style="color:var(--text-secondary);margin-top:8px;">Upgrade ke premium untuk mengaktifkan auto-worker.</p>';
                }
            } catch(e) {}
        }

        async function loadPackages() {
            try {
                const pkgs = await apiGet(API.payment + '?action=packages');
                const grid = document.getElementById('packagesGrid');
                const colors = ['var(--text-muted)', 'var(--info)', 'var(--accent-primary)', 'var(--warning)', 'var(--success)'];
                const waBase = 'https://wa.me/6282196481822?text=';
                const displayName = document.body.dataset.username || 'User';
                grid.innerHTML = pkgs.map((p, i) => {
                    const color = colors[i % colors.length];
                    const isPopular = p.key === '3months';
                    const waMsg = encodeURIComponent('Halo Admin, saya ingin membeli paket *' + p.label + '* (Rp ' + p.amount.toLocaleString('id-ID') + ') untuk akun: ' + displayName);
                    return '<div class="stat-card fade-in" style="padding:24px;text-align:center;position:relative;border:2px solid ' + (isPopular ? 'var(--accent-primary)' : 'transparent') + ';">' +
                        (isPopular ? '<div style="position:absolute;top:-10px;left:50%;transform:translateX(-50%);background:var(--accent-gradient);color:#fff;padding:2px 12px;border-radius:10px;font-size:10px;font-weight:600;">POPULER</div>' : '') +
                        '<div style="font-size:28px;margin-bottom:8px;color:' + color + ';"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></div>' +
                        '<div style="font-weight:700;font-size:16px;color:var(--text-primary);margin-bottom:4px;">' + escapeHtml(p.label) + '</div>' +
                        '<div style="font-size:24px;font-weight:800;color:' + color + ';margin:12px 0;">Rp ' + p.amount.toLocaleString('id-ID') + '</div>' +
                        '<div style="font-size:12px;color:var(--text-muted);">' + p.days + ' hari akses</div>' +
                        '<a href="' + waBase + waMsg + '" target="_blank" class="btn btn-success btn-sm" style="margin-top:12px;width:100%;display:inline-flex;align-items:center;justify-content:center;gap:6px;background:#25D366;border-color:#25D366;text-decoration:none;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 11.5a8.38 8.38 0 01-.9 3.8 8.5 8.5 0 01-7.6 4.7 8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8 8.5 8.5 0 014.7-7.6 8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/></svg> Pesan via WA</a>' +
                    '</div>';
                }).join('');
            } catch(e) {}
        }

        async function loadPaymentHistory() {
            try {
                const payments = await apiGet(API.payment + '?action=my-payments');
                const tbody = document.getElementById('paymentHistory');
                const cards = document.getElementById('paymentCards');
                if (!payments || payments.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="4" class="text-center" style="padding:24px;color:var(--text-muted);">Belum ada pembayaran</td></tr>';
                    cards.innerHTML = '<div style="text-align:center;padding:24px;color:var(--text-muted);">Belum ada pembayaran</div>';
                    return;
                }
                const statusMap = {
                    pending: '<span class="badge badge-started"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg> Pending</span>',
                    paid: '<span class="badge badge-active">✓ Dibayar</span>',
                    rejected: '<span class="badge badge-inactive">✗ Ditolak</span>',
                    expired: '<span class="badge badge-inactive"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg> Expired</span>',
                };
                tbody.innerHTML = payments.map(p => '<tr>' +
                    '<td style="font-weight:500;">' + escapeHtml(p.package) + '</td>' +
                    '<td>Rp ' + parseInt(p.amount).toLocaleString('id-ID') + '</td>' +
                    '<td>' + (statusMap[p.status] || p.status) + '</td>' +
                    '<td style="font-size:12px;color:var(--text-muted);">' + formatTimeAgo(p.created_at) + '</td>' +
                '</tr>').join('');
                cards.innerHTML = payments.map(p => '<div class="log-card">' +
                    '<div class="log-card-header"><span class="log-card-user">' + escapeHtml(p.package) + '</span>' + (statusMap[p.status] || p.status) + '</div>' +
                    '<div class="log-card-body">' +
                        '<div class="log-card-row"><span class="log-card-label">Nominal</span><span class="log-card-value">Rp ' + parseInt(p.amount).toLocaleString('id-ID') + '</span></div>' +
                        '<div class="log-card-row"><span class="log-card-label">Tanggal</span><span class="log-card-value">' + formatTimeAgo(p.created_at) + '</span></div>' +
                    '</div>' +
                '</div>').join('');
            } catch(e) {}
        }

        // Register page refresh for pull-to-refresh
        registerPageRefresh(async () => {
            await Promise.all([loadPremiumStatus(), loadPackages(), loadPaymentHistory()]);
        });

        // Init
        Promise.all([loadPremiumStatus(), loadPackages(), loadPaymentHistory()]);
    </script>
</body>
</html>
