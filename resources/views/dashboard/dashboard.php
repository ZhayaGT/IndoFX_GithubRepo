<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

$userKey    = (string) ($_SESSION['user_id'] ?? $_SESSION['name'] ?? 'default_user');
$userName   = (string) ($_SESSION['username'] ?? $_SESSION['name'] ?? 'Pengguna');
$sellerInitials = mb_strtoupper(mb_substr($userName, 0, 1));
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Semua Aset Saya - IndoFX</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Stylesheets Asli Dashboard Figma (Konsisten dengan main.php) -->
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/dashboard.css">

    <style>
        /* Desain Sidebar Penjual Menyerupai Admin */
        .dashboard-sidebar {
            background-color: #ffffff !important;
            border-right: 1px solid #EAE4DF !important;
            padding: 20px 14px !important;
        }

        .sidebar-nav-list {
            gap: 6px !important;
        }

        .sidebar-link {
            display: flex !important;
            align-items: center !important;
            gap: 12px !important;
            padding: 11px 16px !important;
            border-radius: 10px !important;
            color: #2B2623 !important;
            font-weight: 600 !important;
            font-size: 0.88rem !important;
            background-color: transparent !important;
            transition: all 0.18s ease !important;
        }

        .sidebar-link i {
            font-size: 1.05rem !important;
            color: #4A433E !important;
        }

        .sidebar-link:hover {
            background-color: #FFF4ED !important;
            color: #ED6B1D !important;
        }

        .sidebar-link:hover i {
            color: #ED6B1D !important;
        }

        .sidebar-link.active {
            background-color: #FCE8DC !important;
            color: #1A1A1A !important;
            font-weight: 700 !important;
        }

        .sidebar-link.active i {
            color: #1A1A1A !important;
        }

        /* Desain Tabel Header Oranye Sesuai Admin */
        .table-card-wrapper {
            background: #ffffff !important;
            border: 1px solid #EAE4DF !important;
            border-radius: 12px !important;
            overflow: hidden !important;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03) !important;
        }

        .table-custom {
            margin-bottom: 0 !important;
            border-collapse: collapse !important;
        }

        .table-custom thead th {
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

        .table-custom tbody td {
            padding: 15px 18px !important;
            font-size: 0.85rem !important;
            border-bottom: 1px solid #F1ECE8 !important;
            background-color: #ffffff !important;
            vertical-align: middle !important;
        }

        .table-custom tbody tr:last-child td {
            border-bottom: none !important;
        }

        .table-custom tbody tr:hover td {
            background-color: #FFF9F5 !important;
        }

        .seller-pagination-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 20px;
            background-color: #FAF8F6;
            border-top: 1px solid #F1ECE8;
            font-size: 0.82rem;
            color: #7A685D;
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
            border: 1px solid #D8C8BD;
            background-color: #ffffff;
            color: #3C2A21;
            font-size: 0.82rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .btn-page-seller:hover:not(:disabled):not(.active) {
            background-color: #F5EBE4;
            border-color: #BFA89A;
        }

        .btn-page-seller.active {
            background-color: #ED6B1D;
            border-color: #ED6B1D;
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
                <?php require BASE_PATH . '/resources/views/partials/brand-logo.php'; ?>
            </a>

            <!-- Profil Penjual Kanan -->
            <a href="/dashboard" class="d-flex align-items-center gap-2 text-white text-decoration-none" title="Dashboard Utama">
                <span class="avatar-circle" id="navDashAvatar"><?= htmlspecialchars($sellerInitials) ?></span>
                <span class="fw-bold fs-7 tracking-wide text-uppercase" id="navDashStoreName"><?= htmlspecialchars($userName) ?></span>
            </a>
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

            <!-- Header Judul & Tombol Tambah -->
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <h2 class="dash-page-title mb-0">
                    Semua Aset dari <span class="fw-normal" id="pageStoreTitle"><?= htmlspecialchars($userName) ?></span>
                </h2>
                <a href="/dashboard/add-asset" class="btn btn-add-new-asset">
                    + Aset Baru
                </a>
            </div>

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
                            <option value="Disetujui">Disetujui</option>
                            <option value="Pending">Pending / Menunggu</option>
                            <option value="Ditolak">Ditolak</option>
                        </select>
                    </div>
                    <div class="col-10 col-sm-5 col-md-3">
                        <select class="form-select filter-select" id="filterCategory">
                            <option value="all" selected>Semua Kategori</option>
                            <option value="Shader">Shader</option>
                            <option value="VFX Partikel">VFX Partikel</option>
                            <option value="Script / Tool">Script / Tool</option>
                            <option value="3D Model">3D Model</option>
                        </select>
                    </div>
                    <div class="col-2 col-sm-1 col-md-1 text-end">
                        <button class="btn btn-filter-submit w-100" type="button" id="btnApplyFilter">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tabel Daftar Aset Dinamis (Paginasi 6 Baris per Halaman) -->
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
                        <tbody id="assetsTableBody">
                            <!-- Diisi dinamis oleh JavaScript -->
                        </tbody>
                    </table>
                </div>

                <!-- Footer Navigasi Paginasi 6 Aset per Halaman -->
                <div class="seller-pagination-bar" id="sellerAssetPaginationBar">
                    <span id="sellerAssetPaginationInfo">Menampilkan 0 dari 0 aset</span>
                    <div class="seller-pagination-btns" id="sellerAssetPaginationBtns"></div>
                </div>
            </div>

        </main>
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

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- SCRIPT HIDRASI DATA DINAMIS TERISOLASI PER USER + PAGINASI 6 PER HALAMAN -->
    <script>
        const userKey = <?= json_encode($userKey, JSON_UNESCAPED_UNICODE) ?>;
        const defaultUserName = <?= json_encode($userName, JSON_UNESCAPED_UNICODE) ?>;
        let allAssets = [];
        let storeName = defaultUserName || 'Studio Kreator';
        let sellerSales = [];

        // Konfigurasi Paginasi: 6 aset per halaman
        const itemsPerPage = 6;
        let currentPage = 1;

        function syncCategoryFilterOptions() {
            const selectEl = document.getElementById('filterCategory');
            if (!selectEl) return;

            let adminCategories = [];
            try {
                const stored = JSON.parse(localStorage.getItem('indofx_admin_categories'));
                if (Array.isArray(stored) && stored.length > 0) {
                    adminCategories = stored;
                }
            } catch (e) {}

            if (adminCategories.length === 0) return;

            const currentVal = selectEl.value;
            selectEl.innerHTML = '<option value="all">Semua Kategori</option>' +
                adminCategories.map(cat =>
                    `<option value="${String(cat.name).replace(/"/g, '&quot;')}">${cat.name}</option>`
                ).join('');
            selectEl.value = currentVal || 'all';
        }

        document.addEventListener('DOMContentLoaded', function() {
            const profileRaw = localStorage.getItem('indofx_seller_profile_' + userKey) ||
                localStorage.getItem('indofx_seller_profile_' + defaultUserName);
            if (profileRaw) {
                try {
                    const prof = JSON.parse(profileRaw);
                    if (prof && prof.store_name) storeName = prof.store_name;
                } catch (e) {}
            }

            document.getElementById('pageStoreTitle').innerText = storeName;
            document.getElementById('navDashStoreName').innerText = storeName.toUpperCase();

            const words = storeName.trim().split(/\s+/);
            let inits = '';
            words.slice(0, 2).forEach(w => inits += w.charAt(0).toUpperCase());
            document.getElementById('navDashAvatar').innerText = inits || 'US';

            syncCategoryFilterOptions();
            loadAssets();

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

        function loadAssets() {
            let combined = [];
            const seenKeys = new Set();

            const ownerIdentifiers = new Set(
                [userKey, defaultUserName, storeName]
                .map(v => String(v || '').trim().toLowerCase())
                .filter(Boolean)
            );
            const myStorageKeys = new Set([
                'indofx_seller_assets_' + userKey,
                'indofx_seller_assets_' + defaultUserName,
                'indofx_seller_assets_' + storeName
            ]);

            function belongsToCurrentSeller(record) {
                const sKey = String(record.seller_storage_key || record.seller_key || '').trim();
                if (sKey && myStorageKeys.has(sKey)) return true;

                const ownerFields = [record.studio, record.creator, record.seller]
                    .map(v => String(v || '').trim().toLowerCase())
                    .filter(Boolean);
                return ownerFields.some(f => ownerIdentifiers.has(f));
            }

            // 1. Tarik dari antrean moderasi admin khusus milik user ini
            try {
                const adminQueue = JSON.parse(localStorage.getItem('indofx_moderation_queue')) || [];
                adminQueue.forEach(aq => {
                    if (!belongsToCurrentSeller(aq)) return;
                    const uniq = String(aq.id || aq.title || '').trim().toLowerCase();
                    if (!uniq || seenKeys.has(uniq)) return;
                    seenKeys.add(uniq);

                    let mappedStatus = 'Pending';
                    if (aq.status === 'Published' || aq.status === 'Disetujui') {
                        mappedStatus = 'Disetujui';
                    } else if (aq.status === 'Ditolak') {
                        mappedStatus = 'Ditolak';
                    }

                    combined.push({
                        id: aq.id || ('asset-' + Date.now()),
                        title: aq.title,
                        category: aq.category || 'VFX Partikel',
                        pipelines: Array.isArray(aq.pipelines) ? aq.pipelines : [aq.pipeline || 'Built-in'],
                        price: aq.price_num || parseFloat(String(aq.price).replace(/[^0-9]/g, '')) || 0,
                        price_text: aq.price || (aq.price_num === 0 ? 'Gratis' : 'Rp' + Number(aq.price_num || 0).toLocaleString('id-ID')),
                        status: mappedStatus,
                        downloads: aq.downloads || aq.sales || '0x Terjual',
                        created_at: aq.date || aq.created_at || 'Hari ini',
                        reject_reason: aq.reject_reason || ''
                    });
                });
            } catch (e) {}

            // 2. Ambil dari penyimpanan toko milik user yang login
            myStorageKeys.forEach(key => {
                try {
                    const parsed = JSON.parse(localStorage.getItem(key)) || [];
                    if (!Array.isArray(parsed)) return;
                    parsed.forEach(item => {
                        const uniq = String(item.id || item.title || '').trim().toLowerCase();
                        if (!uniq || seenKeys.has(uniq)) return;
                        seenKeys.add(uniq);

                        let mappedStatus = item.status || 'Pending';
                        if (mappedStatus === 'Menunggu' || mappedStatus === 'Pending Review') mappedStatus = 'Pending';
                        else if (mappedStatus === 'Published') mappedStatus = 'Disetujui';

                        combined.push({
                            id: item.id || ('asset-' + Date.now()),
                            title: item.title,
                            category: item.category || 'VFX Partikel',
                            pipelines: Array.isArray(item.pipelines) ? item.pipelines : [item.pipeline || 'Built-in'],
                            price: item.price_num || parseFloat(String(item.price).replace(/[^0-9]/g, '')) || 0,
                            price_text: item.price_text || (typeof item.price === 'string' ? item.price : ('Rp' + Number(item.price || 0).toLocaleString('id-ID'))),
                            status: mappedStatus,
                            downloads: item.sales || item.downloads || '0x Terjual',
                            created_at: item.date || item.created_at || 'Hari ini',
                            reject_reason: item.reject_reason || ''
                        });
                    });
                } catch (e) {}
            });

            allAssets = combined;

            // 3. Cross-check transaksi pembelian khusus untuk aset milik user ini
            const myTitles = new Set(allAssets.map(a => a.title.trim().toLowerCase()));
            const myIds = new Set(allAssets.map(a => String(a.id)));
            let combinedSales = [];

            if (myTitles.size > 0 || myIds.size > 0) {
                Object.keys(localStorage).forEach(key => {
                    if (key.startsWith('indofx_transactions_')) {
                        try {
                            const txList = JSON.parse(localStorage.getItem(key)) || [];
                            txList.forEach(tx => {
                                if (Array.isArray(tx.items)) {
                                    tx.items.forEach(it => {
                                        if (myTitles.has((it.title || '').trim().toLowerCase()) || myIds.has(String(it.id))) {
                                            combinedSales.push({
                                                invoice_no: tx.invoice_no,
                                                asset_id: it.id,
                                                asset_title: it.title,
                                                price: it.price
                                            });
                                        }
                                    });
                                }
                            });
                        } catch (e) {}
                    }
                });
            }

            let seen = new Set();
            sellerSales = [];
            combinedSales.forEach(s => {
                const uniqKey = (s.invoice_no || '') + '_' + (s.asset_title || '');
                if (!seen.has(uniqKey) && (s.invoice_no || s.asset_title)) {
                    seen.add(uniqKey);
                    sellerSales.push(s);
                }
            });

            renderTable();
        }

        function renderTable() {
            const tbody = document.getElementById('assetsTableBody');
            const paginationBar = document.getElementById('sellerAssetPaginationBar');
            const paginationInfo = document.getElementById('sellerAssetPaginationInfo');
            const paginationBtns = document.getElementById('sellerAssetPaginationBtns');

            const keyword = document.getElementById('filterKeyword').value.toLowerCase().trim();
            const statusFilter = document.getElementById('filterStatus').value;
            const categoryFilter = document.getElementById('filterCategory').value;

            const filtered = allAssets.filter(item => {
                const matchKeyword = !keyword || (item.title && item.title.toLowerCase().includes(keyword));
                const matchStatus = statusFilter === 'all' || item.status === statusFilter;
                const matchCategory = categoryFilter === 'all' ||
                    (item.category && item.category.toLowerCase().trim() === categoryFilter.toLowerCase().trim());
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
                            <a href="/dashboard/add-asset" class="btn btn-add-new-asset">+ Tambah Aset Baru</a>
                        </td>
                    </tr>
                `;
                if (paginationBar) paginationBar.style.display = 'none';
                return;
            }

            if (paginationBar) paginationBar.style.display = 'flex';

            const startIndex = (currentPage - 1) * itemsPerPage;
            const endIndex = Math.min(startIndex + itemsPerPage, totalItems);
            const pageData = filtered.slice(startIndex, endIndex);

            tbody.innerHTML = pageData.map(item => {
                const pipes = Array.isArray(item.pipelines) ?
                    item.pipelines : [item.pipelines || item.render_pipeline || 'Built-in'];
                const primaryPipe = pipes[0] || 'Built-in';

                const pipeHtml = pipes.map(p => {
                    const pLower = String(p).toLowerCase();
                    let cls = 'badge-urp';
                    if (pLower.includes('hdrp')) cls = 'badge-hdrp';
                    else if (pLower.includes('built')) cls = 'badge-builtin';
                    return `<span class="badge-pipe ${cls} me-1">${p}</span>`;
                }).join('');

                let priceNum = 0;
                let isGratis = false;
                if (typeof item.price === 'number') {
                    priceNum = item.price;
                    isGratis = (priceNum <= 0);
                } else if (typeof item.price === 'string') {
                    const cleaned = item.price.replace(/[^0-9]/g, '');
                    priceNum = cleaned ? parseInt(cleaned, 10) : 0;
                    isGratis = (item.price.toLowerCase().trim() === 'gratis' || priceNum <= 0);
                }

                let downloadOrSalesText = '-';
                if (item.status === 'Disetujui') {
                    if (isGratis) {
                        const rawCount = parseInt(String(item.downloads || '0').replace(/[^0-9]/g, ''), 10) || 0;
                        downloadOrSalesText = `${rawCount}x Unduhan`;
                    } else {
                        const salesCount = sellerSales.filter(s =>
                            String(s.asset_id) === String(item.id) ||
                            (s.asset_title && item.title && s.asset_title.trim().toLowerCase() === item.title.trim().toLowerCase())
                        ).length;

                        const storedCount = parseInt(String(item.downloads || '0').replace(/[^0-9]/g, ''), 10) || 0;
                        const finalCount = Math.max(salesCount, storedCount);
                        downloadOrSalesText = `${finalCount}x Terjual`;
                    }
                }

                const detailUrl = `/asset/detail?id=${encodeURIComponent(item.id || '')}` +
                    `&slug=${encodeURIComponent(item.slug || item.id || '')}` +
                    `&title=${encodeURIComponent(item.title || '')}` +
                    `&category=${encodeURIComponent(item.category || 'VFX Partikel')}` +
                    `&creator=${encodeURIComponent(storeName)}` +
                    `&price=${encodeURIComponent(priceNum)}` +
                    `&pipeline=${encodeURIComponent(primaryPipe)}`;

                let statusBadge = `<span class="badge-status-pending">Pending</span>`;
                let actionBtn = ``;

                if (item.status === 'Disetujui') {
                    statusBadge = `<span class="badge-status-approved">Disetujui</span>`;
                    actionBtn = `
                        <a href="/dashboard/add-asset?edit_id=${encodeURIComponent(item.id)}" class="action-link-edit">Edit</a>
                        <span class="action-divider">|</span>
                        <a href="${detailUrl}" class="action-link-view">Lihat</a>
                    `;
                } else if (item.status === 'Ditolak') {
                    statusBadge = `
                        <div class="d-inline-flex align-items-center gap-1">
                            <span class="badge-status-rejected">Ditolak</span>
                        </div>
                    `;
                    actionBtn = `<a href="/dashboard/add-asset?edit_id=${encodeURIComponent(item.id)}" class="action-link-danger">Revisi</a>`;
                } else {
                    statusBadge = `<span class="badge-status-pending">Menunggu</span>`;
                    actionBtn = `<span class="text-muted small fst-italic">Ditinjau Admin</span>`;
                }

                return `
                    <tr>
                        <td>
                            <div class="fw-bold text-dark item-asset-title">${item.title}</div>
                            <div class="d-flex flex-wrap gap-1 mt-1">${pipeHtml}</div>
                        </td>
                        <td class="text-muted small">${item.category || 'VFX Partikel'}</td>
                        <td class="fw-bold text-dark">${item.price_text || (isGratis ? 'Gratis' : 'Rp' + priceNum.toLocaleString('id-ID'))}</td>
                        <td>${statusBadge}</td>
                        <td class="text-muted small">${downloadOrSalesText}</td>
                        <td class="text-muted small">${item.created_at || 'Hari ini'}</td>
                        <td class="text-end pe-4 text-nowrap">${actionBtn}</td>
                    </tr>
                `;
            }).join('');

            if (paginationInfo) {
                paginationInfo.innerText = `Menampilkan ${startIndex + 1}-${endIndex} dari ${totalItems} aset`;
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