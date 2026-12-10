<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

$isLoggedIn     = isset($_SESSION['user_id']);
$userKey        = (string) ($_SESSION['user_id'] ?? $_SESSION['name'] ?? 'default_user');
$userName       = (string) ($_SESSION['username'] ?? $_SESSION['name'] ?? 'Pengguna');
$sellerInitials = mb_strtoupper(mb_substr($userName, 0, 1));
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi Penjualan - IndoFX</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Stylesheets -->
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

            <a href="/dashboard" class="d-flex align-items-center gap-2 text-white text-decoration-none" title="Dashboard Utama">
                <span class="avatar-circle" id="navDashAvatar"><?= htmlspecialchars($sellerInitials) ?></span>
                <span class="fw-bold fs-7 tracking-wide text-uppercase" id="navDashStoreName"><?= htmlspecialchars($userName) ?></span>
            </a>
        </div>
    </nav>

    <!-- 2. Kontainer Utama -->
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
                    <a href="/dashboard/assets" class="sidebar-link">
                        <i class="bi bi-stack"></i>
                        <span>Semua Aset Saya</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/dashboard/transactions" class="sidebar-link active">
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

            <!-- Header Judul -->
            <div class="mb-4">
                <h2 class="dash-page-title mb-1">Riwayat Transaksi Penjualan</h2>
                <p class="text-muted small m-0">Daftar Seluruh transaksi pembelian aset Anda oleh pembeli lokal.</p>
            </div>

            <!-- 3 Stat Cards Dinamis Sesuai Desain Figma -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-4">
                    <div class="stat-card stat-card-stripe stripe-green trx-stat-card-figma h-100">
                        <span class="stat-card-title d-block">Total Aset</span>
                        <div class="stat-card-value text-stat-green mb-0" id="statTotalAssets">0</div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="stat-card stat-card-stripe stripe-blue trx-stat-card-figma h-100">
                        <span class="stat-card-title d-block">Aset Terjual</span>
                        <div class="stat-card-value text-stat-blue mb-0" id="statTotalSold">0x</div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="stat-card stat-card-stripe stripe-yellow trx-stat-card-figma h-100">
                        <span class="stat-card-title d-block">Total Unduhan</span>
                        <div class="stat-card-value text-stat-yellow mb-0" id="statTotalDownloads">0x</div>
                    </div>
                </div>
            </div>

            <!-- Bar Filter Transaksi Responsif -->
            <div class="filter-bar-container mb-4">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-md-5">
                        <div class="search-input-box">
                            <i class="bi bi-search"></i>
                            <input type="text" id="filterKeyword" class="form-control filter-input" placeholder="Cari No.Invoice atau Judul Aset.....">
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <input type="date" id="filterDate" class="form-control filter-input">
                    </div>
                    <div class="col-10 col-sm-5 col-md-3">
                        <select class="form-select filter-select" id="filterPayment">
                            <option value="all" selected>Semua Metode Pembayaran</option>
                            <option value="qris">QRIS / GoPay / E-wallet</option>
                            <option value="card">Kartu Kredit / Debit</option>
                            <option value="bank">Virtual Account / Bank</option>
                        </select>
                    </div>
                    <div class="col-2 col-sm-1 col-md-1 text-end">
                        <button class="btn btn-filter-submit w-100" type="button" id="btnApplyFilter">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tabel Riwayat Transaksi Berpaginasi -->
            <div class="table-card-wrapper">
                <div class="table-responsive">
                    <table class="table table-custom align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col" class="text-nowrap" style="width: 18%;">No.Invoice</th>
                                <th scope="col" style="width: 27%;">Aset Terjual</th>
                                <th scope="col" class="text-nowrap" style="width: 18%;">Metode Pembayaran</th>
                                <th scope="col" class="text-nowrap" style="width: 18%;">Tanggal</th>
                                <th scope="col" class="text-nowrap" style="width: 9%;">Status</th>
                                <th scope="col" class="text-nowrap">Total Pendapatan</th>
                                <th scope="col" class="text-center text-nowrap" style="width: 6%;">Cetak</th>
                            </tr>
                        </thead>
                        <tbody id="transactionsTableBody"></tbody>
                    </table>
                </div>

                <!-- Footer Navigasi Paginasi -->
                <div class="seller-pagination-bar" id="sellerTrxPaginationBar">
                    <span id="sellerTrxPaginationInfo">Menampilkan 0 dari 0 transaksi</span>
                    <div class="seller-pagination-btns" id="sellerTrxPaginationBtns"></div>
                </div>
            </div>

        </main>
    </div>

    <!-- 3. Footer -->
    <footer class="footer-main" id="tentang">
        <div class="container-figma">
            <div class="footer-center-content">
                <h5 class="footer-brand-title-center">IndoFX</h5>
                <p class="footer-brand-desc-center">
                    Portal distribusi dan marketplace aset CG &amp; VFX berkualitas tinggi buatan lokal, dioptimalkan sepenuhnya untuk industri game Indonesia.
                </p>
                <div class="footer-contact-row">
                    <strong>Kontak dan Email:</strong>
                    <span class="mx-3">08123456xxxx</span>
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

    <script>
        const userKey = <?= json_encode($userKey, JSON_UNESCAPED_UNICODE) ?>;
        const defaultUserName = <?= json_encode($userName, JSON_UNESCAPED_UNICODE) ?>;
        let storeName = defaultUserName || 'Arga Studio';
        let allTransactions = [];
        let sellerAssetsList = [];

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

        function normalizeDateToIso(item) {
            if (item.date_raw && /^\d{4}-\d{2}-\d{2}/.test(String(item.date_raw))) {
                return String(item.date_raw).slice(0, 10);
            }
            const raw = String(item.date || '').trim().toLowerCase();
            const monthMap = {
                jan: '01',
                januari: '01',
                feb: '02',
                februari: '02',
                mar: '03',
                maret: '03',
                apr: '04',
                april: '04',
                mei: '05',
                may: '05',
                jun: '06',
                juni: '06',
                jul: '07',
                juli: '07',
                agu: '08',
                agt: '08',
                agustus: '08',
                aug: '08',
                sep: '09',
                sept: '09',
                september: '09',
                okt: '10',
                oktober: '10',
                oct: '10',
                nov: '11',
                november: '11',
                des: '12',
                desember: '12',
                dec: '12'
            };
            const m = raw.match(/^(\d{1,2})\s+([a-z]+)\s+(\d{4})/);
            if (m && monthMap[m[2]]) {
                return `${m[3]}-${monthMap[m[2]]}-${m[1].padStart(2, '0')}`;
            }
            return '';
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

            document.getElementById('navDashStoreName').innerText = storeName.toUpperCase();
            const words = storeName.trim().split(/\s+/);
            let inits = '';
            words.slice(0, 2).forEach(w => inits += w.charAt(0).toUpperCase());
            document.getElementById('navDashAvatar').innerText = inits || 'AS';

            loadSellerAssetsAndTransactions();

            document.getElementById('filterKeyword').addEventListener('input', function() {
                currentPage = 1;
                renderTransactions();
            });
            document.getElementById('filterDate').addEventListener('change', function() {
                currentPage = 1;
                renderTransactions();
            });
            document.getElementById('filterPayment').addEventListener('change', function() {
                currentPage = 1;
                renderTransactions();
            });
            document.getElementById('btnApplyFilter').addEventListener('click', function() {
                currentPage = 1;
                renderTransactions();
            });

            window.addEventListener('storage', function(e) {
                if (e.key && e.key.startsWith('indofx_')) {
                    loadSellerAssetsAndTransactions();
                }
            });
        });

        function loadSellerAssetsAndTransactions() {
            const ownerIdentifiers = new Set(
                [userKey, defaultUserName, storeName]
                .map(v => String(v || '').trim().toLowerCase())
                .filter(Boolean)
            );
            const myAssetStorageKeys = new Set([
                'indofx_seller_assets_' + userKey,
                'indofx_seller_assets_' + defaultUserName,
                'indofx_seller_assets_' + storeName
            ]);

            function belongsToCurrentSeller(record) {
                if (!record) return false;
                if (record.seller_user_id && userKey && String(record.seller_user_id) === String(userKey)) {
                    return true;
                }
                const sKey = String(record.seller_storage_key || record.seller_key || '').trim();
                if (sKey && myAssetStorageKeys.has(sKey)) return true;

                const ownerFields = [record.studio, record.creator, record.seller]
                    .map(v => String(v || '').trim().toLowerCase())
                    .filter(Boolean);
                return ownerFields.some(f => ownerIdentifiers.has(f));
            }

            const combinedAssets = [];
            const seenAssetKeys = new Set();

            try {
                const adminQueue = JSON.parse(localStorage.getItem('indofx_moderation_queue')) || [];
                adminQueue.forEach(aq => {
                    if (!belongsToCurrentSeller(aq)) return;
                    const uniq = String(aq.id || aq.title || '').trim().toLowerCase();
                    if (!uniq || seenAssetKeys.has(uniq)) return;
                    seenAssetKeys.add(uniq);
                    combinedAssets.push({
                        id: aq.id,
                        title: aq.title,
                        downloads: aq.downloads || aq.sales || '0'
                    });
                });
            } catch (e) {}

            myAssetStorageKeys.forEach(sKey => {
                try {
                    const parsed = JSON.parse(localStorage.getItem(sKey)) || [];
                    if (!Array.isArray(parsed)) return;
                    parsed.forEach(item => {
                        const uniq = String(item.id || item.title || '').trim().toLowerCase();
                        if (!uniq || seenAssetKeys.has(uniq)) return;
                        seenAssetKeys.add(uniq);
                        combinedAssets.push({
                            id: item.id,
                            title: item.title,
                            downloads: item.downloads || item.sales || '0'
                        });
                    });
                } catch (e) {}
            });

            sellerAssetsList = combinedAssets;

            const cleanKey = storeName.toLowerCase().replace(/[^a-z0-9]/g, '');
            const cleanUserName = defaultUserName.toLowerCase().replace(/[^a-z0-9]/g, '');
            const salesKeys = [
                'indofx_seller_sales_' + userKey,
                'indofx_seller_sales_' + cleanKey,
                'indofx_seller_sales_' + storeName,
                'indofx_seller_sales_' + cleanUserName,
                'indofx_seller_sales_' + defaultUserName
            ];

            let mergedSales = [];
            const seenInvoices = new Set();

            salesKeys.forEach(k => {
                try {
                    const list = JSON.parse(localStorage.getItem(k)) || [];
                    if (Array.isArray(list)) {
                        list.forEach(s => {
                            const invKey = (s.invoice_no || '') + '_' + (s.asset_title || '');
                            if (invKey !== '_' && !seenInvoices.has(invKey)) {
                                seenInvoices.add(invKey);
                                mergedSales.push(s);
                            }
                        });
                    }
                } catch (e) {}
            });

            const myTitles = new Set(sellerAssetsList.map(a => String(a.title || '').trim().toLowerCase()));
            const myIds = new Set(sellerAssetsList.map(a => String(a.id || '')));

            if (myTitles.size > 0 || myIds.size > 0) {
                Object.keys(localStorage).forEach(key => {
                    if (key.startsWith('indofx_transactions_')) {
                        try {
                            const txList = JSON.parse(localStorage.getItem(key)) || [];
                            txList.forEach(tx => {
                                if (Array.isArray(tx.items)) {
                                    tx.items.forEach(it => {
                                        const matchAsset = myTitles.has(String(it.title || '').trim().toLowerCase()) || myIds.has(String(it.id || ''));
                                        const invKey = (tx.invoice_no || '') + '_' + (it.title || '');
                                        if (matchAsset && !seenInvoices.has(invKey)) {
                                            seenInvoices.add(invKey);
                                            mergedSales.push({
                                                invoice_no: tx.invoice_no,
                                                asset_id: it.id,
                                                asset_title: it.title,
                                                price: parseFloat(it.price) || 0,
                                                payment_method: tx.payment_method || 'QRIS',
                                                date: tx.short_date || tx.date || 'Hari ini',
                                                buyer_name: tx.buyer_name || 'Pembeli IndoFX'
                                            });
                                        }
                                    });
                                }
                            });
                        } catch (e) {}
                    }
                });
            }

            allTransactions = mergedSales;
            updateSummaryCards();
            renderTransactions();
        }

        function updateSummaryCards() {
            const totalAssets = sellerAssetsList.length;
            const totalSold = allTransactions.length;

            let assetDownloadSum = 0;
            sellerAssetsList.forEach(a => {
                const count = parseInt(String(a.downloads || '0').replace(/[^0-9]/g, ''), 10) || 0;
                assetDownloadSum += count;
            });

            const totalDownloads = Math.max(totalSold, assetDownloadSum);

            document.getElementById('statTotalAssets').innerText = totalAssets.toLocaleString('id-ID');
            document.getElementById('statTotalSold').innerText = totalSold + 'x';
            document.getElementById('statTotalDownloads').innerText = totalDownloads + 'x';
        }

        function renderTransactions() {
            const tbody = document.getElementById('transactionsTableBody');
            const paginationBar = document.getElementById('sellerTrxPaginationBar');
            const paginationInfo = document.getElementById('sellerTrxPaginationInfo');
            const paginationBtns = document.getElementById('sellerTrxPaginationBtns');

            const keyword = document.getElementById('filterKeyword').value.toLowerCase().trim();
            const selectedDate = document.getElementById('filterDate').value;
            const paymentFilter = document.getElementById('filterPayment').value;

            const filtered = allTransactions.filter(item => {
                const matchKeyword = !keyword ||
                    (item.invoice_no && item.invoice_no.toLowerCase().includes(keyword)) ||
                    (item.asset_title && item.asset_title.toLowerCase().includes(keyword));

                let matchDate = true;
                if (selectedDate) {
                    const isoItemDate = normalizeDateToIso(item);
                    matchDate = isoItemDate === selectedDate;
                }

                let matchPayment = true;
                if (paymentFilter !== 'all') {
                    const payStr = (item.payment_method || '').toLowerCase();
                    if (paymentFilter === 'qris') matchPayment = payStr.includes('qris') || payStr.includes('gopay') || payStr.includes('shopee') || payStr.includes('ewallet');
                    if (paymentFilter === 'card') matchPayment = payStr.includes('kartu') || payStr.includes('card') || payStr.includes('visa');
                    if (paymentFilter === 'bank') matchPayment = payStr.includes('bank') || payStr.includes('virtual') || payStr.includes('bill') || payStr.includes('bca') || payStr.includes('mandiri');
                }

                return matchKeyword && matchDate && matchPayment;
            });

            const totalItems = filtered.length;
            const totalPages = Math.ceil(totalItems / itemsPerPage) || 1;

            if (currentPage > totalPages) currentPage = totalPages;
            if (currentPage < 1) currentPage = 1;

            if (totalItems === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-receipt fs-2 d-block mb-2 text-secondary"></i>
                            <h6 class="fw-bold mb-1">Belum Ada Transaksi Penjualan</h6>
                            <p class="small text-muted mb-0">Transaksi pembelian aset berbayar Anda oleh pengguna lain akan otomatis muncul di sini.</p>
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

            tbody.innerHTML = pageData.map((item, idx) => {
                const price = parseFloat(item.price) || 0;
                const safeInv = String(item.invoice_no || ('INV-' + (startIndex + idx + 1))).replace(/\\/g, '\\\\').replace(/'/g, "\\'");

                return `
                    <tr>
                        <td>
                            <a href="javascript:void(0)" onclick="printSingleTransaction('${safeInv}', ${startIndex + idx})" class="action-link fw-semibold">${escapeHtml(item.invoice_no)}</a>
                        </td>
                        <td class="fw-bold text-dark item-asset-title">${escapeHtml(item.asset_title)}</td>
                        <td class="text-secondary small">${escapeHtml(item.payment_method || 'QRIS/GoPay')}</td>
                        <td class="text-muted small">${escapeHtml(item.date || 'Hari ini')}</td>
                        <td>
                            <span class="badge-status-approved">Settlement</span>
                        </td>
                        <td class="fw-bold text-success-income">Rp${price.toLocaleString('id-ID')}</td>
                        <td class="text-center">
                            <button type="button" class="btn-print-single" onclick="printSingleTransaction('${safeInv}', ${startIndex + idx})" title="Cetak Bukti 1 Transaksi Ini">
                                <i class="bi bi-printer fs-5"></i>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');

            if (paginationInfo) {
                paginationInfo.innerText = `Menampilkan ${startIndex + 1}-${endIndex} dari ${totalItems} transaksi`;
            }
            renderTrxPaginationControls(totalPages, paginationBtns);
        }

        function renderTrxPaginationControls(totalPages, container) {
            if (!container) return;
            let html = `
                <button type="button" class="btn-page-seller" ${currentPage === 1 ? 'disabled' : ''} onclick="goToSellerTrxPage(${currentPage - 1})">
                    <i class="bi bi-chevron-left"></i>
                </button>
            `;

            for (let i = 1; i <= totalPages; i++) {
                html += `
                    <button type="button" class="btn-page-seller ${i === currentPage ? 'active' : ''}" onclick="goToSellerTrxPage(${i})">
                        ${i}
                    </button>
                `;
            }

            html += `
                <button type="button" class="btn-page-seller" ${currentPage === totalPages ? 'disabled' : ''} onclick="goToSellerTrxPage(${currentPage + 1})">
                    <i class="bi bi-chevron-right"></i>
                </button>
            `;

            container.innerHTML = html;
        }

        function goToSellerTrxPage(page) {
            currentPage = page;
            renderTransactions();
        }

        function printSingleTransaction(invoiceNo, fallbackIndex) {
            const trx = allTransactions.find(t => String(t.invoice_no) === String(invoiceNo)) ||
                allTransactions[fallbackIndex];
            if (!trx) return;

            const grossAmount = parseFloat(trx.price) || 0;
            const platformFee = Math.round(grossAmount * 0.1);
            const nettIncome = grossAmount - platformFee;
            const buyerName = trx.buyer_name || trx.buyer || 'Pembeli Terdaftar IndoFX';

            const printWin = window.open('', '_blank', 'width=760,height=640');
            if (!printWin) {
                alert('Pop-up diblokir browser. Izinkan pop-up untuk mencetak bukti transaksi.');
                return;
            }

            printWin.document.write(`
                <!DOCTYPE html>
                <html lang="id">
                <head>
                    <meta charset="UTF-8">
                    <title>Bukti Transaksi Penjualan - ${escapeHtml(trx.invoice_no)}</title>
                    <style>
                        * { box-sizing: border-box; }
                        body {
                            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
                            color: #2b2623;
                            margin: 0;
                            padding: 36px;
                            background: #ffffff;
                        }
                        .invoice-box {
                            max-width: 680px;
                            margin: 0 auto;
                            border: 1.5px solid #e5d9d0;
                            border-radius: 10px;
                            padding: 28px 32px;
                        }
                        .top-header {
                            display: flex;
                            justify-content: space-between;
                            align-items: flex-start;
                            border-bottom: 2px solid #ED6B1D;
                            padding-bottom: 16px;
                            margin-bottom: 22px;
                        }
                        .brand-title {
                            font-size: 22px;
                            font-weight: 800;
                            color: #ED6B1D;
                            margin: 0 0 4px 0;
                        }
                        .brand-sub {
                            font-size: 12px;
                            color: #7a685d;
                            margin: 0;
                        }
                        .inv-meta {
                            text-align: right;
                            font-size: 13px;
                        }
                        .inv-no {
                            font-weight: 800;
                            font-size: 15px;
                            color: #1a1a1a;
                        }
                        .status-pill {
                            display: inline-block;
                            margin-top: 6px;
                            padding: 3px 10px;
                            border-radius: 999px;
                            background: #dcfce7;
                            color: #15803d;
                            font-weight: 700;
                            font-size: 11px;
                        }
                        .info-grid {
                            display: flex;
                            justify-content: space-between;
                            gap: 20px;
                            margin-bottom: 22px;
                            font-size: 13px;
                        }
                        .info-col p { margin: 4px 0; }
                        .info-label { color: #7a685d; }
                        table {
                            width: 100%;
                            border-collapse: collapse;
                            margin-bottom: 18px;
                            font-size: 13px;
                        }
                        th {
                            background: #faf0e6;
                            color: #3c2a21;
                            font-weight: 700;
                            text-align: left;
                            padding: 10px 12px;
                            border: 1px solid #e5d9d0;
                        }
                        td {
                            padding: 12px;
                            border: 1px solid #e5d9d0;
                        }
                        .text-right { text-align: right; }
                        .summary-table {
                            width: 300px;
                            margin-left: auto;
                            font-size: 13px;
                        }
                        .summary-table td {
                            border: none;
                            padding: 5px 4px;
                        }
                        .summary-total td {
                            border-top: 1.5px solid #3c2a21;
                            padding-top: 8px;
                            font-weight: 800;
                            font-size: 15px;
                            color: #15803d;
                        }
                        .footer-note {
                            margin-top: 28px;
                            padding-top: 12px;
                            border-top: 1px dashed #d8c8bd;
                            font-size: 11px;
                            color: #7a685d;
                            text-align: center;
                        }
                        @media print {
                            body { padding: 0; }
                            .invoice-box { border: none; padding: 0; }
                        }
                    </style>
                </head>
                <body>
                    <div class="invoice-box">
                        <div class="top-header">
                            <div>
                                <h1 class="brand-title">IndoFX Marketplace</h1>
                                <p class="brand-sub">Bukti Transaksi Penjualan Aset Digital</p>
                            </div>
                            <div class="inv-meta">
                                <div class="inv-no">${escapeHtml(trx.invoice_no)}</div>
                                <div style="color:#7a685d; margin-top:2px;">${escapeHtml(trx.date || 'Hari ini')}</div>
                                <span class="status-pill">Midtrans Settlement</span>
                            </div>
                        </div>

                        <div class="info-grid">
                            <div class="info-col">
                                <p><span class="info-label">Penjual / Studio:</span> <strong>${escapeHtml(storeName)}</strong></p>
                                <p><span class="info-label">Pembeli:</span> <strong>${escapeHtml(buyerName)}</strong></p>
                            </div>
                            <div class="info-col" style="text-align: right;">
                                <p><span class="info-label">Metode Pembayaran:</span> <strong>${escapeHtml(trx.payment_method || 'QRIS')}</strong></p>
                                <p><span class="info-label">Mata Uang:</span> <strong>IDR (Rupiah)</strong></p>
                            </div>
                        </div>

                        <table>
                            <thead>
                                <tr>
                                    <th>Nama Aset Terjual</th>
                                    <th class="text-right" style="width: 170px;">Nominal Transaksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>${escapeHtml(trx.asset_title)}</strong></td>
                                    <td class="text-right">Rp ${grossAmount.toLocaleString('id-ID')}</td>
                                </tr>
                            </tbody>
                        </table>

                        <table class="summary-table">
                            <tr>
                                <td class="info-label">Harga Terjual (Gross)</td>
                                <td class="text-right">Rp ${grossAmount.toLocaleString('id-ID')}</td>
                            </tr>
                            <tr>
                                <td class="info-label">Fee Platform IndoFX (10%)</td>
                                <td class="text-right" style="color:#dc2626;">- Rp ${platformFee.toLocaleString('id-ID')}</td>
                            </tr>
                            <tr class="summary-total">
                                <td>Pendapatan Bersih Penjual</td>
                                <td class="text-right">Rp ${nettIncome.toLocaleString('id-ID')}</td>
                            </tr>
                        </table>

                        <div class="footer-note">
                            Dokumen ini dicetak secara otomatis dari Dashboard Penjual IndoFX &bull; helpdesk@indofx.com
                        </div>
                    </div>
                    <script>
                        window.onload = function() {
                            window.focus();
                            window.print();
                        };
                    <\/script>
                </body>
                </html>
            `);
            printWin.document.close();
        }
    </script>
</body>

</html>