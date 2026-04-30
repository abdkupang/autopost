<?php
require_once 'config.php';
require_once 'includes/auth.php';
requireSuperadmin();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Admin - AutoPost</title>
    <link rel="manifest" href="manifest.json">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<?php $displayName = $_SESSION['username'] ?: ($_SESSION['email'] ?? 'User'); ?>
<body data-userid="<?= htmlspecialchars($_SESSION['user_id'] ?? '') ?>" data-username="<?= htmlspecialchars($displayName) ?>" data-role="<?= htmlspecialchars($_SESSION['role'] ?? 'user') ?>" data-premium="<?= htmlspecialchars($_SESSION['premium_until'] ?? '') ?>" data-avatar="<?= htmlspecialchars($_SESSION['avatar_url'] ?? '') ?>">
    <div class="app-layout">
        <div id="sidebar-slot" data-page="admin"></div>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="vertical-align:middle;margin-right:8px;"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>Panel Admin</h1>
                    <p>Kelola seluruh sistem sebagai Superadmin</p>
                </div>
            </div>

            <div class="page-body">
                <!-- Stats -->
                <div class="stats-grid" style="grid-template-columns:repeat(auto-fit,minmax(120px,1fr));margin-bottom:24px;">
                    <div class="stat-card stat-accounts fade-in" style="padding:16px;">
                        <div class="stat-value" style="font-size:24px;" id="sUsers">-</div>
                        <div class="stat-label" style="font-size:11px;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> Users</div>
                    </div>
                    <div class="stat-card stat-active fade-in-delay-1" style="padding:16px;">
                        <div class="stat-value" style="font-size:24px;" id="sAccounts">-</div>
                        <div class="stat-label" style="font-size:11px;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="11" width="18" height="10" rx="2"/><circle cx="12" cy="5" r="2"/><path d="M12 7v4"/><line x1="8" y1="16" x2="8" y2="16.01"/><line x1="16" y1="16" x2="16" y2="16.01"/></svg> Akun</div>
                    </div>
                    <div class="stat-card stat-sent fade-in-delay-2" style="padding:16px;">
                        <div class="stat-value" style="font-size:24px;" id="sJobs">-</div>
                        <div class="stat-label" style="font-size:11px;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg> Jobs</div>
                    </div>
                    <div class="stat-card stat-failed fade-in-delay-3" style="padding:16px;">
                        <div class="stat-value" style="font-size:24px;" id="sLogs">-</div>
                        <div class="stat-label" style="font-size:11px;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg> Logs</div>
                    </div>
                    <div class="stat-card fade-in" style="padding:16px;border-color:rgba(245,158,11,0.3);">
                        <div class="stat-value" style="font-size:24px;color:var(--warning);" id="sPending">-</div>
                        <div class="stat-label" style="font-size:11px;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg> Pending</div>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="admin-tabs">
                    <button class="admin-tab active" data-tab="users" onclick="switchTab('users', this)"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> Users</button>
                    <button class="admin-tab" data-tab="accounts" onclick="switchTab('accounts', this)"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="11" width="18" height="10" rx="2"/><circle cx="12" cy="5" r="2"/><path d="M12 7v4"/><line x1="8" y1="16" x2="8" y2="16.01"/><line x1="16" y1="16" x2="16" y2="16.01"/></svg> Akun</button>
                    <button class="admin-tab" data-tab="jobs" onclick="switchTab('jobs', this)"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg> Jobs</button>
                    <button class="admin-tab" data-tab="logs" onclick="switchTab('logs', this)"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg> Logs</button>
                    <button class="admin-tab" data-tab="payments" onclick="switchTab('payments', this)"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg> Bayar</button>
                </div>

                <!-- Users Tab -->
                <div class="admin-panel" id="panel-users">
                    <div class="card fade-in">
                        <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                            <h3><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> Kelola Users</h3>
                            <input type="text" id="userSearchInput" class="form-control" placeholder="Cari email, WA, username..." oninput="filterUsers()" style="max-width:250px;padding:6px 12px;font-size:12px;">
                        </div>
                        <div class="card-body" style="padding:0;">
                            <div class="table-wrapper desktop-only">
                                <table><thead><tr><th>ID</th><th>Email/WA</th><th>Role</th><th>Premium</th><th>Aksi</th></tr></thead>
                                <tbody id="usersTable"><tr><td colspan="5" class="text-center" style="padding:32px;color:var(--text-muted);">Memuat...</td></tr></tbody></table>
                            </div>
                            <div class="mobile-only" id="usersCards" style="padding:16px;"></div>
                        </div>
                    </div>
                </div>

                <!-- Accounts Tab -->
                <div class="admin-panel" id="panel-accounts" style="display:none;">
                    <div class="card fade-in">
                        <div class="card-header"><h3><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="11" width="18" height="10" rx="2"/><circle cx="12" cy="5" r="2"/><path d="M12 7v4"/><line x1="8" y1="16" x2="8" y2="16.01"/><line x1="16" y1="16" x2="16" y2="16.01"/></svg> Semua Akun Discord</h3></div>
                        <div class="card-body" style="padding:0;">
                            <div class="table-wrapper desktop-only">
                                <table><thead><tr><th>Akun</th><th>Owner</th><th>Jobs</th><th>Aksi</th></tr></thead>
                                <tbody id="accountsTable"><tr><td colspan="4" class="text-center" style="padding:32px;color:var(--text-muted);">Memuat...</td></tr></tbody></table>
                            </div>
                            <div class="mobile-only" id="accountsCards" style="padding:16px;"></div>
                        </div>
                    </div>
                </div>

                <!-- Jobs Tab -->
                <div class="admin-panel" id="panel-jobs" style="display:none;">
                    <div class="card fade-in">
                        <div class="card-header"><h3><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg> Semua Autopost Jobs</h3></div>
                        <div class="card-body" style="padding:0;">
                            <div class="table-wrapper desktop-only">
                                <table><thead><tr><th>Akun</th><th>Channel</th><th>Durasi</th><th>Status</th><th>Aksi</th></tr></thead>
                                <tbody id="jobsTable"><tr><td colspan="5" class="text-center" style="padding:32px;color:var(--text-muted);">Memuat...</td></tr></tbody></table>
                            </div>
                            <div class="mobile-only" id="jobsCards" style="padding:16px;"></div>
                        </div>
                    </div>
                </div>

                <!-- Logs Tab -->
                <div class="admin-panel" id="panel-logs" style="display:none;">
                    <div class="card fade-in">
                        <div class="card-header">
                            <h3><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg> Kelola Logs</h3>
                            <button class="btn btn-danger btn-sm" onclick="clearAllLogs()"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg> Hapus Semua Log</button>
                        </div>
                        <div class="card-body" style="padding:0;">
                            <div class="table-wrapper desktop-only">
                                <table><thead><tr><th>Akun</th><th>Channel</th><th>Status</th><th>Info</th><th>Waktu</th></tr></thead>
                                <tbody id="logsTable"><tr><td colspan="5" class="text-center" style="padding:32px;color:var(--text-muted);">Memuat...</td></tr></tbody></table>
                            </div>
                            <div class="mobile-only" id="logsCards" style="padding:16px;"></div>
                        </div>
                    </div>
                </div>

                <!-- Payments Tab -->
                <div class="admin-panel" id="panel-payments" style="display:none;">
                    <div class="card fade-in">
                        <div class="card-header">
                            <h3><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6"/></svg> Pembayaran</h3>
                            <div class="flex gap-2">
                                <button class="btn btn-warning btn-sm pay-filter active" onclick="loadPayments('pending', this)">Pending</button>
                                <button class="btn btn-outline btn-sm pay-filter" onclick="loadPayments('paid', this)">Paid</button>
                                <button class="btn btn-outline btn-sm pay-filter" onclick="loadPayments('all', this)">Semua</button>
                            </div>
                        </div>
                        <div class="card-body" style="padding:0;">
                            <div class="table-wrapper desktop-only">
                                <table><thead><tr><th>User</th><th>Paket</th><th>Nominal</th><th>Order ID</th><th>Status</th><th>Tanggal</th><th>Aksi</th></tr></thead>
                                <tbody id="paymentsTable"><tr><td colspan="7" class="text-center" style="padding:32px;color:var(--text-muted);">Memuat...</td></tr></tbody></table>
                            </div>
                            <div class="mobile-only" id="paymentsCards" style="padding:16px;"></div>
                        </div>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- Premium Modal -->
    <div class="modal-overlay" id="premiumModal">
        <div class="modal" style="max-width:420px;">
            <div class="modal-header">
                <h3><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg> Atur Premium</h3>
                <button class="modal-close" onclick="closeModal('premiumModal')">✕</button>
            </div>
            <div class="modal-body">
                <p style="color:var(--text-secondary);font-size:13px;margin-bottom:12px;" id="premiumUserLabel"></p>
                <label class="form-label">Durasi Premium</label>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                    <div>
                        <label style="font-size:11px;color:var(--text-muted);">Jam</label>
                        <input type="number" class="form-control" id="premHours" value="0" min="0" style="padding:8px;">
                    </div>
                    <div>
                        <label style="font-size:11px;color:var(--text-muted);">Hari</label>
                        <input type="number" class="form-control" id="premDays" value="0" min="0" style="padding:8px;">
                    </div>
                    <div>
                        <label style="font-size:11px;color:var(--text-muted);">Bulan</label>
                        <input type="number" class="form-control" id="premMonths" value="0" min="0" style="padding:8px;">
                    </div>
                    <div>
                        <label style="font-size:11px;color:var(--text-muted);">Tahun</label>
                        <input type="number" class="form-control" id="premYears" value="0" min="0" style="padding:8px;">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal('premiumModal')">Batal</button>
                <button class="btn btn-success" id="premiumConfirmBtn" onclick="savePremium()"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg> Tambahkan</button>
            </div>
        </div>
    </div>

    <script src="assets/js/app.js?v=<?=time()?>"></script>
    <script>
        const ADM = 'api/admin.php';
        let _premUserId = null;

        function switchTab(tab, btn) {
            document.querySelectorAll('.admin-panel').forEach(p => p.style.display = 'none');
            document.querySelectorAll('.admin-tab').forEach(t => t.classList.remove('active'));
            document.getElementById('panel-' + tab).style.display = 'block';
            if (btn) btn.classList.add('active');
        }

        async function refreshAll() {
            // Show loading skeletons
            ['usersTable','accountsTable','jobsTable','logsTable','paymentsTable'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.innerHTML = '<tr><td colspan="6" class="text-center" style="padding:32px;color:var(--text-muted);"><span class="spinner"></span> Memuat data...</td></tr>';
            });
            ['usersCards','accountsCards','jobsCards','logsCards','paymentsCards'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.innerHTML = '<div style="text-align:center;padding:32px;color:var(--text-muted);"><span class="spinner"></span> Memuat...</div>';
            });
            await Promise.all([loadStats(), loadUsers(), loadAccounts(), loadJobs(), loadAdminLogs(), loadPayments('pending')]);
        }

        async function loadStats() {
            try {
                const s = await apiGet(ADM + '?action=stats');
                document.getElementById('sUsers').textContent = s.total_users || 0;
                document.getElementById('sAccounts').textContent = s.total_accounts || 0;
                document.getElementById('sJobs').textContent = (s.total_jobs || 0) + ' (' + (s.active_jobs || 0) + ' aktif)';
                document.getElementById('sLogs').textContent = s.total_logs || 0;
                // Load pending payments count
                try {
                    const pend = await apiGet(API.payment + '?action=all-payments&status=pending');
                    document.getElementById('sPending').textContent = (pend || []).length;
                } catch(e) { document.getElementById('sPending').textContent = '0'; }
            } catch(e) {}
        }

        let allUsersData = [];
        // ===== USERS =====
        async function loadUsers() {
            try {
                const users = await apiGet(ADM + '?action=users');
                allUsersData = users;
                renderUsers(users);
            } catch(e) { showToast('Gagal memuat users', 'error'); }
        }


        function renderUsers(users) {
            const tbody = document.getElementById('usersTable');
            const cards = document.getElementById('usersCards');
            if (!users.length) { tbody.innerHTML = '<tr><td colspan="5" class="text-center" style="padding:32px;color:var(--text-muted);">Tidak ada user</td></tr>'; cards.innerHTML = ''; return; }
            
            function formatPremiumTime(ms) {
                if (ms <= 0) return 'Expired';
                const d = Math.floor(ms / 86400000);
                const h = Math.floor((ms % 86400000) / 3600000);
                const m = Math.floor((ms % 3600000) / 60000);
                if (d > 0) return d + ' Hari ' + h + ' Jam';
                if (h > 0) return h + ' Jam ' + m + ' Mnt';
                return m > 0 ? m + ' Menit' : '< 1 Menit';
            }

            function premBadge(u) {
                if (u.role === 'superadmin') return '<span class="badge badge-active" title="Permanent"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18.178 8c5.096 0 5.096 8 0 8-5.095 0-7.133-8-12.739-8-4.585 0-4.585 8 0 8 5.606 0 7.644-8 12.74-8z"/></svg> Permanent</span>';
                if (parseInt(u.is_premium)) {
                    let durText = 'Aktif';
                    if (u.premium_until) {
                        const ms = serverDate(u.premium_until).getTime() - Date.now();
                        durText = formatPremiumTime(ms);
                    }
                    return '<span class="badge badge-active prem-badge" data-until="' + (u.premium_until || '') + '"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg> <span class="prem-time">' + durText + '</span></span>';
                }
                return '<span class="badge badge-inactive">✗ Free</span>';
            }

            const currentUserId = document.body.dataset.userid;
            
            tbody.innerHTML = users.map((u, idx) => {
                const isMe = u.id == currentUserId;
                const avatarSrc = u.avatar_url || (u.discord_id && u.discord_avatar ? 'https://cdn.discordapp.com/avatars/' + u.discord_id + '/' + u.discord_avatar + '.png?size=64' : '');
                const avatarHtml = avatarSrc ? '<img src="' + avatarSrc + '" style="width:28px;height:28px;border-radius:50%;object-fit:cover;vertical-align:middle;margin-right:6px;" onerror="this.style.display=\'none\'">' : '';
                const userDisplay = u.discord_id ? '<span style="display:inline-flex;align-items:center;gap:5px;">' + avatarHtml + '<svg width="14" height="14" viewBox="0 0 71 55" fill="#5865F2"><path d="M60.1 4.9A58.5 58.5 0 0045.4.2a.2.2 0 00-.2.1 40.8 40.8 0 00-1.8 3.7 54 54 0 00-16.2 0A37.4 37.4 0 0025.4.3a.2.2 0 00-.2-.1A58.4 58.4 0 0010.5 4.9a.2.2 0 00-.1.1C1.5 18.7-.9 32 .3 45.2v.1a58.8 58.8 0 0017.9 9.1.2.2 0 00.3-.1 42.1 42.1 0 003.6-5.9.2.2 0 00-.1-.3 38.8 38.8 0 01-5.5-2.7.2.2 0 01 0-.4l1.1-.9a.2.2 0 01.2 0 42 42 0 0035.6 0 .2.2 0 01.2 0l1.1.9a.2.2 0 010 .4 36.4 36.4 0 01-5.5 2.7.2.2 0 00-.1.3 47.3 47.3 0 003.6 5.9.2.2 0 00.3.1A58.6 58.6 0 0070.3 45.3v-.1c1.4-15-2.3-28-9.8-39.6a.2.2 0 00-.1-.1zM23.7 37.1c-3.4 0-6.2-3.1-6.2-7s2.7-7 6.2-7 6.3 3.2 6.2 7-2.8 7-6.2 7zm22.9 0c-3.4 0-6.2-3.1-6.2-7s2.7-7 6.2-7 6.3 3.2 6.2 7-2.8 7-6.2 7z"/></svg> ' + escapeHtml(u.username) + '</span>' + (u.email ? '<br><span style="font-size:11px;color:var(--text-muted);">' + escapeHtml(u.email) + '</span>' : '') : escapeHtml(u.email || u.username || '-');
                return '<tr>' +
                '<td>' + (idx + 1) + '</td>' +
                '<td style="font-weight:500;">' + userDisplay + '</td>' +
                '<td>' + (u.role === 'superadmin' ? '<span class="badge badge-started"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> SA</span>' : '<span class="badge badge-inactive"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></span>') + '</td>' +
                '<td>' + premBadge(u) + '</td>' +
                '<td><div class="flex gap-2">' +
                    '<select class="form-control" style="padding:4px 6px;font-size:11px;width:auto;" onchange="changeRole(' + u.id + ', this.value)"' + (isMe ? ' disabled' : '') + '>' +
                        '<option value="user"' + (u.role !== 'superadmin' ? ' selected' : '') + '>User</option>' +
                        '<option value="superadmin"' + (u.role === 'superadmin' ? ' selected' : '') + '>SA</option>' +
                    '</select>' +
                    '<button class="btn btn-success btn-sm" style="font-size:10px;" onclick="showPremiumModal(' + u.id + ',\'' + escapeHtml(u.email || u.username) + '\')"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></button>' +
                    '<button class="btn btn-warning btn-sm" style="font-size:10px;" onclick="removePremium(' + u.id + ',\'' + escapeHtml(u.email || u.username) + '\')" title="Hapus Premium"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></button>' +
                    (isMe ? '' : '<button class="btn btn-danger btn-sm" onclick="adminDeleteUser(' + u.id + ',\'' + escapeHtml(u.email || u.username) + '\')"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg></button>') +
                '</div></td>' +
            '</tr>';
            }).join('');
            
            cards.innerHTML = users.map((u, idx) => {
                const isMe = u.id == currentUserId;
                const cAvatarSrc = u.avatar_url || (u.discord_id && u.discord_avatar ? 'https://cdn.discordapp.com/avatars/' + u.discord_id + '/' + u.discord_avatar + '.png?size=64' : '');
                const cAvatarHtml = cAvatarSrc ? '<img src="' + cAvatarSrc + '" style="width:24px;height:24px;border-radius:50%;object-fit:cover;vertical-align:middle;margin-right:4px;" onerror="this.style.display=\'none\'">' : '';
                const cardUserDisplay = u.discord_id ? cAvatarHtml + '<svg width="12" height="12" viewBox="0 0 71 55" fill="#5865F2" style="vertical-align:middle;margin-right:4px;"><path d="M60.1 4.9A58.5 58.5 0 0045.4.2a.2.2 0 00-.2.1 40.8 40.8 0 00-1.8 3.7 54 54 0 00-16.2 0A37.4 37.4 0 0025.4.3a.2.2 0 00-.2-.1A58.4 58.4 0 0010.5 4.9a.2.2 0 00-.1.1C1.5 18.7-.9 32 .3 45.2v.1a58.8 58.8 0 0017.9 9.1.2.2 0 00.3-.1 42.1 42.1 0 003.6-5.9.2.2 0 00-.1-.3 38.8 38.8 0 01-5.5-2.7.2.2 0 01 0-.4l1.1-.9a.2.2 0 01.2 0 42 42 0 0035.6 0 .2.2 0 01.2 0l1.1.9a.2.2 0 010 .4 36.4 36.4 0 01-5.5 2.7.2.2 0 00-.1.3 47.3 47.3 0 003.6 5.9.2.2 0 00.3.1A58.6 58.6 0 0070.3 45.3v-.1c1.4-15-2.3-28-9.8-39.6a.2.2 0 00-.1-.1zM23.7 37.1c-3.4 0-6.2-3.1-6.2-7s2.7-7 6.2-7 6.3 3.2 6.2 7-2.8 7-6.2 7zm22.9 0c-3.4 0-6.2-3.1-6.2-7s2.7-7 6.2-7 6.3 3.2 6.2 7-2.8 7-6.2 7z"/></svg>' + escapeHtml(u.username) : escapeHtml(u.email || u.username || '-');
                return '<div class="log-card">' +
                '<div class="log-card-header"><span class="log-card-user">' + (idx + 1) + '. ' + cardUserDisplay + '</span>' + premBadge(u) + '</div>' +
                '<div class="log-card-body">' +
                    '<div class="log-card-row"><span class="log-card-label">Role</span>' + (u.role === 'superadmin' ? '<span class="badge badge-started"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> SA</span>' : '<span class="badge badge-inactive"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> User</span>') + '</div>' +
                '</div>' +
                '<div class="log-card-footer" style="display:flex;gap:6px;justify-content:flex-end;">' +
                    '<button class="btn btn-success btn-sm" style="font-size:10px;" onclick="showPremiumModal(' + u.id + ',\'' + escapeHtml(u.email || u.username) + '\')"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg> Premium</button>' +
                    '<button class="btn btn-warning btn-sm" style="font-size:10px;" onclick="removePremium(' + u.id + ',\'' + escapeHtml(u.email || u.username) + '\')" title="Hapus Premium"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg></button>' +
                    (isMe ? '' : '<button class="btn btn-danger btn-sm" onclick="adminDeleteUser(' + u.id + ',\'' + escapeHtml(u.email || u.username) + '\')"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg></button>') +
                '</div></div>';
            }).join('');
        }

        function filterUsers() {
            const q = (document.getElementById('userSearchInput').value || '').toLowerCase();
            if (!q) { renderUsers(allUsersData); return; }
            const filtered = allUsersData.filter(u => {
                return (u.username || '').toLowerCase().includes(q) ||
                       (u.email || '').toLowerCase().includes(q) ||

                       (u.discord_id || '').toLowerCase().includes(q);
            });
            renderUsers(filtered);
        }

        // ===== ACCOUNTS =====
        async function loadAccounts() {
            try {
                const accs = await apiGet(ADM + '?action=accounts');
                const tbody = document.getElementById('accountsTable');
                const cards = document.getElementById('accountsCards');
                if (!accs.length) { tbody.innerHTML = '<tr><td colspan="4" class="text-center" style="padding:32px;color:var(--text-muted);">Tidak ada akun</td></tr>'; cards.innerHTML = ''; return; }
                const discordAvatarUrl = a => {
                    if (a.discord_avatar && a.discord_id) return 'https://cdn.discordapp.com/avatars/' + a.discord_id + '/' + a.discord_avatar + '.png?size=64';
                    return 'https://cdn.discordapp.com/embed/avatars/0.png';
                };
                tbody.innerHTML = accs.map(a => '<tr>' +
                    '<td style="font-weight:500;"><img src="' + discordAvatarUrl(a) + '" style="width:24px;height:24px;border-radius:50%;object-fit:cover;vertical-align:middle;margin-right:6px;" onerror="this.src=\'https://cdn.discordapp.com/embed/avatars/0.png\'">' + escapeHtml(a.discord_global_name || a.discord_username) + '</td>' +
                    '<td style="font-size:12px;color:var(--text-muted);">' + escapeHtml(a.owner_email || a.owner) + '</td>' +
                    '<td>' + a.total_jobs + ' (' + a.active_jobs + ' aktif)</td>' +
                    '<td><button class="btn btn-danger btn-sm" onclick="adminDeleteAccount(' + a.id + ',\'' + escapeHtml(a.discord_global_name || a.discord_username) + '\')"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg></button></td>' +
                '</tr>').join('');
                cards.innerHTML = accs.map(a => '<div class="log-card">' +
                    '<div class="log-card-header"><span class="log-card-user"><img src="' + discordAvatarUrl(a) + '" style="width:20px;height:20px;border-radius:50%;object-fit:cover;vertical-align:middle;margin-right:4px;" onerror="this.src=\'https://cdn.discordapp.com/embed/avatars/0.png\'">' + escapeHtml(a.discord_global_name || a.discord_username) + '</span><span style="color:var(--text-muted);font-size:12px;">' + escapeHtml(a.owner_email || a.owner) + '</span></div>' +
                    '<div class="log-card-body"><div class="log-card-row"><span class="log-card-label">Jobs</span><span class="log-card-value">' + a.total_jobs + ' (' + a.active_jobs + ' aktif)</span></div></div>' +
                    '<div class="log-card-footer" style="display:flex;justify-content:flex-end;"><button class="btn btn-danger btn-sm" onclick="adminDeleteAccount(' + a.id + ',\'' + escapeHtml(a.discord_global_name || a.discord_username) + '\')"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg></button></div>' +
                '</div>').join('');
            } catch(e) {}
        }

        // ===== JOBS =====
        async function loadJobs() {
            try {
                const jobs = await apiGet(ADM + '?action=jobs');
                const tbody = document.getElementById('jobsTable');
                const cards = document.getElementById('jobsCards');
                if (!jobs.length) { tbody.innerHTML = '<tr><td colspan="5" class="text-center" style="padding:32px;color:var(--text-muted);">Tidak ada job</td></tr>'; cards.innerHTML = ''; return; }
                tbody.innerHTML = jobs.map(j => {
                    const channelDisplay = j.channel_name && j.guild_name 
                        ? escapeHtml(j.guild_name) + ' <span style="opacity:0.5;margin:0 4px;">&bull;</span> #' + escapeHtml(j.channel_name) 
                        : (j.channel_name ? '#' + escapeHtml(j.channel_name) : escapeHtml(j.channel_id));
                        
                    const jobAvatarUrl = j.discord_avatar && j.discord_id ? 'https://cdn.discordapp.com/avatars/' + j.discord_id + '/' + j.discord_avatar + '.png?size=64' : 'https://cdn.discordapp.com/embed/avatars/0.png';
                    return '<tr>' +
                        '<td style="font-weight:500;font-size:12px;"><img src="' + jobAvatarUrl + '" style="width:22px;height:22px;border-radius:50%;object-fit:cover;vertical-align:middle;margin-right:6px;" onerror="this.src=\'https://cdn.discordapp.com/embed/avatars/0.png\'">' + escapeHtml(j.discord_global_name || j.discord_username) + '<br><span style="color:var(--text-muted);font-size:10px;">(' + escapeHtml(j.owner_email || j.owner) + ')</span></td>' +
                        '<td><span style="font-size:11px;background:var(--bg-input);padding:3px 6px;border-radius:4px;" title="ID: ' + escapeHtml(j.channel_id) + '">' + channelDisplay + '</span></td>' +
                        '<td style="font-size:12px;">' + formatDuration(j.interval_seconds) + '</td>' +
                        '<td>' + (parseInt(j.is_active) ? '<span class="badge badge-active">● Aktif</span>' : '<span class="badge badge-inactive">○ Off</span>') + '</td>' +
                        '<td><button class="btn btn-danger btn-sm" onclick="adminDeleteJob(' + j.id + ')"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg></button></td>' +
                    '</tr>';
                }).join('');
                cards.innerHTML = jobs.map(j => {
                    const channelDisplay = j.channel_name && j.guild_name 
                        ? escapeHtml(j.guild_name) + ' <span style="opacity:0.5;margin:0 4px;">&bull;</span> #' + escapeHtml(j.channel_name) 
                        : (j.channel_name ? '#' + escapeHtml(j.channel_name) : escapeHtml(j.channel_id));
                        
                    const cardJobAvatarUrl = j.discord_avatar && j.discord_id ? 'https://cdn.discordapp.com/avatars/' + j.discord_id + '/' + j.discord_avatar + '.png?size=64' : 'https://cdn.discordapp.com/embed/avatars/0.png';
                    return '<div class="log-card">' +
                        '<div class="log-card-header"><span class="log-card-user"><img src="' + cardJobAvatarUrl + '" style="width:20px;height:20px;border-radius:50%;object-fit:cover;vertical-align:middle;margin-right:4px;" onerror="this.src=\'https://cdn.discordapp.com/embed/avatars/0.png\'">' + escapeHtml(j.discord_global_name || j.discord_username) + ' <span style="color:var(--text-muted);font-size:10px;">(' + escapeHtml(j.owner_email || j.owner) + ')</span></span>' + (parseInt(j.is_active) ? '<span class="badge badge-active">● Aktif</span>' : '<span class="badge badge-inactive">○ Off</span>') + '</div>' +
                        '<div class="log-card-body"><div class="log-card-row" style="margin-bottom:8px;"><span class="log-card-label" style="width:100%;font-size:11px;background:var(--bg-input);padding:4px 8px;border-radius:4px;display:inline-block;white-space:normal;" title="ID: ' + escapeHtml(j.channel_id) + '">' + channelDisplay + '</span></div><div class="log-card-row"><span class="log-card-label">Durasi</span><span class="log-card-value">' + formatDuration(j.interval_seconds) + '</span></div></div>' +
                        '<div class="log-card-footer" style="display:flex;justify-content:flex-end;"><button class="btn btn-danger btn-sm" onclick="adminDeleteJob(' + j.id + ')"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg></button></div>' +
                    '</div>';
                }).join('');
            } catch(e) {}
        }

        // ===== LOGS =====
        async function loadAdminLogs() {
            try {
                const data = await apiGet(API.logs + '?limit=50&all=1');
                const logs = data.logs || [];
                const tbody = document.getElementById('logsTable');
                const cards = document.getElementById('logsCards');
                if (!logs.length) { tbody.innerHTML = '<tr><td colspan="5" class="text-center" style="padding:32px;color:var(--text-muted);">Tidak ada log</td></tr>'; cards.innerHTML = ''; return; }

                // Group logs by job + status (same logic as logs.php)
                const groups = {};
                logs.forEach(l => {
                    const jobKey = (l.autopost_job_id || l.channel_id || 'unknown');
                    const acct = l.discord_global_name || l.discord_username || '-';
                    const ch = l.guild_name && l.channel_name ? escapeHtml(l.guild_name) + ' • #' + escapeHtml(l.channel_name) : (l.channel_name ? '#' + escapeHtml(l.channel_name) : escapeHtml(l.channel_id || '-'));
                    
                    if (l.status === 'sent') {
                        const key = jobKey + '_sent';
                        if (!groups[key]) groups[key] = { type: 'sent', account: acct, channel: ch, channel_id: l.channel_id, count: 0, last_time: l.created_at, message: l.message_text };
                        groups[key].count++;
                        if (l.created_at > groups[key].last_time) { groups[key].last_time = l.created_at; groups[key].message = l.message_text; }
                    } else if (l.status === 'failed') {
                        const errMsg = l.error_message || 'Unknown error';
                        const key = jobKey + '_failed_' + errMsg;
                        if (!groups[key]) groups[key] = { type: 'failed', account: acct, channel: ch, channel_id: l.channel_id, count: 0, last_time: l.created_at, error: errMsg };
                        groups[key].count++;
                        if (l.created_at > groups[key].last_time) groups[key].last_time = l.created_at;
                    } else {
                        const key = jobKey + '_control';
                        if (!groups[key]) groups[key] = { type: 'control', account: acct, channel: ch, channel_id: l.channel_id, started: 0, stopped: 0, last_time: l.created_at };
                        if (l.status === 'started') groups[key].started++;
                        if (l.status === 'stopped') groups[key].stopped++;
                        if (l.created_at > groups[key].last_time) groups[key].last_time = l.created_at;
                    }
                });
                const grouped = Object.values(groups).sort((a, b) => b.last_time.localeCompare(a.last_time));

                tbody.innerHTML = grouped.map(g => {
                    let statusHtml, infoHtml;
                    if (g.type === 'sent') {
                        statusHtml = '<span class="badge badge-active">✓ ' + g.count + 'x Terkirim</span>';
                        infoHtml = '<span style="max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:inline-block;">' + escapeHtml(g.message || '-') + '</span>';
                    } else if (g.type === 'failed') {
                        statusHtml = '<span class="badge badge-error" style="background:rgba(239,68,68,0.15);color:#ef4444;">✗ ' + g.count + 'x Gagal</span>';
                        infoHtml = '<span style="color:var(--danger);font-size:11px;max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:inline-block;">' + escapeHtml(g.error || '-') + '</span>';
                    } else {
                        let parts = [];
                        if (g.started > 0) parts.push('▶ ' + g.started + 'x Mulai');
                        if (g.stopped > 0) parts.push('■ ' + g.stopped + 'x Berhenti');
                        statusHtml = '<span class="badge badge-started">' + parts.join(' / ') + '</span>';
                        infoHtml = '-';
                    }
                    return '<tr>' +
                        '<td style="font-size:12px;font-weight:500;">' + escapeHtml(g.account) + '</td>' +
                        '<td><code style="font-size:11px;background:var(--bg-input);padding:2px 6px;border-radius:3px;" title="ID: ' + escapeHtml(g.channel_id || '') + '">' + g.channel + '</code></td>' +
                        '<td>' + statusHtml + '</td>' +
                        '<td style="max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px;">' + infoHtml + '</td>' +
                        '<td style="font-size:11px;color:var(--text-muted);">' + formatTimeAgo(g.last_time) + '</td>' +
                    '</tr>';
                }).join('');

                cards.innerHTML = grouped.map(g => {
                    let statusHtml, detailHtml = '';
                    if (g.type === 'sent') {
                        statusHtml = '<span class="badge badge-active">✓ ' + g.count + 'x Terkirim</span>';
                        detailHtml = '<div class="log-card-row"><span class="log-card-label">Pesan</span><span class="log-card-value log-card-msg">' + escapeHtml(g.message || '-') + '</span></div>';
                    } else if (g.type === 'failed') {
                        statusHtml = '<span class="badge badge-error" style="background:rgba(239,68,68,0.15);color:#ef4444;">✗ ' + g.count + 'x Gagal</span>';
                        detailHtml = '<div class="log-card-row"><span class="log-card-label">Error</span><span class="log-card-value" style="color:var(--danger);font-size:11px;">' + escapeHtml(g.error || '-') + '</span></div>';
                    } else {
                        let parts = [];
                        if (g.started > 0) parts.push('▶ ' + g.started + 'x Mulai');
                        if (g.stopped > 0) parts.push('■ ' + g.stopped + 'x Berhenti');
                        statusHtml = '<span class="badge badge-started">' + parts.join(' / ') + '</span>';
                    }
                    return '<div class="log-card">' +
                        '<div class="log-card-header"><span class="log-card-user">' + escapeHtml(g.account) + '</span>' + statusHtml + '</div>' +
                        '<div class="log-card-body"><div class="log-card-row"><span class="log-card-label">Channel</span><code class="log-card-value" title="ID: ' + escapeHtml(g.channel_id || '') + '">' + g.channel + '</code></div>' + detailHtml + '</div>' +
                        '<div class="log-card-footer">' + formatTimeAgo(g.last_time) + '</div>' +
                    '</div>';
                }).join('');
            } catch(e) {}
        }

        // ===== PAYMENTS =====
        async function loadPayments(status, btn) {
            if (btn) {
                document.querySelectorAll('.pay-filter').forEach(b => { b.className = 'btn btn-outline btn-sm pay-filter'; });
                btn.className = 'btn btn-warning btn-sm pay-filter active';
            }
            try {
                const payments = await apiGet(API.payment + '?action=all-payments&status=' + status);
                const tbody = document.getElementById('paymentsTable');
                const cards = document.getElementById('paymentsCards');
                if (!payments.length) { tbody.innerHTML = '<tr><td colspan="7" class="text-center" style="padding:32px;color:var(--text-muted);">Tidak ada pembayaran</td></tr>'; cards.innerHTML = ''; return; }
                const sBadge = { 
                    pending: '<span class="badge badge-started"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg> Pending</span>', 
                    paid: '<span class="badge badge-active">✓ Paid</span>', 
                    rejected: '<span class="badge badge-inactive">✗ Ditolak (Admin)</span>', 
                    cancelled: '<span class="badge badge-inactive"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg> Dibatalkan</span>',
                    expired: '<span class="badge badge-inactive" style="background:var(--bg-glass);color:var(--text-muted);"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg> Expired</span>' 
                };
                tbody.innerHTML = payments.map(p => '<tr>' +
                    '<td style="font-weight:500;">' + escapeHtml(p.email || p.username) + '</td>' +
                    '<td>' + escapeHtml(p.package) + '</td>' +
                    '<td>Rp ' + parseInt(p.amount).toLocaleString('id-ID') + '</td>' +
                    '<td><code style="font-size:10px;background:var(--bg-input);padding:2px 6px;border-radius:4px;">' + escapeHtml(p.midtrans_order_id || '-') + '</code></td>' +
                    '<td>' + (sBadge[p.status] || p.status) + (p.admin_notes ? '<br><span style="font-size:10px;color:var(--text-muted);">' + escapeHtml(p.admin_notes) + '</span>' : '') + '</td>' +
                    '<td style="font-size:11px;color:var(--text-muted);">' + formatTimeAgo(p.created_at) + '</td>' +
                    '<td>' + (p.status === 'pending' ? '<div class="flex gap-2"><button class="btn btn-success btn-sm" onclick="approvePayment(' + p.id + ',\'' + escapeHtml(p.email || p.username) + '\',\'' + escapeHtml(p.package) + '\',' + p.amount + ')">✓</button><button class="btn btn-danger btn-sm" onclick="rejectPayment(' + p.id + ',\'' + escapeHtml(p.midtrans_order_id || '') + '\')">✗</button></div>' : '-') + '</td>' +
                '</tr>').join('');
                cards.innerHTML = payments.map(p => '<div class="log-card">' +
                    '<div class="log-card-header"><span class="log-card-user">' + escapeHtml(p.email || p.username) + '</span>' + (sBadge[p.status] || p.status) + '</div>' +
                    '<div class="log-card-body">' +
                        '<div class="log-card-row"><span class="log-card-label">Paket</span><span class="log-card-value">' + escapeHtml(p.package) + '</span></div>' +
                        '<div class="log-card-row"><span class="log-card-label">Nominal</span><span class="log-card-value">Rp ' + parseInt(p.amount).toLocaleString('id-ID') + '</span></div>' +
                        '<div class="log-card-row"><span class="log-card-label">Order ID</span><span class="log-card-value" style="font-size:10px;">' + escapeHtml(p.midtrans_order_id || '-') + '</span></div>' +
                        (p.admin_notes ? '<div class="log-card-row"><span class="log-card-label">Catatan</span><span class="log-card-value" style="font-size:11px;color:var(--text-muted);">' + escapeHtml(p.admin_notes) + '</span></div>' : '') +
                    '</div>' +
                    (p.status === 'pending' ? '<div class="log-card-footer" style="display:flex;gap:6px;justify-content:flex-end;"><button class="btn btn-success btn-sm" onclick="approvePayment(' + p.id + ',\'' + escapeHtml(p.email || p.username) + '\',\'' + escapeHtml(p.package) + '\',' + p.amount + ')">✓ Approve</button><button class="btn btn-danger btn-sm" onclick="rejectPayment(' + p.id + ',\'' + escapeHtml(p.midtrans_order_id || '') + '\')">✗ Reject</button></div>' : '') +
                '</div>').join('');
            } catch(e) {}
        }

        // ===== ACTIONS =====
        async function changeRole(userId, newRole) {
            try {
                const r = await apiPost(ADM + '?action=update-user-role', { id: userId, role: newRole });
                if (r.success) showToast(r.message, 'success');
                else showToast(r.error, 'error');
            } catch(e) { showToast('Gagal', 'error'); }
        }

        function showPremiumModal(userId, username) {
            _premUserId = userId;
            document.getElementById('premiumUserLabel').textContent = 'Atur premium untuk: ' + username;
            openModal('premiumModal');
        }

        async function savePremium() {
            const hours = parseInt(document.getElementById('premHours').value) || 0;
            const days = parseInt(document.getElementById('premDays').value) || 0;
            const months = parseInt(document.getElementById('premMonths').value) || 0;
            const years = parseInt(document.getElementById('premYears').value) || 0;
            
            if (hours === 0 && days === 0 && months === 0 && years === 0) {
                showToast('Masukkan minimal 1 durasi', 'error');
                return;
            }
            
            try {
                const r = await apiPost(ADM + '?action=set-premium', { user_id: _premUserId, minutes: 0, hours, days, months, years });
                if (r.success) {
                    showToast(r.message, 'success');
                    closeModal('premiumModal');
                    loadUsers();
                } else showToast(r.error, 'error');
            } catch(e) { showToast('Gagal', 'error'); }
        }

        async function removePremium(userId, username) {
            showDeleteModal('Hapus Premium', 'Yakin ingin menghapus premium <strong>' + escapeHtml(username) + '</strong>?',
                '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg> Status premium user ini akan langsung dinonaktifkan.',
                async () => {
                    try {
                        const r = await apiPost(ADM + '?action=remove-premium', { user_id: userId });
                        if (r.success) { showToast(r.message, 'success'); loadUsers(); }
                        else showToast(r.error, 'error');
                    } catch(e) { showToast('Gagal', 'error'); }
                });
        }

        function adminDeleteUser(id, name) {
            showDeleteModal('Hapus User', 'Yakin ingin menghapus user <strong>' + escapeHtml(name) + '</strong>?',
                '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg> Semua data terkait (akun Discord, jobs, logs, pembayaran) akan ikut terhapus secara permanen.',
                async () => {
                    const r = await callDelete('delete-user', id);
                    if (r.success) { showToast(r.message, 'success'); refreshAll(); }
                    else showToast(r.error, 'error');
                });
        }

        function adminDeleteAccount(id, name) {
            showDeleteModal('Hapus Akun Discord', 'Yakin ingin menghapus akun <strong>' + escapeHtml(name) + '</strong>?',
                '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg> Semua jobs dan log terkait akan ikut terhapus.',
                async () => {
                    const r = await callDelete('delete-account', id);
                    if (r.success) { showToast(r.message, 'success'); refreshAll(); }
                    else showToast(r.error, 'error');
                });
        }

        function adminDeleteJob(id) {
            showDeleteModal('Hapus Job', 'Yakin ingin menghapus autopost job ini?',
                '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg> Semua log terkait akan ikut terhapus.',
                async () => {
                    const r = await callDelete('delete-job', id);
                    if (r.success) { showToast(r.message, 'success'); refreshAll(); }
                    else showToast(r.error, 'error');
                });
        }

        function adminDeleteLog(id) {
            // Single log delete: no confirmation
            callDelete('delete-log', id).then(r => {
                if (r.success) { showToast(r.message, 'success'); loadAdminLogs(); loadStats(); }
                else showToast(r.error, 'error');
            });
        }

        function clearAllLogs() {
            showDeleteModal('Hapus Semua Log', 'Yakin ingin menghapus <strong>SEMUA</strong> log dari sistem?',
                '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg> Tindakan ini tidak dapat dibatalkan. Seluruh riwayat log akan dihapus secara permanen.',
                async () => {
                    const r = await callDelete('delete-all-logs', 0);
                    if (r.success) { showToast(r.message, 'success'); loadAdminLogs(); loadStats(); }
                    else showToast(r.error, 'error');
                });
        }

        async function approvePayment(id, username, pkg, amount) {
            showDeleteModal('Setujui Pembayaran',
                'Yakin ingin menyetujui pembayaran <strong>' + escapeHtml(username) + '</strong>?<br><br>' +
                '<div style="background:var(--bg-input);padding:12px;border-radius:8px;font-size:13px;">' +
                '📦 Paket: <strong>' + escapeHtml(pkg) + '</strong><br>' +
                '💰 Nominal: <strong>Rp ' + parseInt(amount).toLocaleString('id-ID') + '</strong></div>',
                '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg> Premium user akan langsung diaktifkan.',
                async () => {
                    try {
                        const r = await apiPost(API.payment + '?action=approve', { id });
                        if (r.success) { showToast(r.message, 'success'); loadPayments('pending'); loadStats(); loadUsers(); }
                        else showToast(r.error, 'error');
                    } catch(e) { showToast('Gagal', 'error'); }
                });
            setTimeout(() => {
                const btn = document.getElementById('deleteModalConfirmBtn');
                if (btn) {
                    btn.className = 'btn btn-success';
                    btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg> Setujui';
                }
            }, 50);
        }

        async function rejectPayment(id, orderId) {
            showDeleteModal('Tolak Pembayaran',
                'Yakin ingin menolak pembayaran ini?' + (orderId ? '<br><small style="color:var(--text-muted);">Order: ' + escapeHtml(orderId) + '</small>' : ''),
                '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg> Pembayaran akan ditolak dan dibatalkan di Midtrans.',
                async () => {
                    const r = await apiPost(API.payment + '?action=reject', { id });
                    if (r.success) { showToast(r.message, 'success'); loadPayments('pending'); loadStats(); }
                    else showToast(r.error, 'error');
                });
        }

        // Init
        refreshAll();

        // Connect SSE for realtime admin updates
        connectSSE('admin', 0);

        // SSE event handlers for admin panel
        onSSE('admin_stats', function(stats) {
            document.getElementById('sUsers').textContent = stats.total_users || 0;
            document.getElementById('sAccounts').textContent = stats.total_accounts || 0;
            document.getElementById('sJobs').textContent = (stats.total_jobs || 0) + ' (' + (stats.active_jobs || 0) + ' aktif)';
            document.getElementById('sLogs').textContent = stats.total_logs || 0;
            document.getElementById('sPending').textContent = stats.pending_payments || 0;
        });

        onSSE('admin_users', function(users) {
            allUsersData = users;
            const q = (document.getElementById('userSearchInput').value || '').toLowerCase();
            if (q) filterUsers();
            else renderUsers(users);
        });

        onSSE('admin_accounts', function(accs) {
            if (document.getElementById('panel-accounts').style.display !== 'none') {
                loadAccounts();
            }
        });

        onSSE('admin_jobs', function(jobs) {
            if (document.getElementById('panel-jobs').style.display !== 'none') {
                loadJobs();
            }
        });

        onSSE('admin_logs', function(logs) {
            if (document.getElementById('panel-logs').style.display !== 'none') {
                loadAdminLogs();
            }
        });

        onSSE('admin_payments', function(payments) {
            // Always refresh payments since pending count affects stats
            const activeFilter = document.querySelector('.pay-filter.active');
            const currentFilter = activeFilter ? activeFilter.textContent.trim().toLowerCase() : 'pending';
            if (currentFilter === 'pending' && document.getElementById('panel-payments').style.display !== 'none') {
                loadPayments('pending');
            }
        });

        // Client-side premium countdown (purely display, no polling)
        setInterval(() => {
            document.querySelectorAll('.prem-badge[data-until]').forEach(el => {
                const until = el.dataset.until;
                if (!until) return;
                const ms = serverDate(until).getTime() - Date.now();
                const timeEl = el.querySelector('.prem-time');
                if (timeEl) {
                    if (ms <= 0) {
                        timeEl.textContent = 'Expired';
                        el.classList.remove('badge-active');
                        el.classList.add('badge-inactive');
                    } else {
                        const d = Math.floor(ms / 86400000);
                        const h = Math.floor((ms % 86400000) / 3600000);
                        const m = Math.floor((ms % 3600000) / 60000);
                        if (d > 0) timeEl.textContent = d + 'h ' + h + 'j';
                        else if (h > 0) timeEl.textContent = h + 'j ' + m + 'm';
                        else timeEl.textContent = m > 0 ? m + ' Menit' : '< 1 Menit';
                    }
                }
            });
        }, 30000);
    </script>
</body>
</html>
