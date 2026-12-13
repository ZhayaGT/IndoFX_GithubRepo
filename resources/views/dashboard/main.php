<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

$storeName    = (string) ($storeName ?? $_SESSION['store_name'] ?? $_SESSION['name'] ?? 'Penjual');
$stats        = $stats ?? [];
$recentAssets = $recentAssets ?? [];
$recentSales  = $recentSales ?? [];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Penjual - IndoFX</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/dashboard.css">

    <style>
        .btn-reject-info {
            background: transparent;
            border: none;
            color: #dc2626;
            padding: 0 2px;
            margin-left: 4px;
            font-size: 0.9rem;
            line-height: 1;
            cursor: pointer;
            vertical-align: middle;
        }
        .btn-reject-info:hover {
            color: #991b1b;
        }
        .action-link-revisi {
            color: #dc2626;
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 2px;
        }
        .action-link-revisi:hover {
            color: #991b1b;
        }
        .seller-pagination-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 20px;
            background-color: #faf6f3;
            border-top: 1px solid #e5d9d0;
            font-size: 0.82rem;
            color: #7a685d;
            flex-wrap: wrap;
            gap: 10px;
        }
        .seller-pagination-btns {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-page-seller {
            min-width: 32px;
            height: 32px;
            padding: 0 10px;
            border-radius: 6px;
            border: 1px solid #d8c8bd;
            background-color: #ffffff;
            color: #3c2a21;
            font-size: 0.82rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-page-seller:hover:not(:disabled):not(.active) {
            background-color: #f5ebe4;
            border-color: #bfa89a;
        }
        .btn-page-seller.active {
            background-color: #ed6b1d;
            border-color: #ed6b1d;
            color: #ffffff;
        }
        .btn-page-seller:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }
    </style>
</head>

<body class="dashboard-body">

    <!-- 1. Header Navbar Oranye Dashboard -->
    <nav class="navbar navbar-orange sticky-top">
        <div class="container-fluid px-4 d-flex justify-content-between align-items-center">
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                    <path d="M12 2L20.66 7V17L12 22L3.34 17V7L12 2Z" fill="#ED6B1D" stroke="#1A1A1A" stroke-width="1.8" stroke-linejoin="round" />
                    <path d="M12 2L20.66 7L12 12L3.34 7L12 2Z" fill="#FDBA74" stroke="#1A1A1A" stroke-width="1.5" stroke-linejoin="round" />
                    <path d="M12 12V22" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L20.66 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L3.34 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 4.5L16.5 7L12 9.5L7.5 7L12 4.5Z" fill="#FED7AA" stroke="#1A1A1A" stroke-width="1" stroke-linejoin="round" />
                </svg>
                <span class="brand-text">IndoFX</span>
            </a>

            <div class="d-flex align-items-center">
                <?php
                $navShowFullMenu = false;
                $authPartial = BASE_PATH . '/resources/views/partials/navbar-auth.php';
                if (file_exists($authPartial)) {
                    require $authPartial;
                }
                ?>
            </div>
        </div>
    </nav>

    <!-- 2. Kontainer Utama -->
    <div class="dashboard-layout-container">

        <!-- SIDEBAR KIRI -->
        <aside class="dashboard-sidebar">
            <ul class="nav flex-column sidebar-nav-list">
                <li class="nav-item">
                    <a href="/dashboard" class="sidebar-link active">
                        <i class="bi bi-grid-fill"></i>
                        <span>Dashboard Utama</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/dashboard/assets" class="sidebar-link">
                        <i class="bi bi-stack"></i>
                        <span>Semua Aset Saya</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/dashboard/transactions" class="sidebar-link">
                        <i class="bi bi-receipt"></i>
                        <span>Riwayat Transaksi</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/dashboard/withdrawals" class="sidebar-link">
                        <i class="bi bi-wallet2"></i>
                        <span>Penarikan Saldo</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/dashboard/profile" class="sidebar-link">
                        <i class="bi bi-person"></i>
                        <span>Profil Penjual</span>
                    </a>
                </li>
            </ul>
        </aside>

        <!-- KONTEN KANAN -->
        <main class="dashboard-main-content">

            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <h2 class="dash-page-title mb-0">
                    Dashboard <span class="fw-normal"><?= htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8') ?></span>
                </h2>
            </div>

            <!-- 4 Summary Stat Cards -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="stat-card p-3 h-100">
                        <span class="stat-card-title d-block mb-2">Total Aset</span>
                        <div class="stat-card-value mb-1"><?= (int) ($stats['total_assets'] ?? 0) ?></div>
                        <span class="stat-card-sub text-muted"><?= (int) ($stats['published_assets'] ?? 0) ?> Terpublikasi</span>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="stat-card p-3 h-100">
                        <span class="stat-card-title d-block mb-2">Aset Terjual</span>
                        <div class="stat-card-value mb-1"><?= (int) ($stats['total_sold'] ?? 0) ?>x</div>
                        <span class="stat-card-sub text-muted">Transaksi Berhasil</span>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="stat-card p-3 h-100">
                        <span class="stat-card-title d-block mb-2">Total Unduhan</span>
                        <div class="stat-card-value mb-1"><?= (int) ($stats['total_downloads'] ?? 0) ?></div>
                        <span class="stat-card-sub text-muted">Termasuk Aset Gratis</span>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="stat-card p-3 h-100">
                        <span class="stat-card-title d-block mb-2">Total Pendapatan Bersih</span>
                        <div class="stat-card-value mb-1">Rp<?= number_format((float) ($stats['total_revenue'] ?? 0), 0, ',', '.') ?></div>
                        <span class="stat-card-sub text-muted">Sudah dipotong Komisi</span>
                    </div>
                </div>
            </div>

            <!-- Bagian 1: Tabel Aset Baru -->
            <section class="mb-5">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-dark mb-0 fs-6">Aset Baru</h5>
                </div>

                <div class="table-card-wrapper">
                    <div class="table-responsive">
                        <table class="table table-custom align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 32%;">Judul Aset</th>
                                    <th scope="col">Kategori</th>
                                    <th scope="col">Harga</th>
                                    <th scope="col">Status Moderasi</th>
                                    <th scope="col">Tanggal Dibuat</th>
                                    <th scope="col" class="text-end pe-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="recentAssetsTableBody"></tbody>
                        </table>
                    </div>

                    <div class="seller-pagination-bar" id="recentAssetsPaginationBar">
                        <span id="recentAssetsPaginationInfo">Menampilkan 0 dari 0 aset</span>
                        <div class="seller-pagination-btns" id="recentAssetsPaginationBtns"></div>
                    </div>
                </div>
            </section>

            <!-- Bagian 2: Tabel Transaksi Penjualan Terbaru -->
            <section class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-bold text-dark mb-0 fs-6">Transaksi Penjualan Terbaru</h5>
                    <a href="/dashboard/transactions" class="catalog-side-link">Lihat Semua Transaksi</a>
                </div>

                <div class="table-card-wrapper">
                    <div class="table-responsive">
                        <table class="table table-custom align-middle mb-0">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 25%;">No. Invoice</th>
                                    <th scope="col" style="width: 40%;">Judul Aset</th>
                                    <th scope="col">Tanggal Transaksi</th>
                                    <th scope="col" class="text-end pe-4">Pendapatan</th>
                                </tr>
                            </thead>
                            <tbody id="recentSalesTableBody"></tbody>
                        </table>
                    </div>

                    <div class="seller-pagination-bar" id="recentSalesPaginationBar">
                        <span id="recentSalesPaginationInfo">Menampilkan 0 dari 0 transaksi</span>
                        <div class="seller-pagination-btns" id="recentSalesPaginationBtns"></div>
                    </div>
                </div>
            </section>

        </main>
    </div>

    <!-- Modal Catatan Penolakan Admin (kolom assets.reject_reason) -->
    <div class="modal fade" id="rejectionReasonModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
            <div class="modal-content">
                <div class="modal-header border-bottom">
                    <h6 class="modal-title fw-bold text-danger">
                        <i class="bi bi-exclamation-circle me-1"></i> Alasan Penolakan Aset
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="fw-bold text-dark mb-2" id="rejectModalAssetTitle"></div>
                    <p class="text-secondary small mb-0" id="rejectModalReasonText" style="white-space: pre-line;"></p>
                </div>
                <div class="modal-footer border-top py-2">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Footer -->
    <footer class="footer-main" id="tentang">
        <div class="container-figma">
            <div class="footer-center-content">
                <h5 class="footer-brand-title-center">IndoFX</h5>
                <p class="footer-brand-desc-center">
                    Portal distribusi dan marketplace aset CG &amp; VFX berkualitas tinggi buatan lokal, dioptimalkan sepenuhnya untuk industri game Indonesia.
                </p>
                <div style="font-size: 0.85rem; color: #1a1a1a; margin-top: 10px;">
                    <strong style="font-weight: 800;">Kontak dan Email:</strong>
                    <span style="margin: 0 16px;">081234567890</span>
                    <span>indofxmarketplace@gmail.com</span>
                </div>
            </div>
            <div class="footer-bottom-bar">
                <span>&copy; 2026 IndoFX. Hak Cipta Dilindungi Undang-Undang.</span>
                <span>Dibuat dengan bangga untuk Game Developer Indonesia</span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const allRecentAssets = <?= json_encode($recentAssets, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
        const allRecentSales  = <?= json_encode($recentSales, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;

        const DASH_PER_PAGE = 5;
        let currentRecentAssetsPage = 1;
        let currentRecentSalesPage  = 1;

        function escapeHtml(text) {
            return String(text === null || text === undefined ? '' : text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function showRejectionReason(btn) {
            document.getElementById('rejectModalAssetTitle').textContent = btn.getAttribute('data-title') || '';
            document.getElementById('rejectModalReasonText').textContent = btn.getAttribute('data-reason') || '';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('rejectionReasonModal')).show();
        }

        function renderDashPaginationControls(currentPage, totalPages, container, callbackName) {
            if (!container) return;
            let html = `
                <button type="button" class="btn-page-seller" ${currentPage === 1 ? 'disabled' : ''} onclick="${callbackName}(${currentPage - 1})">
                    <i class="bi bi-chevron-left"></i>
                </button>
            `;

            const startPage = Math.max(1, Math.min(currentPage - 2, totalPages - 4));
            const endPage   = Math.min(totalPages, startPage + 4);

            for (let i = startPage; i <= endPage; i++) {
                html += `
                    <button type="button" class="btn-page-seller ${i === currentPage ? 'active' : ''}" onclick="${callbackName}(${i})">
                        ${i}
                    </button>
                `;
            }

            html += `
                <button type="button" class="btn-page-seller" ${currentPage === totalPages ? 'disabled' : ''} onclick="${callbackName}(${currentPage + 1})">
                    <i class="bi bi-chevron-right"></i>
                </button>
            `;
            container.innerHTML = html;
        }

        function renderRecentAssetsTable(page = 1) {
            const tbody          = document.getElementById('recentAssetsTableBody');
            const paginationBar  = document.getElementById('recentAssetsPaginationBar');
            const paginationInfo = document.getElementById('recentAssetsPaginationInfo');
            const paginationBtns = document.getElementById('recentAssetsPaginationBtns');

            const list       = Array.isArray(allRecentAssets) ? allRecentAssets : [];
            const totalItems = list.length;

            if (totalItems === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted small">
                            Belum ada aset yang diunggah. <a href="/dashboard/add-asset" class="fw-bold">Tambah Aset Baru</a>
                        </td>
                    </tr>
                `;
                if (paginationBar) paginationBar.style.display = 'none';
                return;
            }

            if (paginationBar) paginationBar.style.display = 'flex';
            const totalPages = Math.max(1, Math.ceil(totalItems / DASH_PER_PAGE));
            currentRecentAssetsPage = Math.min(Math.max(1, page), totalPages);

            const startIndex = (currentRecentAssetsPage - 1) * DASH_PER_PAGE;
            const endIndex   = Math.min(startIndex + DASH_PER_PAGE, totalItems);
            const slice      = list.slice(startIndex, endIndex);

            tbody.innerHTML = slice.map(item => {
                const assetId      = parseInt(item.id, 10) || 0;
                const publicId     = String(item.public_id || '');
                const rawStatus    = String(item.status || 'pending').trim().toLowerCase();
                const isApproved   = ['approved', 'disetujui', 'published'].includes(rawStatus);
                const isRejected   = ['rejected', 'ditolak'].includes(rawStatus);
                const rejectReason = String(item.reject_reason || item.rejection_reason || '').trim() || 'Tidak ada catatan spesifik dari admin.';
                const detailUrl    = '/asset/detail?id=' + encodeURIComponent(publicId);
                const editUrl      = '/dashboard/add-asset?edit_id=' + assetId;
                const priceNum     = Number(item.price || 0);
                const priceText    = item.price_text || (priceNum <= 0 ? 'Gratis' : 'Rp' + priceNum.toLocaleString('id-ID'));

                let statusHtml = `<span class="badge-status-pending">Pending</span>`;
                let actionHtml = `
                    <a href="${editUrl}" class="action-link-edit">Edit</a>
                    <span class="action-divider mx-1">|</span>
                    <a href="${detailUrl}" class="action-link-view">Lihat</a>
                `;

                if (isApproved) {
                    statusHtml = `<span class="badge-status-approved">Disetujui</span>`;
                } else if (isRejected) {
                    statusHtml = `
                        <span class="badge-status-rejected">Ditolak</span>
                        <button type="button" class="btn-reject-info"
                            data-title="${escapeHtml(item.title || '')}"
                            data-reason="${escapeHtml(rejectReason)}"
                            onclick="showRejectionReason(this)"
                            title="Lihat alasan penolakan">
                            <i class="bi bi-info-circle"></i>
                        </button>
                    `;
                    actionHtml = `<a href="${editUrl}" class="action-link-revisi">Revisi</a>`;
                }

                return `
                    <tr>
                        <td class="fw-bold text-dark item-asset-title">${escapeHtml(item.title || '')}</td>
                        <td class="text-muted small">${escapeHtml(item.category || item.category_name || '-')}</td>
                        <td class="fw-bold text-dark">${escapeHtml(priceText)}</td>
                        <td class="text-nowrap">${statusHtml}</td>
                        <td class="text-muted small text-nowrap">${escapeHtml(item.created_at || '-')}</td>
                        <td class="text-end pe-4 text-nowrap">${actionHtml}</td>
                    </tr>
                `;
            }).join('');

            if (paginationInfo) {
                paginationInfo.textContent = `Menampilkan ${startIndex + 1}-${endIndex} dari ${totalItems} aset`;
            }
            renderDashPaginationControls(currentRecentAssetsPage, totalPages, paginationBtns, 'renderRecentAssetsTable');
        }

        function renderRecentSalesTable(page = 1) {
            const tbody          = document.getElementById('recentSalesTableBody');
            const paginationBar  = document.getElementById('recentSalesPaginationBar');
            const paginationInfo = document.getElementById('recentSalesPaginationInfo');
            const paginationBtns = document.getElementById('recentSalesPaginationBtns');

            const list       = Array.isArray(allRecentSales) ? allRecentSales : [];
            const totalItems = list.length;

            if (totalItems === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="4" class="text-center py-4 text-muted small">
                            Belum ada transaksi penjualan yang berhasil.
                        </td>
                    </tr>
                `;
                if (paginationBar) paginationBar.style.display = 'none';
                return;
            }

            if (paginationBar) paginationBar.style.display = 'flex';
            const totalPages = Math.max(1, Math.ceil(totalItems / DASH_PER_PAGE));
            currentRecentSalesPage = Math.min(Math.max(1, page), totalPages);

            const startIndex = (currentRecentSalesPage - 1) * DASH_PER_PAGE;
            const endIndex   = Math.min(startIndex + DASH_PER_PAGE, totalItems);
            const slice      = list.slice(startIndex, endIndex);

            tbody.innerHTML = slice.map(sale => {
                const invoiceNo = String(sale.invoice_no || sale.invoice_number || '-');
                const orderRef  = String(sale.public_id || invoiceNo);
                const saleHref  = (orderRef !== '' && orderRef !== '-')
                    ? '/invoice?order_id=' + encodeURIComponent(orderRef)
                    : '/dashboard/transactions';
                const netIncome = Number(sale.net_price ?? sale.price ?? 0);

                return `
                    <tr>
                        <td class="fw-semibold text-nowrap">
                            <a href="${saleHref}" class="action-link">${escapeHtml(invoiceNo)}</a>
                        </td>
                        <td class="fw-bold text-dark item-asset-title">${escapeHtml(sale.asset_title || '-')}</td>
                        <td class="text-muted small text-nowrap">${escapeHtml(sale.date || sale.paid_at || '-')}</td>
                        <td class="text-end pe-4 fw-bold text-success text-nowrap">
                            Rp${netIncome.toLocaleString('id-ID')}
                        </td>
                    </tr>
                `;
            }).join('');

            if (paginationInfo) {
                paginationInfo.textContent = `Menampilkan ${startIndex + 1}-${endIndex} dari ${totalItems} transaksi`;
            }
            renderDashPaginationControls(currentRecentSalesPage, totalPages, paginationBtns, 'renderRecentSalesTable');
        }

        document.addEventListener('DOMContentLoaded', function() {
            renderRecentAssetsTable(1);
            renderRecentSalesTable(1);
        });
    </script>
</body>

</html>