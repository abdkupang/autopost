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
    <title>Akun Discord - AutoPost</title>
    <meta name="description" content="Kelola akun Discord untuk AutoPost">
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
                    <h1>Akun Discord</h1>
                    <p>Kelola akun Discord yang digunakan untuk autopost</p>
                </div>
                <button class="btn btn-primary" onclick="openModal('addAccountModal')">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Tambah Akun
                </button>
            </div>

            <div class="page-body">
                <div id="accountsList" class="accounts-grid">
                    <div class="loading-overlay">
                        <span class="spinner"></span>
                        <span>Memuat akun...</span>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Add Account Modal -->
    <div class="modal-overlay" id="addAccountModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Tambah Akun Discord</h3>
                <button class="modal-close" onclick="closeModal('addAccountModal')">✕</button>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="tokenInput">Discord Token</label>
                    <input type="text" id="tokenInput" class="form-control" placeholder="Masukkan Discord token">
                    <p class="duration-display">Token akan divalidasi langsung ke Discord API</p>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal('addAccountModal')">Batal</button>
                <button class="btn btn-primary" id="addAccountBtn" onclick="addAccount()">Tambah</button>
            </div>
        </div>
    </div>

    <!-- Edit Token Modal -->
    <div class="modal-overlay" id="editTokenModal">
        <div class="modal">
            <div class="modal-header">
                <h3>Edit Token</h3>
                <button class="modal-close" onclick="closeModal('editTokenModal')">✕</button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="editAccountId">
                <div class="form-group">
                    <label for="editTokenInput">Token Baru</label>
                    <input type="text" id="editTokenInput" class="form-control" placeholder="Masukkan token baru">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal('editTokenModal')">Batal</button>
                <button class="btn btn-primary" onclick="updateToken()">Update</button>
            </div>
        </div>
    </div>

    <script src="assets/js/app.js?v=<?=time()?>"></script>
    <script>
        async function loadAccounts() {
            try {
                const accounts = await apiGet(API.accounts);
                const container = document.getElementById('accountsList');

                if (!accounts || accounts.length === 0) {
                    container.innerHTML = `
                        <div class="empty-state" style="grid-column:1/-1;">
                            <div class="empty-icon"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg></div>
                            <h3>Belum ada akun Discord</h3>
                            <p>Tambahkan akun Discord menggunakan token untuk mulai autopost</p>
                            <button class="btn btn-primary" onclick="openModal('addAccountModal')"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Tambah Akun</button>
                        </div>
                    `;
                    return;
                }

                container.innerHTML = accounts.map((acc, i) => `
                    <div class="account-card fade-in-delay-${Math.min(i, 3)}">
                        <div class="account-card-header">
                            <img src="${acc.avatar_url}" alt="${acc.discord_username}" class="account-avatar"
                                onerror="this.src='https://cdn.discordapp.com/embed/avatars/0.png'">
                            <div class="account-info">
                                <h4>${acc.discord_global_name || acc.discord_username || 'Unknown'}</h4>
                                <span>${acc.discord_username}${acc.discord_discriminator && acc.discord_discriminator !== '0' ? '#' + acc.discord_discriminator : ''}</span>
                            </div>
                            <span class="badge ${acc.is_valid ? 'badge-valid' : 'badge-invalid'}">
                                ${acc.is_valid ? '✓ Valid' : '✗ Invalid'}
                            </span>
                        </div>
                        <div class="account-meta">
                            <div class="meta-item">
                                <div class="meta-value">${acc.total_jobs}</div>
                                <div class="meta-label">Total Jobs</div>
                            </div>
                            <div class="meta-item">
                                <div class="meta-value">${acc.active_jobs}</div>
                                <div class="meta-label">Aktif</div>
                            </div>
                            ${parseInt(acc.error_jobs) > 0 ? `<div class="meta-item" style="color:#ef4444;">
                                <div class="meta-value">${acc.error_jobs}</div>
                                <div class="meta-label">⚠ Error</div>
                            </div>` : ''}
                        </div>
                        <div class="account-actions">
                            <a href="account-detail/${encodeURIComponent(acc.discord_username)}" class="btn btn-primary btn-sm" style="flex:2;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg> Kelola</a>
                            <button class="btn btn-outline btn-sm" onclick="showEditToken(${acc.id})"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg></button>
                            <button class="btn btn-danger btn-sm" onclick="deleteAccount(${acc.id}, '${(acc.discord_global_name || acc.discord_username || '').replace(/'/g, "\\'")}')"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg></button>
                        </div>
                    </div>
                `).join('');

            } catch (err) {
                showToast('Gagal memuat akun', 'error');
            }
        }

        async function addAccount() {
            const token = document.getElementById('tokenInput').value.trim();
            if (!token) return showToast('Masukkan token', 'warning');

            const btn = document.getElementById('addAccountBtn');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner"></span> Validating...';

            try {
                const result = await apiPost(API.accounts, { token });
                if (result.success) {
                    showToast(result.message || 'Akun berhasil ditambahkan!', 'success');
                    closeModal('addAccountModal');
                    document.getElementById('tokenInput').value = '';
                    loadAccounts();
                } else {
                    showToast(result.error || 'Gagal menambahkan akun', 'error');
                }
            } catch (err) {
                showToast('Terjadi kesalahan', 'error');
            }

            btn.disabled = false;
            btn.textContent = 'Tambah';
        }

        function showEditToken(id) {
            document.getElementById('editAccountId').value = id;
            document.getElementById('editTokenInput').value = '';
            openModal('editTokenModal');
        }

        async function updateToken() {
            const id = document.getElementById('editAccountId').value;
            const token = document.getElementById('editTokenInput').value.trim();
            if (!token) return showToast('Masukkan token baru', 'warning');

            try {
                const result = await apiPut(API.accounts, { id, token });
                if (result.success) {
                    showToast('Token berhasil diperbarui!', 'success');
                    closeModal('editTokenModal');
                    loadAccounts();
                } else {
                    showToast(result.error || 'Gagal memperbarui token', 'error');
                }
            } catch (err) {
                showToast('Terjadi kesalahan', 'error');
            }
        }

        async function deleteAccount(id, name) {
            showDeleteModal(
                'Hapus Akun Discord',
                'Yakin ingin menghapus akun <strong>' + escapeHtml(name) + '</strong>?',
                '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg> Semua jobs dan log terkait akan ikut terhapus secara permanen.',
                async () => {
                    const result = await callDelete('delete-account', id);
                    if (result.success) {
                        showToast(result.message || 'Akun berhasil dihapus', 'success');
                        loadAccounts();
                    } else {
                        showToast(result.error || 'Gagal menghapus akun', 'error');
                    }
                }
            );
        }

        // Register page refresh for pull-to-refresh
        registerPageRefresh(async () => {
            await loadAccounts();
        });

        // Render accounts from data (used by both initial load and SSE)
        function renderAccountCards(accounts) {
            const container = document.getElementById('accountsList');
            if (!accounts || accounts.length === 0) {
                container.innerHTML = `
                    <div class="empty-state" style="grid-column:1/-1;">
                        <div class="empty-icon"><svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg></div>
                        <h3>Belum ada akun Discord</h3>
                        <p>Tambahkan akun Discord menggunakan token untuk mulai autopost</p>
                        <button class="btn btn-primary" onclick="openModal('addAccountModal')"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Tambah Akun</button>
                    </div>`;
                return;
            }
            container.innerHTML = accounts.map((acc, i) => `
                <div class="account-card fade-in-delay-${Math.min(i, 3)}">
                    <div class="account-card-header">
                        <img src="${acc.avatar_url || 'https://cdn.discordapp.com/embed/avatars/0.png'}" alt="${acc.discord_username}" class="account-avatar"
                            onerror="this.src='https://cdn.discordapp.com/embed/avatars/0.png'">
                        <div class="account-info">
                            <h4>${acc.discord_global_name || acc.discord_username || 'Unknown'}</h4>
                            <span>${acc.discord_username}${acc.discord_discriminator && acc.discord_discriminator !== '0' ? '#' + acc.discord_discriminator : ''}</span>
                        </div>
                        <span class="badge ${acc.is_valid ? 'badge-valid' : 'badge-invalid'}">
                            ${acc.is_valid ? '✓ Valid' : '✗ Invalid'}
                        </span>
                    </div>
                    <div class="account-meta">
                        <div class="meta-item">
                            <div class="meta-value">${acc.total_jobs}</div>
                            <div class="meta-label">Total Jobs</div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-value">${acc.active_jobs}</div>
                            <div class="meta-label">Aktif</div>
                        </div>
                        ${parseInt(acc.error_jobs) > 0 ? '<div class="meta-item" style="color:#ef4444;"><div class="meta-value">' + acc.error_jobs + '</div><div class="meta-label">⚠ Error</div></div>' : ''}
                    </div>
                    <div class="account-actions">
                        <a href="account-detail/${encodeURIComponent(acc.discord_username)}" class="btn btn-primary btn-sm" style="flex:2;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 2L2 7l10 5 10-5-10-5z"/><path d="M2 17l10 5 10-5"/><path d="M2 12l10 5 10-5"/></svg> Kelola</a>
                        <button class="btn btn-outline btn-sm" onclick="showEditToken(${acc.id})"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 00-2 2v14a2 2 0 002 2h14a2 2 0 002-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 013 3L12 15l-4 1 1-4 9.5-9.5z"/></svg></button>
                        <button class="btn btn-danger btn-sm" onclick="deleteAccount(${acc.id}, '${(acc.discord_global_name || acc.discord_username || '').replace(/'/g, "\\'")}')" ><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg></button>
                    </div>
                </div>`).join('');
        }

        // SSE realtime: listen for accounts data
        onSSE('accounts', function(accounts) {
            // SSE data doesn't have avatar_url computed, so only update counts
            // Full reload is better here since SSE returns raw data
            loadAccounts();
        });

        // Initial load
        loadAccounts();
    </script>
</body>
</html>
