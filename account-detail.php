<?php
require_once 'config.php';
require_once 'includes/auth.php';
requireLogin();

$identifier = '';
$requestUri = $_SERVER['REQUEST_URI'];
if (preg_match('/account-detail\/([^\/\?]+)/', $requestUri, $matches)) {
    $identifier = urldecode($matches[1]);
} elseif (!empty($_SERVER['REDIRECT_ACCOUNT_USERNAME'])) {
    $identifier = $_SERVER['REDIRECT_ACCOUNT_USERNAME'];
} elseif (isset($_GET['id'])) {
    $identifier = $_GET['id'];
}

$accountId = 0;
$db = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

if (!empty($identifier)) {
    // Check ownership and find account ID by username (or fallback to ID for old links)
    $stmt = $db->prepare("SELECT id, discord_username FROM discord_accounts WHERE (discord_username = ? OR id = ?) AND user_id = ?");
    $stmt->execute([$identifier, is_numeric($identifier) ? $identifier : 0, $_SESSION['user_id']]);
    $account = $stmt->fetch();
    
    if ($account) {
        $accountId = $account['id'];
        // Auto-redirect from old numeric ID URL to new username URL
        if (is_numeric($identifier) && $identifier == $accountId && !empty($account['discord_username'])) {
            header('Location: /account-detail/' . urlencode($account['discord_username']));
            exit;
        }
    }
}

if (!$accountId) { header('Location: /accounts'); exit; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="/">
    <title>Detail Akun - AutoPost</title>
    <meta name="description" content="Detail dan kelola autopost job untuk akun Discord">
    <link rel="manifest" href="manifest.json">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<?php $displayName = $_SESSION['username'] ?: ($_SESSION['email'] ?? 'User'); ?>
<body data-username="<?= htmlspecialchars($displayName) ?>" data-role="<?= htmlspecialchars($_SESSION['role'] ?? 'user') ?>" data-premium="<?= htmlspecialchars($_SESSION['premium_until'] ?? '') ?>" data-avatar="<?= htmlspecialchars($_SESSION['avatar_url'] ?? '') ?>">
    <div class="app-layout">
        <div id="sidebar-slot" data-page="accounts"></div>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1 id="pageTitle">Detail Akun</h1>
                    <p id="pageSubtitle">Memuat...</p>
                </div>
                <div class="flex gap-2" style="flex-wrap:wrap;">
                    <a href="accounts" class="btn btn-outline btn-sm">← Kembali</a>
                    <button class="btn btn-primary btn-sm" onclick="openModal('addJobModal')"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Tambah Job</button>
                </div>
            </div>

            <div class="page-body">
                <!-- Account Info -->
                <div class="card mb-4 fade-in" id="accountInfo">
                    <div class="card-body" style="display:flex;align-items:center;gap:20px;flex-wrap:wrap;">
                        <img id="accAvatar" src="" alt="" class="account-avatar" style="width:64px;height:64px;" onerror="this.src='https://cdn.discordapp.com/embed/avatars/0.png'">
                        <div style="flex:1;min-width:150px;">
                            <h3 id="accName" style="font-size:18px;"></h3>
                            <p id="accUsername" style="color:var(--text-muted);font-size:13px;"></p>
                        </div>
                        <span id="accStatus" class="badge"></span>
                    </div>
                </div>

                <!-- Bulk Actions + Jobs List -->
                <div class="card fade-in">
                    <div class="card-header" style="flex-wrap:wrap;gap:12px;">
                        <h3><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg> Autopost Jobs</h3>
                        <div class="flex gap-2" style="flex-wrap:wrap;">
                            <span id="jobCount" class="badge badge-active">0 jobs</span>
                            <button class="btn btn-success btn-sm" onclick="startAll()" id="btnStartAll"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="5 3 19 12 5 21 5 3"/></svg> Mulai Semua</button>
                            <button class="btn btn-warning btn-sm" onclick="stopAll()" id="btnStopAll"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg> Stop Semua</button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div id="jobsList" class="jobs-list">
                            <div class="loading-overlay">
                                <span class="spinner"></span>
                                <span>Memuat jobs...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Add Job Modal -->
    <div class="modal-overlay" id="addJobModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Tambah Autopost Job</h3>
                <button class="modal-close" onclick="closeModal('addJobModal')">✕</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="channelId">Channel ID</label>
                    <input type="text" id="channelId" class="form-control" placeholder="Contoh: 1234567890123456789">
                    <p class="duration-display">Klik kanan channel Discord → Copy Channel ID</p>
                </div>
                <div class="form-group">
                    <label for="messageText">Pesan</label>
                    <textarea id="messageText" class="form-control" placeholder="Isi pesan yang akan dikirim otomatis" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label for="intervalSeconds">Durasi (detik)</label>
                    <input type="number" id="intervalSeconds" class="form-control" placeholder="0 = ikuti slowmode channel" min="0" value="60">
                    <p class="duration-display" id="durationPreview">= 1 menit</p>
                    <p class="duration-display" style="color:var(--primary);">💡 Kosongkan (0) = otomatis ikuti slowmode channel</p>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal('addJobModal')">Batal</button>
                <button class="btn btn-primary" onclick="addJob()">Tambah Job</button>
            </div>
        </div>
    </div>

    <!-- Edit Job Modal -->
    <div class="modal-overlay" id="editJobModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Edit Autopost Job</h3>
                <button class="modal-close" onclick="closeModal('editJobModal')">✕</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="editJobId">
                <div class="form-group">
                    <label for="editChannelId">Channel ID</label>
                    <input type="text" id="editChannelId" class="form-control">
                </div>
                <div class="form-group">
                    <label for="editMessageText">Pesan</label>
                    <textarea id="editMessageText" class="form-control" rows="3"></textarea>
                </div>
                <div class="form-group">
                    <label for="editIntervalSeconds">Durasi (detik)</label>
                    <input type="number" id="editIntervalSeconds" class="form-control" min="0">
                    <p class="duration-display" id="editDurationPreview"></p>
                    <p class="duration-display" style="color:var(--primary);">💡 0 = otomatis ikuti slowmode channel</p>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal('editJobModal')">Batal</button>
                <button class="btn btn-primary" onclick="updateJob()">Simpan</button>
            </div>
        </div>
    </div>

    <script src="assets/js/app.js?v=<?=time()?>"></script>
    <script>
        const ACCOUNT_ID = <?= (int)$accountId ?>;
        let jobsData = []; // Store jobs data for edit lookups

        // Duration preview
        document.getElementById('intervalSeconds').addEventListener('input', (e) => {
            document.getElementById('durationPreview').textContent = '= ' + formatDuration(parseInt(e.target.value) || 0);
        });
        document.getElementById('editIntervalSeconds').addEventListener('input', (e) => {
            document.getElementById('editDurationPreview').textContent = '= ' + formatDuration(parseInt(e.target.value) || 0);
        });

        async function loadAccountDetail() {
            try {
                const acc = await apiGet(API.accounts + '?action=detail&id=' + ACCOUNT_ID);
                if (acc.error) { showToast(acc.error, 'error'); return; }

                document.getElementById('pageTitle').textContent = acc.discord_global_name || acc.discord_username || 'Detail Akun';
                document.getElementById('pageSubtitle').textContent = 'Kelola autopost untuk akun ini';
                document.getElementById('accAvatar').src = acc.avatar_url || '';
                document.getElementById('accName').textContent = acc.discord_global_name || acc.discord_username || 'Unknown';
                document.getElementById('accUsername').textContent = acc.discord_username + (acc.discord_discriminator && acc.discord_discriminator !== '0' ? '#' + acc.discord_discriminator : '');
                document.getElementById('accStatus').className = 'badge ' + (acc.is_valid ? 'badge-valid' : 'badge-invalid');
                document.getElementById('accStatus').textContent = acc.is_valid ? '✓ Valid' : '✗ Invalid';
            } catch (err) {
                showToast('Gagal memuat detail akun', 'error');
            }
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        async function loadJobs() {
            try {
                const jobs = await apiGet(API.jobs + '?account_id=' + ACCOUNT_ID);
                jobsData = jobs || [];
                renderJobs(jobsData);
            } catch (err) {
                showToast('Gagal memuat jobs', 'error');
            }
        }

        function renderJobs(jobs) {
            const container = document.getElementById('jobsList');
            document.getElementById('jobCount').textContent = (jobs?.length || 0) + ' jobs';

            if (!jobs || jobs.length === 0) {
                container.innerHTML = `
                    <div class="empty-state">
                        <div class="empty-icon"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg></div>
                        <h3>Belum ada autopost job</h3>
                        <p>Tambah job untuk mulai mengirim pesan otomatis</p>
                        <button class="btn btn-primary btn-sm" onclick="openModal('addJobModal')"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Tambah Job</button>
                    </div>`;
                return;
            }

            container.innerHTML = jobs.map(job => {
                const safeText = escapeHtml(job.message_text);
                const channelDisplay = job.channel_name && job.guild_name 
                    ? escapeHtml(job.guild_name) + ' <span style="opacity:0.5;margin:0 4px;">&bull;</span> #' + escapeHtml(job.channel_name) 
                    : (job.channel_name ? '#' + escapeHtml(job.channel_name) : escapeHtml(job.channel_id));
                    
                return '<div class="job-card">' +
                    '<div class="job-header">' +
                        '<div class="job-channel" title="Channel ID: ' + escapeHtml(job.channel_id) + '">' +
                            '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 8A6 6 0 006 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 01-3.46 0"/></svg> ' + channelDisplay +
                        '</div>' +
                        '<span class="badge ' + (parseInt(job.is_active) ? 'badge-active' : 'badge-inactive') + '">' +
                            (parseInt(job.is_active) ? '<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="5 3 19 12 5 21 5 3"/></svg> Aktif' : '<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg> Nonaktif') +
                        '</span>' +
                    '</div>' +
                    '<div class="job-details">' +
                        '<div class="job-text">' + safeText + '</div>' +
                        '<div class="job-interval"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg> ' + formatDuration(job.interval_seconds) + '</div>' +
                    '</div>' +
                    (job.error_message ? '<div style="background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.3);border-radius:6px;padding:8px 12px;margin-bottom:8px;font-size:12px;color:#ef4444;"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" style="vertical-align:middle;margin-right:4px;"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg> ' + escapeHtml(job.error_message) + '</div>' : '') +
                    (job.last_sent_at ? '<p style="font-size:11px;color:var(--text-muted);margin-bottom:8px;">Terakhir kirim: ' + formatTimeAgo(job.last_sent_at) + '</p>' : '') +
                    '<div class="job-actions">' +
                        '<button class="btn ' + (parseInt(job.is_active) ? 'btn-warning' : 'btn-success') + ' btn-sm" onclick="toggleJob(' + job.id + ')">' +
                            (parseInt(job.is_active) ? '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="6" y="4" width="4" height="16"/><rect x="14" y="4" width="4" height="16"/></svg> Stop' : '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="5 3 19 12 5 21 5 3"/></svg> Mulai') +
                        '</button>' +
                        '<button class="btn btn-primary btn-sm" onclick="sendNow(' + job.id + ')"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg> Kirim</button>' +
                        '<button class="btn btn-outline btn-sm" onclick="showEditJob(' + job.id + ')"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg> Edit</button>' +
                        '<button class="btn btn-danger btn-sm" onclick="deleteJob(' + job.id + ')"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg> Hapus</button>' +
                    '</div>' +
                '</div>';
            }).join('');
        }

        async function addJob() {
            const channelId = document.getElementById('channelId').value.trim();
            const messageText = document.getElementById('messageText').value.trim();
            const intervalSeconds = parseInt(document.getElementById('intervalSeconds').value);

            if (!channelId || !messageText) {
                return showToast('Channel ID dan pesan wajib diisi', 'warning');
            }
            if (intervalSeconds < 0) {
                return showToast('Durasi tidak boleh negatif', 'warning');
            }

            try {
                const result = await apiPost(API.jobs, {
                    discord_account_id: ACCOUNT_ID,
                    channel_id: channelId,
                    message_text: messageText,
                    interval_seconds: intervalSeconds,
                });

                if (result.success) {
                    showToast('Job berhasil dibuat!', 'success');
                    closeModal('addJobModal');
                    document.getElementById('channelId').value = '';
                    document.getElementById('messageText').value = '';
                    document.getElementById('intervalSeconds').value = '60';
                    document.getElementById('durationPreview').textContent = '= 1 menit';
                    loadJobs();
                } else {
                    showToast(result.error || 'Gagal membuat job', 'error');
                }
            } catch (err) {
                showToast('Terjadi kesalahan', 'error');
            }
        }

        function showEditJob(jobId) {
            // Look up job from stored data - avoids template literal escaping issues
            const job = jobsData.find(j => j.id == jobId);
            if (!job) { showToast('Job tidak ditemukan', 'error'); return; }

            document.getElementById('editJobId').value = job.id;
            document.getElementById('editChannelId').value = job.channel_id;
            document.getElementById('editMessageText').value = job.message_text;
            document.getElementById('editIntervalSeconds').value = job.interval_seconds;
            document.getElementById('editDurationPreview').textContent = '= ' + formatDuration(job.interval_seconds);
            openModal('editJobModal');
        }

        async function updateJob() {
            const id = document.getElementById('editJobId').value;
            const channelId = document.getElementById('editChannelId').value.trim();
            const messageText = document.getElementById('editMessageText').value.trim();
            const intervalSeconds = parseInt(document.getElementById('editIntervalSeconds').value);

            if (!channelId || !messageText) {
                return showToast('Channel ID dan pesan wajib diisi', 'warning');
            }
            if (intervalSeconds < 0) {
                return showToast('Durasi tidak boleh negatif', 'warning');
            }

            try {
                const result = await apiPut(API.jobs, { id, channel_id: channelId, message_text: messageText, interval_seconds: intervalSeconds });
                if (result.success) {
                    closeModal('editJobModal');
                    showToast('Job berhasil diperbarui!', 'success');
                    loadJobs();
                } else {
                    showToast(result.error || 'Gagal memperbarui job', 'error');
                }
            } catch (err) {
                showToast('Terjadi kesalahan', 'error');
            }
        }

        async function toggleJob(jobId) {
            // Check for same-channel risk when activating
            const thisJob = jobsData.find(j => j.id == jobId);
            if (thisJob && !parseInt(thisJob.is_active)) {
                const sameChannelActive = jobsData.filter(j => 
                    j.channel_id === thisJob.channel_id && 
                    parseInt(j.is_active) && 
                    j.id != jobId
                );
                if (sameChannelActive.length > 0) {
                    const proceed = confirm(
                        '⚠️ PERINGATAN SPAM\n\n' +
                        'Ada ' + sameChannelActive.length + ' job aktif lain di channel yang sama (#' + thisJob.channel_id + ').\n\n' +
                        'Menjalankan beberapa job sekaligus di channel yang sama beresiko tinggi:\n' +
                        '• Pesan mungkin hanya terkirim dari 1 job\n' +
                        '• Akun Discord bisa terdeteksi spam\n' +
                        '• Akun bisa di-BAN oleh Discord\n\n' +
                        'Lanjutkan mengaktifkan job ini?'
                    );
                    if (!proceed) return;
                }
            }
            
            try {
                const result = await apiPost(API.jobs + '?action=toggle', { id: jobId });
                if (result.success) {
                    showToast(result.message, result.is_active ? 'success' : 'warning');
                    loadJobs();
                } else {
                    showToast(result.error || 'Gagal mengubah status', 'error');
                }
            } catch (err) {
                showToast('Terjadi kesalahan', 'error');
            }
        }

        async function deleteJob(jobId) {
            const job = jobsData.find(j => j.id == jobId);
            showDeleteModal(
                'Hapus Job',
                'Yakin ingin menghapus autopost job ini? Semua log terkait juga akan dihapus.',
                job ? '<strong>Channel:</strong> ' + escapeHtml(job.channel_id) + '<br><strong>Pesan:</strong> ' + escapeHtml(job.message_text).substring(0, 80) : null,
                async () => {
                    const result = await callDelete('delete-job', jobId);
                    if (result.success) {
                        showToast(result.message, 'success');
                        loadJobs();
                    } else {
                        showToast(result.error || 'Gagal menghapus job', 'error');
                    }
                }
            );
        }

        async function sendNow(jobId) {
            try {
                showToast('Mengirim pesan...', 'info');
                const result = await apiPost(API.jobs + '?action=send-now', { id: jobId });
                if (result.success) {
                    showToast(result.message || 'Pesan terkirim!', 'success');
                    loadJobs();
                } else {
                    showToast(result.error || 'Gagal mengirim', 'error');
                }
            } catch (err) {
                showToast('Terjadi kesalahan', 'error');
            }
        }

        async function startAll() {
            try {
                const result = await apiPost(API.jobs + '?action=start-all', { account_id: ACCOUNT_ID });
                if (result.success) {
                    showToast(result.message, 'success');
                    loadJobs();
                } else {
                    showToast(result.error || 'Gagal', 'error');
                }
            } catch (err) {
                showToast('Terjadi kesalahan', 'error');
            }
        }

        async function stopAll() {
            try {
                const result = await apiPost(API.jobs + '?action=stop-all', { account_id: ACCOUNT_ID });
                if (result.success) {
                    showToast(result.message, 'warning');
                    loadJobs();
                } else {
                    showToast(result.error || 'Gagal', 'error');
                }
            } catch (err) {
                showToast('Terjadi kesalahan', 'error');
            }
        }

        Promise.all([loadAccountDetail(), loadJobs()]);
        // Connect SSE with account scope for realtime job updates
        connectSSE('account', ACCOUNT_ID);
        onSSE('jobs', function(jobs) {
            // Realtime job data pushed from server
            jobsData = jobs;
            renderJobs(jobs);
        });
    </script>
</body>
</html>
