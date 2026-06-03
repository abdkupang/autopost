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
    <!-- Midtrans Snap JS -->
    <?php if (MIDTRANS_IS_PRODUCTION): ?>
    <script src="https://app.midtrans.com/snap/snap.js" data-client-key="<?= MIDTRANS_CLIENT_KEY ?>"></script>
    <?php else: ?>
    <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="<?= MIDTRANS_CLIENT_KEY ?>"></script>
    <?php endif; ?>
</head>
<?php $displayName = $_SESSION['username'] ?: ($_SESSION['email'] ?? 'User'); ?>
<body data-username="<?= htmlspecialchars($displayName) ?>" data-role="<?= htmlspecialchars($_SESSION['role'] ?? 'user') ?>" data-premium="<?= htmlspecialchars($_SESSION['premium_until'] ?? '') ?>" data-avatar="<?= htmlspecialchars($_SESSION['avatar_url'] ?? '') ?>">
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
                    el.innerHTML = '<div style="font-size:48px;margin-bottom:12px;"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--success)" stroke-width="1.5" stroke-linecap="round"><path d="M18.178 8c5.096 0 5.096 8 0 8-5.095 0-7.133-8-12.739-8-4.585 0-4.585 8 0 8 5.606 0 7.644-8 12.74-8z"/></svg></div>' +
                        '<h3 style="color:var(--success);font-size:20px;">Premium Permanent</h3>' +
                        '<p style="color:var(--text-muted);font-size:12px;margin-top:12px;">Worker autopost berjalan otomatis. Anda tidak perlu memperpanjang paket.</p>';
                    return;
                }

                if (data.is_active) {
                    premiumSecondsLeft = data.seconds_left || 0;
                    el.innerHTML = '<div style="font-size:48px;margin-bottom:12px;"><svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--success)" stroke-width="1.5" stroke-linecap="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></div>' +
                        '<h3 style="color:var(--success);font-size:20px;">Premium Aktif!</h3>' +
                        '<p style="color:var(--text-muted);margin-top:8px;">Berlaku sampai: <strong style="color:var(--text-primary);">' +
                        new Date(data.premium_until.replace(' ','T')).toLocaleDateString('id-ID', {day:'numeric',month:'long',year:'numeric',hour:'2-digit',minute:'2-digit'}) +
                        '</strong></p>' +
                        '<p style="color:var(--success);font-size:16px;margin-top:8px;font-weight:600;" id="premiumCountdownValue">' + formatDurationGranular(premiumSecondsLeft) + '</p>' +
                        '<p style="color:var(--text-muted);font-size:12px;margin-top:12px;">Worker autopost berjalan otomatis. Anda dapat memperpanjang kapan saja.</p>';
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
                grid.innerHTML = pkgs.map((p, i) => {
                    const color = colors[i % colors.length];
                    const isPopular = p.key === '3months';
                    const isRecommended = p.key === '1year';
                    return '<div class="stat-card fade-in" style="padding:24px;text-align:center;position:relative;cursor:pointer;overflow:visible;border:2px solid ' + (isPopular ? 'var(--accent-primary)' : isRecommended ? 'var(--success)' : 'transparent') + ';" onclick="buyPackage(\'' + p.key + '\', ' + p.amount + ', \'' + escapeHtml(p.label) + '\')">' +
                        (isPopular ? '<div style="position:absolute;top:-10px;left:50%;transform:translateX(-50%);background:var(--accent-gradient);color:#fff;padding:2px 12px;border-radius:10px;font-size:10px;font-weight:600;white-space:nowrap;z-index:1;">POPULER</div>' : '') +
                        (isRecommended ? '<div style="position:absolute;top:-10px;left:50%;transform:translateX(-50%);background:linear-gradient(135deg,#10b981,#059669);color:#fff;padding:2px 12px;border-radius:10px;font-size:10px;font-weight:600;white-space:nowrap;z-index:1;">DIREKOMENDASIKAN</div>' : '') +
                        '<div style="font-size:28px;margin-bottom:8px;color:' + color + ';"><svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg></div>' +
                        '<div style="font-weight:700;font-size:16px;color:var(--text-primary);margin-bottom:4px;">' + escapeHtml(p.label) + '</div>' +
                        '<div style="font-size:24px;font-weight:800;color:' + color + ';margin:12px 0;">Rp ' + p.amount.toLocaleString('id-ID') + '</div>' +
                        '<div style="font-size:12px;color:var(--text-muted);">' + p.days + ' hari akses</div>' +
                        '<button class="btn btn-primary btn-sm" style="margin-top:12px;width:100%;">Beli Sekarang</button>' +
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
                    paid: '<span class="badge badge-active">✓ Dibayar</span>',
                    rejected: '<span class="badge badge-inactive">✗ Ditolak</span>',
                    expired: '<span class="badge badge-inactive" style="background:var(--bg-glass);color:var(--text-muted);"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg> Expired</span>',
                    cancelled: '<span class="badge badge-inactive"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg> Dibatalkan</span>',
                };
                
                function getPendingBadge(p) {
                    let html = '<span class="badge badge-started" style="margin-right:8px;"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg> Pending</span>';
                    if (p.notes && p.notes.length > 20) {
                        html += '<button class="btn btn-primary btn-sm" style="padding:4px 10px;font-size:11px;" onclick="openSnapPopup(\''+p.notes+'\', \''+p.midtrans_order_id+'\')">Bayar Sekarang</button>';
                    }
                    return html;
                }

                tbody.innerHTML = payments.map(p => '<tr>' +
                    '<td style="font-weight:500;">' + escapeHtml(p.package) + '</td>' +
                    '<td>Rp ' + parseInt(p.amount).toLocaleString('id-ID') + '</td>' +
                    '<td>' + (p.status === 'pending' ? getPendingBadge(p) : statusMap[p.status]) + '</td>' +
                    '<td style="font-size:12px;color:var(--text-muted);">' + formatTimeAgo(p.created_at) + '</td>' +
                '</tr>').join('');
                cards.innerHTML = payments.map(p => '<div class="log-card">' +
                    '<div class="log-card-header"><span class="log-card-user">' + escapeHtml(p.package) + '</span>' + (p.status === 'pending' ? getPendingBadge(p) : statusMap[p.status]) + '</div>' +
                    '<div class="log-card-body">' +
                        '<div class="log-card-row"><span class="log-card-label">Nominal</span><span class="log-card-value">Rp ' + parseInt(p.amount).toLocaleString('id-ID') + '</span></div>' +
                        '<div class="log-card-row"><span class="log-card-label">Tanggal</span><span class="log-card-value">' + formatTimeAgo(p.created_at) + '</span></div>' +
                    '</div>' +
                '</div>').join('');
                
                // Auto-poll if there are pending payments
                const hasPending = payments.some(p => p.status === 'pending');
                if (hasPending && !window._paymentPollInterval) {
                    window._paymentPollInterval = setInterval(loadPaymentHistory, 5000);
                } else if (!hasPending && window._paymentPollInterval) {
                    clearInterval(window._paymentPollInterval);
                    window._paymentPollInterval = null;
                }
            } catch(e) {}
        }

        // ===== BUY PACKAGE via Midtrans Snap =====
        let currentOrderId = null;
        
        function savePendingPayment(snapToken, orderId) {
            localStorage.setItem('pending_snap_token', snapToken);
            localStorage.setItem('pending_order_id', orderId);
        }
        
        function clearPendingPayment() {
            localStorage.removeItem('pending_snap_token');
            localStorage.removeItem('pending_order_id');
        }
        
        function openSnapPopup(snapToken, orderId) {
            currentOrderId = orderId;
            let popupClosed = false;

            function triggerCloseFlow() {
                if (popupClosed) return;
                popupClosed = true;
                setTimeout(() => {
                    // First check if already paid
                    apiPost(API.payment + '?action=verify', { order_id: orderId })
                        .then(verify => {
                            if (verify.status === 'paid') {
                                clearPendingPayment();
                                showToast(verify.message, 'success');
                                document.body.dataset.premium = verify.premium_until;
                                loadPremiumStatus();
                                loadPaymentHistory();
                            } else if (verify.status === 'expire') {
                                clearPendingPayment();
                                showToast(verify.message, 'warning');
                                loadPaymentHistory();
                            } else {
                                // Show cancel confirmation modal
                                showCancelConfirmModal(orderId);
                            }
                        })
                        .catch(() => {
                            showCancelConfirmModal(orderId);
                        });
                }, 500);
            }

            window.snap.pay(snapToken, {
                onSuccess: async function(result) {
                    popupClosed = true;
                    clearPendingPayment();
                    showToast('Pembayaran berhasil! Mengaktifkan premium...', 'success');
                    try {
                        const verify = await apiPost(API.payment + '?action=verify', { order_id: orderId });
                        if (verify.status === 'paid') {
                            showToast(verify.message, 'success');
                            document.body.dataset.premium = verify.premium_until;
                        }
                    } catch(e) {}
                    loadPremiumStatus();
                    loadPaymentHistory();
                },
                onPending: function(result) {
                    // Method selected/VA acquired. Do NOT mark closed.
                    showToast('Instruksi pembayaran diterima.', 'info');
                    loadPaymentHistory();
                },
                onError: function(result) {
                    popupClosed = true;
                    clearPendingPayment();
                    showToast('Pembayaran gagal. Silakan coba lagi.', 'error');
                    loadPaymentHistory();
                },
                onClose: function() {
                    triggerCloseFlow();
                }
            });
            
            // Fallback for Midtrans suppressing onClose after onPending
            let snapFound = false;
            const snapCheckInterval = setInterval(() => {
                if (popupClosed) {
                    clearInterval(snapCheckInterval);
                    return;
                }
                const snapEl = document.getElementById('snap-midtrans');
                if (snapEl) {
                    snapFound = true; // The iframe is in the DOM
                } else if (!snapEl && snapFound) {
                    // It was there, now it's gone! User closed it.
                    clearInterval(snapCheckInterval);
                    triggerCloseFlow();
                }
            }, 500);
        }
        
        function showCancelConfirmModal(orderId) {
            let modalEl = document.getElementById('cancelPaymentModal');
            if (!modalEl) {
                const html = `
                <div class="modal-overlay" id="cancelPaymentModal">
                    <div class="modal" style="max-width:420px;z-index:2147483647;">
                        <div class="modal-header">
                            <h3 style="color:var(--warning);"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg> Batalkan Pembayaran?</h3>
                            <button class="modal-close" onclick="closeModal('cancelPaymentModal')">✕</button>
                        </div>
                        <div class="modal-body">
                            <p style="color:var(--text-secondary);font-size:14px;line-height:1.6;">Pembayaran Anda belum selesai. Apakah Anda yakin ingin membatalkan?</p>
                            <div style="margin-top:12px;padding:12px;background:var(--bg-glass);border-radius:8px;font-size:13px;color:var(--text-muted);">
                                Pembayaran yang dibatalkan tidak dapat dikembalikan.
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-outline" onclick="closeModal('cancelPaymentModal')">Batal</button>
                            <button class="btn btn-warning" id="cancelPaymentBtn">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg> Ya, Batalkan
                            </button>
                        </div>
                    </div>
                </div>`;
                document.body.insertAdjacentHTML('beforeend', html);
                modalEl = document.getElementById('cancelPaymentModal');
            }
            
            const btn = document.getElementById('cancelPaymentBtn');
            btn.onclick = async () => {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner" style="width:14px;height:14px;"></span> Membatalkan...';
                clearPendingPayment();
                try {
                    await apiPost(API.payment + '?action=cancel', { order_id: orderId });
                    showToast('Pembayaran berhasil dibatalkan', 'warning');
                } catch(e) {
                    showToast('Gagal membatalkan, coba lagi', 'error');
                } finally {
                    closeModal('cancelPaymentModal');
                    loadPaymentHistory();
                    btn.disabled = false;
                    btn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg> Ya, Batalkan';
                }
            };
            
            openModal('cancelPaymentModal');
        }
        

        async function buyPackage(pkgKey, amount, label) {
            try {
                showToast('Memproses pembayaran...', 'info');
                
                // Create Snap transaction on server
                const result = await apiPost(API.payment + '?action=create', { package: pkgKey });
                
                if (result.error) {
                    showToast(result.error + (result.detail ? ': ' + JSON.stringify(result.detail) : ''), 'error');
                    return;
                }
                
                if (!result.snap_token) {
                    showToast('Gagal mendapatkan token pembayaran', 'error');
                    return;
                }
                
                // Save to localStorage for persistence
                savePendingPayment(result.snap_token, result.order_id);
                
                // Open Snap popup
                openSnapPopup(result.snap_token, result.order_id);
            } catch(e) {
                console.error('Payment error:', e);
                showToast('Gagal memulai pembayaran: ' + (e.message || ''), 'error');
            }
        }
        
        // Resume pending payment on page load
        function resumePendingPayment() {
            const snapToken = localStorage.getItem('pending_snap_token');
            const orderId = localStorage.getItem('pending_order_id');
            if (snapToken && orderId) {
                // Verify if still pending
                apiPost(API.payment + '?action=verify', { order_id: orderId })
                    .then(verify => {
                        if (verify.status === 'paid') {
                            clearPendingPayment();
                            showToast('Pembayaran sebelumnya sudah berhasil!', 'success');
                            loadPremiumStatus();
                            loadPaymentHistory();
                        } else if (verify.status === 'pending') {
                            showToast('Melanjutkan pembayaran sebelumnya...', 'info');
                            setTimeout(() => openSnapPopup(snapToken, orderId), 500);
                        } else {
                            // Expired/cancelled/rejected
                            clearPendingPayment();
                            loadPaymentHistory();
                        }
                    })
                    .catch(() => {
                        clearPendingPayment();
                    });
            }
        }

        // Register page refresh for pull-to-refresh
        registerPageRefresh(async () => {
            await Promise.all([loadPremiumStatus(), loadPackages(), loadPaymentHistory()]);
        });

        // Init
        Promise.all([loadPremiumStatus(), loadPackages(), loadPaymentHistory()])
            .then(() => resumePendingPayment());
    </script>
</body>
</html>
