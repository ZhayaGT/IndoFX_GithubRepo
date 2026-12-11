<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

$storeName    = (string) ($storeName ?? $_SESSION['store_name'] ?? $_SESSION['name'] ?? 'Penjual');
$transactions = $transactions ?? [];
$stats        = $stats ?? [
    'total_assets'    => 0,
    'total_sold'      => count($transactions),
    'total_downloads' => 0,
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi Penjualan - IndoFX</title>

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

            <div class="mb-4">
                <h2 class="dash-page-title mb-1">Riwayat Transaksi Penjualan</h2>
                <p class="text-muted small m-0">Daftar seluruh transaksi pembelian aset Anda oleh pembeli lokal.</p>
            </div>

            <!-- 3 Stat Cards Sesuai Desain Figma -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-4">
                    <div class="stat-card stat-card-stripe stripe-green trx-stat-card-figma h-100">
                        <span class="stat-card-title d-block">Total Aset</span>
                        <div class="stat-card-value text-stat-green mb-0"><?= (int) ($stats['total_assets'] ?? 0) ?></div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="stat-card stat-card-stripe stripe-blue trx-stat-card-figma h-100">
                        <span class="stat-card-title d-block">Aset Terjual</span>
                        <div class="stat-card-value text-stat-blue mb-0"><?= (int) ($stats['total_sold'] ?? 0) ?>x</div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="stat-card stat-card-stripe stripe-yellow trx-stat-card-figma h-100">
                        <span class="stat-card-title d-block">Total Unduhan</span>
                        <div class="stat-card-value text-stat-yellow mb-0"><?= (int) ($stats['total_downloads'] ?? 0) ?>x</div>
                    </div>
                </div>
            </div>

            <!-- Bar Filter Transaksi -->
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
                        <button class="btn btn-filter-submit w-100" type="button" id="btnApplyFilter" aria-label="Cari Transaksi">
                            <i class="bi bi-search"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tabel Riwayat Transaksi -->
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
        const storeName       = <?= json_encode($storeName, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
        const allTransactions = <?= json_encode($transactions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;

        const itemsPerPage = 6;
        let currentPage    = 1;
        let filteredList   = [];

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
            return '';
        }

        document.addEventListener('DOMContentLoaded', function() {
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

        function renderTransactions() {
            const tbody          = document.getElementById('transactionsTableBody');
            const paginationBar  = document.getElementById('sellerTrxPaginationBar');
            const paginationInfo = document.getElementById('sellerTrxPaginationInfo');
            const paginationBtns = document.getElementById('sellerTrxPaginationBtns');

            const keyword       = document.getElementById('filterKeyword').value.toLowerCase().trim();
            const selectedDate  = document.getElementById('filterDate').value;
            const paymentFilter = document.getElementById('filterPayment').value;

            filteredList = allTransactions.filter(item => {
                const matchKeyword = !keyword ||
                    String(item.invoice_no || '').toLowerCase().includes(keyword) ||
                    String(item.asset_title || '').toLowerCase().includes(keyword);

                const matchDate = !selectedDate || normalizeDateToIso(item) === selectedDate;

                let matchPayment = true;
                if (paymentFilter !== 'all') {
                    const payStr = String(item.payment_method || '').toLowerCase();
                    if (paymentFilter === 'qris') {
                        matchPayment = payStr.includes('qris') || payStr.includes('gopay') || payStr.includes('shopee') || payStr.includes('ewallet') || payStr.includes('dana') || payStr.includes('ovo');
                    } else if (paymentFilter === 'card') {
                        matchPayment = payStr.includes('kartu') || payStr.includes('card') || payStr.includes('credit') || payStr.includes('visa');
                    } else if (paymentFilter === 'bank') {
                        matchPayment = payStr.includes('bank') || payStr.includes('virtual') || payStr.includes('va') || payStr.includes('bill') || payStr.includes('bca') || payStr.includes('mandiri') || payStr.includes('bni') || payStr.includes('bri');
                    }
                }

                return matchKeyword && matchDate && matchPayment;
            });

            const totalItems = filteredList.length;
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
            const endIndex   = Math.min(startIndex + itemsPerPage, totalItems);
            const pageData   = filteredList.slice(startIndex, endIndex);

            tbody.innerHTML = pageData.map((item, idx) => {
                const globalIdx = startIndex + idx;
                const netAmount = Number(item.net_price ?? item.price ?? 0);

                return `
                    <tr>
                        <td class="text-nowrap">
                            <button type="button" onclick="printInvoice(${globalIdx})" class="btn btn-link p-0 action-link fw-semibold text-decoration-underline">
                                ${escapeHtml(item.invoice_no)}
                            </button>
                        </td>
                        <td class="fw-bold text-dark item-asset-title">${escapeHtml(item.asset_title)}</td>
                        <td class="text-secondary small text-nowrap">${escapeHtml(item.payment_method || 'QRIS')}</td>
                        <td class="text-muted small text-nowrap">${escapeHtml(item.date || '-')}</td>
                        <td>
                            <span class="badge-status-approved">Settlement</span>
                        </td>
                        <td class="fw-bold text-success-income text-nowrap">Rp${netAmount.toLocaleString('id-ID')}</td>
                        <td class="text-center">
                            <button type="button" onclick="printInvoice(${globalIdx})" class="btn btn-link p-0 text-dark print-btn-icon" title="Cetak Bukti Transaksi">
                                <i class="bi bi-printer fs-5"></i>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');

            if (paginationInfo) {
                paginationInfo.textContent = `Menampilkan ${startIndex + 1}-${endIndex} dari ${totalItems} transaksi`;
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

        function printInvoice(globalIdx) {
            const item = filteredList[globalIdx];
            if (!item) return;

            const grossPrice    = Number(item.price || 0);
            const netPrice      = Number(item.net_price ?? grossPrice);
            const feeAmount     = Math.max(0, grossPrice - netPrice);
            const commPercent   = Number(item.commission_percent ?? 15);
            const buyerNameSafe = escapeHtml(item.buyer_name || 'Pembeli IndoFX');
            const buyerEmailStr = item.buyer_email && item.buyer_email !== '-' ? ` (${escapeHtml(item.buyer_email)})` : '';

            const printWin = window.open('', '_blank', 'width=800,height=900');
            if (!printWin) {
                alert('Pop-up diblokir browser. Izinkan pop-up untuk mencetak bukti transaksi.');
                return;
            }

            printWin.document.write(`
                <!DOCTYPE html>
                <html lang="id">
                <head>
                    <meta charset="UTF-8">
                    <title>Invoice - ${escapeHtml(item.invoice_no)}</title>
                    <style>
                        body { font-family: 'Inter', Arial, sans-serif; color: #222; padding: 36px 44px; margin: 0; }
                        .inv-title { color: #ED6B1D; font-size: 20px; font-weight: 800; margin: 0 0 6px 0; }
                        .inv-meta { font-size: 13px; margin: 2px 0; color: #333; }
                        .inv-divider { border: none; border-top: 2px solid #ED6B1D; margin: 16px 0 22px 0; }
                        .inv-info p { font-size: 13.5px; margin: 8px 0; }
                        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 13.5px; }
                        th, td { border: 1px solid #ddd; padding: 10px 12px; }
                        th { background-color: #f8f9fa; text-align: left; font-weight: 700; }
                        th.text-right, td.text-right { text-align: right; }
                        .summary { width: 320px; margin-left: auto; margin-top: 14px; font-size: 13.5px; }
                        .summary td { border: none; padding: 5px 4px; }
                        .summary tr.total td { border-top: 1.5px solid #222; font-weight: 800; color: #15803d; padding-top: 8px; }
                    </style>
                </head>
                <body>
                    <h1 class="inv-title">INDOFX MARKETPLACE - BUKTI PENJUALAN</h1>
                    <p class="inv-meta">No. Invoice: <strong>${escapeHtml(item.invoice_no)}</strong></p>
                    <p class="inv-meta">Tanggal: ${escapeHtml(item.date)}</p>

                    <hr class="inv-divider">

                    <div class="inv-info">
                        <p><strong>Pembeli:</strong> ${buyerNameSafe}${buyerEmailStr}</p>
                        <p><strong>Penjual / Toko:</strong> ${escapeHtml(storeName)}</p>
                        <p><strong>Metode Pembayaran:</strong> ${escapeHtml(item.payment_method || 'QRIS')} (Ref: ${escapeHtml(item.midtrans_ref || '-')})</p>
                        <p><strong>Status:</strong> Settlement</p>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>Item Aset</th>
                                <th class="text-right">Harga Jual</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>${escapeHtml(item.asset_title)}</td>
                                <td class="text-right">Rp ${grossPrice.toLocaleString('id-ID')}</td>
                            </tr>
                        </tbody>
                    </table>

                    <table class="summary">
                        <tr>
                            <td>Harga Jual (Gross)</td>
                            <td class="text-right">Rp ${grossPrice.toLocaleString('id-ID')}</td>
                        </tr>
                        <tr>
                            <td>Komisi Platform (${commPercent}%)</td>
                            <td class="text-right" style="color:#dc2626;">- Rp ${feeAmount.toLocaleString('id-ID')}</td>
                        </tr>
                        <tr class="total">
                            <td>Pendapatan Bersih Penjual</td>
                            <td class="text-right">Rp ${netPrice.toLocaleString('id-ID')}</td>
                        </tr>
                    </table>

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