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
    <title>Dashboard - AutoPost</title>
    <meta name="description" content="Dashboard AutoPost Discord Bot Manager">
    <link rel="manifest" href="manifest.json">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<?php $displayName = $_SESSION['username'] ?: ($_SESSION['email'] ?? 'User'); ?>
<body data-username="<?= htmlspecialchars($displayName) ?>" data-role="<?= htmlspecialchars($_SESSION['role'] ?? 'user') ?>" data-premium="<?= htmlspecialchars($_SESSION['premium_until'] ?? '') ?>" data-avatar="<?= htmlspecialchars($_SESSION['avatar_url'] ?? '') ?>">
    <div class="app-layout">
        <div id="sidebar-slot" data-page="dashboard"></div>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="vertical-align:middle;margin-right:8px;"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>Dashboard</h1>
                    <p>Selamat datang kembali, <strong><?= htmlspecialchars($displayName) ?></strong> </p>
                </div>
            </div>

            <div class="page-body">
                <!-- Stats -->
                <div class="stats-grid">
                    <div class="stat-card stat-accounts fade-in">
                        <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg></div>
                        <div class="stat-value" id="statAccounts">-</div>
                        <div class="stat-label">Akun Discord</div>
                    </div>
                    <div class="stat-card stat-active fade-in-delay-1">
                        <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="5 3 19 12 5 21 5 3"/></svg></div>
                        <div class="stat-value" id="statActive">-</div>
                        <div class="stat-label">Job Aktif</div>
                    </div>
                    <div class="stat-card stat-sent fade-in-delay-2">
                        <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22 6 12 13 2 6"/></svg></div>
                        <div class="stat-value" id="statSent">-</div>
                        <div class="stat-label">Pesan Terkirim</div>
                    </div>
                    <div class="stat-card stat-failed fade-in-delay-3">
                        <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></div>
                        <div class="stat-value" id="statFailed">-</div>
                        <div class="stat-label">Pesan Gagal</div>
                    </div>
                </div>

                <!-- Chart -->
                <div class="card mb-4 fade-in">
                    <div class="card-header">
                        <h3><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg> Aktivitas 7 Hari Terakhir</h3>
                    </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="activityChart"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="card fade-in">
                    <div class="card-header">
                        <h3><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg> Aktivitas Terbaru</h3>
                        <a href="logs" class="btn btn-outline btn-sm">Lihat Semua →</a>
                    </div>
                    <div class="card-body" style="padding:0;">
                        <!-- Desktop table -->
                        <div class="table-wrapper desktop-only">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Akun</th>
                                        <th>Channel</th>
                                        <th>Status</th>
                                        <th>Info</th>
                                        <th>Waktu</th>
                                    </tr>
                                </thead>
                                <tbody id="recentActivityTable">
                                    <tr><td colspan="5" class="text-center" style="padding:32px;color:var(--text-muted);">Memuat...</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <!-- Mobile cards -->
                        <div class="mobile-only" id="recentActivityCards" style="padding:16px;">
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script src="assets/js/app.js?v=<?=time()?>"></script>
    <script>
        let chart = null;


        async function loadDashboard() {
            try {
                const data = await apiGet(API.dashboard);

                // Restore stats grid with real data
                const statsGrid = document.querySelector('.stats-grid');
                statsGrid.innerHTML = `
                    <div class="stat-card stat-accounts fade-in">
                        <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg></div>
                        <div class="stat-value" id="statAccounts">${data.total_accounts || 0}</div>
                        <div class="stat-label">Akun Discord</div>
                    </div>
                    <div class="stat-card stat-active fade-in-delay-1">
                        <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="5 3 19 12 5 21 5 3"/></svg></div>
                        <div class="stat-value" id="statActive">${data.active_jobs || 0}</div>
                        <div class="stat-label">Job Aktif</div>
                    </div>
                    <div class="stat-card stat-sent fade-in-delay-2">
                        <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22 6 12 13 2 6"/></svg></div>
                        <div class="stat-value" id="statSent">${data.total_sent || 0}</div>
                        <div class="stat-label">Pesan Terkirim</div>
                    </div>
                    <div class="stat-card stat-failed fade-in-delay-3">
                        <div class="stat-icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></div>
                        <div class="stat-value" id="statFailed">${data.total_failed || 0}</div>
                        <div class="stat-label">Pesan Gagal</div>
                    </div>
                `;

                // Restore chart container
                const chartContainer = document.querySelector('.chart-container');
                chartContainer.innerHTML = '<canvas id="activityChart"></canvas>';

                // Recent activity - table
                const tbody = document.getElementById('recentActivityTable');
                const cardsDiv = document.getElementById('recentActivityCards');

                if (data.recent_activity && data.recent_activity.length > 0) {
                    // Group logs like logs page
                    const groups = {};
                    data.recent_activity.forEach(log => {
                        const jobKey = (log.autopost_job_id || log.channel_id || 'unknown');
                        const acct = log.discord_global_name || log.discord_username || '-';
                        const ch = log.channel_name && log.guild_name ? escapeHtml(log.guild_name) + ' <span style="opacity:0.5;margin:0 4px;">&bull;</span> #' + escapeHtml(log.channel_name) : (log.channel_name ? '#' + escapeHtml(log.channel_name) : escapeHtml(log.channel_id || '-'));
                        
                        if (log.status === 'sent') {
                            const key = jobKey + '_sent';
                            if (!groups[key]) groups[key] = { type: 'sent', account: acct, channel: ch, channel_id: log.channel_id, count: 0, last_time: log.created_at, message: log.message_text };
                            groups[key].count++;
                            if (log.created_at > groups[key].last_time) { groups[key].last_time = log.created_at; groups[key].message = log.message_text; }
                        } else if (log.status === 'failed') {
                            const errMsg = log.error_message || 'Unknown error';
                            const key = jobKey + '_failed_' + errMsg;
                            if (!groups[key]) groups[key] = { type: 'failed', account: acct, channel: ch, channel_id: log.channel_id, count: 0, last_time: log.created_at, error: errMsg };
                            groups[key].count++;
                            if (log.created_at > groups[key].last_time) groups[key].last_time = log.created_at;
                        } else {
                            const key = jobKey + '_control';
                            if (!groups[key]) groups[key] = { type: 'control', account: acct, channel: ch, channel_id: log.channel_id, started: 0, stopped: 0, last_time: log.created_at };
                            if (log.status === 'started') groups[key].started++;
                            if (log.status === 'stopped') groups[key].stopped++;
                            if (log.created_at > groups[key].last_time) groups[key].last_time = log.created_at;
                        }
                    });
                    const grouped = Object.values(groups).sort((a, b) => b.last_time.localeCompare(a.last_time));

                    tbody.innerHTML = grouped.map(g => {
                        let statusHtml, infoHtml;
                        if (g.type === 'sent') {
                            statusHtml = '<span class="badge badge-active">✓ ' + g.count + 'x Terkirim</span>';
                            infoHtml = '<span style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;display:inline-block;">' + escapeHtml(g.message || '-') + '</span>';
                        } else if (g.type === 'failed') {
                            statusHtml = '<span class="badge badge-error" style="background:rgba(239,68,68,0.15);color:#ef4444;">✗ ' + g.count + 'x Gagal</span>';
                            infoHtml = '<span style="color:var(--danger);font-size:11px;">' + escapeHtml(g.error || '-') + '</span>';
                        } else {
                            let parts = [];
                            if (g.started > 0) parts.push('▶ ' + g.started + 'x Mulai');
                            if (g.stopped > 0) parts.push('■ ' + g.stopped + 'x Berhenti');
                            statusHtml = '<span class="badge badge-started">' + parts.join(' / ') + '</span>';
                            infoHtml = '-';
                        }
                        return `<tr>
                            <td style="font-weight:500;">${escapeHtml(g.account)}</td>
                            <td><span style="font-size:11px;background:var(--bg-input);padding:3px 6px;border-radius:4px;" title="ID: ${escapeHtml(g.channel_id || '')}">${g.channel}</span></td>
                            <td>${statusHtml}</td>
                            <td>${infoHtml}</td>
                            <td style="color:var(--text-muted);font-size:12px;white-space:nowrap;">${formatTimeAgo(g.last_time)}</td>
                        </tr>`;
                    }).join('');

                    // Mobile cards
                    cardsDiv.innerHTML = grouped.map(g => {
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
                        return `<div class="log-card">
                            <div class="log-card-header">
                                <span class="log-card-user">${escapeHtml(g.account)}</span>
                                ${statusHtml}
                            </div>
                            <div class="log-card-body">
                                <div class="log-card-row">
                                    <span class="log-card-label">Channel</span>
                                    <span class="log-card-value" style="font-size:11px;background:var(--bg-input);padding:3px 6px;border-radius:4px;" title="ID: ${escapeHtml(g.channel_id || '')}">${g.channel}</span>
                                </div>
                                ${detailHtml}
                            </div>
                            <div class="log-card-footer">${formatTimeAgo(g.last_time)}</div>
                        </div>`;
                    }).join('');
                } else {
                    tbody.innerHTML = '<tr><td colspan="5" class="text-center" style="padding:32px;color:var(--text-muted);">Belum ada aktivitas</td></tr>';
                    cardsDiv.innerHTML = '<div class="empty-state"><div class="empty-icon"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg></div><h3>Belum ada aktivitas</h3></div>';
                }

                renderChart(data.chart_data || []);

            } catch (err) {
                showToast('Gagal memuat dashboard', 'error');
            }
        }

        function renderChart(chartData) {
            const ctx = document.getElementById('activityChart').getContext('2d');

            const labels = [];
            const sentData = [];
            const failedData = [];
            const today = new Date();

            for (let i = 6; i >= 0; i--) {
                const d = new Date(today);
                d.setDate(d.getDate() - i);
                const dateStr = d.toISOString().split('T')[0];
                labels.push(d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' }));

                const found = chartData.find(c => c.date === dateStr);
                sentData.push(found ? parseInt(found.sent) : 0);
                failedData.push(found ? parseInt(found.failed) : 0);
            }

            if (chart) chart.destroy();
            chart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Terkirim',
                            data: sentData,
                            backgroundColor: 'rgba(16, 185, 129, 0.7)',
                            borderColor: '#10b981',
                            borderWidth: 1,
                            borderRadius: 6,
                            borderSkipped: false,
                        },
                        {
                            label: 'Gagal',
                            data: failedData,
                            backgroundColor: 'rgba(239, 68, 68, 0.7)',
                            borderColor: '#ef4444',
                            borderWidth: 1,
                            borderRadius: 6,
                            borderSkipped: false,
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: { color: '#9ca3af', font: { family: 'Inter', size: 12 }, usePointStyle: true, pointStyle: 'circle' }
                        },
                    },
                    scales: {
                        x: {
                            grid: { color: 'rgba(255,255,255,0.04)', drawBorder: false },
                            ticks: { color: '#6b7280', font: { family: 'Inter', size: 11 } },
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(255,255,255,0.04)', drawBorder: false },
                            ticks: { color: '#6b7280', font: { family: 'Inter', size: 11 }, stepSize: 1 },
                        },
                    },
                },
            });
        }

        // Register page refresh for pull-to-refresh
        registerPageRefresh(async () => {
            await loadDashboard();
        });

        // Initial load
        loadDashboard();
        // SSE: realtime dashboard updates
        connectSSE('global', 0);
        onSSE('accounts', function() { loadDashboard(); });
        onSSE('logs', function() { loadDashboard(); });
    </script>
</body>
</html>
