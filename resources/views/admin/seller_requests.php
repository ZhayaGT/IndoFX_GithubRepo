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
    <title>Verifikasi Penjual - IndoFX</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Stylesheet Admin -->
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

        .table-admin thead th#sortJoinDateHeader:hover {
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
            <!-- Brand Logo Kiri -->
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/admin/dashboard">
                <?php require BASE_PATH . '/resources/views/partials/brand-logo.php'; ?>
            </a>

            <!-- Profil Admin Kanan & Dropdown Menu Figma (Hanya Logout) -->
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
                <a href="/admin/seller-requests" class="admin-sidebar-link active">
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
            <h1 class="admin-page-title">Pengelolaan Pengguna Platform</h1>
            <p class="admin-page-sub">Kelola akun penjual, pembeli, dan administrator terdaftar di IndoFX Marketplace.</p>

            <!-- 4 Kartu Ringkasan Murni Dinamis Sesuai Data Akun Riil -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Total Pengguna</div>
                        <div class="admin-stat-val" id="statTotalUsers">0</div>
                        <div class="admin-stat-sub text-muted" id="statUsersSub">0 Penjual | 0 Pembeli</div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Penjual / Studio</div>
                        <div class="admin-stat-val" id="statSellers">0</div>
                        <div class="admin-stat-sub text-muted">Kreator Terverifikasi</div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Pembeli Aktif</div>
                        <div class="admin-stat-val" id="statBuyers">0</div>
                        <div class="admin-stat-sub text-muted">User Publik</div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Pengguna Diblokir</div>
                        <div class="admin-stat-val val-red" id="statBlocked">0</div>
                        <div class="admin-stat-sub text-muted">Pelanggaran Syarat</div>
                    </div>
                </div>
            </div>

            <!-- Bar Filter -->
            <div class="row g-2 align-items-center admin-filter-bar mb-3">
                <div class="col-12 col-md-8">
                    <div class="admin-search-wrap">
                        <i class="bi bi-search admin-search-icon"></i>
                        <input type="text" id="sellerSearchInput" class="form-control admin-search-input" placeholder="Cari nama, email, atau studio...">
                    </div>
                </div>
                <div class="col-12 col-md-4 text-end">
                    <select class="form-select admin-select d-inline-block w-auto" id="filterStatusSelect" style="min-width: 170px;">
                        <option value="all" selected>Semua Status</option>
                        <option value="Diterima">Diterima</option>
                        <option value="Menunggu">Menunggu</option>
                        <option value="Ditolak">Ditolak</option>
                        <option value="Aktif">Aktif</option>
                    </select>
                </div>
            </div>

            <!-- Tabel Pengajuan Penjual (Paginasi 5 Baris per Halaman) -->
            <div class="admin-table-card">
                <div class="table-responsive">
                    <table class="table table-admin align-middle">
                        <thead>
                            <tr>
                                <th scope="col" style="width: 28%;">Pengguna</th>
                                <th scope="col" style="width: 26%;">Email</th>
                                <th scope="col" style="width: 16%;">Status Akun</th>
                                <th scope="col" id="sortJoinDateHeader" onclick="toggleJoinDateSortOrder()" title="Klik untuk mengurutkan berdasarkan Tanggal Bergabung (ASC / DESC)" style="width: 18%; cursor: pointer; user-select: none;">Tanggal Bergabung &darr;</th>
                                <th scope="col" class="text-end pe-4" style="width: 12%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="sellerTableBody">
                            <!-- Diisi dinamis oleh JavaScript -->
                        </tbody>
                    </table>
                </div>

                <!-- Footer Navigasi Paginasi Dinamis -->
                <div class="admin-pagination-bar" id="sellerPaginationBar">
                    <span id="sellerPaginationInfoText">Menampilkan 0 dari 0 pengajuan</span>
                    <div class="admin-pagination-btns" id="sellerPaginationBtnsContainer">
                        <!-- Tombol Halaman Digenerate Dinamis -->
                    </div>
                </div>
            </div>

        </main>
    </div>

    <!-- 3. MODAL DETAIL PENGAJUAN PENJUAL -->
    <div class="modal fade" id="modalViewSeller" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 620px;">
            <div class="modal-content seller-modal-card">
                <div class="seller-modal-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <div class="seller-header-icon-box">
                            <i class="bi bi-file-earmark-text"></i>
                        </div>
                        <h5 class="seller-modal-title" id="sellerModalHeaderTitle">Detail Pengajuan Penjual</h5>
                    </div>
                    <button type="button" class="btn-seller-close" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="seller-modal-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h4 class="seller-section-title mb-0">Data Pendaftaran</h4>
                        <span id="detailStatusBadgeModal"></span>
                    </div>

                    <div class="seller-data-row">
                        <div class="row">
                            <div class="col-6">
                                <span class="seller-label">Nama Lengkap</span>
                                <p class="seller-val fw-bold" id="detailFullName">Rian Prasetya</p>
                            </div>
                            <div class="col-6">
                                <span class="seller-label">Alamat Email</span>
                                <p class="seller-val" id="detailEmail">rian.prasetya@gmail.com</p>
                            </div>
                        </div>
                    </div>

                    <div class="seller-data-row">
                        <span class="seller-label">Alamat Domisili</span>
                        <p class="seller-val" id="detailAddress">-</p>
                    </div>

                    <div class="seller-data-row">
                        <span class="seller-label">Alasan</span>
                        <p class="seller-val" id="detailReason">-</p>
                    </div>

                    <div class="seller-data-row">
                        <span class="seller-label">Lampiran</span>
                        <div class="d-flex align-items-start gap-2 mt-1">
                            <i class="bi bi-file-earmark text-danger fs-5 lh-1"></i>
                            <div>
                                <a href="javascript:void(0)" class="seller-attachment-link" id="detailAttachmentName">-</a>
                                <span class="seller-attachment-size" id="detailAttachmentSize">-</span>
                            </div>
                        </div>
                    </div>

                    <div class="seller-data-row">
                        <span class="seller-label">Deskripsi Aset</span>
                        <p class="seller-val" id="detailAssetDesc">-</p>
                    </div>

                    <div class="seller-data-row">
                        <div class="row">
                            <div class="col-6">
                                <span class="seller-label">URL Portofolio</span>
                                <p class="seller-val" id="detailPortfolio">-</p>
                            </div>
                            <div class="col-6">
                                <span class="seller-label">Tanggal Pengajuan</span>
                                <p class="seller-val" id="detailSubmissionDate">-</p>
                            </div>
                        </div>
                    </div>

                    <!-- Wadah Khusus Alasan Ditolak -->
                    <div class="seller-rejected-box" id="boxRejectedReason" style="display: none;">
                        <div class="seller-rejected-title">
                            <i class="bi bi-x-circle-fill"></i> Alasan Penolakan oleh Administrator:
                        </div>
                        <p class="seller-rejected-text" id="displayRejectedReasonText">-</p>
                    </div>

                    <!-- Input Catatan Admin -->
                    <div class="mt-3" id="boxAdminNoteInput">
                        <label class="seller-label mb-2" for="sellerAdminNote">Catatan Admin</label>
                        <textarea id="sellerAdminNote" class="seller-textarea" placeholder="Wajib diisi jika pengajuan ditolak..."></textarea>

                        <div class="seller-reject-alert">
                            <i class="bi bi-info-circle"></i>
                            <span>Catatan alasan wajib diisi sebelum menolak pengajuan.</span>
                        </div>
                    </div>
                </div>

                <div class="seller-modal-footer" id="modalSellerFooter"></div>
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

    <!-- ENGINE PENGAJUAN PENJUAL DINAMIS + PAGINASI 5 PER TABEL -->
    <script>
        const fallbackSellerRequests = [{
                id: 'REQ-1',
                name: 'CyberNet Studio',
                full_name: 'David Surya (CyberNet)',
                email: 'contact@cybernet.id',
                address: 'Jl. Sudirman No. 88, Menteng, Jakarta Pusat 10310',
                reason: 'Kami studio 3D asset indie yang ingin memasarkan pack environment futuristik Unity ke komunitas game developer lokal.',
                attachment: 'cyber_holo_pack_v1.unitypackage',
                attachment_size: '32,1 MB',
                asset_desc: 'Asset UI holografis interaktif siap pakai untuk pipeline HDRP dan Built-in.',
                portfolio: 'artstation.com/cybernetstudio',
                submission_date: '10 Jan 2026',
                status: 'Aktif',
                join_date: '10 Jan 2026',
                reject_reason: '',
                inits: 'CN',
                bg: '#FCE8DC',
                color: '#ED6B1D'
            },
            {
                id: 'REQ-2',
                name: 'Nusantara Devs',
                full_name: 'Budi Santoso',
                email: 'contact@cybernet.id',
                address: 'Jl. Pemuda No. 12, Surabaya, Jawa Timur 60271',
                reason: 'Ingin berkontribusi menyediakan rumput prosedural dan shader vegetasi bergaya stylized untuk pengembang game Unity lokal.',
                attachment: 'stylized_grass_pack.unitypackage',
                attachment_size: '14,0 MB',
                asset_desc: 'Sistem rumput interaktif URP dengan LOD dan wind gust shader.',
                portfolio: 'artstation.com/nusantaradevs',
                submission_date: '04 Feb 2026',
                status: 'Menunggu',
                join_date: '04 Feb 2026',
                reject_reason: '',
                inits: 'ND',
                bg: '#FEEFD8',
                color: '#B76E00'
            },
            {
                id: 'REQ-3',
                name: 'Rian_Devs Studio',
                full_name: 'Rian Prasetya',
                email: 'rian.prasetya@gmail.com',
                address: 'Jl. Melati No. 14, RT 03/RW 05, Kel. Lowokwaru, Kec. Lowokwaru, Kota Malang, Jawa Timur 65141',
                reason: 'Saya sudah lama membuat shader dan tekstur untuk kebutuhan pribadi. Saya ingin mulai menjualnya di IndoFX agar bisa menjangkau lebih banyak pengembang Unity lokal.',
                attachment: 'rain_shader_pack.unitypackage',
                attachment_size: '18,4 MB',
                asset_desc: 'Kumpulan shader stylized untuk pipeline URP beserta material contoh dan demo scene.',
                portfolio: 'artstation.com/riandevs',
                submission_date: '08 Nov 2026',
                status: 'Diterima',
                join_date: '18 Mar 2026',
                reject_reason: '',
                inits: 'RD',
                bg: '#FCE4D6',
                color: '#C55A11'
            },
            {
                id: 'REQ-4',
                name: 'Super Administrator',
                full_name: 'IndoFX Root Admin',
                email: 'contact@cybernet.id',
                address: 'Graha IndoFX Lt. 3, Malang, Jawa Timur',
                reason: 'Akun pengujian verifikasi sistem marketplace internal.',
                attachment: 'system_core_sample.unitypackage',
                attachment_size: '5,2 MB',
                asset_desc: 'Asset template demonstrasi sistem.',
                portfolio: 'indofx.id/admin',
                submission_date: '01 Jan 2026',
                status: 'Diterima',
                join_date: '01 Jan 2026',
                reject_reason: '',
                inits: 'AD',
                bg: '#FADBD8',
                color: '#C0392B'
            },
            {
                id: 'REQ-5',
                name: 'Fake Asset Spammer',
                full_name: 'Unknown User',
                email: 'contact@cybernet.id',
                address: 'Alamat anonim',
                reason: 'Spamming konten tidak berlisensi.',
                attachment: 'corrupted_archive.zip',
                attachment_size: '1,1 MB',
                asset_desc: 'Berkas tanpa dokumentasi lengkap dan melanggar hak cipta.',
                portfolio: 'none',
                submission_date: '12 Mei 2026',
                status: 'Ditolak',
                join_date: '12 Mei 2026',
                reject_reason: 'Lampiran berkas rusak dan melanggar ketentuan lisensi hak cipta aset IndoFX.',
                inits: 'FX',
                bg: '#F5CBA7',
                color: '#B9770E'
            }
        ];

        let sellerRequests = [];
        let modalViewInstance = null;
        let selectedSellerRequestId = null;

        // Konfigurasi Paginasi: 5 baris per halaman
        const itemsPerPage = 5;
        let currentPage = 1;
        let joinDateSortDirection = null; // null = default awal, 'asc' = Terlama -> Terbaru (↑), 'desc' = Terbaru -> Terlama (↓)

        function toggleJoinDateSortOrder() {
            joinDateSortDirection = (joinDateSortDirection === 'asc') ? 'desc' : 'asc';
            const headerEl = document.getElementById('sortJoinDateHeader');
            if (headerEl) {
                headerEl.innerHTML = joinDateSortDirection === 'asc' ?
                    'Tanggal Bergabung &uarr;' :
                    'Tanggal Bergabung &darr;';
            }
            currentPage = 1;
            renderSellerTable();
        }

        function parseIndoDateToTimestamp(dateStr, fallbackId) {
            if (dateStr && dateStr !== '-') {
                const raw = String(dateStr).trim();
                const lower = raw.toLowerCase();

                if (lower === 'hari ini') return new Date().getTime();
                if (lower === 'kemarin') {
                    const d = new Date();
                    d.setDate(d.getDate() - 1);
                    return d.getTime();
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
                        return new Date(year, monIdx, day).getTime();
                    }
                }

                const parsedDirect = new Date(raw);
                if (!isNaN(parsedDirect.getTime())) {
                    return parsedDirect.getTime();
                }
            }

            if (fallbackId) {
                const tsMatch = String(fallbackId).match(/(\d{13})/);
                if (tsMatch) {
                    const fromTs = new Date(parseInt(tsMatch[1], 10));
                    if (!isNaN(fromTs.getTime())) return fromTs.getTime();
                }
            }

            return 0;
        }

        function resolveDisplayName(item) {
            const raw = item.name || item.full_name || item.store_name || (item.email ? item.email.split('@')[0] : 'Pengguna');
            return (!raw || raw === 'undefined') ? 'Pengguna' : raw;
        }

        function resolveDisplayDate(item) {
            const raw = item.join_date || item.submission_date || item.created_at || '-';
            return (!raw || raw === 'undefined') ? '-' : raw;
        }

        // 1. SINKRONISASI DATA DINAMIS DARI LOCALSTORAGE
        function loadSellerRequestsData() {
            try {
                const stored = localStorage.getItem('indofx_seller_requests');
                if (stored) {
                    sellerRequests = JSON.parse(stored);
                } else {
                    sellerRequests = [...fallbackSellerRequests];
                    localStorage.setItem('indofx_seller_requests', JSON.stringify(sellerRequests));
                }
            } catch (e) {
                sellerRequests = [...fallbackSellerRequests];
            }

            const pendingRequests = sellerRequests.filter(r => r.status === 'Menunggu');
            document.getElementById('sidebarSellerBadge').innerText = pendingRequests.length;

            try {
                const queue = JSON.parse(localStorage.getItem('indofx_moderation_queue')) || [];
                const pQueue = queue.filter(q => q.status === 'Pending' || q.status === 'Pending Review').length;
                document.getElementById('sidebarModerationBadge').innerText = pQueue;
            } catch (e) {}

            syncUsersMetricCards();
            renderSellerTable();
        }

        // 2. SINKRONISASI KARTU METRIK MURNI DINAMIS
        function syncUsersMetricCards() {
            let userList = [];
            try {
                userList = JSON.parse(localStorage.getItem('indofx_admin_users')) || [];
            } catch (e) {
                userList = [];
            }

            if (userList.length === 0) {
                userList = [{
                        id: 1,
                        name: 'CyberNet Studio',
                        role: 'Penjual',
                        status: 'Aktif'
                    },
                    {
                        id: 2,
                        name: 'Nusantara Devs',
                        role: 'Penjual',
                        status: 'Aktif'
                    },
                    {
                        id: 3,
                        name: 'Arga Studio',
                        role: 'Penjual',
                        status: 'Aktif'
                    },
                    {
                        id: 4,
                        name: 'Rian_Devs Studio',
                        role: 'Pembeli',
                        status: 'Aktif'
                    },
                    {
                        id: 5,
                        name: 'Super Administrator',
                        role: 'Admin',
                        status: 'Aktif'
                    }
                ];
                localStorage.setItem('indofx_admin_users', JSON.stringify(userList));
            }

            const total = userList.length;
            const sellers = userList.filter(u => u.role === 'Penjual').length;
            const buyers = userList.filter(u => u.role === 'Pembeli').length;
            const blocked = userList.filter(u => u.status === 'Diblokir').length;

            document.getElementById('statTotalUsers').innerText = total.toLocaleString('id-ID');
            document.getElementById('statUsersSub').innerText = `${sellers} Penjual | ${buyers} Pembeli`;
            document.getElementById('statSellers').innerText = sellers;
            document.getElementById('statBuyers').innerText = buyers;
            document.getElementById('statBlocked').innerText = blocked;
        }

        // 3. RENDER TABEL DENGAN PAGINASI 5 DATA PER HALAMAN + SORTING TANGGAL BERGABUNG
        function renderSellerTable() {
            const tbody = document.getElementById('sellerTableBody');
            const keyword = document.getElementById('sellerSearchInput').value.toLowerCase().trim();
            const statusFilter = document.getElementById('filterStatusSelect').value;

            const filtered = sellerRequests.filter(item => {
                const dispName = resolveDisplayName(item).toLowerCase();
                const matchKeyword = !keyword ||
                    dispName.includes(keyword) ||
                    (item.email && item.email.toLowerCase().includes(keyword));

                const matchStatus = statusFilter === 'all' || item.status === statusFilter;
                return matchKeyword && matchStatus;
            });

            if (joinDateSortDirection === 'asc') {
                filtered.sort((a, b) =>
                    parseIndoDateToTimestamp(resolveDisplayDate(a), a.id) -
                    parseIndoDateToTimestamp(resolveDisplayDate(b), b.id)
                );
            } else if (joinDateSortDirection === 'desc') {
                filtered.sort((a, b) =>
                    parseIndoDateToTimestamp(resolveDisplayDate(b), b.id) -
                    parseIndoDateToTimestamp(resolveDisplayDate(a), a.id)
                );
            }

            const totalItems = filtered.length;
            const totalPages = Math.ceil(totalItems / itemsPerPage) || 1;

            if (currentPage > totalPages) currentPage = totalPages;
            if (currentPage < 1) currentPage = 1;

            if (totalItems === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted small">
                            Tidak ada pengajuan penjual yang cocok dengan kriteria pencarian.
                        </td>
                    </tr>
                `;
                document.getElementById('sellerPaginationInfoText').innerText = 'Menampilkan 0 dari 0 pengajuan';
                document.getElementById('sellerPaginationBtnsContainer').innerHTML = '';
                return;
            }

            const startIndex = (currentPage - 1) * itemsPerPage;
            const endIndex = Math.min(startIndex + itemsPerPage, totalItems);
            const pageData = filtered.slice(startIndex, endIndex);

            tbody.innerHTML = pageData.map(item => {
                const dispName = resolveDisplayName(item);
                const dispDate = resolveDisplayDate(item);
                let statusBadge = '';
                let actionColumnContent = '';

                if (item.status === 'Aktif' || item.status === 'Diterima') {
                    statusBadge = `<span class="badge-status-active">${item.status}</span>`;
                    actionColumnContent = `
                        <span class="btn-action-check" title="Pengajuan Telah Diterima">
                            <i class="bi bi-check-lg"></i>
                        </span>
                    `;
                } else if (item.status === 'Menunggu') {
                    statusBadge = `<span class="badge-status-waiting">Menunggu</span>`;
                    actionColumnContent = `
                        <button type="button" class="btn-action-view" onclick="openViewSellerModal('${item.id}')">
                            <i class="bi bi-eye"></i> Lihat
                        </button>
                    `;
                } else {
                    statusBadge = `<span class="badge-status-blocked">Ditolak</span>`;
                    actionColumnContent = `
                        <button type="button" class="btn-action-view" onclick="openViewSellerModal('${item.id}')">
                            <i class="bi bi-eye"></i> Lihat
                        </button>
                    `;
                }

                return `
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="user-avatar-tag" style="background-color: ${item.bg || '#FEEFD8'}; color: ${item.color || '#B76E00'};">
                                    ${item.inits || 'US'}
                                </span>
                                <span class="fw-bold text-dark">${dispName}</span>
                            </div>
                        </td>
                        <td class="text-muted">${item.email || '-'}</td>
                        <td>${statusBadge}</td>
                        <td class="text-muted">${dispDate}</td>
                        <td class="text-end pe-4">
                            ${actionColumnContent}
                        </td>
                    </tr>
                `;
            }).join('');

            document.getElementById('sellerPaginationInfoText').innerText =
                `Menampilkan ${startIndex + 1}-${endIndex} dari ${totalItems} pengajuan`;
            renderSellerPaginationControls(totalPages);
        }

        function renderSellerPaginationControls(totalPages) {
            const container = document.getElementById('sellerPaginationBtnsContainer');
            let btnsHtml = '';

            btnsHtml += `
                <button type="button" class="btn-page-admin" ${currentPage === 1 ? 'disabled' : ''} onclick="goToSellerPage(${currentPage - 1})">
                    <i class="bi bi-chevron-left"></i>
                </button>
            `;

            for (let i = 1; i <= totalPages; i++) {
                btnsHtml += `
                    <button type="button" class="btn-page-admin ${i === currentPage ? 'active' : ''}" onclick="goToSellerPage(${i})">
                        ${i}
                    </button>
                `;
            }

            btnsHtml += `
                <button type="button" class="btn-page-admin" ${currentPage === totalPages ? 'disabled' : ''} onclick="goToSellerPage(${currentPage + 1})">
                    <i class="bi bi-chevron-right"></i>
                </button>
            `;

            container.innerHTML = btnsHtml;
        }

        function goToSellerPage(page) {
            currentPage = page;
            renderSellerTable();
        }

        // 4. BUKA MODAL DETAIL PENGAJUAN
        function openViewSellerModal(id) {
            const item = sellerRequests.find(s => String(s.id) === String(id));
            if (!item) return;

            selectedSellerRequestId = id;

            document.getElementById('detailFullName').innerText = resolveDisplayName(item);
            document.getElementById('detailEmail').innerText = item.email || '-';
            document.getElementById('detailAddress').innerText = item.address || 'Alamat tidak dicantumkan';
            document.getElementById('detailReason').innerText = item.reason || 'Tidak ada alasan yang dicantumkan';
            document.getElementById('detailAttachmentName').innerText = item.attachment || 'portofolio_file.unitypackage';
            document.getElementById('detailAttachmentSize').innerText = item.attachment_size || '12,0 MB';
            document.getElementById('detailAssetDesc').innerText = item.asset_desc || 'Kumpulan aset buatan pengembang lokal.';
            document.getElementById('detailPortfolio').innerText = item.portfolio || '-';
            document.getElementById('detailSubmissionDate').innerText = resolveDisplayDate(item);

            const badgeContainer = document.getElementById('detailStatusBadgeModal');
            if (item.status === 'Ditolak') {
                badgeContainer.innerHTML = `<span class="badge-status-blocked">Ditolak</span>`;
            } else if (item.status === 'Menunggu') {
                badgeContainer.innerHTML = `<span class="badge-status-waiting">Menunggu Verifikasi</span>`;
            } else {
                badgeContainer.innerHTML = `<span class="badge-status-active">${item.status}</span>`;
            }

            const boxRejected = document.getElementById('boxRejectedReason');
            const boxNoteInput = document.getElementById('boxAdminNoteInput');
            const footerEl = document.getElementById('modalSellerFooter');

            if (item.status === 'Ditolak') {
                boxRejected.style.display = 'block';
                document.getElementById('displayRejectedReasonText').innerText = item.reject_reason || 'Alasan penolakan tidak dicantumkan oleh administrator.';
                boxNoteInput.style.display = 'none';
                footerEl.innerHTML = `
                    <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Tutup</button>
                `;
            } else {
                boxRejected.style.display = 'none';
                boxNoteInput.style.display = 'block';
                const noteEl = document.getElementById('sellerAdminNote');
                noteEl.value = '';
                noteEl.classList.remove('is-invalid-note');

                footerEl.innerHTML = `
                    <button type="button" class="btn-seller-reject" onclick="handleRejectSeller()">
                        <i class="bi bi-x-lg"></i> Tolak
                    </button>
                    <button type="button" class="btn-seller-approve" onclick="handleApproveSeller()">
                        <i class="bi bi-check2"></i> Setujui
                    </button>
                `;
            }

            modalViewInstance.show();
        }

        function syncTargetSellerAccountState(targetReq, isApproved) {
            if (!targetReq) return;

            const matchedKeys = new Set();
            if (targetReq.user_key) {
                matchedKeys.add(String(targetReq.user_key));
            }

            Object.keys(localStorage).forEach(k => {
                if (k.startsWith('indofx_seller_profile_')) {
                    try {
                        const prof = JSON.parse(localStorage.getItem(k)) || {};
                        if (targetReq.email && prof.email && prof.email.toLowerCase() === targetReq.email.toLowerCase()) {
                            matchedKeys.add(k.replace('indofx_seller_profile_', ''));
                        }
                    } catch (e) {}
                }
            });

            matchedKeys.forEach(uKey => {
                localStorage.setItem('indofx_is_seller_' + uKey, isApproved ? 'true' : 'false');
                try {
                    const existingProf = JSON.parse(localStorage.getItem('indofx_seller_profile_' + uKey)) || {};
                    existingProf.user_id = uKey;
                    existingProf.is_seller = isApproved;
                    existingProf.is_active = isApproved;
                    existingProf.status = isApproved ? 'approved' : 'rejected';
                    existingProf.store_name = existingProf.store_name || targetReq.store_name || targetReq.name || targetReq.full_name;
                    if (targetReq.email) existingProf.email = targetReq.email;
                    localStorage.setItem('indofx_seller_profile_' + uKey, JSON.stringify(existingProf));
                } catch (e) {}
            });
        }

        // 5. AKSI SETUJUI PENGAJUAN PENJUAL
        function handleApproveSeller() {
            if (!selectedSellerRequestId) return;

            let approvedUser = null;

            sellerRequests = sellerRequests.map(s => {
                if (String(s.id) === String(selectedSellerRequestId)) {
                    s.status = 'Diterima';
                    s.reject_reason = '';
                    approvedUser = s;
                }
                return s;
            });
            localStorage.setItem('indofx_seller_requests', JSON.stringify(sellerRequests));

            if (approvedUser) {
                try {
                    let userList = JSON.parse(localStorage.getItem('indofx_admin_users')) || [];
                    const userIdx = userList.findIndex(u =>
                        (approvedUser.user_key && String(u.id) === String(approvedUser.user_key)) ||
                        (approvedUser.email && u.email && u.email.toLowerCase() === approvedUser.email.toLowerCase())
                    );

                    if (userIdx !== -1) {
                        userList[userIdx].role = 'Penjual';
                        userList[userIdx].status = 'Aktif';
                        userList[userIdx].verified = true;
                    } else {
                        userList.push({
                            id: approvedUser.user_key || Date.now(),
                            name: resolveDisplayName(approvedUser),
                            verified: true,
                            email: approvedUser.email,
                            role: 'Penjual',
                            status: 'Aktif',
                            join_date: resolveDisplayDate(approvedUser),
                            stats: '0 Aset (Baru)'
                        });
                    }
                    localStorage.setItem('indofx_admin_users', JSON.stringify(userList));
                } catch (e) {}

                syncTargetSellerAccountState(approvedUser, true);
            }

            modalViewInstance.hide();
            loadSellerRequestsData();
        }

        // 6. AKSI TOLAK PENGAJUAN
        function handleRejectSeller() {
            if (!selectedSellerRequestId) return;

            const noteEl = document.getElementById('sellerAdminNote');
            const noteVal = noteEl.value.trim();

            if (!noteVal) {
                noteEl.classList.add('is-invalid-note');
                noteEl.focus();
                return;
            }

            let rejectedUser = null;
            sellerRequests = sellerRequests.map(s => {
                if (String(s.id) === String(selectedSellerRequestId)) {
                    s.status = 'Ditolak';
                    s.reject_reason = noteVal;
                    rejectedUser = s;
                }
                return s;
            });

            localStorage.setItem('indofx_seller_requests', JSON.stringify(sellerRequests));

            if (rejectedUser) {
                syncTargetSellerAccountState(rejectedUser, false);
            }

            modalViewInstance.hide();
            loadSellerRequestsData();
        }

        document.addEventListener('DOMContentLoaded', function() {
            modalViewInstance = new bootstrap.Modal(document.getElementById('modalViewSeller'));

            loadSellerRequestsData();

            document.getElementById('sellerSearchInput').addEventListener('input', function() {
                currentPage = 1;
                renderSellerTable();
            });
            document.getElementById('filterStatusSelect').addEventListener('change', function() {
                currentPage = 1;
                renderSellerTable();
            });

            document.getElementById('sellerAdminNote').addEventListener('input', function() {
                if (this.value.trim()) {
                    this.classList.remove('is-invalid-note');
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

</html>