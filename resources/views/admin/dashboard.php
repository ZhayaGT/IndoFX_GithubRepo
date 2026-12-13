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
    <title>Ringkasan Platform IndoFX - Admin</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Stylesheet Admin Terpisah -->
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

        .table-admin thead th#sortDateHeader:hover {
            opacity: 0.9;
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

<body class="admin-body">

    <!-- 1. Header Navbar Oranye Admin Sesuai Figma -->
    <nav class="navbar navbar-admin sticky-top">
        <div class="navbar-admin-container">
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/admin/dashboard">
                <?php require BASE_PATH . '/resources/views/partials/brand-logo.php'; ?>
            </a>

            <div class="admin-dropdown-wrap">
                <button type="button" class="btn-admin-profile" id="adminDropdownBtn">
                    <span class="avatar-admin-badge"><?= htmlspecialchars($adminInitials) ?></span>
                    <span><?= htmlspecialchars($adminName) ?></span>
                </button>

                <div class="admin-dropdown-menu" id="adminDropdownMenu">
                    <a href="/logout" class="admin-logout-btn text-danger">
                        Keluar
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- 2. Kontainer Layout Utama -->
    <div class="admin-layout-container">

        <!-- Sidebar Kiri -->
        <aside class="admin-sidebar">
            <nav class="nav flex-column">
                <a href="/admin/dashboard" class="admin-sidebar-link active">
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
                    <span class="admin-sidebar-badge" id="sidebarSellerReqBadge">0</span>
                </a>
                <a href="/admin/transactions" class="admin-sidebar-link">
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
            <h1 class="admin-page-title">Ringkasan Platform IndoFX</h1>
            <p class="admin-page-sub">Pemantauan statistik operasional platform dan antrean moderasi aset.</p>

            <!-- 4 Kartu Ringkasan Murni Dinamis Sesuai Data Riil -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Total Pengguna</div>
                        <div class="admin-stat-val" id="statTotalUsers">0</div>
                        <div class="admin-stat-sub" id="statUserBreakdown">0 Penjual | 0 Pembeli</div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Antrean Moderasi</div>
                        <div class="admin-stat-val val-orange" id="statPendingModeration">0 Aset</div>
                        <div class="admin-stat-sub">Menunggu Peninjauan</div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Aset Terpublikasi</div>
                        <div class="admin-stat-val val-green" id="statPublishedAssets">0</div>
                        <div class="admin-stat-sub">Tampil di Katalog</div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Total Uang Penjualan</div>
                        <div class="admin-stat-val" id="statTotalRevenue">Rp 0</div>
                        <div class="admin-stat-sub" id="statRevenueSub">Akumulasi dari Semua Transaksi Platform</div>
                    </div>
                </div>
            </div>

            <!-- Header Seksi Tabel Antrean -->
            <div class="admin-section-header">
                <h5 class="admin-section-title">Antrean Moderasi Aset Terbaru</h5>
                <a href="/admin/assets" class="admin-section-link">
                    Lihat Semua Antrean Moderasi &rarr;
                </a>
            </div>

            <!-- Tabel Antrean Moderasi Dinamis -->
            <div class="admin-table-card">
                <div class="table-responsive">
                    <table class="table table-admin align-middle">
                        <thead>
                            <tr>
                                <th scope="col" style="min-width: 220px;">Aset &amp; File</th>
                                <th scope="col" class="cell-nowrap">Penjual / Studio</th>
                                <th scope="col" class="cell-nowrap">Versi Unity</th>
                                <th scope="col" class="cell-nowrap">Harga</th>
                                <th scope="col" class="cell-nowrap" id="sortDateHeader" onclick="toggleDateSortOrder()" title="Klik untuk mengurutkan berdasarkan Tanggal Masuk (ASC / DESC)" style="cursor: pointer; user-select: none;">Tanggal Masuk &darr;</th>
                                <th scope="col" class="cell-nowrap">Status Moderasi</th>
                                <th scope="col" class="text-end pe-3 cell-nowrap">Aksi Peninjauan</th>
                            </tr>
                        </thead>
                        <tbody id="adminModerationTableBody">
                            <!-- Diisi secara dinamis oleh JavaScript -->
                        </tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    <!-- 3. MODAL PENINJAUAN MODERASI ASET (AKSI DINAMIS ADMIN) -->
    <div class="modal fade" id="modalReviewAsset" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 580px;">
            <div class="modal-content modal-review-card">
                <div class="modal-review-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <div class="seller-header-icon-box">
                            <i class="bi bi-shield-check"></i>
                        </div>
                        <h5 class="modal-category-title mb-0">Peninjauan Moderasi Aset</h5>
                    </div>
                    <button type="button" class="btn-seller-close" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
                <div class="modal-review-body">
                    <input type="hidden" id="reviewAssetId">

                    <div class="mb-3">
                        <span class="seller-label">Judul Aset</span>
                        <h5 class="fw-bold text-dark mb-1" id="reviewAssetTitle">-</h5>
                        <div class="d-flex align-items-center gap-2 mt-1">
                            <span class="badge-pipe-admin badge-pipe-hdrp" id="reviewPipelineBadge">HDRP</span>
                            <span class="text-muted small" id="reviewCategoryText">Shader</span>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="modal-review-meta-box">
                                <span class="seller-label">Penjual / Studio</span>
                                <div class="fw-bold text-dark" id="reviewStudioName">-</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="modal-review-meta-box">
                                <span class="seller-label">Harga Tertera</span>
                                <div class="fw-bold text-dark" id="reviewPriceText">-</div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <span class="seller-label">Berkas Paket Aset</span>
                        <div class="p-2 border rounded bg-light d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-file-earmark-zip text-danger fs-5"></i>
                                <span class="small fw-semibold text-dark" id="reviewFileName">asset_package.zip</span>
                            </div>
                            <span class="badge bg-secondary" id="reviewFileSize">32 MB</span>
                        </div>
                    </div>

                    <div class="mb-2">
                        <label class="seller-label mb-1" for="reviewRejectReason">Catatan Keputusan (Wajib jika menolak):</label>
                        <textarea id="reviewRejectReason" class="seller-textarea" style="height: 75px;" placeholder="Tuliskan catatan perbaikan untuk kreator jika aset ditolak..."></textarea>
                    </div>
                </div>
                <div class="modal-category-footer">
                    <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn-modal-confirm-delete" onclick="handleModerationReject()">
                        <i class="bi bi-x-lg"></i> Tolak Aset
                    </button>
                    <button type="button" class="btn-modal-submit" onclick="handleModerationApprove()">
                        <i class="bi bi-check2"></i> Setujui &amp; Publikasikan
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
    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- ENGINE DATA DINAMIS ADMIN INDOFX -->
    <script>
        const FEE_CONFIG_KEY = 'indofx_platform_fees';

        const defaultUsers = [{
                id: 1,
                name: 'CyberNet Studio',
                email: 'contact@cybernet.id',
                role: 'Penjual',
                status: 'Aktif'
            },
            {
                id: 2,
                name: 'Nusantara Devs',
                email: 'dev@nusantara.id',
                role: 'Penjual',
                status: 'Aktif'
            },
            {
                id: 3,
                name: 'Arga Studio',
                email: 'support@argastudio.com',
                role: 'Penjual',
                status: 'Aktif'
            },
            {
                id: 4,
                name: 'Rian_Devs Studio',
                email: 'rian.prasetya@gmail.com',
                role: 'Pembeli',
                status: 'Aktif'
            },
            {
                id: 5,
                name: 'Super Administrator',
                email: 'admin@indofx.id',
                role: 'Admin',
                status: 'Aktif'
            }
        ];

        const defaultModerationQueue = [{
                id: 'mod-1',
                title: 'Sci-Fi Holo UI Shader Package',
                pipeline: 'HDRP',
                category: 'Shader',
                file_info: 'File: scifi_holo_v1.zip (32 MB)',
                studio: 'CyberNet Studio',
                unity_ver: 'Unity 2022.3 LTS',
                price: 'Rp150.000',
                price_num: 150000,
                created_at: '15 Okt 2026',
                time: '09:15 WIB',
                status: 'Pending Review'
            },
            {
                id: 'mod-2',
                title: 'Procedural Stylized Grass System',
                pipeline: 'URP',
                category: 'VFX Partikel',
                file_info: 'File: stylized_grass_v2.unitypackage (14 MB)',
                studio: 'Nusantara Devs',
                unity_ver: 'Unity 2021.3 LTS',
                price: 'Gratis',
                price_num: 0,
                created_at: '16 Okt 2026',
                time: '14:20 WIB',
                status: 'Pending Review'
            },
            {
                id: 'mod-3',
                title: 'Volumetric Rain & Storm URP',
                pipeline: 'URP',
                category: 'VFX Partikel',
                file_info: 'File: volumetric_rain_v1.2.unitypackage (48 MB)',
                studio: 'Arga Studio',
                unity_ver: 'Unity 2021.3 LTS',
                price: 'Rp150.000',
                price_num: 150000,
                created_at: '14 Okt 2026',
                time: '11:00 WIB',
                status: 'Published'
            }
        ];

        let allModerationAssets = [];
        let modalReviewInstance = null;
        let dateSortDirection = null; // null = default awal, 'asc' = Terlama -> Terbaru (↑), 'desc' = Terbaru -> Terlama (↓)

        function toggleDateSortOrder() {
            dateSortDirection = (dateSortDirection === 'asc') ? 'desc' : 'asc';
            const headerEl = document.getElementById('sortDateHeader');
            if (headerEl) {
                headerEl.innerHTML = dateSortDirection === 'asc' ?
                    'Tanggal Masuk &uarr;' :
                    'Tanggal Masuk &darr;';
            }
            renderModerationTable();
        }

        function getItemSortTimestamp(item) {
            const rawDate = item.date || item.created_at || '';
            const parsed = parseIndoDateToObj(rawDate, item.id);
            return parsed ? parsed.getTime() : 0;
        }

        function getPlatformCommissionPercent() {
            try {
                const stored = JSON.parse(localStorage.getItem(FEE_CONFIG_KEY));
                if (stored && stored.commission_percent !== undefined) {
                    return Math.max(0, Math.min(100, Number(stored.commission_percent)));
                }
            } catch (e) {}
            return 15;
        }

        function parseIndoDateToObj(dateStr, fallbackId) {
            if (dateStr) {
                const raw = String(dateStr).trim();
                const lower = raw.toLowerCase();

                if (lower === 'hari ini') {
                    return new Date();
                }
                if (lower === 'kemarin') {
                    const d = new Date();
                    d.setDate(d.getDate() - 1);
                    return d;
                }

                const monthMap = {
                    jan: 0,
                    januari: 0,
                    feb: 1,
                    februari: 1,
                    mar: 2,
                    maret: 2,
                    apr: 3,
                    april: 3,
                    mei: 4,
                    may: 4,
                    jun: 5,
                    juni: 5,
                    jul: 6,
                    juli: 6,
                    agu: 7,
                    agt: 7,
                    agustus: 7,
                    aug: 7,
                    sep: 8,
                    sept: 8,
                    september: 8,
                    okt: 9,
                    oktober: 9,
                    oct: 9,
                    nov: 10,
                    november: 10,
                    des: 11,
                    desember: 11,
                    dec: 11
                };

                const indoMatch = lower.match(/^(\d{1,2})\s+([a-z]+)\s+(\d{4})/);
                if (indoMatch) {
                    const day = parseInt(indoMatch[1], 10);
                    const monIdx = monthMap[indoMatch[2]];
                    const year = parseInt(indoMatch[3], 10);
                    if (monIdx !== undefined && !isNaN(day) && !isNaN(year)) {
                        return new Date(year, monIdx, day);
                    }
                }

                const parsedDirect = new Date(raw);
                if (!isNaN(parsedDirect.getTime())) {
                    return parsedDirect;
                }
            }

            if (fallbackId) {
                const tsMatch = String(fallbackId).match(/(\d{13})/);
                if (tsMatch) {
                    const fromTs = new Date(parseInt(tsMatch[1], 10));
                    if (!isNaN(fromTs.getTime())) return fromTs;
                }
            }

            return null;
        }

        function formatDaysAgoRealTime(dateStr, fallbackId, storedTime) {
            const targetDate = parseIndoDateToObj(dateStr, fallbackId);
            if (!targetDate) {
                return (storedTime && storedTime !== 'Baru saja' && storedTime !== 'WIB') ? storedTime : 'Hari ini';
            }

            const now = new Date();
            const startToday = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            const startTarget = new Date(targetDate.getFullYear(), targetDate.getMonth(), targetDate.getDate());
            const diffDays = Math.floor((startToday - startTarget) / (1000 * 60 * 60 * 24));

            if (diffDays <= 0) return 'Hari ini';
            if (diffDays === 1) return 'Kemarin';
            return `${diffDays} hari yang lalu`;
        }

        // 1. SINKRONISASI DATA DINAMIS PENUH
        function syncAdminDashboardData() {
            let userList = [];
            try {
                userList = JSON.parse(localStorage.getItem('indofx_admin_users')) || [];
            } catch (e) {
                userList = [];
            }

            if (userList.length === 0) {
                userList = [...defaultUsers];
                localStorage.setItem('indofx_admin_users', JSON.stringify(userList));
            }

            ['indofx_users', 'indofx_registered_users', 'users'].forEach(key => {
                try {
                    const extra = JSON.parse(localStorage.getItem(key)) || [];
                    if (Array.isArray(extra)) {
                        extra.forEach(eu => {
                            if (eu.email && !userList.some(u => u.email === eu.email)) {
                                userList.push({
                                    id: eu.id || Date.now(),
                                    name: eu.name || 'Pengguna Baru',
                                    email: eu.email,
                                    role: eu.role || 'Pembeli',
                                    status: 'Aktif',
                                    join_date: 'Hari ini',
                                    stats: '0 Aset'
                                });
                            }
                        });
                    }
                } catch (e) {}
            });
            localStorage.setItem('indofx_admin_users', JSON.stringify(userList));

            const sellerCount = userList.filter(u => u.role === 'Penjual').length;
            const buyerCount = userList.filter(u => u.role === 'Pembeli').length;
            const totalUserCount = userList.length;

            document.getElementById('statTotalUsers').innerText = totalUserCount.toLocaleString('id-ID');
            document.getElementById('statUserBreakdown').innerText = `${sellerCount} Penjual | ${buyerCount} Pembeli`;

            // ANTREAN MODERASI DINAMIS
            let queue = [];
            try {
                const storedQueue = localStorage.getItem('indofx_moderation_queue');
                if (storedQueue) {
                    queue = JSON.parse(storedQueue);
                } else {
                    queue = [...defaultModerationQueue];
                    localStorage.setItem('indofx_moderation_queue', JSON.stringify(queue));
                }
            } catch (e) {
                queue = [...defaultModerationQueue];
            }

            Object.keys(localStorage).forEach(key => {
                if (key.startsWith('indofx_seller_assets_')) {
                    try {
                        const sellerAssets = JSON.parse(localStorage.getItem(key)) || [];
                        sellerAssets.forEach(sa => {
                            const exists = queue.some(q => String(q.id) === String(sa.id) || q.title === sa.title);
                            if (!exists) {
                                const entryDate = sa.created_at || sa.date || 'Hari ini';
                                const unityVerText = sa.unity_version ?
                                    (String(sa.unity_version).toLowerCase().includes('unity') ? sa.unity_version : ('Unity ' + sa.unity_version + ' LTS')) :
                                    'Unity 2022.3 LTS';
                                const cleanPrice = typeof sa.price_num === 'number' ?
                                    sa.price_num :
                                    (parseFloat(String(sa.price).replace(/[^0-9]/g, '')) || 0);

                                queue.unshift({
                                    id: sa.id || ('asset-' + Date.now()),
                                    title: sa.title,
                                    pipeline: Array.isArray(sa.pipelines) ? (sa.pipelines[0] || 'Built-in') : (sa.pipelines || 'Built-in'),
                                    pipelines: Array.isArray(sa.pipelines) ? sa.pipelines : [sa.pipelines || 'Built-in'],
                                    category: sa.category || 'VFX Partikel',
                                    file_info: sa.file_info || ('File: ' + (sa.title.toLowerCase().replace(/[^a-z0-9]/g, '_')) + '.unitypackage (24 MB)'),
                                    studio: sa.creator || sa.seller || 'Studio Kreator',
                                    unity_ver: unityVerText,
                                    price: cleanPrice === 0 ? 'Gratis' : ('Rp' + cleanPrice.toLocaleString('id-ID')),
                                    price_num: cleanPrice,
                                    created_at: entryDate,
                                    date: entryDate,
                                    description: sa.description || '',
                                    how_to_use: sa.how_to_use || '',
                                    image: sa.image || '',
                                    status: sa.status === 'Disetujui' ? 'Published' : (sa.status || 'Pending Review'),
                                    seller_storage_key: key
                                });
                            }
                        });
                    } catch (e) {}
                }
            });

            allModerationAssets = queue;
            localStorage.setItem('indofx_moderation_queue', JSON.stringify(allModerationAssets));

            const pendingList = allModerationAssets.filter(a => a.status === 'Pending' || a.status === 'Pending Review');
            document.getElementById('statPendingModeration').innerText = pendingList.length + ' Aset';
            document.getElementById('sidebarModerationBadge').innerText = pendingList.length;

            // ASET TERPUBLIKASI DINAMIS
            let publicCatalog = [];
            try {
                publicCatalog = JSON.parse(localStorage.getItem('indofx_public_catalog')) || [];
            } catch (e) {
                publicCatalog = [];
            }

            const publishedInQueue = allModerationAssets.filter(a => a.status === 'Published' || a.status === 'Disetujui');
            const publishedAssetIds = new Set();
            publicCatalog.forEach(c => publishedAssetIds.add(String(c.id || c.title)));
            publishedInQueue.forEach(q => publishedAssetIds.add(String(q.id || q.title)));

            document.getElementById('statPublishedAssets').innerText = publishedAssetIds.size.toLocaleString('id-ID');

            // TOTAL UANG PENJUALAN (DOMPET HAK BERSIH SELURUH PENJUAL SETELAH POTONGAN KOMISI ADMIN, DIKURANGI PAYOUT BERHASIL)
            const commPercent = getPlatformCommissionPercent();
            let trxList = [];
            try {
                trxList = JSON.parse(localStorage.getItem('indofx_admin_transactions')) || [];
            } catch (e) {}

            Object.keys(localStorage).forEach(key => {
                if (key.startsWith('indofx_transactions_') || key.startsWith('indofx_seller_sales_')) {
                    try {
                        const txs = JSON.parse(localStorage.getItem(key)) || [];
                        txs.forEach(t => {
                            const orderId = t.invoice_no || t.order_id;
                            if (orderId && !trxList.some(item => item.order_id === orderId)) {
                                trxList.push({
                                    order_id: orderId,
                                    total_bayar: parseFloat(t.subtotal || t.price || t.total) || 0,
                                    status: (t.status === 'Berhasil' || t.status === 'Settlement') ? 'Settlement' : t.status
                                });
                            }
                        });
                    } catch (e) {}
                }
            });

            let totalSellerNetPool = 0;
            trxList.forEach(t => {
                if (t.status === 'Settlement' || t.status === 'Berhasil') {
                    const gross = parseFloat(t.total_bayar) || 0;
                    const adminFee = Math.round(gross * (commPercent / 100));
                    totalSellerNetPool += Math.max(0, gross - adminFee);
                }
            });

            // Kurangi total dana yang sudah berhasil dicairkan ke penjual melalui Verifikasi Payout
            let totalPaidOutToSellers = 0;
            let pendingPayoutCount = 0;
            try {
                const payoutList = JSON.parse(localStorage.getItem('indofx_payout_requests')) || [];
                payoutList.forEach(p => {
                    if (p.status === 'Berhasil') {
                        totalPaidOutToSellers += (Number(p.nominal) || 0);
                    } else if (p.status === 'Menunggu') {
                        pendingPayoutCount++;
                    }
                });
            } catch (e) {}

            const remainingSellerWalletPool = Math.max(0, totalSellerNetPool - totalPaidOutToSellers);

            if (remainingSellerWalletPool >= 1000000) {
                document.getElementById('statTotalRevenue').innerText = `Rp ${(remainingSellerWalletPool / 1000000).toFixed(2)}jt`;
            } else {
                document.getElementById('statTotalRevenue').innerText = `Rp ${remainingSellerWalletPool.toLocaleString('id-ID')}`;
            }
            document.getElementById('statRevenueSub').innerText = 'Akumulasi dari Semua Transaksi Platform';

            const sidebarPayoutBadge = document.getElementById('sidebarPayoutBadge');
            if (sidebarPayoutBadge) {
                sidebarPayoutBadge.innerText = pendingPayoutCount;
            }

            // BADGE PENGAJUAN PENJUAL
            let sellerReqs = [];
            try {
                sellerReqs = JSON.parse(localStorage.getItem('indofx_seller_requests')) || [];
            } catch (e) {}
            const pendingReqCount = sellerReqs.filter(r => r.status === 'Menunggu').length;
            document.getElementById('sidebarSellerReqBadge').innerText = pendingReqCount;

            renderModerationTable();
        }

        function renderModerationTable() {
            const tbody = document.getElementById('adminModerationTableBody');
            if (allModerationAssets.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted small">
                            Tidak ada antrean moderasi aset saat ini.
                        </td>
                    </tr>
                `;
                return;
            }

            let sourceList = [...allModerationAssets];
            if (dateSortDirection === 'asc') {
                sourceList.sort((a, b) => getItemSortTimestamp(a) - getItemSortTimestamp(b));
            } else if (dateSortDirection === 'desc') {
                sourceList.sort((a, b) => getItemSortTimestamp(b) - getItemSortTimestamp(a));
            }

            const displayItems = sourceList.slice(0, 5);

            tbody.innerHTML = displayItems.map(item => {
                const pipe = item.pipeline || (Array.isArray(item.pipelines) ? item.pipelines[0] : 'URP');
                let pipeClass = 'badge-pipe-urp';
                if (pipe.toLowerCase().includes('hdrp')) pipeClass = 'badge-pipe-hdrp';
                if (pipe.toLowerCase().includes('built')) pipeClass = 'badge-pipe-builtin';

                const isPublished = (item.status === 'Published' || item.status === 'Disetujui');
                const isRejected = (item.status === 'Ditolak');

                let statusBadge = `<span class="badge-status-review">Pending Review</span>`;
                if (isPublished) {
                    statusBadge = `<span class="badge-status-published">Published</span>`;
                } else if (isRejected) {
                    statusBadge = `<span class="badge-status-blocked">Ditolak</span>`;
                }

                const rawPriceNum = (typeof item.price_num === 'number') ?
                    item.price_num :
                    (parseFloat(String(item.price || '0').replace(/[^0-9]/g, '')) || 0);
                const allPipesParam = Array.isArray(item.pipelines) && item.pipelines.length > 0 ?
                    item.pipelines.join(', ') :
                    pipe;

                const publicDetailUrl = `/asset/detail?id=${encodeURIComponent(item.id)}` +
                    `&title=${encodeURIComponent(item.title)}` +
                    `&category=${encodeURIComponent(item.category || 'VFX Partikel')}` +
                    `&creator=${encodeURIComponent(item.studio || 'Studio Kreator')}` +
                    `&price=${encodeURIComponent(rawPriceNum)}` +
                    `&pipeline=${encodeURIComponent(allPipesParam)}`;

                const actionBtn = isPublished ?
                    `
                        <a href="${publicDetailUrl}" class="btn-admin-public">
                            <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="flex-shrink-0">
                                <rect x="2" y="2" width="12" height="12" rx="2.5" />
                                <line x1="5.5" y1="5.5" x2="10.5" y2="5.5" />
                                <line x1="5.5" y1="8" x2="10.5" y2="8" />
                                <line x1="5.5" y1="10.5" x2="8.5" y2="10.5" />
                            </svg>
                            <span>Halaman Publik</span>
                        </a>
                    ` :
                    `
                        <button type="button" class="btn-admin-detail" onclick="openReviewModal('${item.id}')">
                            <i class="bi bi-file-earmark-text"></i> Detail
                        </button>
                    `;

                const displayDate = item.date || item.created_at || 'Hari ini';
                const relativeDayLabel = formatDaysAgoRealTime(displayDate, item.id, item.time);

                return `
                    <tr>
                        <td>
                            <div class="d-inline-flex align-items-center gap-2 flex-nowrap">
                                <span class="fw-bold text-dark text-nowrap">${item.title}</span>
                                <span class="badge-pipe-admin ${pipeClass}">${pipe}</span>
                            </div>
                            <div class="text-muted small" style="font-size: 0.73rem;">${item.file_info || 'File: package.zip'}</div>
                        </td>
                        <td class="fw-bold text-dark cell-nowrap">${item.studio || 'Studio Kreator'}</td>
                        <td class="text-dark cell-nowrap">${item.unity_ver || 'Unity 2022.3 LTS'}</td>
                        <td class="fw-bold text-dark cell-nowrap">${item.price || 'Gratis'}</td>
                        <td class="cell-nowrap">
                            <div class="text-dark">${displayDate}</div>
                            <div class="text-muted small" style="font-size: 0.72rem;">${relativeDayLabel}</div>
                        </td>
                        <td class="cell-nowrap">${statusBadge}</td>
                        <td class="text-end pe-3 cell-nowrap">${actionBtn}</td>
                    </tr>
                `;
            }).join('');
        }

        function openReviewModal(assetId) {
            const item = allModerationAssets.find(a => String(a.id) === String(assetId));
            if (!item) return;

            document.getElementById('reviewAssetId').value = item.id;
            document.getElementById('reviewAssetTitle').innerText = item.title;
            document.getElementById('reviewStudioName').innerText = item.studio || 'Studio Kreator';
            document.getElementById('reviewPriceText').innerText = item.price || 'Gratis';
            document.getElementById('reviewCategoryText').innerText = item.category || 'VFX Partikel';
            document.getElementById('reviewPipelineBadge').innerText = item.pipeline || 'URP';
            document.getElementById('reviewFileName').innerText = (item.title.toLowerCase().replace(/[^a-z0-9]/g, '_')) + '.unitypackage';
            document.getElementById('reviewRejectReason').value = '';

            modalReviewInstance.show();
        }

        function handleModerationApprove() {
            const assetId = document.getElementById('reviewAssetId').value;
            let targetAsset = null;

            allModerationAssets = allModerationAssets.map(item => {
                if (String(item.id) === String(assetId)) {
                    item.status = 'Published';
                    targetAsset = item;
                }
                return item;
            });

            localStorage.setItem('indofx_moderation_queue', JSON.stringify(allModerationAssets));

            if (targetAsset) {
                let publicCatalog = [];
                try {
                    publicCatalog = JSON.parse(localStorage.getItem('indofx_public_catalog')) || [];
                } catch (e) {}
                publicCatalog = publicCatalog.filter(c => String(c.id) !== String(targetAsset.id) && c.title !== targetAsset.title);

                const rawPrice = (typeof targetAsset.price_num === 'number') ?
                    targetAsset.price_num :
                    (parseFloat(String(targetAsset.price).replace(/[^0-9]/g, '')) || 0);
                const pipelinesArr = Array.isArray(targetAsset.pipelines) && targetAsset.pipelines.length > 0 ?
                    targetAsset.pipelines : [targetAsset.pipeline || 'Built-in'];

                publicCatalog.unshift({
                    id: targetAsset.id,
                    title: targetAsset.title,
                    creator: targetAsset.studio,
                    price: rawPrice,
                    price_text: rawPrice === 0 ? 'Gratis' : ('Rp' + rawPrice.toLocaleString('id-ID')),
                    category: targetAsset.category || 'VFX Partikel',
                    pipelines: pipelinesArr,
                    unity_version: targetAsset.unity_ver || 'Unity 2022.3 LTS',
                    format: targetAsset.file_info && targetAsset.file_info.includes('.zip') ? '.zip' : '.unitypackage',
                    downloads: '0x Terjual',
                    image: targetAsset.image || '',
                    description: targetAsset.description || '',
                    how_to_use: targetAsset.how_to_use || ''
                });
                localStorage.setItem('indofx_public_catalog', JSON.stringify(publicCatalog));

                if (targetAsset.seller_storage_key) {
                    try {
                        let sAssets = JSON.parse(localStorage.getItem(targetAsset.seller_storage_key)) || [];
                        sAssets = sAssets.map(sa => {
                            if (String(sa.id) === String(targetAsset.id)) sa.status = 'Disetujui';
                            return sa;
                        });
                        localStorage.setItem(targetAsset.seller_storage_key, JSON.stringify(sAssets));
                    } catch (e) {}
                }
            }

            modalReviewInstance.hide();
            syncAdminDashboardData();
        }

        function handleModerationReject() {
            const assetId = document.getElementById('reviewAssetId').value;
            const reason = document.getElementById('reviewRejectReason').value.trim();

            if (!reason) {
                alert('Silakan tuliskan catatan perbaikan alasan penolakan untuk penjual.');
                document.getElementById('reviewRejectReason').focus();
                return;
            }

            allModerationAssets = allModerationAssets.map(item => {
                if (String(item.id) === String(assetId)) {
                    item.status = 'Ditolak';
                    item.reject_reason = reason;

                    if (item.seller_storage_key) {
                        try {
                            let sAssets = JSON.parse(localStorage.getItem(item.seller_storage_key)) || [];
                            sAssets = sAssets.map(sa => {
                                if (String(sa.id) === String(item.id)) {
                                    sa.status = 'Ditolak';
                                    sa.reject_reason = reason;
                                }
                                return sa;
                            });
                            localStorage.setItem(item.seller_storage_key, JSON.stringify(sAssets));
                        } catch (e) {}
                    }
                }
                return item;
            });

            localStorage.setItem('indofx_moderation_queue', JSON.stringify(allModerationAssets));
            modalReviewInstance.hide();
            syncAdminDashboardData();
        }

        document.addEventListener('DOMContentLoaded', function() {
            modalReviewInstance = new bootstrap.Modal(document.getElementById('modalReviewAsset'));
            syncAdminDashboardData();

            window.addEventListener('storage', function(e) {
                if (e.key === FEE_CONFIG_KEY || e.key === 'indofx_payout_requests' || (e.key && e.key.startsWith('indofx_'))) {
                    syncAdminDashboardData();
                }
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
<!--  -->