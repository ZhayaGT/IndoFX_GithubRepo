<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

$storeName  = (string) ($storeName ?? $_SESSION['store_name'] ?? $_SESSION['name'] ?? 'Penjual');
$assets     = $assets ?? [];
$categories = $categories ?? [];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semua Aset Saya - IndoFX</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/dashboard.css">

    <style>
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
    </style>
</head>

<body class="dashboard-body">

    <!-- 1. Header Navbar Oranye Dashboard Sesuai Figma -->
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

    <!-- 2. Kontainer Utama Dashboard -->
    <div class="dashboard-layout-container">

        <!-- SIDEBAR KIRI -->
        <aside class="dashboard-sidebar">
            <ul class="nav flex-column sidebar-nav-list">
                <li class="nav-item">
                    <a href="/dashboard" class="sidebar-link">
                        <i class="bi bi-grid-fill"></i>
                        <span>Dashboard Utama</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/dashboard/assets" class="sidebar-link active">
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
                    Semua Aset dari <span class="fw-normal"><?= htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8') ?></span>
                </h2>
                <a href="/dashboard/add-asset" class="btn btn-add-new-asset">
                    + Aset Baru
                </a>
            </div>

            <?php if (!empty($_SESSION['success_msg'])): ?>
                <div class="alert alert-success py-2 px-3 mb-3 small">
                    <?= htmlspecialchars((string) $_SESSION['success_msg'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['success_msg']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger py-2 px-3 mb-3 small">
                    <?= htmlspecialchars((string) $_SESSION['error_msg'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['error_msg']); ?>
            <?php endif; ?>

            <!-- Bar Pencarian & Filter -->
            <div class="filter-bar-container mb-4">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-md-5">
                        <div class="search-input-box">
                            <i class="bi bi-search"></i>
                            <input type="text" id="filterKeyword" class="form-control filter-input" placeholder="Cari Nama Aset...">
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <select class="form-select filter-select" id="filterStatus">
                            <option value="all" selected>Semua Status Moderasi</option>
                            <option value="Disetujui">Published / Disetujui</option>
                            <option value="Pending">Pending / Menunggu</option>
                            <option value="Ditolak">Ditolak</option>
                        </select>
                    </div>
                    <div class="col-10 col-sm-5 col-md-3">
                        <select class="form-select filter-select" id="filterCategory">
                            <option value="all" selected>Semua Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= htmlspecialchars((string) $cat['name'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars((string) $cat['name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-2 col-sm-1 col-md-1 text-end">
                        <button class="btn btn-filter-submit w-100" type="button" id="btnApplyFilter" aria-label="Terapkan Filter">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tabel Daftar Aset Dinamis -->
            <div class="table-card-wrapper">
                <div class="table-responsive">
                    <table class="table table-custom align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col" style="width: 30%;">Judul Aset &amp; Pipeline</th>
                                <th scope="col">Kategori</th>
                                <th scope="col">Harga</th>
                                <th scope="col">Status Moderasi</th>
                                <th scope="col">Terjual / Unduhan</th>
                                <th scope="col">Tanggal Dibuat</th>
                                <th scope="col" class="text-end pe-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="assetsTableBody"></tbody>
                    </table>
                </div>

                <div class="seller-pagination-bar" id="sellerAssetPaginationBar">
                    <span id="sellerAssetPaginationInfo">Menampilkan 0 dari 0 aset</span>
                    <div class="seller-pagination-btns" id="sellerAssetPaginationBtns"></div>
                </div>
            </div>

        </main>
    </div>

    <!-- Modal Catatan Penolakan (kolom assets.reject_reason) -->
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

    <footer class="footer-main">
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
        const allAssets = <?= json_encode($assets, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
        const itemsPerPage = 6;
        let currentPage = 1;

        function escapeHtml(text) {
            return String(text === null || text === undefined ? '' : text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function normalizeStatus(rawStatus) {
            const s = String(rawStatus || '').trim().toLowerCase();
            if (s === 'approved' || s === 'disetujui' || s === 'published') return 'Disetujui';
            if (s === 'rejected' || s === 'ditolak') return 'Ditolak';
            return 'Pending';
        }

        function parsePipelines(item) {
            if (Array.isArray(item.pipelines) && item.pipelines.length > 0) {
                return item.pipelines;
            }
            if (typeof item.render_pipeline === 'string' && item.render_pipeline.trim() !== '') {
                return item.render_pipeline.split(',').map(p => p.trim()).filter(Boolean);
            }
            return ['Built-in'];
        }

        function openRejectionModal(assetId) {
            const target = allAssets.find(a => Number(a.id) === Number(assetId));
            if (!target) return;
            document.getElementById('rejectModalAssetTitle').textContent = target.title || '';
            document.getElementById('rejectModalReasonText').textContent =
                target.reject_reason || target.rejection_reason || 'Tidak ada catatan spesifik dari admin.';
            bootstrap.Modal.getOrCreateInstance(document.getElementById('rejectionReasonModal')).show();
        }

        document.addEventListener('DOMContentLoaded', function() {
            renderTable();

            document.getElementById('filterKeyword').addEventListener('input', function() {
                currentPage = 1;
                renderTable();
            });
            document.getElementById('filterStatus').addEventListener('change', function() {
                currentPage = 1;
                renderTable();
            });
            document.getElementById('filterCategory').addEventListener('change', function() {
                currentPage = 1;
                renderTable();
            });
            document.getElementById('btnApplyFilter').addEventListener('click', function() {
                currentPage = 1;
                renderTable();
            });
        });

        function renderTable() {
            const tbody          = document.getElementById('assetsTableBody');
            const paginationBar  = document.getElementById('sellerAssetPaginationBar');
            const paginationInfo = document.getElementById('sellerAssetPaginationInfo');
            const paginationBtns = document.getElementById('sellerAssetPaginationBtns');

            const keyword        = document.getElementById('filterKeyword').value.toLowerCase().trim();
            const statusFilter   = document.getElementById('filterStatus').value;
            const categoryFilter = document.getElementById('filterCategory').value;

            const filtered = allAssets.filter(item => {
                const normStatus    = normalizeStatus(item.status);
                const catName       = String(item.category || item.category_name || '');
                const matchKeyword  = !keyword || String(item.title || '').toLowerCase().includes(keyword);
                const matchStatus   = statusFilter === 'all' || normStatus === statusFilter;
                const matchCategory = categoryFilter === 'all' || catName.toLowerCase() === categoryFilter.toLowerCase();
                return matchKeyword && matchStatus && matchCategory;
            });

            const totalItems = filtered.length;
            const totalPages = Math.ceil(totalItems / itemsPerPage) || 1;

            if (currentPage > totalPages) currentPage = totalPages;
            if (currentPage < 1) currentPage = 1;

            if (totalItems === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-box-seam fs-2 d-block mb-2 text-secondary"></i>
                            <h6 class="fw-bold mb-1">Belum Ada Aset Ditemukan</h6>
                            <p class="small text-muted mb-3">Mulai unggah aset Anda agar dapat ditinjau dan tampil di pasar game IndoFX.</p>
                            <a href="/dashboard/add-asset" class="btn btn-add-new-asset">+ Aset Baru</a>
                        </td>
                    </tr>
                `;
                if (paginationBar) paginationBar.style.display = 'none';
                return;
            }

            if (paginationBar) paginationBar.style.display = 'flex';

            const startIndex = (currentPage - 1) * itemsPerPage;
            const endIndex   = Math.min(startIndex + itemsPerPage, totalItems);
            const pageData   = filtered.slice(startIndex, endIndex);

            tbody.innerHTML = pageData.map(item => {
                const assetId    = parseInt(item.id, 10) || 0;
                const normStatus = normalizeStatus(item.status);
                const pipes      = parsePipelines(item);
                const catName    = item.category || item.category_name || '-';
                const priceNum   = Number(item.price || 0);
                const priceText  = item.price_text || (priceNum <= 0 ? 'Gratis' : 'Rp' + priceNum.toLocaleString('id-ID'));

                const pipeHtml = pipes.map(p => {
                    const pLower = String(p).toLowerCase();
                    let cls = 'badge-urp';
                    if (pLower.includes('hdrp')) cls = 'badge-hdrp';
                    else if (pLower.includes('built')) cls = 'badge-builtin';
                    return `<span class="badge-pipe ${cls} me-1">${escapeHtml(p)}</span>`;
                }).join('');

                const isGratis = priceNum <= 0;
                let downloadOrSalesText = '-';
                if (normStatus === 'Disetujui') {
                    downloadOrSalesText = isGratis
                        ? `${parseInt(item.download_count, 10) || 0}x Unduhan`
                        : `${parseInt(item.sold_count, 10) || 0}x Terjual`;
                }

                const detailUrl = `/asset/detail?id=${encodeURIComponent(item.public_id || '')}`;
                const editUrl   = `/dashboard/add-asset?edit_id=${assetId}`;

                let statusBadge = `<span class="badge-status-pending">Pending</span>`;
                let actionBtn   = `<a href="${editUrl}" class="action-link-edit">Edit</a>`;

                if (normStatus === 'Disetujui') {
                    statusBadge = `<span class="badge-status-approved">Published</span>`;
                    actionBtn = `
                        <a href="${editUrl}" class="action-link-edit">Edit</a>
                        <span class="action-divider mx-1">|</span>
                        <a href="${detailUrl}" class="action-link-view">Lihat</a>
                    `;
                } else if (normStatus === 'Ditolak') {
                    statusBadge = `
                        <span class="badge-status-rejected">Ditolak</span>
                        <button type="button" class="btn-reject-info" onclick="openRejectionModal(${assetId})" title="Lihat alasan penolakan">
                            <i class="bi bi-info-circle"></i>
                        </button>
                    `;
                    actionBtn = `<a href="${editUrl}" class="action-link-danger">Revisi</a>`;
                }

                return `
                    <tr>
                        <td>
                            <div class="fw-bold text-dark item-asset-title">${escapeHtml(item.title)}</div>
                            <div class="d-flex flex-wrap gap-1 mt-1">${pipeHtml}</div>
                        </td>
                        <td class="text-muted small">${escapeHtml(catName)}</td>
                        <td class="fw-bold text-dark text-nowrap">${escapeHtml(priceText)}</td>
                        <td class="text-nowrap">${statusBadge}</td>
                        <td class="text-muted small text-nowrap">${escapeHtml(downloadOrSalesText)}</td>
                        <td class="text-muted small text-nowrap">${escapeHtml(item.created_at || '-')}</td>
                        <td class="text-end pe-4 text-nowrap">${actionBtn}</td>
                    </tr>
                `;
            }).join('');

            if (paginationInfo) {
                paginationInfo.textContent = `Menampilkan ${startIndex + 1}-${endIndex} dari ${totalItems} aset`;
            }
            renderPaginationControls(totalPages, paginationBtns);
        }

        function renderPaginationControls(totalPages, container) {
            if (!container) return;
            let html = `
                <button type="button" class="btn-page-seller" ${currentPage === 1 ? 'disabled' : ''} onclick="goToSellerAssetPage(${currentPage - 1})">
                    <i class="bi bi-chevron-left"></i>
                </button>
            `;

            for (let i = 1; i <= totalPages; i++) {
                html += `
                    <button type="button" class="btn-page-seller ${i === currentPage ? 'active' : ''}" onclick="goToSellerAssetPage(${i})">
                        ${i}
                    </button>
                `;
            }

            html += `
                <button type="button" class="btn-page-seller" ${currentPage === totalPages ? 'disabled' : ''} onclick="goToSellerAssetPage(${currentPage + 1})">
                    <i class="bi bi-chevron-right"></i>
                </button>
            `;

            container.innerHTML = html;
        }

        function goToSellerAssetPage(page) {
            currentPage = page;
            renderTable();
        }
    </script>
</body>

</html>