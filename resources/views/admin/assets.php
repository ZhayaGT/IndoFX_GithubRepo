<?php
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: /login');
    exit;
}

$adminName = (string) ($_SESSION['name'] ?? 'Super Admin IndoFX');
$adminInitials = 'AP';
$words = preg_split('/\s+/', trim($adminName)) ?: [];
if (count($words) >= 2) {
    $adminInitials = mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1));
} elseif (!empty($words[0])) {
    $adminInitials = mb_strtoupper(mb_substr($words[0], 0, 2));
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Antrean Moderasi Aset - IndoFX</title>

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

    <!-- 1. Header Navbar Oranye Admin -->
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
                    <a href="/logout" class="admin-logout-btn text-danger">Keluar</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- 2. Kontainer Layout Utama -->
    <div class="admin-layout-container">
        <!-- Sidebar Kiri -->
        <aside class="admin-sidebar">
            <nav class="nav flex-column">
                <a href="/admin/dashboard" class="admin-sidebar-link">
                    <span><i class="bi bi-speedometer2 me-2"></i>Ringkasan Sistem</span>
                </a>
                <a href="/admin/assets" class="admin-sidebar-link active">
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
                <a href="/admin/transactions" class="admin-sidebar-link">
                    <span><i class="bi bi-currency-dollar me-2"></i>Monitor Transaksi</span>
                </a>
                <a href="/admin/payouts" class="admin-sidebar-link">
                    <span><i class="bi bi-person-check me-2"></i>Verifikasi Payout</span>
                    <span class="admin-sidebar-badge" id="sidebarPayoutBadge">2</span>
                </a>
                <a href="/admin/service-fees" class="admin-sidebar-link">
                    <span><i class="bi bi-bank me-2"></i>Biaya Layanan</span>
                </a>
            </nav>
        </aside>

        <!-- Konten Utama Kanan -->
        <main class="admin-main-content">
            <h1 class="admin-page-title">Daftar Antrean Moderasi Aset</h1>
            <p class="admin-page-sub">Klik tombol Detail pada aset untuk membuka subpage peninjauan dan pengambilan keputusan moderasi.</p>

            <!-- Bar Filter -->
            <div class="row g-2 align-items-center admin-filter-bar mb-3">
                <div class="col-12 col-md-6">
                    <div class="admin-search-wrap">
                        <i class="bi bi-search admin-search-icon"></i>
                        <input type="text" id="adminFilterAssetInput" class="form-control admin-search-input" placeholder="Cari Nama Aset...">
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <select class="form-select admin-select" id="filterModerationStatus">
                        <option value="all" selected>Semua Status Moderasi</option>
                        <option value="Pending Review">Pending Review</option>
                        <option value="Published">Published</option>
                        <option value="Ditolak">Ditolak</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <select class="form-select admin-select" id="filterModerationCategory">
                        <option value="all" selected>Semua Kategori</option>
                        <option value="Shader">Shader</option>
                        <option value="VFX Partikel">VFX Partikel</option>
                        <option value="Model 3D">Model 3D</option>
                        <option value="Script / Tool">Script / Tool</option>
                    </select>
                </div>
            </div>

            <!-- Tabel Antrean Moderasi Berpaginasi 5 Aset per Halaman -->
            <div class="admin-table-card">
                <div class="table-responsive">
                    <table class="table table-admin align-middle">
                        <thead>
                            <tr>
                                <th scope="col" style="min-width: 230px;">Aset &amp; File</th>
                                <th scope="col" class="cell-nowrap">Penjual / Studio</th>
                                <th scope="col" class="cell-nowrap">Versi Unity</th>
                                <th scope="col" class="cell-nowrap">Harga</th>
                                <th scope="col" class="cell-nowrap" id="sortDateHeader" onclick="toggleDateSortOrder()" title="Klik untuk mengurutkan berdasarkan Tanggal Masuk (ASC / DESC)" style="cursor: pointer; user-select: none;">Tanggal Masuk &darr;</th>
                                <th scope="col" class="cell-nowrap">Status Moderasi</th>
                                <th scope="col" class="text-end pe-3 cell-nowrap">Aksi Peninjauan</th>
                            </tr>
                        </thead>
                        <tbody id="moderationTableBody">
                            <!-- Diisi secara dinamis oleh JavaScript -->
                        </tbody>
                    </table>
                </div>

                <!-- Footer Navigasi Paginasi Dinamis -->
                <div class="admin-pagination-bar" id="assetPaginationBar">
                    <span id="assetPaginationInfoText">Menampilkan 0 dari 0 aset</span>
                    <div class="admin-pagination-btns" id="assetPaginationBtnsContainer"></div>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const initialQueue = [{
                id: 'mod-1',
                title: 'Sci-Fi Holo UI Shader Package',
                pipeline: 'HDRP',
                category: 'Shader',
                file_info: 'File: scifi_holo_v1.zip (32 MB)',
                studio: 'CyberNet Studio',
                unity_ver: 'Unity 2022.3 LTS',
                price: 'Rp150.000',
                price_num: 150000,
                date: '15 Okt 2026',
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
                date: '16 Okt 2026',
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
                date: '14 Okt 2026',
                time: '11:00 WIB',
                status: 'Published'
            }
        ];

        let moderationAssets = [];
        const itemsPerPage = 5;
        let currentPage = 1;
        let dateSortDirection = null; // null = default awal, 'asc' = Terlama -> Terbaru (↑), 'desc' = Terbaru -> Terlama (↓)

        function toggleDateSortOrder() {
            dateSortDirection = (dateSortDirection === 'asc') ? 'desc' : 'asc';
            const headerEl = document.getElementById('sortDateHeader');
            if (headerEl) {
                headerEl.innerHTML = dateSortDirection === 'asc' ?
                    'Tanggal Masuk &uarr;' :
                    'Tanggal Masuk &darr;';
            }
            currentPage = 1;
            renderModerationTable();
        }

        function getItemSortTimestamp(item) {
            const rawDate = item.date || item.created_at || '';
            const parsed = parseIndoDateToObj(rawDate, item.id);
            return parsed ? parsed.getTime() : 0;
        }

        function parseIndoDateToObj(dateStr, fallbackId) {
            if (dateStr) {
                const raw = String(dateStr).trim();
                const lower = raw.toLowerCase();
                if (lower === 'hari ini') return new Date();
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
                if (!isNaN(parsedDirect.getTime())) return parsedDirect;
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

        function syncCategoryFilterOptions() {
            const selectEl = document.getElementById('filterModerationCategory');
            if (!selectEl) return;

            try {
                const adminCats = JSON.parse(localStorage.getItem('indofx_admin_categories'));
                if (Array.isArray(adminCats) && adminCats.length > 0) {
                    const currentVal = selectEl.value;
                    selectEl.innerHTML = '<option value="all">Semua Kategori</option>' +
                        adminCats.map(cat =>
                            `<option value="${String(cat.name).replace(/"/g, '&quot;')}">${cat.name}</option>`
                        ).join('');
                    selectEl.value = currentVal || 'all';
                }
            } catch (e) {}
        }

        function loadModerationData() {
            try {
                const stored = localStorage.getItem('indofx_moderation_queue');
                if (stored) {
                    moderationAssets = JSON.parse(stored);
                } else {
                    moderationAssets = [...initialQueue];
                    localStorage.setItem('indofx_moderation_queue', JSON.stringify(moderationAssets));
                }
            } catch (e) {
                moderationAssets = [...initialQueue];
            }

            Object.keys(localStorage).forEach(key => {
                if (key.startsWith('indofx_seller_assets_')) {
                    try {
                        const sAssets = JSON.parse(localStorage.getItem(key)) || [];
                        sAssets.forEach(sa => {
                            const exists = moderationAssets.some(m => String(m.id) === String(sa.id) || m.title === sa.title);
                            if (!exists) {
                                moderationAssets.unshift({
                                    id: sa.id || ('asset-' + Date.now()),
                                    title: sa.title,
                                    pipeline: Array.isArray(sa.pipelines) ? (sa.pipelines[0] || 'Built-in') : (sa.pipelines || 'Built-in'),
                                    pipelines: Array.isArray(sa.pipelines) ? sa.pipelines : [sa.pipelines || 'Built-in'],
                                    category: sa.category || 'VFX Partikel',
                                    license: sa.license || 'Komersial',
                                    file_info: sa.file_info || ('File: ' + sa.title.toLowerCase().replace(/[^a-z0-9]/g, '_') + '.unitypackage (24 MB)'),
                                    studio: sa.creator || sa.seller || 'Studio Kreator',
                                    unity_ver: sa.unity_version ? ('Unity ' + sa.unity_version + ' LTS') : 'Unity 2022.3 LTS',
                                    price: typeof sa.price === 'number' ? ('Rp' + sa.price.toLocaleString('id-ID')) : (sa.price || 'Gratis'),
                                    price_num: parseFloat(String(sa.price).replace(/[^0-9]/g, '')) || 0,
                                    date: sa.created_at || sa.date || 'Hari ini',
                                    description: sa.description || '',
                                    how_to_use: sa.how_to_use || '',
                                    image: sa.image || '',
                                    images: Array.isArray(sa.images) ? sa.images : (sa.image ? [sa.image] : []),
                                    video_url: sa.video_url || '',
                                    status: sa.status === 'Disetujui' ? 'Published' : (sa.status || 'Pending Review'),
                                    seller_key: key
                                });
                            }
                        });
                    } catch (e) {}
                }
            });

            localStorage.setItem('indofx_moderation_queue', JSON.stringify(moderationAssets));

            const pendingCount = moderationAssets.filter(a => a.status === 'Pending' || a.status === 'Pending Review').length;
            document.getElementById('sidebarModerationBadge').innerText = pendingCount;

            try {
                const sReqs = JSON.parse(localStorage.getItem('indofx_seller_requests')) || [];
                const pReqs = sReqs.filter(r => r.status === 'Menunggu').length;
                document.getElementById('sidebarSellerBadge').innerText = pReqs;
            } catch (e) {}

            renderModerationTable();
        }

        function renderModerationTable() {
            const tbody = document.getElementById('moderationTableBody');
            const keyword = document.getElementById('adminFilterAssetInput').value.toLowerCase().trim();
            const statusFilter = document.getElementById('filterModerationStatus').value;
            const categoryFilter = document.getElementById('filterModerationCategory').value;

            const filtered = moderationAssets.filter(item => {
                const matchKeyword = !keyword ||
                    (item.title && item.title.toLowerCase().includes(keyword)) ||
                    (item.studio && item.studio.toLowerCase().includes(keyword));

                const itemStatusNormalized = (item.status === 'Disetujui' ? 'Published' : (item.status === 'Pending' ? 'Pending Review' : item.status));
                const matchStatus = statusFilter === 'all' || itemStatusNormalized === statusFilter;
                const matchCategory = categoryFilter === 'all' ||
                    (item.category && item.category.toLowerCase().trim() === categoryFilter.toLowerCase().trim());

                return matchKeyword && matchStatus && matchCategory;
            });

            if (dateSortDirection === 'asc') {
                filtered.sort((a, b) => getItemSortTimestamp(a) - getItemSortTimestamp(b));
            } else if (dateSortDirection === 'desc') {
                filtered.sort((a, b) => getItemSortTimestamp(b) - getItemSortTimestamp(a));
            }

            const totalItems = filtered.length;
            const totalPages = Math.ceil(totalItems / itemsPerPage) || 1;

            if (currentPage > totalPages) currentPage = totalPages;
            if (currentPage < 1) currentPage = 1;

            if (totalItems === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted small">
                            Tidak ada antrean moderasi yang cocok dengan kriteria pencarian.
                        </td>
                    </tr>
                `;
                document.getElementById('assetPaginationInfoText').innerText = 'Menampilkan 0 dari 0 aset';
                document.getElementById('assetPaginationBtnsContainer').innerHTML = '';
                return;
            }

            const startIndex = (currentPage - 1) * itemsPerPage;
            const endIndex = Math.min(startIndex + itemsPerPage, totalItems);
            const pageData = filtered.slice(startIndex, endIndex);

            tbody.innerHTML = pageData.map(item => {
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
                        <a href="/admin/assets/review?id=${encodeURIComponent(item.id)}" class="btn-admin-detail">
                            <i class="bi bi-file-earmark-text"></i> Detail
                        </a>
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
                            <div class="text-muted small" style="font-size: 0.73rem;">${item.file_info}</div>
                        </td>
                        <td class="fw-bold text-dark cell-nowrap">${item.studio}</td>
                        <td class="text-dark cell-nowrap">${item.unity_ver || 'Unity 2022.3 LTS'}</td>
                        <td class="fw-bold text-dark cell-nowrap">${item.price}</td>
                        <td class="cell-nowrap">
                            <div class="text-dark">${displayDate}</div>
                            <div class="text-muted small" style="font-size: 0.72rem;">${relativeDayLabel}</div>
                        </td>
                        <td class="cell-nowrap">${statusBadge}</td>
                        <td class="text-end pe-3 cell-nowrap">${actionBtn}</td>
                    </tr>
                `;
            }).join('');

            document.getElementById('assetPaginationInfoText').innerText =
                `Menampilkan ${startIndex + 1}-${endIndex} dari ${totalItems} aset`;
            renderAssetPaginationControls(totalPages);
        }

        function renderAssetPaginationControls(totalPages) {
            const container = document.getElementById('assetPaginationBtnsContainer');
            let btnsHtml = '';

            btnsHtml += `
                <button type="button" class="btn-page-admin" ${currentPage === 1 ? 'disabled' : ''} onclick="goToAssetPage(${currentPage - 1})">
                    <i class="bi bi-chevron-left"></i>
                </button>
            `;

            for (let i = 1; i <= totalPages; i++) {
                btnsHtml += `
                    <button type="button" class="btn-page-admin ${i === currentPage ? 'active' : ''}" onclick="goToAssetPage(${i})">
                        ${i}
                    </button>
                `;
            }

            btnsHtml += `
                <button type="button" class="btn-page-admin" ${currentPage === totalPages ? 'disabled' : ''} onclick="goToAssetPage(${currentPage + 1})">
                    <i class="bi bi-chevron-right"></i>
                </button>
            `;

            container.innerHTML = btnsHtml;
        }

        function goToAssetPage(page) {
            currentPage = page;
            renderModerationTable();
        }

        document.addEventListener('DOMContentLoaded', function() {
            syncCategoryFilterOptions();
            loadModerationData();

            document.getElementById('adminFilterAssetInput').addEventListener('input', function() {
                currentPage = 1;
                renderModerationTable();
            });

            document.getElementById('filterModerationStatus').addEventListener('change', function() {
                currentPage = 1;
                renderModerationTable();
            });

            document.getElementById('filterModerationCategory').addEventListener('change', function() {
                currentPage = 1;
                renderModerationTable();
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
<!--  -->