<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

$userName  = (string) ($_SESSION['name'] ?? $_SESSION['user_name'] ?? 'Pengguna');
$userEmail = (string) ($_SESSION['email'] ?? '');

/**
 * Konversi timestamp/tanggal transaksi dari UTC ke WIB (Asia/Jakarta)
 */
function formatInvoiceDateToWib(array $tx): array
{
    $bulanId = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];

    $mapIndoToEng = [
        'Januari' => 'January', 'Februari' => 'February', 'Maret' => 'March',
        'April' => 'April', 'Mei' => 'May', 'Juni' => 'June',
        'Juli' => 'July', 'Agustus' => 'August', 'September' => 'September',
        'Oktober' => 'October', 'November' => 'November', 'Desember' => 'December',
        'Agu' => 'Aug', 'Ags' => 'Aug', 'Okt' => 'Oct', 'Des' => 'Dec',
    ];

    $rawCandidates = [
        $tx['paid_at'] ?? null,
        $tx['transaction_time'] ?? null,
        $tx['created_at'] ?? null,
        $tx['full_date'] ?? null,
        $tx['date'] ?? null,
        $tx['short_date'] ?? null,
    ];

    $rawValue = '';
    foreach ($rawCandidates as $candidate) {
        if (is_string($candidate) && trim($candidate) !== '' && trim($candidate) !== '-') {
            $rawValue = trim($candidate);
            break;
        }
    }

    if ($rawValue === '') {
        return $tx;
    }

    $hasTime    = (strpos($rawValue, ':') !== false);
    $normalized = str_ireplace('WIB', '+07:00', $rawValue);
    $normalized = strtr($normalized, $mapIndoToEng);

    try {
        $dt = new DateTime($normalized, new DateTimeZone('UTC'));
        $dt->setTimezone(new DateTimeZone('Asia/Jakarta'));

        $day   = $dt->format('d');
        $month = $bulanId[(int) $dt->format('n')] ?? $dt->format('M');
        $year  = $dt->format('Y');

        $tx['short_date'] = "{$day} {$month} {$year}";
        if ($hasTime) {
            $time            = $dt->format('H:i');
            $tx['full_date'] = "{$day} {$month} {$year}, {$time} WIB";
            $tx['date']      = $tx['full_date'];
        } else {
            $tx['full_date'] = str_ireplace('UTC', 'WIB', $tx['short_date']);
            $tx['date']      = $tx['short_date'];
        }
    } catch (Throwable $e) {
        if (!empty($tx['full_date'])) {
            $tx['full_date'] = str_ireplace('UTC', 'WIB', (string) $tx['full_date']);
        }
        if (!empty($tx['date'])) {
            $tx['date'] = str_ireplace('UTC', 'WIB', (string) $tx['date']);
        }
    }

    return $tx;
}

$formattedTransactions = array_map('formatInvoiceDateToWib', is_array($transactions ?? null) ? $transactions : []);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi - IndoFX</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">

    <style>
        body {
            background-color: var(--indofx-cream-bg, #FAF0E6);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: 'Inter', sans-serif;
            color: #1A1A1A;
        }

        .page-title {
            font-size: 1.95rem;
            font-weight: 800;
            color: #1A1A1A;
            margin-bottom: 22px;
        }

        /* Tabel Riwayat Sesuai Figma */
        .table-custom-container {
            background-color: #ffffff;
            border: 1px solid #DFD5CC;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 3px 12px rgba(43, 33, 41, 0.04);
        }

        .table-custom {
            margin-bottom: 0;
            width: 100%;
            border-collapse: collapse;
        }

        .table-custom thead th {
            background-color: #F3F4F6;
            font-size: 0.82rem;
            font-weight: 700;
            color: #4B5563;
            padding: 14px 16px;
            border-bottom: 1px solid #E5E7EB;
            white-space: nowrap;
        }

        .table-custom tbody td {
            padding: 16px;
            font-size: 0.85rem;
            vertical-align: middle;
            border-bottom: 1px solid #F1EAE4;
            color: #1F2937;
        }

        .table-custom tbody tr:last-child td {
            border-bottom: none;
        }

        .table-custom tbody tr.tx-row-active {
            background-color: #FDF7F2;
        }

        .badge-status-berhasil {
            background-color: #1B7F3A;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.72rem;
            padding: 4px 14px;
            border-radius: 999px;
            display: inline-block;
            white-space: nowrap;
        }

        .badge-status-tertunda {
            background-color: #D97706;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.72rem;
            padding: 4px 14px;
            border-radius: 999px;
            display: inline-block;
            white-space: nowrap;
        }

        .badge-status-gagal {
            background-color: #A3161C;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.72rem;
            padding: 4px 14px;
            border-radius: 999px;
            display: inline-block;
            white-space: nowrap;
        }

        .btn-view-invoice {
            color: #0D6EFD;
            font-weight: 700;
            text-decoration: underline;
            text-underline-offset: 2px;
            cursor: pointer;
            font-size: 0.84rem;
            white-space: nowrap;
        }

        .btn-view-invoice:hover {
            color: #0A58CA;
        }

        /* Pagination IndoFX */
        .pagination-bar-wrapper {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            padding: 12px 16px;
            background-color: #FAF7F4;
            border-top: 1px solid #EFE4DC;
        }

        .pagination-info-text {
            font-size: 0.8rem;
            color: #736B66;
            font-weight: 500;
        }

        .pagination-controls {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            flex-wrap: wrap;
        }

        .page-btn-ifx {
            min-width: 32px;
            height: 32px;
            padding: 0 9px;
            border-radius: 6px;
            border: 1px solid #D9C8BC;
            background-color: #ffffff;
            color: #3C2A21;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .page-btn-ifx:hover:not(:disabled):not(.active) {
            border-color: #ED6B1D;
            color: #ED6B1D;
            background-color: #FFF8F3;
        }

        .page-btn-ifx.active {
            background-color: #ED6B1D;
            border-color: #ED6B1D;
            color: #ffffff;
            font-weight: 700;
        }

        .page-btn-ifx:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        .page-ellipsis-ifx {
            padding: 0 4px;
            font-size: 0.82rem;
            color: #8C827B;
            user-select: none;
        }

        /* Kartu Preview Invoice Kanan Sesuai Figma */
        .invoice-preview-card {
            background-color: #ffffff;
            border: 1px solid #DFD5CC;
            border-radius: 10px;
            padding: 26px;
            box-shadow: 0 4px 14px rgba(43, 33, 41, 0.05);
            position: sticky;
            top: 90px;
        }

        .invoice-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .invoice-card-title {
            font-size: 1.3rem;
            font-weight: 800;
            color: #1A1A1A;
            margin: 0;
        }

        .invoice-no-text {
            font-size: 0.96rem;
            font-weight: 800;
            color: #1A1A1A;
            margin-bottom: 2px;
        }

        .invoice-date-text {
            font-size: 0.8rem;
            color: #736B66;
            margin-bottom: 18px;
            padding-bottom: 16px;
            border-bottom: 1px solid #EFE4DC;
        }

        .invoice-section-label {
            font-size: 0.7rem;
            font-weight: 700;
            color: #8C827B;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            margin-bottom: 3px;
        }

        .invoice-section-value {
            font-size: 0.92rem;
            font-weight: 700;
            color: #1A1A1A;
            margin-bottom: 2px;
        }

        .invoice-section-sub {
            font-size: 0.8rem;
            color: #736B66;
            margin-bottom: 14px;
        }

        .invoice-meta-divider {
            border: none;
            border-top: 1px solid #EFE4DC;
            margin: 16px 0;
        }

        .invoice-items-table {
            width: 100%;
            margin-bottom: 12px;
        }

        .invoice-items-table th {
            font-size: 0.78rem;
            font-weight: 600;
            color: #736B66;
            padding-bottom: 8px;
        }

        .invoice-items-table td {
            font-size: 0.86rem;
            color: #1A1A1A;
            padding: 6px 0;
            vertical-align: top;
        }

        .invoice-total-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #EFE4DC;
            padding-top: 16px;
            margin-top: 10px;
            margin-bottom: 22px;
        }

        .invoice-total-label {
            font-size: 0.94rem;
            font-weight: 700;
            color: #1A1A1A;
        }

        .invoice-total-amount {
            font-size: 1.2rem;
            font-weight: 800;
            color: #0D6EFD;
        }

        .btn-print-invoice {
            background-color: #000000;
            color: #ffffff !important;
            font-weight: 700;
            font-size: 0.88rem;
            padding: 11px;
            border-radius: 8px;
            width: 100%;
            text-align: center;
            border: none;
            display: block;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .btn-print-invoice:hover {
            background-color: #222222;
        }

        .empty-history-box {
            padding: 60px 20px;
            text-align: center;
            color: #736B66;
        }

        @media print {
            nav,
            .navbar,
            .navbar-orange,
            .page-title,
            .col-lg-7,
            .table-custom-container,
            .pagination-bar-wrapper,
            .btn-print-invoice,
            footer,
            .footer-main {
                display: none !important;
            }

            body {
                background-color: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            main {
                padding: 0 !important;
            }

            .container,
            .container-figma {
                max-width: 100% !important;
                width: 100% !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .row {
                display: block !important;
                margin: 0 !important;
            }

            .col-lg-5 {
                width: 100% !important;
                max-width: 100% !important;
                padding: 0 !important;
            }

            .invoice-preview-card {
                border: 1.5px solid #2B2129 !important;
                box-shadow: none !important;
                position: static !important;
                width: 100% !important;
                max-width: 580px !important;
                margin: 20px auto !important;
                padding: 28px !important;
                border-radius: 8px !important;
                page-break-inside: avoid;
            }

            .badge-status-berhasil,
            .badge-status-tertunda,
            .badge-status-gagal {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            @page {
                size: portrait;
                margin: 12mm;
            }
        }
    </style>
</head>

<body>

    <!-- Header Navbar -->
    <nav class="navbar navbar-orange sticky-top">
        <div class="container-figma d-flex justify-content-between align-items-center w-100">
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                    <path d="M12 2L20.66 7V17L12 22L3.34 17V7L12 2Z" fill="#ED6B1D" stroke="#1A1A1A" stroke-width="1.8" stroke-linejoin="round" />
                    <path d="M12 2L20.66 7L12 12L3.34 7L12 2Z" fill="#FDBA74" stroke="#1A1A1A" stroke-width="1.5" stroke-linejoin="round" />
                    <path d="M12 12V22" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L20.66 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L3.34 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 4.5L16.5 7L12 9.5L7.5 7L12 4.5Z" fill="#FED7AA" stroke="#1A1A1A" stroke-width="1" stroke-linejoin="round" />
                </svg>
                <span class="brand-text text-white fw-bold">IndoFX</span>
            </a>

            <div class="d-flex align-items-center gap-3">
                <?php
                $authPartial = BASE_PATH . '/resources/views/partials/navbar-auth.php';
                if (file_exists($authPartial)) {
                    require $authPartial;
                }
                ?>
            </div>
        </div>
    </nav>

    <!-- Konten Riwayat Transaksi -->
    <main class="flex-grow-1 py-5">
        <div class="container-figma">
            <h1 class="page-title">Riwayat Transaksi</h1>

            <div class="row g-4 align-items-start">
                <div class="col-12 col-lg-7">
                    <div class="table-custom-container">
                        <div class="table-responsive">
                            <table class="table-custom">
                                <thead>
                                    <tr>
                                        <th>No. Invoice</th>
                                        <th>Nama Aset</th>
                                        <th>Tanggal</th>
                                        <th>Total</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="transactionTableBody"></tbody>
                            </table>
                        </div>
                        <div id="invoicePaginationWrapper"></div>
                    </div>
                </div>

                <div class="col-12 col-lg-5">
                    <div class="invoice-preview-card" id="invoiceCard" style="display: none;">
                        <div class="invoice-card-header">
                            <h4 class="invoice-card-title">INVOICE</h4>
                            <span class="badge-status-tertunda" id="invBadgeStatus">Tertunda</span>
                        </div>
                        <div class="invoice-no-text" id="invNoText">-</div>
                        <div class="invoice-date-text" id="invDateText">Tanggal: -</div>

                        <div class="invoice-section-label">PEMBELI</div>
                        <div class="invoice-section-value" id="invBuyerName"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="invoice-section-sub" id="invBuyerEmail"><?= htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8') ?></div>

                        <div class="invoice-section-label">METODE PEMBAYARAN</div>
                        <div class="invoice-section-value" id="invPaymentMethod">-</div>

                        <hr class="invoice-meta-divider">

                        <table class="invoice-items-table">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th class="text-end">Harga</th>
                                </tr>
                            </thead>
                            <tbody id="invItemsList"></tbody>
                        </table>

                        <div class="invoice-total-row">
                            <span class="invoice-total-label">Total Pembayaran</span>
                            <span class="invoice-total-amount" id="invTotalText">Rp0</span>
                        </div>

                        <button type="button" class="btn-print-invoice" onclick="printInvoice()">
                            Cetak Invoice
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer-main mt-auto">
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
        const userTransactions = <?= json_encode($formattedTransactions, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
        const targetOrderId = <?= json_encode(isset($_GET['order_id']) ? (string) $_GET['order_id'] : null, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
        const defaultBuyerName = <?= json_encode($userName, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
        const defaultBuyerEmail = <?= json_encode($userEmail, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;

        const INVOICE_PER_PAGE = 8;
        let currentInvoicePage = 1;
        let selectedInvoiceIndex = 0;

        function escapeHtml(text) {
            return String(text === null || text === undefined ? '' : text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function ensureWibLabel(dateStr) {
            return String(dateStr || '-').replace(/\bUTC\b/gi, 'WIB');
        }

        function normalizeStatus(rawStatus) {
            const s = String(rawStatus || '').trim().toLowerCase();
            if (['berhasil', 'settlement', 'capture', 'paid', 'success'].includes(s)) {
                return { label: 'Berhasil', cls: 'badge-status-berhasil' };
            }
            if (['gagal', 'expire', 'expired', 'cancel', 'cancelled', 'deny', 'failure', 'failed'].includes(s)) {
                return { label: 'Gagal', cls: 'badge-status-gagal' };
            }
            return { label: 'Tertunda', cls: 'badge-status-tertunda' };
        }

        function formatRupiah(amount) {
            const num = Math.round(Number(amount) || 0);
            return num > 0 ? ('Rp' + num.toLocaleString('id-ID')) : 'Gratis';
        }

        function buildPageNumbers(currentPage, totalPages) {
            const pages = [];
            if (totalPages <= 7) {
                for (let i = 1; i <= totalPages; i++) pages.push(i);
                return pages;
            }

            pages.push(1);
            if (currentPage > 3) pages.push('...');

            const start = Math.max(2, currentPage - 1);
            const end = Math.min(totalPages - 1, currentPage + 1);
            for (let i = start; i <= end; i++) pages.push(i);

            if (currentPage < totalPages - 2) pages.push('...');
            pages.push(totalPages);
            return pages;
        }

        function renderInvoicePage(page) {
            const tbody = document.getElementById('transactionTableBody');
            const paginationWrapper = document.getElementById('invoicePaginationWrapper');
            const totalItems = userTransactions.length;
            const totalPages = Math.max(1, Math.ceil(totalItems / INVOICE_PER_PAGE));

            currentInvoicePage = Math.min(Math.max(1, page), totalPages);
            const startIdx = (currentInvoicePage - 1) * INVOICE_PER_PAGE;
            const endIdx = Math.min(startIdx + INVOICE_PER_PAGE, totalItems);
            const slice = userTransactions.slice(startIdx, endIdx);

            tbody.innerHTML = slice.map((tx, localIdx) => {
                const globalIdx = startIdx + localIdx;
                const items = Array.isArray(tx.items) ? tx.items : [];
                const firstItemTitle = items.length > 0 ? (items[0].title || 'Aset Visual IndoFX') : (tx.asset_title || 'Aset Visual IndoFX');
                const moreCount = items.length > 1 ? ` (+${items.length - 1} aset lainnya)` : '';
                const statusObj = normalizeStatus(tx.status);
                const isActive = globalIdx === selectedInvoiceIndex ? 'tx-row-active' : '';

                return `
                    <tr id="txRow_${globalIdx}" class="${isActive}">
                        <td><strong>${escapeHtml(tx.invoice_no || '-')}</strong></td>
                        <td>${escapeHtml(firstItemTitle + moreCount)}</td>
                        <td class="text-nowrap">${escapeHtml(ensureWibLabel(tx.short_date || tx.date || '-'))}</td>
                        <td class="text-nowrap"><strong>${escapeHtml(formatRupiah(tx.total))}</strong></td>
                        <td><span class="${statusObj.cls}">${statusObj.label}</span></td>
                        <td>
                            <a href="javascript:void(0)" class="btn-view-invoice" onclick="selectInvoice(${globalIdx})">
                                Lihat Invoice
                            </a>
                        </td>
                    </tr>
                `;
            }).join('');

            if (totalPages <= 1) {
                paginationWrapper.innerHTML = `
                    <div class="pagination-bar-wrapper">
                        <span class="pagination-info-text">Menampilkan ${startIdx + 1}–${endIdx} dari ${totalItems} transaksi</span>
                    </div>
                `;
                return;
            }

            const pageNumbers = buildPageNumbers(currentInvoicePage, totalPages);
            const buttonsHtml = pageNumbers.map(p => {
                if (p === '...') {
                    return `<span class="page-ellipsis-ifx">...</span>`;
                }
                const activeCls = p === currentInvoicePage ? 'active' : '';
                return `<button type="button" class="page-btn-ifx ${activeCls}" onclick="goToInvoicePage(${p})">${p}</button>`;
            }).join('');

            paginationWrapper.innerHTML = `
                <div class="pagination-bar-wrapper">
                    <span class="pagination-info-text">Menampilkan ${startIdx + 1}–${endIdx} dari ${totalItems} transaksi</span>
                    <div class="pagination-controls" aria-label="Navigasi Halaman Transaksi">
                        <button type="button" class="page-btn-ifx" ${currentInvoicePage === 1 ? 'disabled' : ''} onclick="goToInvoicePage(${currentInvoicePage - 1})" title="Sebelumnya">
                            <i class="bi bi-chevron-left"></i>
                        </button>
                        ${buttonsHtml}
                        <button type="button" class="page-btn-ifx" ${currentInvoicePage === totalPages ? 'disabled' : ''} onclick="goToInvoicePage(${currentInvoicePage + 1})" title="Berikutnya">
                            <i class="bi bi-chevron-right"></i>
                        </button>
                    </div>
                </div>
            `;
        }

        function goToInvoicePage(page) {
            const totalPages = Math.max(1, Math.ceil(userTransactions.length / INVOICE_PER_PAGE));
            const nextPage = Math.min(Math.max(1, page), totalPages);
            const firstIdxOnPage = (nextPage - 1) * INVOICE_PER_PAGE;

            currentInvoicePage = nextPage;
            renderInvoicePage(currentInvoicePage);
            if (userTransactions[firstIdxOnPage]) {
                selectInvoice(firstIdxOnPage);
            }
        }

        function loadTransactions() {
            const tbody = document.getElementById('transactionTableBody');
            const paginationWrapper = document.getElementById('invoicePaginationWrapper');
            const card = document.getElementById('invoiceCard');

            if (!Array.isArray(userTransactions) || userTransactions.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="empty-history-box">
                            <i class="bi bi-receipt text-secondary fs-1 d-block mb-2"></i>
                            <h6 class="fw-bold text-dark mb-1">Belum Ada Riwayat Transaksi</h6>
                            <p class="small text-muted mb-0">Transaksi pembelian aset berbayar Anda akan tercatat secara otomatis di sini.</p>
                        </td>
                    </tr>
                `;
                if (paginationWrapper) paginationWrapper.innerHTML = '';
                if (card) card.style.display = 'none';
                return;
            }

            if (card) card.style.display = 'block';

            let defaultIndex = 0;
            if (targetOrderId) {
                const foundIndex = userTransactions.findIndex(tx => String(tx.invoice_no) === String(targetOrderId));
                if (foundIndex !== -1) defaultIndex = foundIndex;
            }

            selectedInvoiceIndex = defaultIndex;
            currentInvoicePage = Math.floor(defaultIndex / INVOICE_PER_PAGE) + 1;

            renderInvoicePage(currentInvoicePage);
            selectInvoice(defaultIndex);
        }

        function selectInvoice(index) {
            const tx = userTransactions[index];
            if (!tx) return;

            selectedInvoiceIndex = index;

            document.querySelectorAll('#transactionTableBody tr').forEach(tr => tr.classList.remove('tx-row-active'));
            const activeRow = document.getElementById('txRow_' + index);
            if (activeRow) activeRow.classList.add('tx-row-active');

            const statusObj = normalizeStatus(tx.status);
            const badgeEl = document.getElementById('invBadgeStatus');
            badgeEl.textContent = statusObj.label;
            badgeEl.className = statusObj.cls;

            document.getElementById('invNoText').textContent = tx.invoice_no || '-';
            document.getElementById('invDateText').textContent = 'Tanggal: ' + ensureWibLabel(tx.full_date || tx.date || '-');
            document.getElementById('invBuyerName').textContent = tx.buyer_name || defaultBuyerName || '-';
            document.getElementById('invBuyerEmail').textContent = tx.buyer_email || defaultBuyerEmail || '-';
            document.getElementById('invPaymentMethod').textContent = tx.payment_method || 'QRIS';

            const itemsContainer = document.getElementById('invItemsList');
            const items = Array.isArray(tx.items) ? tx.items : [];

            if (items.length > 0) {
                itemsContainer.innerHTML = items.map(it => `
                    <tr>
                        <td>${escapeHtml(it.title || 'Aset Visual IndoFX')}</td>
                        <td class="text-end text-nowrap"><strong>${escapeHtml(formatRupiah(it.price))}</strong></td>
                    </tr>
                `).join('');
            } else {
                itemsContainer.innerHTML = `
                    <tr>
                        <td>${escapeHtml(tx.asset_title || 'Aset Visual IndoFX')}</td>
                        <td class="text-end text-nowrap"><strong>${escapeHtml(formatRupiah(tx.total))}</strong></td>
                    </tr>
                `;
            }

            document.getElementById('invTotalText').textContent = formatRupiah(tx.total);
        }

        function printInvoice() {
            window.print();
        }

        document.addEventListener('DOMContentLoaded', loadTransactions);
    </script>
</body>

</html>