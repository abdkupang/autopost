// ===== API ENDPOINTS =====
const API = {
    auth: 'api/auth.php',
    accounts: 'api/discord-accounts.php',
    jobs: 'api/autopost-jobs.php',
    logs: 'api/logs.php',
    dashboard: 'api/dashboard.php',
    admin: 'api/admin.php',
    del: 'api/delete.php',
    payment: 'api/payment.php',
};

// Parse server datetime (Asia/Jakarta UTC+7) correctly regardless of browser timezone
function serverDate(str) {
    if (!str) return new Date(NaN);
    // If already has timezone info, parse directly
    if (str.includes('+') || str.includes('Z') || str.endsWith('z')) return new Date(str);
    // Append Jakarta offset (+07:00) to bare datetime strings
    return new Date(str.replace(' ', 'T') + '+07:00');
}

// ===== API HELPERS =====
async function apiGet(url) {
    const res = await fetch(url, { credentials: 'same-origin' });
    return res.json();
}

async function apiPost(url, data) {
    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data),
        credentials: 'same-origin',
    });
    return res.json();
}

async function apiPut(url, data) {
    const res = await fetch(url, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data),
        credentials: 'same-origin',
    });
    return res.json();
}

// ===== TOAST NOTIFICATIONS =====
function showToast(message, type = 'info') {
    let container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.className = 'toast-container';
        document.body.appendChild(container);
    }
    const toast = document.createElement('div');
    const icons = { success: '✓', error: '✗', warning: '⚠', info: 'ℹ' };
    toast.className = 'toast toast-' + type;
    toast.innerHTML = '<span>' + (icons[type] || '') + '</span> ' + message;
    container.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// ===== MODAL HELPERS =====
function openModal(id) {
    document.getElementById(id)?.classList.add('active');
}

function closeModal(id) {
    document.getElementById(id)?.classList.remove('active');
}

// ===== DELETE CONFIRMATION MODAL =====
let _deleteCallback = null;

function ensureDeleteModal() {
    if (document.getElementById('deleteConfirmModal')) return;
    const html = `
    <div class="modal-overlay" id="deleteConfirmModal">
        <div class="modal" style="max-width:420px;">
            <div class="modal-header">
                <h3 id="deleteModalTitle" style="color:var(--danger);"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg> Hapus</h3>
                <button class="modal-close" onclick="closeModal('deleteConfirmModal')">✕</button>
            </div>
            <div class="modal-body">
                <p id="deleteModalMessage" style="color:var(--text-secondary);font-size:14px;line-height:1.6;"></p>
                <div id="deleteModalDetail" style="margin-top:12px;padding:12px;background:var(--bg-glass);border-radius:8px;font-size:13px;color:var(--text-muted);display:none;"></div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal('deleteConfirmModal')">Batal</button>
                <button class="btn btn-danger" id="deleteModalConfirmBtn" onclick="executeDelete()"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg> Hapus</button>
            </div>
        </div>
    </div>`;
    document.body.insertAdjacentHTML('beforeend', html);
}

function showDeleteModal(title, message, detail, callback) {
    ensureDeleteModal();
    document.getElementById('deleteModalTitle').innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg> ' + title;
    document.getElementById('deleteModalMessage').innerHTML = message;
    const detailEl = document.getElementById('deleteModalDetail');
    if (detail) {
        detailEl.innerHTML = detail;
        detailEl.style.display = 'block';
    } else {
        detailEl.style.display = 'none';
    }
    _deleteCallback = callback;
    openModal('deleteConfirmModal');
}

async function executeDelete() {
    const btn = document.getElementById('deleteModalConfirmBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner" style="width:14px;height:14px;"></span> Menghapus...';
    try {
        if (_deleteCallback) await _deleteCallback();
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg> Hapus';
        closeModal('deleteConfirmModal');
        _deleteCallback = null;
    }
}

// Helper: call delete API
async function callDelete(action, id) {
    return apiPost(API.del, { action, id });
}

// ===== STATUS BADGE =====
function statusBadge(status) {
    const icons = { sent: '✓', failed: '✗', started: '►', stopped: '‖' };
    const labels = { sent: 'Terkirim', failed: 'Gagal', started: 'Dimulai', stopped: 'Dihentikan' };
    return '<span class="badge badge-' + status + '">' + (icons[status] || '') + ' ' + (labels[status] || status) + '</span>';
}

// ===== FORMAT FUNCTIONS =====
function formatDuration(seconds) {
    if (!seconds || seconds <= 0) return '0 detik';
    if (seconds < 60) return seconds + ' detik';
    if (seconds < 3600) return Math.floor(seconds / 60) + ' menit' + (seconds % 60 ? ' ' + (seconds % 60) + ' detik' : '');
    const h = Math.floor(seconds / 3600);
    const m = Math.floor((seconds % 3600) / 60);
    return h + ' jam' + (m ? ' ' + m + ' menit' : '');
}

function formatTimeAgo(dateStr) {
    if (!dateStr) return '-';
    const now = new Date();
    const date = serverDate(dateStr);
    const diff = Math.floor((now - date) / 1000);
    if (diff < 10) return 'baru saja';
    if (diff < 60) return diff + ' detik lalu';
    if (diff < 3600) return Math.floor(diff / 60) + ' menit lalu';
    if (diff < 86400) return Math.floor(diff / 3600) + ' jam lalu';
    if (diff < 604800) return Math.floor(diff / 86400) + ' hari lalu';
    return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
}

function escapeHtml(text) {
    const d = document.createElement('div');
    d.textContent = text || '';
    return d.innerHTML;
}

// ===== AUTO WORKER (100% silent, persists in localStorage) =====
let autoWorkerInterval = null;

function isWorkerEnabled() {
    return localStorage.getItem('autoWorkerEnabled') !== 'false';
}

function startAutoWorker() {
    if (autoWorkerInterval) return;
    localStorage.setItem('autoWorkerEnabled', 'true');
    updateWorkerIndicator(true);
    runWorkerCycle();
    autoWorkerInterval = setInterval(runWorkerCycle, 3000);
    // Also tell the Service Worker to run in background
    if (navigator.serviceWorker && navigator.serviceWorker.controller) {
        navigator.serviceWorker.controller.postMessage({ type: 'START_WORKER' });
    }
}

function stopAutoWorker() {
    if (autoWorkerInterval) {
        clearInterval(autoWorkerInterval);
        autoWorkerInterval = null;
    }
    localStorage.setItem('autoWorkerEnabled', 'false');
    updateWorkerIndicator(false);
    // Also tell the Service Worker to stop
    if (navigator.serviceWorker && navigator.serviceWorker.controller) {
        navigator.serviceWorker.controller.postMessage({ type: 'STOP_WORKER' });
    }
}

async function runWorkerCycle() {
    try {
        const res = await fetch('worker.php?key=autopost_secret', { credentials: 'same-origin' });
        const data = await res.json();
        // If worker returns no jobs processed due to premium expiry, auto-stop
        if (data && data.processed === 0 && !document.body.dataset.role?.includes('superadmin')) {
            // Don't stop, just let it run quietly
        }
    }
    catch (e) { /* completely silent */ }
}

function updateWorkerIndicator(active) {
    const el = document.getElementById('workerIndicator');
    if (!el) return;
    if (active) {
        el.innerHTML = '<span class="worker-dot worker-dot-active"></span> Worker Aktif';
        el.className = 'worker-indicator active';
    } else {
        el.innerHTML = '<span class="worker-dot"></span> Worker Mati';
        el.className = 'worker-indicator';
    }
}

// ===== PAGE REFRESH REGISTRY =====
// Each page registers its refresh function
let _pageRefreshFn = null;

function registerPageRefresh(fn) {
    _pageRefreshFn = fn;
}

async function refreshCurrentPage() {
    if (_pageRefreshFn) {
        await _pageRefreshFn();
    }
}

// ===== SIDEBAR & BOTTOM NAV =====
function isMobile() {
    return window.innerWidth <= 768;
}

function renderSidebar() {
    const slot = document.getElementById('sidebar-slot');
    if (!slot) return;
    const activePage = slot.dataset.page || '';
    const username = document.body.dataset.username || 'User';
    const role = document.body.dataset.role || 'user';
    const premiumUntil = document.body.dataset.premium || '';
    const avatarUrl = document.body.dataset.avatar || '';
    const isAdmin = role === 'superadmin';

    // Check premium status
    let premiumActive = isAdmin; // superadmin always active
    let premiumLabel = '';
    if (!isAdmin) {
        if (premiumUntil) {
            const expDate = serverDate(premiumUntil);
            premiumActive = expDate > new Date();
            if (premiumActive) {
                const diffMs = expDate - new Date();
                const totalSec = Math.floor(diffMs / 1000);
                const d = Math.floor(totalSec / 86400);
                const h = Math.floor((totalSec % 86400) / 3600);
                const m = Math.floor((totalSec % 3600) / 60);
                const parts = [];
                if (d > 0) parts.push(d + ' Hari');
                if (h > 0) parts.push(h + ' Jam');
                if (m > 0 && d === 0) parts.push(m + ' Menit');
                premiumLabel = 'Premium ' + (parts.join(' ') || '< 1 Menit');
            } else {
                premiumLabel = 'Premium Expired';
            }
        } else {
            premiumLabel = 'Gratis';
        }
    }

    // Worker section for sidebar
    let workerHtml = '';
    if (isAdmin) {
        workerHtml = `<div id="workerIndicator" class="worker-indicator" onclick="toggleAutoWorker()" title="Klik untuk toggle auto-worker">
            <span class="worker-dot"></span> Worker Mati
        </div>`;
    } else if (premiumActive) {
        workerHtml = `<div id="workerIndicator" class="worker-indicator active" style="cursor:default;" title="Worker berjalan otomatis selama premium aktif">
            <span class="worker-dot worker-dot-active"></span> Worker Aktif
        </div>`;
    } else {
        workerHtml = `<a href="payment" class="worker-indicator" style="text-decoration:none;" title="Upgrade ke premium">
            <span class="worker-dot" style="background:var(--warning);"></span> Upgrade Premium
        </a>`;
    }

    // Desktop sidebar
    slot.innerHTML = `
        <button class="sidebar-toggle" onclick="toggleSidebar()"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg></button>
        <div class="sidebar-overlay" onclick="toggleSidebar()"></div>
        <aside class="sidebar">
            <div class="sidebar-brand">
                <div class="brand-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg></div>
                <div class="brand-text">
                    <h2>AutoPost</h2>
                    <span>Discord Bot Manager</span>
                </div>
            </div>
            <nav class="sidebar-nav">
                <div class="nav-section">
                    <div class="nav-section-title">Menu</div>
                    <a href="dashboard" class="nav-link ${activePage === 'dashboard' ? 'active' : ''}">
                        <span class="nav-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span> Dashboard
                    </a>
                    <a href="accounts" class="nav-link ${activePage === 'accounts' ? 'active' : ''}">
                        <span class="nav-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg></span> Akun Discord
                    </a>
                    <a href="logs" class="nav-link ${activePage === 'logs' ? 'active' : ''}">
                        <span class="nav-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg></span> Logs
                    </a>
                    <a href="payment" class="nav-link ${activePage === 'payment' ? 'active' : ''}">
                        <span class="nav-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></span> Premium
                    </a>
                    ${isAdmin ? `
                    <div class="nav-section-title" style="margin-top:16px;">Admin</div>
                    <a href="admin" class="nav-link ${activePage === 'admin' ? 'active' : ''}">
                        <span class="nav-icon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></span> Panel Admin
                    </a>` : ''}
                </div>
            </nav>
            <div class="sidebar-footer">
                ${workerHtml}
                <div class="sidebar-user">
                    <div class="user-avatar">${avatarUrl ? '<img src="' + avatarUrl + '" alt="" style="width:100%;height:100%;border-radius:50%;object-fit:cover;" onerror="this.parentElement.textContent=\'' + username.charAt(0).toUpperCase() + '\'">' : username.charAt(0).toUpperCase()}</div>
                    <div class="user-info">
                        <div class="user-name">${username}</div>
                        <div class="user-role" id="sidebarPremiumLabel">${isAdmin ? 'Superadmin' : premiumLabel}</div>
                    </div>
                    <button onclick="showLogoutModal()" style="background:none;border:none;cursor:pointer;color:var(--text-muted);" title="Logout"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></button>
                </div>
            </div>
        </aside>
    `;

    // Mobile bottom navigation
    renderBottomNav(activePage, isAdmin);

    // Auto-start worker silently based on state + premium
    // ALL users respect the localStorage toggle
    if (isAdmin || premiumActive) {
        if (isWorkerEnabled()) startAutoWorker();
        else updateWorkerIndicator(false);
    }

    // Dynamic premium check from DB (fix stale session)
    if (!isAdmin) {
        fetch('api/auth.php?action=check-premium', { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (premData) {
                if (premData.premium_until) {
                    document.body.dataset.premium = premData.premium_until;
                    var freshExp = serverDate(premData.premium_until);
                    if (freshExp > new Date()) {
                        var premEl = document.getElementById('sidebarPremiumLabel');
                        if (premEl) {
                            var diffMs = freshExp - new Date();
                            var totalSec = Math.floor(diffMs / 1000);
                            var dd = Math.floor(totalSec / 86400);
                            var hh = Math.floor((totalSec % 86400) / 3600);
                            var mm = Math.floor((totalSec % 3600) / 60);
                            var pp = [];
                            if (dd > 0) pp.push(dd + ' Hari');
                            if (hh > 0) pp.push(hh + ' Jam');
                            if (mm > 0 && dd === 0) pp.push(mm + ' Menit');
                            premEl.textContent = 'Premium ' + (pp.join(' ') || '< 1 Menit');
                            premEl.className = 'user-role';
                        }
                        if (isWorkerEnabled() && !autoWorkerInterval) startAutoWorker();
                    }
                }
            }).catch(function () { });
    }
}

function renderBottomNav(activePage, isAdmin) {
    // Remove existing bottom nav if any
    document.getElementById('bottomNav')?.remove();

    const nav = document.createElement('nav');
    nav.id = 'bottomNav';
    nav.className = 'bottom-nav';

    const items = [
        { href: 'dashboard', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>', label: 'Dashboard', page: 'dashboard' },
        { href: 'accounts', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/></svg>', label: 'Akun', page: 'accounts' },
        { href: 'logs', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>', label: 'Logs', page: 'logs' },
        { href: 'payment', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>', label: 'Premium', page: 'payment' },
    ];

    if (isAdmin) {
        items.push({ href: 'admin', icon: '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>', label: 'Admin', page: 'admin' });
    }

    // Logout at the end for mobile
    items.push({ href: '#', icon: '<span style="color:var(--danger)"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></span>', label: '<span style="color:var(--danger)">Logout</span>', page: 'logout', onclick: 'showLogoutModal()' });

    nav.innerHTML = items.map(item => {
        if (item.onclick) {
            return `<a href="#" onclick="${item.onclick}; return false;" class="bottom-nav-item">
                <span class="bottom-nav-icon">${item.icon}</span>
                <span class="bottom-nav-label">${item.label}</span>
            </a>`;
        }
        return `<a href="${item.href}" class="bottom-nav-item ${activePage === item.page ? 'active' : ''}">
            <span class="bottom-nav-icon">${item.icon}</span>
            <span class="bottom-nav-label">${item.label}</span>
        </a>`;
    }).join('');

    document.body.appendChild(nav);
}

function toggleAutoWorker() {
    if (autoWorkerInterval) {
        stopAutoWorker();
        showToast('Auto worker dihentikan', 'warning');
    } else {
        startAutoWorker();
        showToast('Auto worker dimulai', 'success');
    }
}

function toggleSidebar() {
    document.querySelector('.sidebar')?.classList.toggle('open');
    document.querySelector('.sidebar-overlay')?.classList.toggle('active');
}

function showLogoutModal() {
    // Create logout confirmation modal if not exists
    if (!document.getElementById('logoutModal')) {
        const overlay = document.createElement('div');
        overlay.id = 'logoutModal';
        overlay.className = 'modal-overlay';
        overlay.innerHTML = `
            <div class="modal" style="max-width:380px;">
                <div class="modal-header">
                    <h3><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg> Konfirmasi Logout</h3>
                    <button class="modal-close" onclick="closeModal('logoutModal')">&times;</button>
                </div>
                <div class="modal-body" style="text-align:center;padding:24px;">
                    <div style="font-size:48px;margin-bottom:16px;"></div>
                    <p style="color:var(--text-primary);font-size:15px;font-weight:500;">Apakah Anda yakin ingin keluar?</p>
                    <p style="color:var(--text-muted);font-size:12px;margin-top:8px;">Anda perlu login kembali menggunakan Discord.</p>
                </div>
                <div class="modal-footer" style="display:flex;gap:8px;">
                    <button class="btn btn-outline" style="flex:1;" onclick="closeModal('logoutModal')">Batal</button>
                    <button class="btn btn-primary" style="flex:1;background:var(--danger);border-color:var(--danger);" onclick="confirmLogout()">Ya, Logout</button>
                </div>
            </div>
        `;
        document.body.appendChild(overlay);
    }
    openModal('logoutModal');
}

async function confirmLogout() {
    closeModal('logoutModal');
    showToast('Logging out...', 'info');
    // Worker tetap berjalan setelah logout
    await apiPost(API.auth + '?action=logout', {});
    window.location.href = '/';
}

// ===== PULL TO REFRESH (mobile only) =====
function initPullToRefresh() {
    if (!isMobile()) return; // Only on mobile

    let startY = 0;
    let pulling = false;
    let triggered = false;
    const main = document.querySelector('.main-content');
    if (!main) return;

    // Create pull-to-refresh indicator
    const indicator = document.createElement('div');
    indicator.className = 'ptr-indicator';
    indicator.innerHTML = `
        <div class="ptr-spinner">
            <svg viewBox="0 0 24 24" width="24" height="24">
                <path d="M12 4V1L8 5l4 4V6c3.31 0 6 2.69 6 6 0 1.01-.25 1.97-.7 2.8l1.46 1.46C19.54 15.03 20 13.57 20 12c0-4.42-3.58-8-8-8zm0 14c-3.31 0-6-2.69-6-6 0-1.01.25-1.97.7-2.8L5.24 7.74C4.46 8.97 4 10.43 4 12c0 4.42 3.58 8 8 8v3l4-4-4-4v3z" fill="currentColor"/>
            </svg>
        </div>
        <span class="ptr-text">Tarik untuk refresh...</span>
    `;
    document.body.appendChild(indicator);

    main.addEventListener('touchstart', (e) => {
        if (main.scrollTop <= 0) {
            startY = e.touches[0].pageY;
            pulling = true;
            triggered = false;
        }
    }, { passive: true });

    main.addEventListener('touchmove', (e) => {
        if (!pulling) return;
        const diff = e.touches[0].pageY - startY;
        if (diff > 20 && main.scrollTop <= 0) {
            const progress = Math.min(diff / 100, 1);
            indicator.style.transform = `translateX(-50%) translateY(${Math.min(diff * 0.4, 60)}px)`;
            indicator.style.opacity = progress;
            indicator.querySelector('.ptr-spinner').style.transform = `rotate(${progress * 360}deg)`;

            if (diff > 80) {
                indicator.querySelector('.ptr-text').textContent = 'Lepas untuk refresh...';
                triggered = true;
            } else {
                indicator.querySelector('.ptr-text').textContent = 'Tarik untuk refresh...';
                triggered = false;
            }
        }
    }, { passive: true });

    main.addEventListener('touchend', async () => {
        if (triggered) {
            indicator.querySelector('.ptr-text').textContent = 'Memuat ulang...';
            indicator.querySelector('.ptr-spinner').classList.add('spinning');
            indicator.style.transform = 'translateX(-50%) translateY(50px)';

            // Trigger page refresh via registered function
            try {
                await refreshCurrentPage();
            } catch (e) { }

            // Animate out
            setTimeout(() => {
                indicator.style.transform = 'translateX(-50%) translateY(-60px)';
                indicator.style.opacity = '0';
                indicator.querySelector('.ptr-spinner').classList.remove('spinning');
            }, 300);
        } else {
            indicator.style.transform = 'translateX(-50%) translateY(-60px)';
            indicator.style.opacity = '0';
        }
        pulling = false;
        triggered = false;
    });
}

// ===== REALTIME: SERVER-SENT EVENTS (SSE) with Polling Fallback =====
let _sseSource = null;
let _sseScope = 'global';
let _sseAccountId = 0;
let _lastErrorCount = -1;
const _sseHandlers = {}; // event -> [callback, ...]
let _sseErrorCount = 0;
let _sseFirstError = 0;
let _sseFallbackInterval = null;
let _sseConnected = false;

// Register a handler for a specific SSE event (pages use this)
function onSSE(event, callback) {
    if (!_sseHandlers[event]) _sseHandlers[event] = [];
    _sseHandlers[event].push(callback);
}

// Remove all handlers for an event
function offSSE(event) {
    delete _sseHandlers[event];
}

function _dispatchSSE(event, data) {
    if (_sseHandlers[event]) _sseHandlers[event].forEach(fn => fn(data));
}

function connectSSE(scope, accountId) {
    if (_sseSource) _sseSource.close();
    if (_sseFallbackInterval) { clearInterval(_sseFallbackInterval); _sseFallbackInterval = null; }
    _sseScope = scope || 'global';
    _sseAccountId = accountId || 0;
    _sseConnected = false;
    
    let url = 'api/sse.php?scope=' + _sseScope;
    if (_sseAccountId) url += '&account_id=' + _sseAccountId;
    
    console.log('[SSE] Connecting:', url);
    _sseSource = new EventSource(url);
    
    _sseSource.addEventListener('connected', function(e) {
        console.log('[SSE] Connected successfully');
        _sseConnected = true;
        _sseErrorCount = 0;
    });
    
    // Core events
    var coreEvents = ['accounts', 'premium', 'jobs', 'logs', 'payments',
        'admin_stats', 'admin_users', 'admin_accounts', 'admin_jobs', 'admin_logs', 'admin_payments'];
    
    coreEvents.forEach(function(evt) {
        _sseSource.addEventListener(evt, function(e) {
            try {
                var data = JSON.parse(e.data);
                
                // Special handling for accounts (sidebar error badge)
                if (evt === 'accounts') {
                    var totalErrors = 0;
                    data.forEach(function(acc) { totalErrors += parseInt(acc.error_jobs) || 0; });
                    updateSidebarErrorBadge(totalErrors);
                    if (_lastErrorCount >= 0 && totalErrors > _lastErrorCount) {
                        var newErrors = totalErrors - _lastErrorCount;
                        sendNotification('⚠ AutoPost: Job Error', newErrors + ' job baru mengalami masalah.');
                    }
                    _lastErrorCount = totalErrors;
                }
                
                // Special handling for premium (update body dataset)
                if (evt === 'premium' && data.premium_until) {
                    document.body.dataset.premium = data.premium_until;
                }
                
                _dispatchSSE(evt, data);
            } catch(err) { console.log('[SSE] Parse error:', evt, err); }
        });
    });
    
    _sseSource.addEventListener('error', function(e) {
        console.log('[SSE] Error event, readyState:', _sseSource.readyState);
        _sseErrorCount++;
        if (_sseFirstError === 0) _sseFirstError = Date.now();
        
        // If 3+ errors within 30 seconds, SSE is not supported — fallback to polling
        if (_sseErrorCount >= 3 && (Date.now() - _sseFirstError) < 30000) {
            console.log('[SSE] Too many errors, falling back to polling');
            _sseSource.close();
            _sseSource = null;
            _startFallbackPolling();
        }
    });
    
    _sseSource.addEventListener('reconnect', function(e) {
        setTimeout(() => connectSSE(_sseScope, _sseAccountId), 1000);
    });
}

function _startFallbackPolling() {
    console.log('[SSE] Starting fallback polling (5s)');
    if (_sseFallbackInterval) clearInterval(_sseFallbackInterval);
    
    _sseFallbackInterval = setInterval(function() {
        // Trigger page-specific reload functions if they exist
        if (typeof loadAccounts === 'function' && _sseHandlers['accounts']) loadAccounts();
        if (typeof loadJobs === 'function' && _sseHandlers['jobs']) loadJobs();
        if (typeof loadLogs === 'function' && _sseHandlers['logs']) loadLogs();
        if (typeof loadDashboard === 'function') loadDashboard();
        if (typeof refreshAll === 'function' && _sseScope === 'admin') refreshAll();
    }, 5000);
}

function updateSidebarErrorBadge(count) {
    let badge = document.getElementById('sidebarErrorBadge');
    if (count > 0) {
        if (!badge) {
            const accountLink = document.querySelector('.sidebar-nav a[href="accounts"]');
            if (accountLink) {
                badge = document.createElement('span');
                badge.id = 'sidebarErrorBadge';
                badge.style.cssText = 'background:#ef4444;color:#fff;font-size:10px;font-weight:700;padding:1px 6px;border-radius:10px;margin-left:auto;';
                accountLink.appendChild(badge);
                accountLink.style.display = 'flex';
                accountLink.style.alignItems = 'center';
            }
        }
        if (badge) badge.textContent = count;
    } else {
        if (badge) badge.remove();
    }
}

// ===== BROWSER NOTIFICATIONS =====
function requestNotificationPermission() {
    if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission();
    }
}

function sendNotification(title, body) {
    if ('Notification' in window && Notification.permission === 'granted') {
        try {
            const notif = new Notification(title, {
                body: body,
                icon: 'assets/images/icon-192.png',
                badge: 'assets/images/icon-192.png',
                tag: 'autopost-error',
                renotify: true,
            });
            notif.onclick = function() {
                window.focus();
                notif.close();
            };
        } catch(e) {
            if (navigator.serviceWorker && navigator.serviceWorker.ready) {
                navigator.serviceWorker.ready.then(reg => {
                    reg.showNotification(title, {
                        body: body,
                        icon: 'assets/images/icon-192.png',
                        tag: 'autopost-error',
                        renotify: true,
                    });
                }).catch(() => {});
            }
        }
    }
}

// ===== INIT =====
document.addEventListener('DOMContentLoaded', () => {
    renderSidebar();
    initPullToRefresh();
    requestNotificationPermission();
    // Defer SSE connect so page-specific scripts can call connectSSE() first
    setTimeout(() => {
        if (!_sseSource) {
            // No page script connected SSE yet; use default scope
            const slot = document.getElementById('sidebar-slot');
            const page = slot ? slot.dataset.page : 'dashboard';
            connectSSE(page === 'accounts' ? 'global' : page, 0);
        }
    }, 100);
});

// Re-init on resize (for responsive bottom nav / sidebar switch)
let _resizeTimer;
window.addEventListener('resize', () => {
    clearTimeout(_resizeTimer);
    _resizeTimer = setTimeout(() => {
        const slot = document.getElementById('sidebar-slot');
        if (slot) {
            renderBottomNav(
                slot.dataset.page || '',
                (document.body.dataset.role || 'user') === 'superadmin'
            );
        }
    }, 250);
});
