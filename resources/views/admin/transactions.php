<?php
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: /login');
    exit;
}

$adminName = 'Super Admin IndoFX';
$adminInitials = 'AP';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Transaksi &amp; Midtrans Gateway - IndoFX</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/admin.css">

    <style>
        /* Desain Tabel Header Oranye Sesuai Referensi */
        .admin-table-card {
            background: #ffffff !important;
            border: 1px solid #EAE4DF !important;
            border-radius: 12px !important;
            overflow: hidden !important;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03) !important;
        }

        .table-admin {
            margin-bottom: 0 !important;
            border-collapse: collapse !important;
        }

        .table-admin thead th {
            background-color: #ED6B1D !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            font-size: 0.83rem !important;
            text-transform: none !important;
            letter-spacing: 0 !important;
            padding: 14px 18px !important;
            border: none !important;
            vertical-align: middle !important;
        }

        .table-admin tbody td {
            padding: 15px 18px !important;
            font-size: 0.85rem !important;
            border-bottom: 1px solid #F1ECE8 !important;
            background-color: #ffffff !important;
            vertical-align: middle !important;
        }

        .table-admin tbody tr:last-child td {
            border-bottom: none !important;
        }

        .table-admin tbody tr:hover td {
            background-color: #FFF9F5 !important;
        }
    </style>
</head>
<!--  -->

<body class="admin-body">

    <!-- 1. Header Navbar Oranye Admin -->
    <nav class="navbar navbar-admin sticky-top">
        <div class="navbar-admin-container">
            <?php require BASE_PATH . '/resources/views/partials/brand-logo.php'; ?>
            </a>

            <div class="admin-dropdown-wrap">
                <button type="button" class="btn-admin-profile" id="adminDropdownBtn">
                    <span class="avatar-admin-badge"><?= htmlspecialchars($adminInitials) ?></span>
                    <span><?= htmlspecialchars($adminName) ?></span>
                </button>

                <div class="admin-dropdown-menu" id="adminDropdownMenu">
                    <a href="/logout" class="admin-logout-btn text-danger">Keluar</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- 2. Kontainer Utama -->
    <div class="admin-layout-container">
        <!-- Sidebar Kiri -->
        <aside class="admin-sidebar">
            <nav class="nav flex-column">
                <a href="/admin/dashboard" class="admin-sidebar-link">
                    <span><i class="bi bi-speedometer2 me-2"></i>Ringkasan Sistem</span>
                </a>
                <a href="/admin/assets" class="admin-sidebar-link">
                    <span><i class="bi bi-card-checklist me-2"></i>Moderasi Aset</span>
                    <span class="admin-sidebar-badge" id="sidebarModerationBadge">0</span>
                </a>
                <a href="/admin/categories" class="admin-sidebar-link">
                    <span><i class="bi bi-tags me-2"></i>Kelola Kategori</span>
                </a>
                <a href="/admin/users" class="admin-sidebar-link">
                    <span><i class="bi bi-people-fill me-2"></i>Kelola Pengguna</span>
                </a>
                <a href="/admin/seller-requests" class="admin-sidebar-link">
                    <span><i class="bi bi-person-badge me-2"></i>Pengajuan Penjual</span>
                    <span class="admin-sidebar-badge" id="sidebarSellerBadge">0</span>
                </a>
                <a href="/admin/transactions" class="admin-sidebar-link active">
                    <span><i class="bi bi-currency-dollar me-2"></i>Monitor Transaksi</span>
                </a>
                <a href="/admin/payouts" class="admin-sidebar-link">
                    <span><i class="bi bi-person-check me-2"></i>Verifikasi Payout</span>
                    <span class="admin-sidebar-badge" id="sidebarPayoutBadge">0</span>
                </a>
                <a href="/admin/service-fees" class="admin-sidebar-link">
                    <span><i class="bi bi-bank me-2"></i>Biaya Layanan</span>
                </a>
            </nav>
        </aside>

        <!-- Konten Utama Kanan -->
        <main class="admin-main-content">
            <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                <h1 class="admin-page-title mb-0">Monitoring Transaksi &amp; Midtrans Gateway</h1>
                <button type="button" class="btn-export-csv" onclick="exportTransactionsCSV()">
                    <i class="bi bi-file-earmark-spreadsheet"></i> Ekspor Laporan (.CSV)
                </button>
            </div>
            <p class="admin-page-sub">Pantau seluruh aliran transaksi pembelian aset, status pembayaran Midtrans, dan bagi hasil platform.</p>

            <!-- 4 Kartu Metrik Keuangan 100% Dinamis -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Keuntungan Platform</div>
                        <div class="admin-stat-val" id="statPlatformProfit">Rp 0</div>
                        <div class="admin-stat-sub">Akumulasi fee penjualan Aset</div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Berhasil</div>
                        <div class="admin-stat-val val-green" id="statTrxSuccessCount">0 Transaksi</div>
                        <div class="admin-stat-sub">Status Settlement</div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Menunggu Pembayaran</div>
                        <div class="admin-stat-val val-orange" id="statPendingCount">0 Transaksi</div>
                        <div class="admin-stat-sub">Status Midtrans Pending</div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Gagal / Kadaluarsa</div>
                        <div class="admin-stat-val val-red" id="statFailedCount">0 Transaksi</div>
                        <div class="admin-stat-sub">Expired / Cancelled</div>
                    </div>
                </div>
            </div>

            <!-- Bar Filter -->
            <div class="row g-2 align-items-center admin-filter-bar mb-3">
                <div class="col-12 col-md-6">
                    <div class="admin-search-wrap">
                        <i class="bi bi-search admin-search-icon"></i>
                        <input type="text" id="trxSearchInput" class="form-control admin-search-input" placeholder="Cari Order ID, Pembeli, Penjual, atau Aset...">
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <select class="form-select admin-select" id="filterStatusMidtrans">
                        <option value="all" selected>Semua Status Midtrans</option>
                        <option value="Settlement">Settlement</option>
                        <option value="Pending">Pending</option>
                        <option value="Expire">Expire</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <select class="form-select admin-select" id="filterPaymentMethod">
                        <option value="all" selected>Semua Metode</option>
                        <option value="QRIS">E-Wallet (QRIS / GoPay)</option>
                        <option value="Kartu Kredit">Kartu Kredit</option>
                        <option value="Virtual Account">Transfer Bank</option>
                    </select>
                </div>
            </div>

            <!-- Tabel Monitoring Transaksi (Paginasi 5 Baris per Halaman) -->
            <div class="admin-table-card">
                <div class="table-responsive">
                    <table class="table table-admin align-middle">
                        <thead>
                            <tr>
                                <th scope="col" style="width: 17%;">Order ID &amp; Waktu</th>
                                <th scope="col" style="width: 22%;">Aset &amp; Penjual</th>
                                <th scope="col" style="width: 17%;">Pembeli</th>
                                <th scope="col" style="width: 14%;">Metode</th>
                                <th scope="col" style="width: 12%;">Total Bayar</th>
                                <th scope="col" style="width: 10%;">Status Midtrans</th>
                                <th scope="col" class="text-end pe-4" style="width: 8%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="trxTableBody">
                            <!-- Diisi dinamis -->
                        </tbody>
                    </table>
                </div>

                <!-- Footer Navigasi Paginasi Dinamis -->
                <div class="admin-pagination-bar" id="trxPaginationBar">
                    <span id="trxPaginationInfoText">Menampilkan 0 dari 0 transaksi</span>
                    <div class="admin-pagination-btns" id="trxPaginationBtnsContainer"></div>
                </div>
            </div>
        </main>
    </div>

    <!-- 3. Modal Detail Log Transaksi & Gateway -->
    <div class="modal fade" id="modalTrxDetail" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 680px;">
            <div class="modal-content modal-category-card">
                <div class="modal-category-header d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="modal-category-title d-flex align-items-center gap-2">
                            <i class="bi bi-file-text"></i> Rincian Transaksi &amp; Respon Gateway
                        </h5>
                        <span class="text-muted small" id="modalOrderIdTitle">Order ID: -</span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-category-body">
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <div class="trx-modal-box">
                                <div class="trx-modal-box-title">
                                    <i class="bi bi-person"></i> INFORMASI PEMBELI &amp; ASET
                                </div>
                                <div class="trx-modal-row">
                                    <span class="trx-modal-row-label">Aset:</span>
                                    <span class="trx-modal-row-val" id="modalAssetTitle">-</span>
                                </div>
                                <div class="trx-modal-row">
                                    <span class="trx-modal-row-label">Penjual / Studio:</span>
                                    <span class="trx-modal-row-val" id="modalStudioName">-</span>
                                </div>
                                <div class="trx-modal-row">
                                    <span class="trx-modal-row-label">Pembeli:</span>
                                    <span class="trx-modal-row-val" id="modalBuyerName">-</span>
                                </div>
                                <div class="trx-modal-row">
                                    <span class="trx-modal-row-label">E-Mail Pembeli:</span>
                                    <span class="trx-modal-row-val text-muted" id="modalBuyerEmail">-</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="trx-modal-box">
                                <div class="trx-modal-box-title">
                                    <i class="bi bi-credit-card-2-front"></i> DETAIL PEMBAYARAN MIDTRANS
                                </div>
                                <div class="trx-modal-row">
                                    <span class="trx-modal-row-label">Waktu Transaksi:</span>
                                    <span class="trx-modal-row-val" id="modalTrxTime">-</span>
                                </div>
                                <div class="trx-modal-row">
                                    <span class="trx-modal-row-label">Metode Pembayaran:</span>
                                    <span class="trx-modal-row-val" id="modalTrxMethod">-</span>
                                </div>
                                <div class="trx-modal-row">
                                    <span class="trx-modal-row-label">Midtrans Ref ID:</span>
                                    <span class="trx-modal-row-val text-muted" id="modalMidtransRef">-</span>
                                </div>
                                <div class="trx-modal-row">
                                    <span class="trx-modal-row-label">Status Midtrans:</span>
                                    <span class="trx-modal-row-val" id="modalStatusBadge"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Revenue Split Dinamis -->
                    <div class="trx-split-box mb-3">
                        <div class="trx-modal-box-title mb-2">
                            <i class="bi bi-receipt"></i> RINCIAN PEMBAGIAN HASIL (REVENUE SPLIT)
                        </div>
                        <div class="trx-split-row">
                            <span class="text-muted">Nilai Gross Transaksi (Harga Aset)</span>
                            <span class="fw-bold text-dark" id="modalGrossVal">Rp 0</span>
                        </div>
                        <div class="trx-split-row">
                            <span class="text-muted" id="modalFeeLabel">Potongan Komisi Platform IndoFX (15%)</span>
                            <span class="fw-bold text-danger" id="modalFeeVal">Rp 0</span>
                        </div>
                        <div class="trx-split-row total-row">
                            <span id="modalNettLabel">Nett Penghasilan Bersih Penjual (85%)</span>
                            <span class="fs-6" id="modalNettVal">Rp 0</span>
                        </div>
                    </div>

                    <!-- Accordion Payload Raw JSON Sandbox -->
                    <div>
                        <button type="button" class="trx-raw-toggle" onclick="toggleJsonViewer()">
                            <i class="bi bi-code-slash"></i>
                            <span id="jsonToggleText">Lihat Payload Raw JSON Response Midtrans Sandbox &or;</span>
                        </button>
                        <pre class="trx-json-viewer" id="trxJsonViewer"><code></code></pre>
                    </div>
                </div>

                <div class="modal-category-footer">
                    <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn-modal-submit" onclick="printSimulatedInvoice()">
                        <i class="bi bi-printer"></i> Cetak Invoice Simulasi
                    </button>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer-main">
        <div class="container-figma">
            <div class="footer-center-content">
                <h5 class="footer-brand-title-center">IndoFX</h5>
                <p class="footer-brand-desc-center">
                    Portal distribusi dan marketplace aset CG &amp; VFX berkualitas tinggi buatan lokal, dioptimalkan sepenuhnya untuk industri game Indonesia.
                </p>
                <div style="font-size: 0.85rem; color: #1a1a1a; margin-top: 10px;">
                    <strong style="font-weight: 800;">Kontak dan Email:</strong>
                    <span style="margin: 0 16px;">08123456xxxx</span>
                    <span>helpdesk@indofx.com</span>
                </div>
            </div>
            <div class="footer-bottom-bar">
                <span>&copy; 2026 IndoFX. Hak Cipta Dilindungi Undang-Undang.</span>
                <span>Dibuat dengan bangga untuk Game Developer Indonesia</span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- ENGINE MONITORING TRANSAKSI DINAMIS -->
    <script>
        const FEE_CONFIG_KEY = 'indofx_platform_fees';
        let transactions = [];
        let modalTrxInstance = null;
        let currentActiveTrx = null;

        const itemsPerPage = 5;
        let currentPage = 1;

        function getPlatformCommissionPercent() {
            try {
                const stored = JSON.parse(localStorage.getItem(FEE_CONFIG_KEY));
                if (stored && stored.commission_percent !== undefined) {
                    return Math.max(0, Math.min(100, Number(stored.commission_percent)));
                }
            } catch (e) {}
            return 15;
        }

        function loadTransactionsData() {
            const commPercent = getPlatformCommissionPercent();
            let collected = [];

            try {
                const stored = localStorage.getItem('indofx_admin_transactions');
                if (stored) {
                    collected = JSON.parse(stored);
                }
            } catch (e) {}

            Object.keys(localStorage).forEach(key => {
                if (key.startsWith('indofx_transactions_')) {
                    try {
                        const userTxs = JSON.parse(localStorage.getItem(key)) || [];
                        userTxs.forEach(tx => {
                            const orderId = tx.invoice_no || tx.order_id;
                            if (orderId && !collected.some(t => t.order_id === orderId)) {
                                const gross = parseFloat(tx.subtotal || tx.total || 0) || 0;
                                const fee = Math.round(gross * (commPercent / 100));
                                const firstItem = (tx.items && tx.items[0]) ? (tx.items[0].title || tx.items[0].name) : 'Paket Aset Game';

                                collected.unshift({
                                    order_id: orderId,
                                    time: tx.date || tx.short_date || 'Hari ini',
                                    asset_title: firstItem,
                                    seller: tx.seller || (tx.items && tx.items[0] && tx.items[0].creator) || 'Studio Kreator',
                                    buyer: tx.buyer_name || 'Pembeli Terdaftar',
                                    buyer_email: tx.buyer_email || 'user@indofx.id',
                                    method: tx.payment_method || 'QRIS / GoPay',
                                    total_bayar: gross,
                                    fee: fee,
                                    status: (tx.status === 'Berhasil' || tx.status === 'Settlement') ? 'Settlement' : (tx.status || 'Settlement'),
                                    ref_id: 'midtrans-' + orderId.toLowerCase().replace(/[^a-z0-9]/g, '')
                                });
                            }
                        });
                    } catch (e) {}
                }
            });

            // Perbarui nilai fee setiap transaksi agar selalu mengikuti persentase komisi aktif Admin
            collected = collected.map(t => {
                const gross = parseFloat(t.total_bayar) || 0;
                return {
                    ...t,
                    fee: Math.round(gross * (commPercent / 100))
                };
            });

            transactions = collected;
            localStorage.setItem('indofx_admin_transactions', JSON.stringify(transactions));

            let platformProfitTotal = 0;
            let successCount = 0;
            let pendingCount = 0;
            let failedCount = 0;

            transactions.forEach(t => {
                if (t.status === 'Settlement' || t.status === 'Berhasil') {
                    const gross = parseFloat(t.total_bayar) || 0;
                    platformProfitTotal += Math.round(gross * (commPercent / 100));
                    successCount++;
                } else if (t.status === 'Pending') {
                    pendingCount++;
                } else if (t.status === 'Expire' || t.status === 'Cancelled' || t.status === 'Dibatalkan') {
                    failedCount++;
                }
            });

            document.getElementById('statPlatformProfit').innerText = 'Rp ' + platformProfitTotal.toLocaleString('id-ID');
            document.getElementById('statTrxSuccessCount').innerText = `${successCount} Transaksi`;
            document.getElementById('statPendingCount').innerText = `${pendingCount} Transaksi`;
            document.getElementById('statFailedCount').innerText = `${failedCount} Transaksi`;

            try {
                const queue = JSON.parse(localStorage.getItem('indofx_moderation_queue')) || [];
                const pQueue = queue.filter(q => q.status === 'Pending' || q.status === 'Pending Review').length;
                document.getElementById('sidebarModerationBadge').innerText = pQueue;
            } catch (e) {}

            try {
                const sReqs = JSON.parse(localStorage.getItem('indofx_seller_requests')) || [];
                const pReqs = sReqs.filter(r => r.status === 'Menunggu').length;
                document.getElementById('sidebarSellerBadge').innerText = pReqs;
            } catch (e) {}

            try {
                const payouts = JSON.parse(localStorage.getItem('indofx_payout_requests')) || [];
                const pPayouts = payouts.filter(p => p.status === 'Menunggu').length;
                document.getElementById('sidebarPayoutBadge').innerText = pPayouts;
            } catch (e) {}

            renderTransactionsTable();
        }

        function renderTransactionsTable() {
            const tbody = document.getElementById('trxTableBody');
            const commPercent = getPlatformCommissionPercent();
            const keyword = document.getElementById('trxSearchInput').value.toLowerCase().trim();
            const statusFilter = document.getElementById('filterStatusMidtrans').value;
            const methodFilter = document.getElementById('filterPaymentMethod').value;

            const filtered = transactions.filter(t => {
                const matchKeyword = !keyword ||
                    t.order_id.toLowerCase().includes(keyword) ||
                    t.asset_title.toLowerCase().includes(keyword) ||
                    t.seller.toLowerCase().includes(keyword) ||
                    t.buyer.toLowerCase().includes(keyword) ||
                    t.buyer_email.toLowerCase().includes(keyword);

                const matchStatus = statusFilter === 'all' || t.status === statusFilter;

                let matchMethod = true;
                if (methodFilter !== 'all') {
                    matchMethod = t.method.toLowerCase().includes(methodFilter.toLowerCase());
                }

                return matchKeyword && matchStatus && matchMethod;
            });

            const totalItems = filtered.length;
            const totalPages = Math.ceil(totalItems / itemsPerPage) || 1;

            if (currentPage > totalPages) currentPage = totalPages;
            if (currentPage < 1) currentPage = 1;

            if (totalItems === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted small">
                            Belum ada data transaksi yang tercatat.
                        </td>
                    </tr>
                `;
                document.getElementById('trxPaginationInfoText').innerText = 'Menampilkan 0 dari 0 transaksi';
                document.getElementById('trxPaginationBtnsContainer').innerHTML = '';
                return;
            }

            const startIndex = (currentPage - 1) * itemsPerPage;
            const endIndex = Math.min(startIndex + itemsPerPage, totalItems);
            const pageData = filtered.slice(startIndex, endIndex);

            tbody.innerHTML = pageData.map(item => {
                let statusBadge = '';
                if (item.status === 'Settlement' || item.status === 'Berhasil') {
                    statusBadge = `<span class="badge-midtrans-settlement"><i class="bi bi-check-circle"></i> Settlement</span>`;
                } else if (item.status === 'Pending') {
                    statusBadge = `<span class="badge-midtrans-pending"><i class="bi bi-clock"></i> Pending</span>`;
                } else {
                    statusBadge = `<span class="badge-midtrans-expire"><i class="bi bi-x-circle"></i> Expire</span>`;
                }

                const gross = parseFloat(item.total_bayar) || 0;
                const feeVal = Math.round(gross * (commPercent / 100));

                return `
                    <tr>
                        <td>
                            <div class="fw-bold text-dark cell-nowrap">${item.order_id}</div>
                            <div class="text-muted small" style="font-size: 0.73rem;">${item.time}</div>
                        </td>
                        <td>
                            <div class="fw-bold text-dark">${item.asset_title}</div>
                            <div class="text-muted small" style="font-size: 0.73rem;">Oleh: ${item.seller}</div>
                        </td>
                        <td>
                            <div class="fw-bold text-dark cell-nowrap">${item.buyer}</div>
                            <div class="text-muted small" style="font-size: 0.73rem;">${item.buyer_email}</div>
                        </td>
                        <td class="fw-bold text-dark cell-nowrap">${item.method}</td>
                        <td class="cell-nowrap">
                            <div class="fw-bold text-dark">Rp ${gross.toLocaleString('id-ID')}</div>
                            <div class="text-muted small" style="font-size: 0.72rem;">Fee (${commPercent}%): Rp ${feeVal.toLocaleString('id-ID')}</div>
                        </td>
                        <td>${statusBadge}</td>
                        <td class="text-end pe-4 cell-nowrap">
                            <button type="button" class="btn-detail-log" onclick="openTrxDetailModal('${item.order_id}')">
                                <i class="bi bi-file-earmark-text"></i> Detail Log
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');

            document.getElementById('trxPaginationInfoText').innerText =
                `Menampilkan ${startIndex + 1}-${endIndex} dari ${totalItems} transaksi`;
            renderTrxPaginationControls(totalPages);
        }

        function renderTrxPaginationControls(totalPages) {
            const container = document.getElementById('trxPaginationBtnsContainer');
            let btnsHtml = `
                <button type="button" class="btn-page-admin" ${currentPage === 1 ? 'disabled' : ''} onclick="goToTrxPage(${currentPage - 1})">
                    <i class="bi bi-chevron-left"></i>
                </button>
            `;

            for (let i = 1; i <= totalPages; i++) {
                btnsHtml += `
                    <button type="button" class="btn-page-admin ${i === currentPage ? 'active' : ''}" onclick="goToTrxPage(${i})">
                        ${i}
                    </button>
                `;
            }

            btnsHtml += `
                <button type="button" class="btn-page-admin" ${currentPage === totalPages ? 'disabled' : ''} onclick="goToTrxPage(${currentPage + 1})">
                    <i class="bi bi-chevron-right"></i>
                </button>
            `;

            container.innerHTML = btnsHtml;
        }

        function goToTrxPage(page) {
            currentPage = page;
            renderTransactionsTable();
        }

        function openTrxDetailModal(orderId) {
            const item = transactions.find(t => t.order_id === orderId);
            if (!item) return;

            const commPercent = getPlatformCommissionPercent();
            const sellerPercent = Math.max(0, 100 - commPercent);
            currentActiveTrx = item;

            document.getElementById('modalOrderIdTitle').innerText = 'Order ID: ' + item.order_id;
            document.getElementById('modalAssetTitle').innerText = item.asset_title;
            document.getElementById('modalStudioName').innerText = item.seller;
            document.getElementById('modalBuyerName').innerText = item.buyer;
            document.getElementById('modalBuyerEmail').innerText = item.buyer_email;
            document.getElementById('modalTrxTime').innerText = item.time;
            document.getElementById('modalTrxMethod').innerText = item.method;
            document.getElementById('modalMidtransRef').innerText = item.ref_id;

            let badgeHtml = '';
            if (item.status === 'Settlement' || item.status === 'Berhasil') {
                badgeHtml = `<span class="badge-midtrans-settlement"><i class="bi bi-check-circle"></i> Settlement</span>`;
            } else if (item.status === 'Pending') {
                badgeHtml = `<span class="badge-midtrans-pending"><i class="bi bi-clock"></i> Pending</span>`;
            } else {
                badgeHtml = `<span class="badge-midtrans-expire"><i class="bi bi-x-circle"></i> Expire</span>`;
            }
            document.getElementById('modalStatusBadge').innerHTML = badgeHtml;

            const gross = parseFloat(item.total_bayar) || 0;
            const fee = Math.round(gross * (commPercent / 100));
            const nett = Math.max(0, gross - fee);

            document.getElementById('modalFeeLabel').innerText = `Potongan Komisi Platform IndoFX (${commPercent}%)`;
            document.getElementById('modalNettLabel').innerText = `Nett Penghasilan Bersih Penjual (${sellerPercent}%)`;
            document.getElementById('modalGrossVal').innerText = 'Rp ' + gross.toLocaleString('id-ID');
            document.getElementById('modalFeeVal').innerText = 'Rp ' + fee.toLocaleString('id-ID');
            document.getElementById('modalNettVal').innerText = 'Rp ' + nett.toLocaleString('id-ID');

            const jsonBox = document.getElementById('trxJsonViewer');
            jsonBox.classList.remove('show');
            document.getElementById('jsonToggleText').innerText = 'Lihat Payload Raw JSON Response Midtrans Sandbox \u2228';

            jsonBox.innerHTML = `<code>${JSON.stringify({
                status_code: (item.status === 'Settlement' || item.status === 'Berhasil') ? "200" : (item.status === 'Pending' ? "201" : "407"),
                status_message: "Midtrans payment notification",
                transaction_id: "93da7e43-85f2-4bc3-96b0-" + item.order_id.replace(/[^0-9]/g, '').slice(-12),
                order_id: item.order_id,
                gross_amount: gross + ".00",
                currency: "IDR",
                payment_type: item.method.toLowerCase().includes('qris') ? "gopay" : (item.method.toLowerCase().includes('card') ? "credit_card" : "bank_transfer"),
                transaction_time: item.time,
                transaction_status: item.status.toLowerCase(),
                fraud_status: "accept"
            }, null, 2)}</code>`;

            modalTrxInstance.show();
        }

        function toggleJsonViewer() {
            const viewer = document.getElementById('trxJsonViewer');
            const txt = document.getElementById('jsonToggleText');
            if (viewer.classList.contains('show')) {
                viewer.classList.remove('show');
                txt.innerText = 'Lihat Payload Raw JSON Response Midtrans Sandbox \u2228';
            } else {
                viewer.classList.add('show');
                txt.innerText = 'Sembunyikan Payload Raw JSON Response Midtrans Sandbox \u2227';
            }
        }

        function printSimulatedInvoice() {
            if (!currentActiveTrx) return;
            const printWindow = window.open('', '', 'width=750,height=600');
            printWindow.document.write(`
                <html>
                <head>
                    <title>Invoice - ${currentActiveTrx.order_id}</title>
                    <style>
                        body { font-family: sans-serif; padding: 30px; color: #2B2623; }
                        .header { border-bottom: 2px solid #ED6B1D; padding-bottom: 12px; margin-bottom: 20px; }
                        .title { font-size: 20px; font-weight: bold; color: #ED6B1D; }
                        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
                        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
                        th { background: #fdf3ec; }
                        .total { font-size: 16px; font-weight: bold; text-align: right; margin-top: 15px; }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <div class="title">INDOFX MARKETPLACE - INVOICE</div>
                        <div>No. Order: <strong>${currentActiveTrx.order_id}</strong></div>
                        <div>Tanggal: ${currentActiveTrx.time}</div>
                    </div>
                    <p><strong>Pembeli:</strong> ${currentActiveTrx.buyer} (${currentActiveTrx.buyer_email})</p>
                    <p><strong>Penjual:</strong> ${currentActiveTrx.seller}</p>
                    <p><strong>Metode Pembayaran:</strong> ${currentActiveTrx.method} (Ref: ${currentActiveTrx.ref_id})</p>
                    <p><strong>Status:</strong> ${currentActiveTrx.status}</p>
                    <table>
                        <thead>
                            <tr>
                                <th>Item Aset</th>
                                <th style="text-align: right;">Harga</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>${currentActiveTrx.asset_title}</td>
                                <td style="text-align: right;">Rp ${(currentActiveTrx.total_bayar || 0).toLocaleString('id-ID')}</td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="total">Total Bayar: Rp ${(currentActiveTrx.total_bayar || 0).toLocaleString('id-ID')}</div>
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.focus();
            printWindow.print();
        }

        function exportTransactionsCSV() {
            const commPercent = getPlatformCommissionPercent();
            let csvContent = "data:text/csv;charset=utf-8,";
            csvContent += `Order ID,Waktu,Aset,Penjual,Pembeli,Email Pembeli,Metode,Total Bayar,Keuntungan Platform (${commPercent}%),Hak Bersih Penjual,Status Midtrans,Ref ID\r\n`;

            transactions.forEach(t => {
                const gross = parseFloat(t.total_bayar) || 0;
                const fee = Math.round(gross * (commPercent / 100));
                const nett = Math.max(0, gross - fee);
                const row = [
                    `"${t.order_id}"`,
                    `"${t.time}"`,
                    `"${t.asset_title}"`,
                    `"${t.seller}"`,
                    `"${t.buyer}"`,
                    `"${t.buyer_email}"`,
                    `"${t.method}"`,
                    `"${gross}"`,
                    `"${fee}"`,
                    `"${nett}"`,
                    `"${t.status}"`,
                    `"${t.ref_id}"`
                ].join(",");
                csvContent += row + "\r\n";
            });

            const encodedUri = encodeURI(csvContent);
            const link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", `Laporan_Transaksi_IndoFX_${new Date().toISOString().slice(0, 10)}.csv`);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        document.addEventListener('DOMContentLoaded', function() {
            modalTrxInstance = new bootstrap.Modal(document.getElementById('modalTrxDetail'));
            loadTransactionsData();

            window.addEventListener('storage', function(e) {
                if (e.key === FEE_CONFIG_KEY || (e.key && e.key.startsWith('indofx_'))) {
                    loadTransactionsData();
                }
            });

            document.getElementById('trxSearchInput').addEventListener('input', function() {
                currentPage = 1;
                renderTransactionsTable();
            });
            document.getElementById('filterStatusMidtrans').addEventListener('change', function() {
                currentPage = 1;
                renderTransactionsTable();
            });
            document.getElementById('filterPaymentMethod').addEventListener('change', function() {
                currentPage = 1;
                renderTransactionsTable();
            });

            const btn = document.getElementById('adminDropdownBtn');
            const menu = document.getElementById('adminDropdownMenu');
            if (btn && menu) {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    menu.classList.toggle('show');
                });
                document.addEventListener('click', function(e) {
                    if (!menu.contains(e.target) && !btn.contains(e.target)) {
                        menu.classList.remove('show');
                    }
                });
            }
        });
    </script>
</body>

</html>