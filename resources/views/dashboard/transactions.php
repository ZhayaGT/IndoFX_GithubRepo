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
</head>

<body class="dashboard-body">

    <!-- 1. Header Navbar Oranye Dashboard -->
    <nav class="navbar navbar-orange sticky-top">
        <div class="container-fluid px-4 d-flex justify-content-between align-items-center">
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2L20.66 7V17L12 22L3.34 17V7L12 2Z" fill="#ED6B1D" stroke="#1A1A1A" stroke-width="1.8" stroke-linejoin="round" />
                    <path d="M12 2L20.66 7L12 12L3.34 7L12 2Z" fill="#FDBA74" stroke="#1A1A1A" stroke-width="1.5" stroke-linejoin="round" />
                    <path d="M12 12V22" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L20.66 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L3.34 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 4.5L16.5 7L12 9.5L7.5 7L12 4.5Z" fill="#FED7AA" stroke="#1A1A1A" stroke-width="1" stroke-linejoin="round" />
                </svg>
                <span class="brand-text">IndoFX</span>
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
    <script src="/assets/js/indofx-utils.js"></script>

    <script>
        const storeName = <?= json_encode($storeName ?? $userName, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const allTransactions = <?= json_encode($transactions ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        const sellerAssets = <?= json_encode($sellerAssets ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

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
            // 1. Nama Toko & Inisial
            document.getElementById('navDashStoreName').innerText = storeName.toUpperCase();
            const words = storeName.trim().split(/\s+/);
            let inits = '';
            words.slice(0, 2).forEach(w => inits += w.charAt(0).toUpperCase());
            document.getElementById('navDashAvatar').innerText = inits || 'AS';

            // 2. Render Stat & Tabel dari Database
            updateSummaryCards(allTransactions);
            renderTransactions();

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

        });

        function updateSummaryCards() {
            const totalDownloads = sellerAssets.reduce((sum, item) => sum + (Number(item.download_count) || 0), 0);
            document.getElementById('statTotalAssets').innerText = sellerAssets.length.toLocaleString('id-ID');
            document.getElementById('statTotalSold').innerText = allTransactions.length + 'x';
            document.getElementById('statTotalDownloads').innerText = totalDownloads.toLocaleString('id-ID') + 'x';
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

            // Simpan hasil filter ke variabel global agar mudah diambil saat cetak
            window.currentFilteredTransactions = filtered;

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
                            <a href="javascript:void(0)" onclick="printInvoice(${startIndex + idx})" class="action-link fw-semibold">${esc(item.invoice_no)}</a>
                        </td>
                        <td class="fw-bold text-dark item-asset-title">${esc(item.asset_title)}</td>
                        <td class="text-secondary small">${esc(item.payment_method || 'QRIS')}</td>
                        <td class="text-muted small">${esc(item.date || 'Hari ini')}</td>
                        <td>
                            <span class="badge-status-approved">Settlement</span>
                        </td>
                        <td class="fw-bold text-success-income">Rp${price.toLocaleString('id-ID')}</td>
                        <td class="text-center">
                            <a href="javascript:void(0)" onclick="printInvoice(${startIndex + idx})" class="text-dark print-btn-icon" title="Cetak Bukti Transaksi">
                                <i class="bi bi-printer fs-5"></i>
                            </a>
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

        function printInvoice(idx) {
            const item = (window.currentFilteredTransactions || [])[idx];
            if (!item) return;

            const priceFormatted = 'Rp ' + (parseFloat(item.price) || 0).toLocaleString('id-ID');
            const buyerInfo = item.buyer_email && item.buyer_email !== '-'
                ? `${item.buyer_name} (${item.buyer_email})`
                : (item.buyer_name || 'Pembeli IndoFX');

            const printWin = window.open('', '_blank', 'width=800,height=900');
            if (!printWin) {
                alert('Izinkan pop-up untuk mencetak bukti transaksi.');
                return;
            }
            printWin.document.write(`
                <!DOCTYPE html>
                <html lang="id">
                <head>
                    <meta charset="UTF-8">
                    <title>Invoice - ${esc(item.invoice_no)}</title>
                    <style>
                        body { font-family: Arial, Helvetica, sans-serif; color: #222; padding: 36px 44px; margin: 0; }
                        .inv-title { color: #ED6B1D; font-size: 20px; font-weight: 800; margin: 0 0 6px 0; }
                        .inv-meta { font-size: 13px; margin: 2px 0; color: #333; }
                        .inv-divider { border: none; border-top: 2px solid #ED6B1D; margin: 16px 0 22px 0; }
                        .inv-info p { font-size: 13.5px; margin: 10px 0; }
                        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 13.5px; }
                        th, td { border: 1px solid #ddd; padding: 10px 12px; }
                        th { background-color: #f8f9fa; text-align: left; font-weight: 700; }
                        th.text-right, td.text-right { text-align: right; }
                        .inv-total { text-align: right; font-size: 14.5px; font-weight: 700; margin-top: 14px; }
                    </style>
                </head>
                <body>
                    <h1 class="inv-title">INDOFX MARKETPLACE - INVOICE</h1>
                    <p class="inv-meta">No. Order: <strong>${esc(item.invoice_no)}</strong></p>
                    <p class="inv-meta">Tanggal: ${esc(item.date)}</p>

                    <hr class="inv-divider">

                    <div class="inv-info">
                        <p><strong>Pembeli:</strong> ${esc(buyerInfo)}</p>
                        <p><strong>Penjual:</strong> ${esc(storeName)}</p>
                        <p><strong>Metode Pembayaran:</strong> ${esc(item.payment_method || 'QRIS')} (Ref: ${esc(item.midtrans_ref || '-')})</p>
                        <p><strong>Status:</strong> Settlement</p>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>Item Aset</th>
                                <th class="text-right">Harga</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>${esc(item.asset_title)}</td>
                                <td class="text-right">${priceFormatted}</td>
                            </tr>
                        </tbody>
                    </table>

                    <div class="inv-total">Total Bayar: ${priceFormatted}</div>

                    <script>
                        window.onload = function() {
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
