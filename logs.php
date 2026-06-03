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
    <title>Logs - AutoPost</title>
    <meta name="description" content="Activity logs AutoPost Discord Bot Manager">
    <link rel="manifest" href="manifest.json">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<?php $displayName = $_SESSION['username'] ?: ($_SESSION['email'] ?? 'User'); ?>
<body data-username="<?= htmlspecialchars($displayName) ?>" data-role="<?= htmlspecialchars($_SESSION['role'] ?? 'user') ?>" data-premium="<?= htmlspecialchars($_SESSION['premium_until'] ?? '') ?>" data-avatar="<?= htmlspecialchars($_SESSION['avatar_url'] ?? '') ?>">
    <div class="app-layout">
        <div id="sidebar-slot" data-page="logs"></div>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="vertical-align:middle;margin-right:8px;"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>Logs</h1>
                    <p>Riwayat seluruh aktivitas autopost</p>
                </div>
            </div>

            <div class="page-body">
                <!-- Stats Bar -->
                <div class="stats-grid" style="grid-template-columns:repeat(4,1fr);margin-bottom:20px;">
                    <div class="stat-card stat-sent fade-in" style="padding:16px;">
                        <div class="stat-value" style="font-size:22px;" id="logStatSent">-</div>
                        <div class="stat-label" style="font-size:11px;"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg> Terkirim</div>
                    </div>
                    <div class="stat-card stat-failed fade-in-delay-1" style="padding:16px;">
                        <div class="stat-value" style="font-size:22px;" id="logStatFailed">-</div>
                        <div class="stat-label" style="font-size:11px;"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg> Gagal</div>
                    </div>
                    <div class="stat-card stat-active fade-in-delay-2" style="padding:16px;">
                        <div class="stat-value" style="font-size:22px;" id="logStatStarted">-</div>
                        <div class="stat-label" style="font-size:11px;"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="5 3 19 12 5 21 5 3"/></svg> Dimulai</div>
                    </div>
                    <div class="stat-card fade-in-delay-3" style="padding:16px;">
                        <div class="stat-value" style="font-size:22px;" id="logStatStopped">-</div>
                        <div class="stat-label" style="font-size:11px;"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg> Dihentikan</div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card mb-4 fade-in">
                    <div class="card-body" style="padding:16px;">
                        <div class="filter-bar">
                            <select id="filterStatus" onchange="loadLogs(1)">
                                <option value=""><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg> Semua Status</option>
                                <option value="sent"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg> Terkirim</option>
                                <option value="failed"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg> Gagal</option>
                                <option value="started"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="5 3 19 12 5 21 5 3"/></svg> Dimulai</option>
                                <option value="stopped"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg> Dihentikan</option>
                            </select>
                            <select id="filterAccount" onchange="loadLogs(1)">
                                <option value=""><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg> Semua Akun</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Logs -->
                <div class="card fade-in">
                    <div class="card-header">
                        <h3>Activity Logs</h3>
                        <span id="totalLogs" class="badge badge-active">0</span>
                    </div>
                    <div class="card-body" style="padding:0;">
                        <!-- Desktop table -->
                        <div class="table-wrapper desktop-only">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Akun</th>
                                        <th>Channel</th>
                                        <th>Info</th>
                                        <th>Status</th>
                                        <th>Waktu</th>
                                    </tr>
                                </thead>
                                <tbody id="logsBody">
                                    <tr><td colspan="5" class="text-center" style="padding:32px;color:var(--text-muted);">Memuat...</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <!-- Mobile cards -->
                        <div class="mobile-only" id="logsCards" style="padding:16px;">
                        </div>
                    </div>
                </div>

                <!-- Pagination -->
                <div class="pagination" id="pagination"></div>
            </div>
        </main>
    </div>

    <script src="assets/js/app.js?v=<?=time()?>"></script>
    <script>
        let currentPage = 1;

        async function loadAccountFilter() {
            try {
                const accounts = await apiGet(API.accounts);
                const select = document.getElementById('filterAccount');
                // Clear existing options except the first
                while(select.options.length > 1) select.remove(1);
                if (accounts && accounts.length > 0) {
                    accounts.forEach(acc => {
                        const opt = document.createElement('option');
                        opt.value = acc.id;
                        opt.textContent = acc.discord_global_name || acc.discord_username;
                        select.appendChild(opt);
                    });
                }
            } catch (err) {}
        }

        async function loadLogStats() {
            try {
                const data = await apiGet(API.dashboard);

                // For started/stopped we need separate counts
                const startedLogs = await apiGet(API.logs + '?limit=1&status=started');
                const stoppedLogs = await apiGet(API.logs + '?limit=1&status=stopped');

                // Rebuild stats grid HTML
                const statsGrid = document.querySelector('.stats-grid');
                statsGrid.innerHTML = `
                    <div class="stat-card stat-sent fade-in" style="padding:16px;">
                        <div class="stat-value" style="font-size:22px;" id="logStatSent">${data.total_sent || 0}</div>
                        <div class="stat-label" style="font-size:11px;"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="20 6 9 17 4 12"/></svg> Terkirim</div>
                    </div>
                    <div class="stat-card stat-failed fade-in-delay-1" style="padding:16px;">
                        <div class="stat-value" style="font-size:22px;" id="logStatFailed">${data.total_failed || 0}</div>
                        <div class="stat-label" style="font-size:11px;"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg> Gagal</div>
                    </div>
                    <div class="stat-card stat-active fade-in-delay-2" style="padding:16px;">
                        <div class="stat-value" style="font-size:22px;" id="logStatStarted">${startedLogs.total || 0}</div>
                        <div class="stat-label" style="font-size:11px;"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="5 3 19 12 5 21 5 3"/></svg> Dimulai</div>
                    </div>
                    <div class="stat-card fade-in-delay-3" style="padding:16px;">
                        <div class="stat-value" style="font-size:22px;" id="logStatStopped">${stoppedLogs.total || 0}</div>
                        <div class="stat-label" style="font-size:11px;"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg> Dihentikan</div>
                    </div>
                `;
            } catch(e) {}
        }

        async function loadLogs(page = 1) {
            currentPage = page;
            const status = document.getElementById('filterStatus').value;
            const accountId = document.getElementById('filterAccount').value;

            let url = API.logs + '?page=' + page + '&limit=100';
            if (status) url += '&status=' + status;
            if (accountId) url += '&account_id=' + accountId;

            try {
                const data = await apiGet(url);
                const tbody = document.getElementById('logsBody');
                const cardsDiv = document.getElementById('logsCards');
                document.getElementById('totalLogs').textContent = (data.total || 0) + ' log entries';

                if (!data.logs || data.logs.length === 0) {
                    const emptyHtml = '<div class="empty-state" style="padding:48px 20px;"><div class="empty-icon" style="font-size:32px;"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg></div><h3>Tidak ada log</h3><p style="color:var(--text-muted);font-size:13px;">Belum ada aktivitas yang tercatat</p></div>';
                    tbody.innerHTML = '<tr><td colspan="6">' + emptyHtml + '</td></tr>';
                    cardsDiv.innerHTML = emptyHtml;
                    document.getElementById('pagination').innerHTML = '';
                    return;
                }

                // Group logs by job + status
                function groupLogs(logs) {
                    const groups = {};
                    logs.forEach(log => {
                        const jobKey = (log.autopost_job_id || log.channel_id || 'unknown');
                        const acct = log.discord_global_name || log.discord_username || '-';
                        const ch = log.guild_name && log.channel_name ? log.guild_name + ' • #' + log.channel_name : (log.channel_name ? '#' + log.channel_name : (log.channel_id || '-'));
                        
                        if (log.status === 'sent') {
                            const key = jobKey + '_sent';
                            if (!groups[key]) groups[key] = { type: 'sent', account: acct, channel: ch, channel_id: log.channel_id, count: 0, last_time: log.created_at, message: log.message_text };
                            groups[key].count++;
                            if (log.created_at > groups[key].last_time) { groups[key].last_time = log.created_at; groups[key].message = log.message_text; }
                        } else if (log.status === 'failed') {
                            const errMsg = log.error_message || 'Unknown error';
                            const key = jobKey + '_failed_' + errMsg;
                            if (!groups[key]) groups[key] = { type: 'failed', account: acct, channel: ch, channel_id: log.channel_id, count: 0, last_time: log.created_at, error: errMsg, message: log.message_text };
                            groups[key].count++;
                            if (log.created_at > groups[key].last_time) groups[key].last_time = log.created_at;
                        } else {
                            // started / stopped
                            const key = jobKey + '_control';
                            if (!groups[key]) groups[key] = { type: 'control', account: acct, channel: ch, channel_id: log.channel_id, started: 0, stopped: 0, last_time: log.created_at, message: log.message_text };
                            if (log.status === 'started') groups[key].started++;
                            if (log.status === 'stopped') groups[key].stopped++;
                            if (log.created_at > groups[key].last_time) groups[key].last_time = log.created_at;
                        }
                    });
                    return Object.values(groups).sort((a, b) => b.last_time.localeCompare(a.last_time));
                }

                const grouped = groupLogs(data.logs);

                // Desktop table rows
                tbody.innerHTML = grouped.map(g => {
                    let statusHtml, infoHtml;
                    if (g.type === 'sent') {
                        statusHtml = '<span class="badge badge-active">✓ ' + g.count + 'x Terkirim</span>';
                        infoHtml = '<span style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:inline-block;" title="' + (g.message || '').replace(/"/g, '&quot;') + '">' + (g.message || '-') + '</span>';
                    } else if (g.type === 'failed') {
                        statusHtml = '<span class="badge badge-error" style="background:rgba(239,68,68,0.15);color:#ef4444;">✗ ' + g.count + 'x Gagal</span>';
                        infoHtml = '<span style="color:var(--danger);font-size:11px;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:inline-block;" title="' + (g.error || '').replace(/"/g, '&quot;') + '">' + (g.error || '-') + '</span>';
                    } else {
                        let parts = [];
                        if (g.started > 0) parts.push('▶ ' + g.started + 'x Mulai');
                        if (g.stopped > 0) parts.push('■ ' + g.stopped + 'x Berhenti');
                        statusHtml = '<span class="badge badge-started">' + parts.join(' / ') + '</span>';
                        infoHtml = '<span style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:inline-block;">' + (g.message || '-') + '</span>';
                    }
                    return `<tr>
                        <td style="font-weight:500;">${g.account}</td>
                        <td><code style="font-size:11px;background:var(--bg-input);padding:2px 6px;border-radius:3px;" title="ID: ${g.channel_id || '-'}">${g.channel}</code></td>
                        <td>${infoHtml}</td>
                        <td>${statusHtml}</td>
                        <td style="font-size:12px;color:var(--text-muted);white-space:nowrap;">${formatTimeAgo(g.last_time)}</td>
                    </tr>`;
                }).join('');

                // Mobile cards
                cardsDiv.innerHTML = grouped.map(g => {
                    let statusHtml, detailHtml = '';
                    if (g.type === 'sent') {
                        statusHtml = '<span class="badge badge-active">✓ ' + g.count + 'x Terkirim</span>';
                        detailHtml = '<div class="log-card-row"><span class="log-card-label">Pesan</span><span class="log-card-value log-card-msg">' + (g.message || '-') + '</span></div>';
                    } else if (g.type === 'failed') {
                        statusHtml = '<span class="badge badge-error" style="background:rgba(239,68,68,0.15);color:#ef4444;">✗ ' + g.count + 'x Gagal</span>';
                        detailHtml = '<div class="log-card-row"><span class="log-card-label">Error</span><span class="log-card-value" style="color:var(--danger);font-size:11px;">' + (g.error || '-') + '</span></div>';
                    } else {
                        let parts = [];
                        if (g.started > 0) parts.push('▶ ' + g.started + 'x Mulai');
                        if (g.stopped > 0) parts.push('■ ' + g.stopped + 'x Berhenti');
                        statusHtml = '<span class="badge badge-started">' + parts.join(' / ') + '</span>';
                    }
                    return `<div class="log-card">
                        <div class="log-card-header">
                            <span class="log-card-user">${g.account}</span>
                            ${statusHtml}
                        </div>
                        <div class="log-card-body">
                            <div class="log-card-row">
                                <span class="log-card-label">Channel</span>
                                <code class="log-card-value" title="ID: ${g.channel_id || '-'}">${g.channel}</code>
                            </div>
                            ${detailHtml}
                        </div>
                        <div class="log-card-footer">${formatTimeAgo(g.last_time)}</div>
                    </div>`;
                }).join('');

                renderPagination(data.page, data.total_pages);

            } catch (err) {
                showToast('Gagal memuat logs', 'error');
            }
        }

        function renderPagination(current, total) {
            const container = document.getElementById('pagination');
            if (total <= 1) { container.innerHTML = ''; return; }

            let html = '';
            html += '<button onclick="loadLogs(' + (current - 1) + ')" ' + (current <= 1 ? 'disabled' : '') + '>←</button>';

            const start = Math.max(1, current - 2);
            const end = Math.min(total, current + 2);

            if (start > 1) {
                html += '<button onclick="loadLogs(1)">1</button>';
                if (start > 2) html += '<button disabled>...</button>';
            }

            for (let i = start; i <= end; i++) {
                html += '<button onclick="loadLogs(' + i + ')" class="' + (i === current ? 'active' : '') + '">' + i + '</button>';
            }

            if (end < total) {
                if (end < total - 1) html += '<button disabled>...</button>';
                html += '<button onclick="loadLogs(' + total + ')">' + total + '</button>';
            }

            html += '<button onclick="loadLogs(' + (current + 1) + ')" ' + (current >= total ? 'disabled' : '') + '>→</button>';
            container.innerHTML = html;
        }

        // Register page refresh for pull-to-refresh
        registerPageRefresh(async () => {
            await Promise.all([loadLogs(1), loadLogStats(), loadAccountFilter()]);
        });

        // Initial load
        loadAccountFilter();
        loadLogs();
        loadLogStats();
        // SSE: realtime log detection
        connectSSE('logs', 0);
        onSSE('logs', function() {
            loadLogs(currentPage);
            loadLogStats();
        });
    </script>
</body>
</html>
