<?php
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: /login');
    exit;
}

$q          = (string) ($filters['q'] ?? '');
$statusVal  = (string) ($filters['status'] ?? 'all');
$methodVal  = (string) ($filters['method'] ?? 'all');
$baseParams = ['q' => $q, 'status' => $statusVal, 'method' => $methodVal];

$platformProfit = (float) ($stats['platform_profit'] ?? 0);
$successCount   = (int) ($stats['success_count'] ?? 0);
$pendingCount   = (int) ($stats['pending_count'] ?? 0);
$failedCount    = (int) ($stats['failed_count'] ?? 0);
$commPct        = (float) ($commissionPercent ?? 15);
$sellerPct      = (float) ($sellerPercent ?? 85);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoring Transaksi &amp; Midtrans Gateway - IndoFX</title>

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
<!--  -->

<body class="admin-body">

    <!-- 1. Header Navbar Oranye Admin -->
    <nav class="navbar navbar-admin sticky-top">
        <div class="navbar-admin-container">
            <?php require BASE_PATH . '/resources/views/partials/brand-logo.php'; ?>
            </a>

            <div class="admin-dropdown-wrap">
                <button type="button" class="btn-admin-profile" id="adminDropdownBtn">
                    <span class="avatar-admin-badge"><?= htmlspecialchars($adminInitials, ENT_QUOTES, 'UTF-8') ?></span>
                    <span><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></span>
                </button>

                <div class="admin-dropdown-menu" id="adminDropdownMenu">
                    <a href="/logout" class="admin-logout-btn text-danger">Keluar</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- 2. Kontainer Utama -->
    <div class="admin-layout-container">
        <!-- Sidebar Kiri -->
        <aside class="admin-sidebar">
            <nav class="nav flex-column">
                <a href="/admin/dashboard" class="admin-sidebar-link">
                    <span><i class="bi bi-speedometer2 me-2"></i>Ringkasan Sistem</span>
                </a>
                <a href="/admin/assets" class="admin-sidebar-link">
                    <span><i class="bi bi-card-checklist me-2"></i>Moderasi Aset</span>
                    <span class="admin-sidebar-badge"><?= (int) ($badges['pending_assets'] ?? 0) ?></span>
                </a>
                <a href="/admin/categories" class="admin-sidebar-link">
                    <span><i class="bi bi-tags me-2"></i>Kelola Kategori</span>
                </a>
                <a href="/admin/users" class="admin-sidebar-link">
                    <span><i class="bi bi-people-fill me-2"></i>Kelola Pengguna</span>
                </a>
                <a href="/admin/seller-requests" class="admin-sidebar-link">
                    <span><i class="bi bi-person-badge me-2"></i>Pengajuan Penjual</span>
                    <span class="admin-sidebar-badge"><?= (int) ($badges['pending_sellers'] ?? 0) ?></span>
                </a>
                <a href="/admin/transactions" class="admin-sidebar-link active">
                    <span><i class="bi bi-currency-dollar me-2"></i>Monitor Transaksi</span>
                </a>
                <a href="/admin/payouts" class="admin-sidebar-link">
                    <span><i class="bi bi-person-check me-2"></i>Verifikasi Payout</span>
                    <span class="admin-sidebar-badge"><?= (int) ($badges['pending_payouts'] ?? 0) ?></span>
                </a>
                <a href="/admin/service-fees" class="admin-sidebar-link">
                    <span><i class="bi bi-bank me-2"></i>Biaya Layanan</span>
                </a>
            </nav>
        </aside>

        <!-- Konten Utama Kanan -->
        <main class="admin-main-content">
            <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                <h1 class="admin-page-title mb-0">Monitoring Transaksi &amp; Midtrans Gateway</h1>
                <a href="/admin/transactions/export?<?= htmlspecialchars(http_build_query($baseParams), ENT_QUOTES, 'UTF-8') ?>" class="btn-export-csv text-decoration-none">
                    <i class="bi bi-file-earmark-spreadsheet"></i> Ekspor Laporan (.CSV)
                </a>
            </div>
            <p class="admin-page-sub">Pantau seluruh aliran transaksi pembelian aset, status pembayaran Midtrans, dan bagi hasil platform.</p>

            <!-- 4 Kartu Metrik Keuangan -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Keuntungan Platform</div>
                        <div class="admin-stat-val">Rp<?= number_format($platformProfit, 0, ',', '.') ?></div>
                        <div class="admin-stat-sub">Akumulasi fee penjualan Aset</div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Berhasil</div>
                        <div class="admin-stat-val val-green"><?= number_format($successCount, 0, ',', '.') ?> Transaksi</div>
                        <div class="admin-stat-sub">Status Settlement</div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Menunggu Pembayaran</div>
                        <div class="admin-stat-val val-orange"><?= number_format($pendingCount, 0, ',', '.') ?> Transaksi</div>
                        <div class="admin-stat-sub">Status Midtrans Pending</div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Gagal / Kadaluarsa</div>
                        <div class="admin-stat-val val-red"><?= number_format($failedCount, 0, ',', '.') ?> Transaksi</div>
                        <div class="admin-stat-sub">Expired / Cancelled</div>
                    </div>
                </div>
            </div>

            <!-- Bar Filter -->
            <form method="GET" action="/admin/transactions" class="row g-2 align-items-center admin-filter-bar mb-3">
                <div class="col-12 col-md-6">
                    <div class="admin-search-wrap">
                        <i class="bi bi-search admin-search-icon"></i>
                        <input type="text" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" class="form-control admin-search-input" placeholder="Cari Order ID, Pembeli, Penjual, atau Aset...">
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <select class="form-select admin-select" name="status" onchange="this.form.submit()">
                        <option value="all" <?= $statusVal === 'all' ? 'selected' : '' ?>>Semua Status Midtrans</option>
                        <option value="Settlement" <?= $statusVal === 'Settlement' ? 'selected' : '' ?>>Settlement</option>
                        <option value="Pending" <?= $statusVal === 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="Expire" <?= $statusVal === 'Expire' ? 'selected' : '' ?>>Expire</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <select class="form-select admin-select" name="method" onchange="this.form.submit()">
                        <option value="all" <?= $methodVal === 'all' ? 'selected' : '' ?>>Semua Metode</option>
                        <option value="E-Wallet" <?= $methodVal === 'E-Wallet' ? 'selected' : '' ?>>E-Wallet</option>
                        <option value="Kartu Kredit" <?= $methodVal === 'Kartu Kredit' ? 'selected' : '' ?>>Kartu Kredit</option>
                        <option value="Transfer Bank" <?= $methodVal === 'Transfer Bank' ? 'selected' : '' ?>>Transfer Bank</option>
                    </select>
                </div>
            </form>

            <!-- Tabel Monitoring Transaksi -->
            <div class="admin-table-card">
                <div class="table-responsive">
                    <table class="table table-admin align-middle">
                        <thead>
                            <tr>
                                <th scope="col" style="width: 17%;">Order ID &amp; Waktu</th>
                                <th scope="col" style="width: 22%;">Aset &amp; Penjual</th>
                                <th scope="col" style="width: 17%;">Pembeli</th>
                                <th scope="col" style="width: 14%;">Metode</th>
                                <th scope="col" style="width: 12%;">Total Bayar</th>
                                <th scope="col" style="width: 10%;">Status Midtrans</th>
                                <th scope="col" class="text-end pe-4" style="width: 8%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($transactions)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted small">
                                        Belum ada data transaksi yang cocok dengan kriteria pencarian.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($transactions as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold text-dark cell-nowrap"><?= htmlspecialchars($item['order_id'], ENT_QUOTES, 'UTF-8') ?></div>
                                            <div class="text-muted small" style="font-size: 0.73rem;"><?= htmlspecialchars($item['time'], ENT_QUOTES, 'UTF-8') ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($item['asset_title'], ENT_QUOTES, 'UTF-8') ?></div>
                                            <div class="text-muted small" style="font-size: 0.73rem;">Oleh: <?= htmlspecialchars($item['seller'], ENT_QUOTES, 'UTF-8') ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-bold text-dark cell-nowrap"><?= htmlspecialchars($item['buyer'], ENT_QUOTES, 'UTF-8') ?></div>
                                            <div class="text-muted small" style="font-size: 0.73rem;"><?= htmlspecialchars($item['buyer_email'], ENT_QUOTES, 'UTF-8') ?></div>
                                        </td>
                                        <td class="fw-bold text-dark cell-nowrap"><?= htmlspecialchars($item['method'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="cell-nowrap">
                                            <div class="fw-bold text-dark">Rp<?= number_format($item['gross'], 0, ',', '.') ?></div>
                                            <div class="text-muted small" style="font-size: 0.72rem;">Fee (<?= $commPct ?>%): Rp<?= number_format($item['fee'], 0, ',', '.') ?></div>
                                        </td>
                                        <td>
                                            <?php if ($item['status'] === 'Settlement'): ?>
                                                <span class="badge-midtrans-settlement"><i class="bi bi-check-circle"></i> Settlement</span>
                                            <?php elseif ($item['status'] === 'Pending'): ?>
                                                <span class="badge-midtrans-pending"><i class="bi bi-clock"></i> Pending</span>
                                            <?php else: ?>
                                                <span class="badge-midtrans-expire"><i class="bi bi-x-circle"></i> Expire</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-4 cell-nowrap">
                                            <button type="button" class="btn-detail-log"
                                                    data-order-id="<?= htmlspecialchars($item['order_id'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-time="<?= htmlspecialchars($item['time'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-asset-title="<?= htmlspecialchars($item['asset_title'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-seller="<?= htmlspecialchars($item['seller'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-buyer="<?= htmlspecialchars($item['buyer'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-buyer-email="<?= htmlspecialchars($item['buyer_email'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-method="<?= htmlspecialchars($item['method'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-raw-type="<?= htmlspecialchars($item['raw_type'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-ref-id="<?= htmlspecialchars($item['ref_id'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-public-id="<?= htmlspecialchars($item['public_id'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-status="<?= htmlspecialchars($item['status'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-gross="<?= (float) $item['gross'] ?>"
                                                    data-fee="<?= (float) $item['fee'] ?>"
                                                    data-nett="<?= (float) $item['nett'] ?>"
                                                    onclick="openTrxDetailModal(this)">
                                                <i class="bi bi-file-earmark-text"></i> Detail Log
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Footer Navigasi Paginasi Server-Side -->
                <div class="admin-pagination-bar">
                    <span>
                        <?= $totalItems > 0 ? "Menampilkan {$startIndex}-{$endIndex} dari {$totalItems} transaksi" : 'Menampilkan 0 dari 0 transaksi' ?>
                    </span>
                    <?php if ($totalItems > 0): ?>
                        <div class="admin-pagination-btns">
                            <?php
                            $prevUrl = '/admin/transactions?' . http_build_query(array_merge($baseParams, ['page' => max(1, $currentPage - 1)]));
                            $nextUrl = '/admin/transactions?' . http_build_query(array_merge($baseParams, ['page' => min($totalPages, $currentPage + 1)]));
                            ?>
                            <a href="<?= $currentPage <= 1 ? '#' : htmlspecialchars($prevUrl, ENT_QUOTES, 'UTF-8') ?>"
                               class="btn-page-admin text-decoration-none d-inline-flex align-items-center justify-content-center <?= $currentPage <= 1 ? 'disabled pe-none opacity-50' : '' ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <?php $pageUrl = '/admin/transactions?' . http_build_query(array_merge($baseParams, ['page' => $i])); ?>
                                <a href="<?= htmlspecialchars($pageUrl, ENT_QUOTES, 'UTF-8') ?>"
                                   class="btn-page-admin text-decoration-none d-inline-flex align-items-center justify-content-center <?= $i === $currentPage ? 'active' : '' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>
                            <a href="<?= $currentPage >= $totalPages ? '#' : htmlspecialchars($nextUrl, ENT_QUOTES, 'UTF-8') ?>"
                               class="btn-page-admin text-decoration-none d-inline-flex align-items-center justify-content-center <?= $currentPage >= $totalPages ? 'disabled pe-none opacity-50' : '' ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <!-- 3. Modal Detail Log Transaksi & Gateway -->
    <div class="modal fade" id="modalTrxDetail" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 680px;">
            <div class="modal-content modal-category-card">
                <div class="modal-category-header d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="modal-category-title d-flex align-items-center gap-2">
                            <i class="bi bi-file-text"></i> Rincian Transaksi &amp; Respon Gateway
                        </h5>
                        <span class="text-muted small" id="modalOrderIdTitle">Order ID: -</span>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-category-body">
                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <div class="trx-modal-box">
                                <div class="trx-modal-box-title">
                                    <i class="bi bi-person"></i> INFORMASI PEMBELI &amp; ASET
                                </div>
                                <div class="trx-modal-row">
                                    <span class="trx-modal-row-label">Aset:</span>
                                    <span class="trx-modal-row-val" id="modalAssetTitle">-</span>
                                </div>
                                <div class="trx-modal-row">
                                    <span class="trx-modal-row-label">Penjual / Studio:</span>
                                    <span class="trx-modal-row-val" id="modalStudioName">-</span>
                                </div>
                                <div class="trx-modal-row">
                                    <span class="trx-modal-row-label">Pembeli:</span>
                                    <span class="trx-modal-row-val" id="modalBuyerName">-</span>
                                </div>
                                <div class="trx-modal-row">
                                    <span class="trx-modal-row-label">E-Mail Pembeli:</span>
                                    <span class="trx-modal-row-val text-muted" id="modalBuyerEmail">-</span>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6">
                            <div class="trx-modal-box">
                                <div class="trx-modal-box-title">
                                    <i class="bi bi-credit-card-2-front"></i> DETAIL PEMBAYARAN MIDTRANS
                                </div>
                                <div class="trx-modal-row">
                                    <span class="trx-modal-row-label">Waktu Transaksi:</span>
                                    <span class="trx-modal-row-val" id="modalTrxTime">-</span>
                                </div>
                                <div class="trx-modal-row">
                                    <span class="trx-modal-row-label">Metode Pembayaran:</span>
                                    <span class="trx-modal-row-val" id="modalTrxMethod">-</span>
                                </div>
                                <div class="trx-modal-row">
                                    <span class="trx-modal-row-label">Midtrans Ref ID:</span>
                                    <span class="trx-modal-row-val text-muted" id="modalMidtransRef">-</span>
                                </div>
                                <div class="trx-modal-row">
                                    <span class="trx-modal-row-label">Status Midtrans:</span>
                                    <span class="trx-modal-row-val" id="modalStatusBadge"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Revenue Split Dinamis -->
                    <div class="trx-split-box mb-3">
                        <div class="trx-modal-box-title mb-2">
                            <i class="bi bi-receipt"></i> RINCIAN PEMBAGIAN HASIL (REVENUE SPLIT)
                        </div>
                        <div class="trx-split-row">
                            <span class="text-muted">Nilai Gross Transaksi (Harga Aset)</span>
                            <span class="fw-bold text-dark" id="modalGrossVal">Rp 0</span>
                        </div>
                        <div class="trx-split-row">
                            <span class="text-muted">Potongan Fee Platform IndoFX (<?= $commPct ?>%)</span>
                            <span class="fw-bold text-danger" id="modalFeeVal">Rp 0</span>
                        </div>
                        <div class="trx-split-row total-row">
                            <span>Nett Penghasilan Bersih Penjual (<?= $sellerPct ?>%)</span>
                            <span class="fs-6" id="modalNettVal">Rp 0</span>
                        </div>
                    </div>

                    <!-- Accordion Payload Raw JSON Sandbox -->
                    <div>
                        <button type="button" class="trx-raw-toggle" onclick="toggleJsonViewer()">
                            <i class="bi bi-code-slash"></i>
                            <span id="jsonToggleText">Lihat Payload Raw JSON Response Midtrans Sandbox &or;</span>
                        </button>
                        <pre class="trx-json-viewer" id="trxJsonViewer"><code id="trxJsonCode"></code></pre>
                    </div>
                </div>

                <div class="modal-category-footer">
                    <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn-modal-submit" onclick="printSimulatedInvoice()">
                        <i class="bi bi-printer"></i> Cetak Invoice Simulasi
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let modalTrxInstance = null;
        let currentActiveTrx = null;

        function escapeHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        function openTrxDetailModal(btn) {
            const item = {
                order_id: btn.getAttribute('data-order-id') || '-',
                time: btn.getAttribute('data-time') || '-',
                asset_title: btn.getAttribute('data-asset-title') || '-',
                seller: btn.getAttribute('data-seller') || '-',
                buyer: btn.getAttribute('data-buyer') || '-',
                buyer_email: btn.getAttribute('data-buyer-email') || '-',
                method: btn.getAttribute('data-method') || '-',
                raw_type: btn.getAttribute('data-raw-type') || 'qris',
                ref_id: btn.getAttribute('data-ref-id') || '-',
                public_id: btn.getAttribute('data-public-id') || '',
                status: btn.getAttribute('data-status') || 'Pending',
                gross: parseFloat(btn.getAttribute('data-gross') || '0'),
                fee: parseFloat(btn.getAttribute('data-fee') || '0'),
                nett: parseFloat(btn.getAttribute('data-nett') || '0'),
            };
            currentActiveTrx = item;

            document.getElementById('modalOrderIdTitle').textContent = 'Order ID: ' + item.order_id;
            document.getElementById('modalAssetTitle').textContent = item.asset_title;
            document.getElementById('modalStudioName').textContent = item.seller;
            document.getElementById('modalBuyerName').textContent = item.buyer;
            document.getElementById('modalBuyerEmail').textContent = item.buyer_email;
            document.getElementById('modalTrxTime').textContent = item.time;
            document.getElementById('modalTrxMethod').textContent = item.method;
            document.getElementById('modalMidtransRef').textContent = item.ref_id;

            let badgeHtml = '';
            if (item.status === 'Settlement') {
                badgeHtml = '<span class="badge-midtrans-settlement"><i class="bi bi-check-circle"></i> Settlement</span>';
            } else if (item.status === 'Pending') {
                badgeHtml = '<span class="badge-midtrans-pending"><i class="bi bi-clock"></i> Pending</span>';
            } else {
                badgeHtml = '<span class="badge-midtrans-expire"><i class="bi bi-x-circle"></i> Expire</span>';
            }
            document.getElementById('modalStatusBadge').innerHTML = badgeHtml;

            document.getElementById('modalGrossVal').textContent = 'Rp ' + item.gross.toLocaleString('id-ID');
            document.getElementById('modalFeeVal').textContent = 'Rp ' + item.fee.toLocaleString('id-ID');
            document.getElementById('modalNettVal').textContent = 'Rp ' + item.nett.toLocaleString('id-ID');

            const jsonBox = document.getElementById('trxJsonViewer');
            jsonBox.classList.remove('show');
            document.getElementById('jsonToggleText').textContent = 'Lihat Payload Raw JSON Response Midtrans Sandbox \u2228';

            document.getElementById('trxJsonCode').textContent = JSON.stringify({
                status_code: item.status === 'Settlement' ? '200' : (item.status === 'Pending' ? '201' : '407'),
                status_message: 'Midtrans payment notification',
                transaction_id: item.public_id || item.ref_id,
                order_id: item.order_id,
                gross_amount: item.gross.toFixed(2),
                currency: 'IDR',
                payment_type: item.raw_type,
                transaction_time: item.time,
                transaction_status: item.status.toLowerCase(),
                fraud_status: 'accept'
            }, null, 2);

            modalTrxInstance.show();
        }

        function toggleJsonViewer() {
            const viewer = document.getElementById('trxJsonViewer');
            const txt = document.getElementById('jsonToggleText');
            if (viewer.classList.contains('show')) {
                viewer.classList.remove('show');
                txt.textContent = 'Lihat Payload Raw JSON Response Midtrans Sandbox \u2228';
            } else {
                viewer.classList.add('show');
                txt.textContent = 'Sembunyikan Payload Raw JSON Response Midtrans Sandbox \u2227';
            }
        }

        function printSimulatedInvoice() {
            if (!currentActiveTrx) return;
            const printWindow = window.open('', '', 'width=750,height=600');
            printWindow.document.write(`
                <html>
                <head>
                    <title>Invoice - ${escapeHtml(currentActiveTrx.order_id)}</title>
                    <style>
                        body { font-family: sans-serif; padding: 30px; color: #2B2623; }
                        .header { border-bottom: 2px solid #ED6B1D; padding-bottom: 12px; margin-bottom: 20px; }
                        .title { font-size: 20px; font-weight: bold; color: #ED6B1D; }
                        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
                        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
                        th { background: #fdf3ec; }
                        .total { font-size: 16px; font-weight: bold; text-align: right; margin-top: 15px; }
                    </style>
                </head>
                <body>
                    <div class="header">
                        <div class="title">INDOFX MARKETPLACE - INVOICE</div>
                        <div>No. Order: <strong>${escapeHtml(currentActiveTrx.order_id)}</strong></div>
                        <div>Tanggal: ${escapeHtml(currentActiveTrx.time)}</div>
                    </div>
                    <p><strong>Pembeli:</strong> ${escapeHtml(currentActiveTrx.buyer)} (${escapeHtml(currentActiveTrx.buyer_email)})</p>
                    <p><strong>Penjual:</strong> ${escapeHtml(currentActiveTrx.seller)}</p>
                    <p><strong>Metode Pembayaran:</strong> ${escapeHtml(currentActiveTrx.method)} (Ref: ${escapeHtml(currentActiveTrx.ref_id)})</p>
                    <p><strong>Status:</strong> ${escapeHtml(currentActiveTrx.status)}</p>
                    <table>
                        <thead>
                            <tr>
                                <th>Item Aset</th>
                                <th style="text-align: right;">Harga</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>${escapeHtml(currentActiveTrx.asset_title)}</td>
                                <td style="text-align: right;">Rp ${currentActiveTrx.gross.toLocaleString('id-ID')}</td>
                            </tr>
                        </tbody>
                    </table>
                    <div class="total">Total Bayar: Rp ${currentActiveTrx.gross.toLocaleString('id-ID')}</div>
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.focus();
            printWindow.print();
        }

        document.addEventListener('DOMContentLoaded', function() {
            modalTrxInstance = new bootstrap.Modal(document.getElementById('modalTrxDetail'));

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