<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

$sellerUsername = (string) ($_SESSION['username'] ?? $_SESSION['name'] ?? 'Pengguna');
$sellerUserId   = (string) ($_SESSION['user_id'] ?? '');
$sellerInitials = mb_strtoupper(mb_substr($sellerUsername, 0, 1));
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penarikan Saldo - IndoFX</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Stylesheets Eksternal Murni -->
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

        .btn-tarik-saldo {
            background-color: #ED6B1D;
            color: #FFFFFF;
            font-weight: 600;
            font-size: 0.875rem;
            padding: 0.55rem 1.25rem;
            border-radius: 8px;
            border: none;
            transition: background-color 0.2s ease;
        }

        .btn-tarik-saldo:hover,
        .btn-tarik-saldo:focus {
            background-color: #D85C12;
            color: #FFFFFF;
        }

        .wd-alert-banner {
            background-color: #E3F5EA;
            border: 1px solid #C6EBD5;
            color: #1F2937;
            border-radius: 10px;
            padding: 0.85rem 1.15rem;
            font-size: 0.875rem;
        }

        .wd-alert-icon {
            color: #111827;
            font-size: 1.15rem;
            line-height: 1;
        }

        .wd-stat-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            padding: 1.25rem 1.5rem;
        }

        .wd-stat-label {
            font-size: 0.8125rem;
            color: #4B5563;
            font-weight: 500;
        }

        .wd-stat-value {
            font-size: 1.75rem;
            font-weight: 800;
            color: #111827;
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        .wd-stat-value.is-processing {
            color: #7C5343;
        }

        .wd-filter-select {
            min-width: 165px;
            border-radius: 8px;
            border: 1px solid #D1D5DB;
            font-size: 0.8125rem;
            font-weight: 500;
            color: #1F2937;
            padding: 0.45rem 2rem 0.45rem 0.85rem;
            background-color: #FFFFFF;
        }

        .wd-table-wrapper {
            background-color: #FFFFFF;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #E5E7EB;
        }

        .wd-table thead th {
            background-color: #ED6B1D !important;
            color: #FFFFFF !important;
            font-weight: 600;
            font-size: 0.8125rem;
            padding: 0.9rem 1.25rem;
            border: none;
            white-space: nowrap;
        }

        .wd-table tbody td {
            padding: 1rem 1.25rem;
            font-size: 0.85rem;
            border-bottom: 1px solid #F3F4F6;
            vertical-align: middle;
        }

        .wd-table tbody tr:last-child td {
            border-bottom: none;
        }

        .wd-id-link {
            color: #2563EB;
            font-weight: 600;
            text-decoration: none;
        }

        .wd-id-link:hover {
            text-decoration: underline;
            color: #1D4ED8;
        }

        .wd-badge {
            display: inline-block;
            padding: 0.25rem 0.85rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .wd-badge-pending {
            background-color: #FEF3C7;
            color: #B45309;
        }

        .wd-badge-success {
            background-color: #DCFCE7;
            color: #15803D;
        }

        .wd-badge-failed {
            background-color: #FEE2E2;
            color: #B91C1C;
        }

        .wd-btn-detail {
            background: transparent;
            border: none;
            color: #111827;
            font-size: 1.15rem;
            padding: 0.2rem 0.45rem;
            line-height: 1;
            cursor: pointer;
        }

        .wd-btn-detail:hover {
            color: #ED6B1D;
        }

        .wd-modal-content {
            border-radius: 16px;
            border: none;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.16);
            overflow: hidden;
        }

        .wd-modal-header {
            padding: 1.35rem 1.65rem 1.1rem;
            border-bottom: 1px solid #E5E7EB;
        }

        .wd-modal-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: #111827;
        }

        .wd-modal-body {
            padding: 1.35rem 1.65rem;
            background-color: #FFFFFF;
        }

        .wd-detail-box {
            background-color: #F7F7F7;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            padding: 1.15rem 1.35rem;
        }

        .wd-detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            padding: 0.42rem 0;
            font-size: 0.875rem;
        }

        .wd-detail-label {
            color: #785A4E;
            font-weight: 500;
        }

        .wd-detail-val {
            color: #4A2E22;
            font-weight: 600;
            text-align: right;
        }

        .wd-detail-val.is-total {
            font-size: 0.95rem;
            font-weight: 800;
        }

        .wd-modal-status-banner {
            border-radius: 10px;
            padding: 0.9rem 1.15rem;
            font-size: 0.84rem;
            line-height: 1.45;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .wd-modal-status-banner.is-success {
            background-color: #E3F5EA;
            border: 1px solid #C6EBD5;
            color: #1F2937;
        }

        .wd-modal-status-banner.is-pending {
            background-color: #FBE8D8;
            border: 1px solid #F2D3B8;
            color: #1F2937;
        }

        .wd-modal-status-banner.is-failed {
            background-color: #FADEDE;
            border: 1px solid #F3C2C2;
            color: #1F2937;
        }

        .wd-proof-wrapper {
            background-color: #F7F7F7;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            padding: 1.15rem 1.25rem;
        }

        .btn-unduh-bukti {
            background-color: #4B4B4B;
            color: #FFFFFF;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.32rem 0.85rem;
            border-radius: 999px;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .btn-unduh-bukti:hover {
            background-color: #2B2B2B;
            color: #FFFFFF;
        }

        .wd-receipt-card {
            background-color: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 10px;
            padding: 0.9rem;
        }

        .wd-receipt-header {
            background-color: #004E9A;
            color: #FFFFFF;
            font-weight: 800;
            font-size: 0.82rem;
            letter-spacing: 0.03em;
            padding: 0.65rem 1rem;
            border-radius: 4px;
            margin-bottom: 0.85rem;
        }

        .wd-receipt-status {
            color: #15803D;
            font-weight: 800;
            font-size: 0.8rem;
            padding-bottom: 0.65rem;
            border-bottom: 1px solid #E5E7EB;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        .wd-receipt-grid {
            display: grid;
            grid-template-columns: 135px 1fr;
            row-gap: 0.45rem;
            font-size: 0.76rem;
        }

        .wd-receipt-key {
            color: #6B7280;
            font-weight: 500;
        }

        .wd-receipt-val {
            color: #1F2937;
            font-weight: 700;
        }

        .wd-receipt-val.is-nominal {
            color: #15803D;
            font-weight: 800;
        }

        .wd-receipt-footer-note {
            background-color: #F3F4F6;
            color: #6B7280;
            font-size: 0.7rem;
            font-weight: 600;
            padding: 0.55rem 0.85rem;
            border-radius: 6px;
            margin-top: 0.85rem;
        }

        .wd-modal-footer {
            padding: 1rem 1.65rem 1.25rem;
            border-top: 1px solid #E5E7EB;
            background-color: #FFFFFF;
        }

        .btn-tutup-modal {
            background-color: #FFFFFF;
            color: #111827;
            border: 1px solid #D1D5DB;
            font-weight: 700;
            font-size: 0.875rem;
            padding: 0.5rem 1.5rem;
            border-radius: 10px;
        }

        .btn-tutup-modal:hover {
            background-color: #F9FAFB;
            color: #111827;
        }

        .wd-form-label {
            font-size: 0.85rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 0.45rem;
        }

        .wd-form-control,
        .wd-form-select {
            border-radius: 10px;
            border: 1px solid #D1D5DB;
            padding: 0.65rem 0.95rem;
            font-size: 0.875rem;
            color: #1F2937;
            background-color: #FFFFFF;
        }

        .wd-form-control:focus,
        .wd-form-select:focus {
            border-color: #ED6B1D;
            box-shadow: 0 0 0 3px rgba(237, 107, 29, 0.15);
        }

        .wd-nominal-group .input-group-text {
            background-color: #E5E7EB;
            border: 1px solid #D1D5DB;
            border-right: none;
            border-radius: 10px 0 0 10px;
            font-weight: 700;
            font-size: 0.85rem;
            color: #4B5563;
            padding: 0.65rem 0.9rem;
        }

        .wd-nominal-group .form-control {
            border-radius: 0 10px 10px 0;
            border: 1px solid #D1D5DB;
            padding: 0.65rem 0.95rem;
            font-size: 0.875rem;
            color: #1F2937;
        }

        .wd-nominal-group .form-control:focus {
            border-color: #ED6B1D;
            box-shadow: 0 0 0 3px rgba(237, 107, 29, 0.15);
        }

        .btn-submit-tarik {
            background-color: #ED6B1D;
            color: #FFFFFF;
            border: none;
            font-weight: 700;
            font-size: 0.875rem;
            padding: 0.55rem 1.75rem;
            border-radius: 10px;
        }

        .btn-submit-tarik:hover,
        .btn-submit-tarik:focus {
            background-color: #D85C12;
            color: #FFFFFF;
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

            <!-- Profil Kreator Kanan Dinamis -->
            <a href="/" class="d-flex align-items-center gap-2 text-white text-decoration-none" title="Kembali ke Beranda">
                <span class="avatar-circle" id="navDashAvatar"><?= htmlspecialchars($sellerInitials) ?></span>
                <span class="fw-bold fs-7 tracking-wide text-uppercase" id="navDashStoreName"><?= htmlspecialchars($sellerUsername) ?></span>
            </a>
        </div>
    </nav>

    <!-- 2. Kontainer Utama -->
    <div class="dashboard-layout-container">

        <!-- SIDEBAR KIRI (PUTIH) -->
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
                    <a href="/dashboard/transactions" class="sidebar-link">
                        <i class="bi bi-receipt"></i>
                        <span>Riwayat Transaksi</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/dashboard/withdrawals" class="sidebar-link active">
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

            <!-- Header Judul & Tombol Tarik Saldo -->
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h2 class="dash-page-title mb-0">Penarikan Saldo</h2>
                <button type="button" class="btn btn-tarik-saldo" id="btnOpenWithdrawModal">
                    Tarik Saldo
                </button>
            </div>

            <!-- Banner Notifikasi Pengajuan Penarikan (Tampil Dinamis Setelah Pengajuan Baru) -->
            <div class="wd-alert-banner d-none align-items-center justify-content-between mb-4" id="topWdBanner" role="alert">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-check-circle-fill wd-alert-icon"></i>
                    <span id="topWdBannerText"></span>
                </div>
                <button type="button" class="btn-close position-static p-1 ms-3" id="btnCloseTopBanner" aria-label="Tutup"></button>
            </div>

            <!-- 3 Kartu Ringkasan Saldo 100% Dinamis -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-4">
                    <div class="wd-stat-card h-100">
                        <span class="wd-stat-label d-block mb-2">Saldo Anda</span>
                        <div class="wd-stat-value" id="statAvailableBalance">Rp0</div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="wd-stat-card h-100">
                        <span class="wd-stat-label d-block mb-2">Dalam Proses</span>
                        <div class="wd-stat-value is-processing" id="statProcessingBalance">Rp0</div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="wd-stat-card h-100">
                        <span class="wd-stat-label d-block mb-2">Berhasil Cair</span>
                        <div class="wd-stat-value" id="statSuccessBalance">Rp0</div>
                    </div>
                </div>
            </div>

            <!-- Sub-header Daftar Penarikan & Filter Dropdown -->
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h5 class="fw-bold text-dark mb-0 fs-6">Daftar Penarikan Saldo</h5>
                <select class="form-select wd-filter-select w-auto" id="wdStatusFilter" aria-label="Filter Status Penarikan">
                    <option value="all" selected>Semua Status</option>
                    <option value="Menunggu">Menunggu</option>
                    <option value="Berhasil">Berhasil</option>
                    <option value="Gagal">Gagal</option>
                </select>
            </div>

            <!-- Tabel Daftar Penarikan Saldo Dinamis -->
            <div class="wd-table-wrapper mb-4">
                <div class="table-responsive">
                    <table class="table wd-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">ID Withdrawal</th>
                                <th scope="col">Tujuan Pencairan</th>
                                <th scope="col">Tanggal &amp; Waktu</th>
                                <th scope="col">Nominal</th>
                                <th scope="col" class="text-center">Status</th>
                                <th scope="col" class="text-center">Detail</th>
                            </tr>
                        </thead>
                        <tbody id="sellerWithdrawalsTableBody"></tbody>
                    </table>
                </div>
            </div>

        </main>
    </div>

    <!-- Modal 1: Formulir Penarikan Saldo -->
    <div class="modal fade" id="modalTarikSaldo" tabindex="-1" aria-labelledby="modalTarikSaldoLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 540px;">
            <div class="modal-content wd-modal-content">
                <div class="wd-modal-header">
                    <h5 class="wd-modal-title mb-0" id="modalTarikSaldoLabel">Formulir Penarikan Saldo</h5>
                </div>

                <form id="formTarikSaldo">
                    <div class="wd-modal-body">
                        <!-- Bank / E-Wallet Tujuan -->
                        <div class="mb-3">
                            <label for="wdDestinationSelect" class="wd-form-label">Bank / E-Wallet Tujuan</label>
                            <select class="form-select wd-form-select" id="wdDestinationSelect" required>
                                <option value="Transfer Bank - BCA" selected>Transfer Bank - BCA</option>
                                <option value="Transfer Bank - Mandiri">Transfer Bank - Mandiri</option>
                                <option value="Transfer Bank - BNI">Transfer Bank - BNI</option>
                                <option value="Transfer Bank - BRI">Transfer Bank - BRI</option>
                                <option value="E-Wallet - GoPay">E-Wallet - GoPay</option>
                                <option value="E-Wallet - DANA">E-Wallet - DANA</option>
                                <option value="E-Wallet - OVO">E-Wallet - OVO</option>
                            </select>
                        </div>

                        <!-- Nomor Rekening / E-Wallet -->
                        <div class="mb-3">
                            <label for="wdAccountNumber" class="wd-form-label">
                                Nomor Rekening / E-Wallet <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control wd-form-control" id="wdAccountNumber" placeholder="Masukkan nomor rekening atau nomor HP E-Wallet" required>
                        </div>

                        <!-- Nama Pemilik Rekening / E-Wallet -->
                        <div class="mb-3">
                            <label for="wdAccountHolder" class="wd-form-label">
                                Nama Pemilik Rekening / E-Wallet <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control wd-form-control" id="wdAccountHolder" placeholder="Masukkan nama lengkap pemilik rekening" required>
                        </div>

                        <!-- Nominal Penarikan -->
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="wdNominalInput" class="wd-form-label mb-0">
                                    Nominal Penarikan <span class="text-danger">*</span>
                                </label>
                                <span class="text-muted" style="font-size: 0.78rem;" id="wdMaxBalanceHint">Minimal Rp100.000</span>
                            </div>
                            <div class="input-group wd-nominal-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control" id="wdNominalInput" placeholder="100000" min="100000" step="1000" required>
                            </div>
                            <div class="text-danger small mt-1 d-none" id="wdNominalError"></div>
                        </div>

                        <!-- Box Ringkasan Biaya -->
                        <div class="wd-detail-box mt-3">
                            <div class="wd-detail-row">
                                <span class="wd-detail-label">Nominal Pengajuan</span>
                                <span class="wd-detail-val" id="summaryNominal">Rp0</span>
                            </div>
                            <div class="wd-detail-row">
                                <span class="wd-detail-label">Biaya Transfer / Admin</span>
                                <span class="wd-detail-val" id="summaryAdminFee">Rp5.000</span>
                            </div>
                            <div class="wd-detail-row">
                                <span class="wd-detail-label">Total</span>
                                <span class="wd-detail-val is-total" id="summaryTotal">Rp0</span>
                            </div>
                        </div>
                    </div>

                    <div class="wd-modal-footer d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-tutup-modal" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-submit-tarik" id="btnSubmitWithdraw">Tarik Saldo</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal 2: Detail Penarikan -->
    <div class="modal fade" id="modalDetailPenarikan" tabindex="-1" aria-labelledby="modalDetailPenarikanLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 540px;">
            <div class="modal-content wd-modal-content">
                <div class="wd-modal-header">
                    <h5 class="wd-modal-title mb-0" id="modalDetailPenarikanLabel">Detail Penarikan</h5>
                </div>

                <div class="wd-modal-body">
                    <div class="wd-detail-box mb-3">
                        <div class="wd-detail-row">
                            <span class="wd-detail-label">ID Withdrawal</span>
                            <span class="wd-detail-val" id="detWdId">-</span>
                        </div>
                        <div class="wd-detail-row">
                            <span class="wd-detail-label">Waktu Pengajuan</span>
                            <span class="wd-detail-val" id="detWdTime">-</span>
                        </div>
                        <div class="wd-detail-row">
                            <span class="wd-detail-label">Bank / E-Wallet</span>
                            <span class="wd-detail-val" id="detWdMethod">-</span>
                        </div>
                        <div class="wd-detail-row">
                            <span class="wd-detail-label">Nomor Rekening / E-Wallet</span>
                            <span class="wd-detail-val" id="detWdAccount">-</span>
                        </div>
                        <div class="wd-detail-row">
                            <span class="wd-detail-label">Status</span>
                            <span class="wd-detail-val" id="detWdStatus">-</span>
                        </div>
                        <div class="wd-detail-row">
                            <span class="wd-detail-label">Total</span>
                            <span class="wd-detail-val is-total" id="detWdTotal">-</span>
                        </div>
                    </div>

                    <div class="wd-modal-status-banner is-pending" id="detStatusBanner">
                        <i class="bi bi-hourglass-split fs-5 text-dark flex-shrink-0" id="detStatusIcon"></i>
                        <span id="detStatusText">-</span>
                    </div>

                    <!-- Area Bukti Transfer (Tampil Khusus Status Berhasil) -->
                    <div class="wd-proof-wrapper mt-3 d-none" id="detProofSection">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold text-dark" style="font-size: 0.875rem;">Bukti Transfer</span>
                            <button type="button" class="btn-unduh-bukti" id="btnDownloadProofSeller">
                                <i class="bi bi-download"></i>
                                <span>Unduh</span>
                            </button>
                        </div>

                        <div class="wd-receipt-card">
                            <div class="wd-receipt-header">BUKTI TRANSFER - KLIKBCA BISNIS</div>
                            <div class="wd-receipt-status">
                                <i class="bi bi-check2"></i>
                                <span>TRANSAKSI BERHASIL</span>
                            </div>

                            <div class="wd-receipt-grid">
                                <div class="wd-receipt-key">No. Referensi</div>
                                <div class="wd-receipt-val" id="proofRefNo">: -</div>

                                <div class="wd-receipt-key">Rekening Tujuan</div>
                                <div class="wd-receipt-val" id="proofDestAcc">: -</div>

                                <div class="wd-receipt-key">Nominal Transfer</div>
                                <div class="wd-receipt-val is-nominal" id="proofAmount">: -</div>

                                <div class="wd-receipt-key">Berita Transfer</div>
                                <div class="wd-receipt-val" id="proofNote">: -</div>
                            </div>

                            <div class="wd-receipt-footer-note" id="proofVerifiedNote">
                                Diverifikasi oleh Admin Keuangan IndoFX
                            </div>
                        </div>
                    </div>
                </div>

                <div class="wd-modal-footer text-end">
                    <button type="button" class="btn btn-tutup-modal" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Footer -->
    <footer class="footer-main" id="tentang">
        <div class="container-figma">
            <div class="footer-center-content">
                <h5 class="footer-brand-title-center">IndoFX</h5>
                <p class="footer-brand-desc-center">
                    Portal distribusi dan marketplace aset CG &amp; VFX berkualitas tinggi buatan lokal, dioptimalkan sepenuhnya untuk industri game Indonesia.
                </p>
            </div>
            <div class="footer-bottom-bar">
                <span>&copy; 2026 IndoFX. Hak Cipta Dilindungi Undang-Undang.</span>
                <span>Dibuat dengan bangga untuk Game Developer Indonesia</span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const currentSeller = <?= json_encode($sellerUsername, JSON_UNESCAPED_UNICODE) ?>;
            const currentUserId = <?= json_encode($sellerUserId, JSON_UNESCAPED_UNICODE) ?>;
            const PAYOUT_STORAGE_KEY = 'indofx_payout_requests';
            const FEE_CONFIG_KEY = 'indofx_platform_fees';
            const ADMIN_FEE = 5000;

            function getPlatformCommissionPercent() {
                try {
                    const stored = JSON.parse(localStorage.getItem(FEE_CONFIG_KEY));
                    if (stored && stored.commission_percent !== undefined) {
                        return Math.max(0, Math.min(100, Number(stored.commission_percent)));
                    }
                } catch (e) {}
                return 15;
            }

            function calculateSellerNetShare(grossPrice) {
                const gross = Math.max(0, Number(grossPrice) || 0);
                const commPercent = getPlatformCommissionPercent();
                const commissionCut = Math.round(gross * (commPercent / 100));
                return Math.max(0, gross - commissionCut);
            }

            // 1. Profil Toko Penjual (Terisolasi Per User)
            let storeName = currentSeller;
            const profileRaw = localStorage.getItem('indofx_seller_profile_' + currentUserId) ||
                localStorage.getItem('indofx_seller_profile_' + currentSeller);
            if (profileRaw) {
                try {
                    const profile = JSON.parse(profileRaw);
                    if (profile.store_name) storeName = profile.store_name;
                } catch (e) {}
            }

            const navStoreEl = document.getElementById('navDashStoreName');
            const navAvatarEl = document.getElementById('navDashAvatar');
            if (navStoreEl) navStoreEl.innerText = storeName.toUpperCase();
            if (navAvatarEl) {
                const words = storeName.trim().split(/\s+/);
                let inits = '';
                words.slice(0, 2).forEach(w => inits += w.charAt(0).toUpperCase());
                navAvatarEl.innerText = inits || 'US';
            }

            // Identitas pemilik sah akun ini
            const ownerIdentifiers = new Set(
                [currentUserId, currentSeller, storeName]
                .map(v => String(v || '').trim().toLowerCase())
                .filter(Boolean)
            );
            const myAssetStorageKeys = new Set([
                'indofx_seller_assets_' + currentUserId,
                'indofx_seller_assets_' + currentSeller,
                'indofx_seller_assets_' + storeName
            ]);

            function belongsToCurrentSeller(record) {
                if (!record) return false;
                if (record.seller_user_id && currentUserId && String(record.seller_user_id) === String(currentUserId)) {
                    return true;
                }
                const sKey = String(record.seller_storage_key || record.seller_key || '').trim();
                if (sKey && myAssetStorageKeys.has(sKey)) return true;

                const ownerFields = [record.studio, record.creator, record.seller, record.seller_name, record.seller_username]
                    .map(v => String(v || '').trim().toLowerCase())
                    .filter(Boolean);
                return ownerFields.some(f => ownerIdentifiers.has(f));
            }

            // 2. Hitung Total Pendapatan Bersih Penjual (Sudah Dipotong Komisi Platform)
            function calculateSellerNetRevenue() {
                const combinedAssets = [];
                const seenAssetKeys = new Set();

                try {
                    const adminQueue = JSON.parse(localStorage.getItem('indofx_moderation_queue')) || [];
                    adminQueue.forEach(aq => {
                        if (!belongsToCurrentSeller(aq)) return;
                        const uniq = String(aq.id || aq.title || '').trim().toLowerCase();
                        if (uniq && !seenAssetKeys.has(uniq)) {
                            seenAssetKeys.add(uniq);
                            combinedAssets.push({
                                id: aq.id,
                                title: aq.title
                            });
                        }
                    });
                } catch (e) {}

                myAssetStorageKeys.forEach(sKey => {
                    try {
                        const parsed = JSON.parse(localStorage.getItem(sKey)) || [];
                        if (Array.isArray(parsed)) {
                            parsed.forEach(item => {
                                const uniq = String(item.id || item.title || '').trim().toLowerCase();
                                if (uniq && !seenAssetKeys.has(uniq)) {
                                    seenAssetKeys.add(uniq);
                                    combinedAssets.push({
                                        id: item.id,
                                        title: item.title
                                    });
                                }
                            });
                        }
                    } catch (e) {}
                });

                const sellerSales = [];
                const seenInvoices = new Set();
                const cleanStoreKey = storeName.toLowerCase().replace(/[^a-z0-9]/g, '');
                const salesStorageKeys = [
                    'indofx_seller_sales_' + currentUserId,
                    'indofx_seller_sales_' + currentSeller,
                    'indofx_seller_sales_' + cleanStoreKey,
                    'indofx_seller_sales_' + storeName
                ];

                salesStorageKeys.forEach(k => {
                    try {
                        const list = JSON.parse(localStorage.getItem(k)) || [];
                        list.forEach(s => {
                            const invKey = (s.invoice_no || '') + '_' + (s.asset_title || '');
                            if (invKey !== '_' && !seenInvoices.has(invKey)) {
                                seenInvoices.add(invKey);
                                sellerSales.push(parseFloat(s.price) || 0);
                            }
                        });
                    } catch (e) {}
                });

                const myTitles = new Set(combinedAssets.map(a => String(a.title || '').trim().toLowerCase()));
                const myIds = new Set(combinedAssets.map(a => String(a.id || '')));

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
                                                sellerSales.push(parseFloat(it.price) || 0);
                                            }
                                        });
                                    }
                                });
                            } catch (e) {}
                        }
                    });
                }

                return sellerSales.reduce((acc, val) => acc + calculateSellerNetShare(val), 0);
            }

            // 3. Helper Penyimpanan Pengajuan Penarikan Global
            function getAllPayoutRequests() {
                try {
                    const data = JSON.parse(localStorage.getItem(PAYOUT_STORAGE_KEY));
                    return Array.isArray(data) ? data : [];
                } catch (e) {
                    return [];
                }
            }

            function saveAllPayoutRequests(list) {
                localStorage.setItem(PAYOUT_STORAGE_KEY, JSON.stringify(list));
            }

            function formatRpCompact(amount) {
                return 'Rp' + Math.max(0, Number(amount) || 0).toLocaleString('id-ID');
            }

            function formatRpSpaced(amount) {
                return 'Rp ' + Math.max(0, Number(amount) || 0).toLocaleString('id-ID');
            }

            function formatNowIndo() {
                const now = new Date();
                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                const d = String(now.getDate()).padStart(2, '0');
                const m = months[now.getMonth()];
                const y = now.getFullYear();
                const hh = String(now.getHours()).padStart(2, '0');
                const mm = String(now.getMinutes()).padStart(2, '0');
                return {
                    short: `${d} ${m} ${y}, ${hh}:${mm}`,
                    full: `${d} ${m} ${y}, ${hh}:${mm} WIB`,
                    dateOnly: `${d} ${m} ${y}`,
                    stamp: `${y}${String(now.getMonth() + 1).padStart(2, '0')}${d}`
                };
            }

            function simplifyDestinationLabel(rawDest) {
                return String(rawDest || '')
                    .replace(/^Transfer Bank -\s*/i, 'Bank ')
                    .replace(/^E-Wallet -\s*/i, '')
                    .trim();
            }

            let availableBalance = 0;

            // 4. Render Ringkasan Saldo & Tabel Riwayat Penarikan Milik Penjual Ini
            function renderSellerWithdrawalsPage() {
                const totalNetRevenue = calculateSellerNetRevenue();
                const allRequests = getAllPayoutRequests();
                const myRequests = allRequests.filter(req => belongsToCurrentSeller(req));

                let processingTotal = 0;
                let successTotal = 0;

                myRequests.forEach(req => {
                    const amt = Number(req.nominal) || 0;
                    if (req.status === 'Menunggu') {
                        processingTotal += amt;
                    } else if (req.status === 'Berhasil') {
                        successTotal += amt;
                    }
                });

                availableBalance = Math.max(0, totalNetRevenue - processingTotal - successTotal);

                document.getElementById('statAvailableBalance').textContent = formatRpCompact(availableBalance);
                document.getElementById('statProcessingBalance').textContent = formatRpCompact(processingTotal);
                document.getElementById('statSuccessBalance').textContent = formatRpCompact(successTotal);

                const filterVal = document.getElementById('wdStatusFilter').value;
                const filteredList = filterVal === 'all' ?
                    myRequests :
                    myRequests.filter(r => r.status === filterVal);

                const tbody = document.getElementById('sellerWithdrawalsTableBody');
                if (filteredList.length === 0) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted small">
                                Belum ada riwayat penarikan saldo untuk akun Anda.
                            </td>
                        </tr>
                    `;
                    return;
                }

                tbody.innerHTML = filteredList.map(item => {
                    let badgeHtml = `<span class="wd-badge wd-badge-pending">Menunggu</span>`;
                    if (item.status === 'Berhasil') {
                        badgeHtml = `<span class="wd-badge wd-badge-success">Berhasil</span>`;
                    } else if (item.status === 'Gagal') {
                        badgeHtml = `<span class="wd-badge wd-badge-failed">Gagal</span>`;
                    }

                    return `
                        <tr>
                            <td><a href="javascript:void(0)" class="wd-id-link" data-wd-id="${item.id}">${item.id}</a></td>
                            <td class="fw-bold text-dark">${item.method_short || simplifyDestinationLabel(item.destination)}</td>
                            <td class="text-muted">${item.created_short}</td>
                            <td class="fw-bold text-dark">${formatRpSpaced(item.nominal)}</td>
                            <td class="text-center">${badgeHtml}</td>
                            <td class="text-center">
                                <button type="button" class="wd-btn-detail" title="Detail Penarikan" data-wd-id="${item.id}">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');
            }

            // 5. Logika Modal Formulir Penarikan Saldo
            const tarikModalEl = document.getElementById('modalTarikSaldo');
            const tarikModal = bootstrap.Modal.getOrCreateInstance(tarikModalEl);
            const nominalInput = document.getElementById('wdNominalInput');
            const nominalError = document.getElementById('wdNominalError');
            const summaryNominal = document.getElementById('summaryNominal');
            const summaryTotal = document.getElementById('summaryTotal');
            const formTarikSaldo = document.getElementById('formTarikSaldo');

            function updateWithdrawSummary() {
                const rawVal = parseInt(nominalInput.value, 10) || 0;
                summaryNominal.textContent = formatRpCompact(rawVal);
                summaryTotal.textContent = formatRpCompact(rawVal > 0 ? rawVal + ADMIN_FEE : 0);

                if (rawVal > 0 && rawVal < 100000) {
                    nominalError.textContent = 'Nominal penarikan minimal adalah Rp100.000.';
                    nominalError.classList.remove('d-none');
                } else if (rawVal > availableBalance) {
                    nominalError.textContent = `Saldo Anda tidak mencukupi (Maksimal ${formatRpCompact(availableBalance)}).`;
                    nominalError.classList.remove('d-none');
                } else {
                    nominalError.classList.add('d-none');
                }
            }

            document.getElementById('btnOpenWithdrawModal').addEventListener('click', function() {
                nominalInput.value = '';
                nominalError.classList.add('d-none');
                summaryNominal.textContent = 'Rp0';
                summaryTotal.textContent = 'Rp0';
                document.getElementById('wdMaxBalanceHint').textContent = `Minimal Rp100.000 (Saldo: ${formatRpCompact(availableBalance)})`;
                tarikModal.show();
            });

            nominalInput.addEventListener('input', updateWithdrawSummary);

            formTarikSaldo.addEventListener('submit', function(e) {
                e.preventDefault();
                const amount = parseInt(nominalInput.value, 10) || 0;

                if (amount < 100000) {
                    nominalError.textContent = 'Nominal penarikan minimal adalah Rp100.000.';
                    nominalError.classList.remove('d-none');
                    nominalInput.focus();
                    return;
                }
                if (amount > availableBalance) {
                    nominalError.textContent = `Saldo Anda tidak mencukupi (Saldo tersedia: ${formatRpCompact(availableBalance)}).`;
                    nominalError.classList.remove('d-none');
                    nominalInput.focus();
                    return;
                }

                const destRaw = document.getElementById('wdDestinationSelect').value;
                const methodShort = simplifyDestinationLabel(destRaw);
                const accNum = document.getElementById('wdAccountNumber').value.trim();
                const accHolder = document.getElementById('wdAccountHolder').value.trim().toUpperCase();
                const timeObj = formatNowIndo();
                const randomSeq = String(Math.floor(10 + Math.random() * 89));
                const newWdId = `WD-${timeObj.stamp}-${randomSeq}`;

                const newRecord = {
                    id: newWdId,
                    seller_user_id: currentUserId,
                    seller_username: currentSeller,
                    seller_name: storeName,
                    destination: destRaw,
                    method_short: methodShort,
                    account_number: accNum,
                    account_holder: accHolder,
                    account_display: `${accNum} (${accHolder})`,
                    nominal: amount,
                    admin_fee: ADMIN_FEE,
                    total_deducted: amount + ADMIN_FEE,
                    created_short: timeObj.short,
                    created_full: timeObj.full,
                    timestamp: Date.now(),
                    status: 'Menunggu',
                    ref_number: '',
                    proof_file_name: '',
                    proof_data_url: '',
                    reject_reason: '',
                    verified_at: ''
                };

                const allRequests = getAllPayoutRequests();
                allRequests.unshift(newRecord);
                saveAllPayoutRequests(allRequests);

                const bannerEl = document.getElementById('topWdBanner');
                const bannerTextEl = document.getElementById('topWdBannerText');
                bannerTextEl.innerHTML = `Pengajuan penarikan saldo <strong>${newWdId}</strong> sebesar <strong>${formatRpSpaced(amount)}</strong> berhasil dikirim dan sedang menunggu verifikasi admin.`;
                bannerEl.classList.remove('d-none');
                bannerEl.classList.add('d-flex');

                tarikModal.hide();
                renderSellerWithdrawalsPage();
            });

            document.getElementById('btnCloseTopBanner').addEventListener('click', function() {
                const bannerEl = document.getElementById('topWdBanner');
                bannerEl.classList.remove('d-flex');
                bannerEl.classList.add('d-none');
            });

            // 6. Modal Detail Penarikan Dinamis
            const detailModalEl = document.getElementById('modalDetailPenarikan');
            const detailModal = bootstrap.Modal.getOrCreateInstance(detailModalEl);
            const bannerEl = document.getElementById('detStatusBanner');
            const iconEl = document.getElementById('detStatusIcon');
            const proofSection = document.getElementById('detProofSection');
            let activeProofRecord = null;

            function openSellerDetailModal(wdId) {
                const allRequests = getAllPayoutRequests();
                const data = allRequests.find(r => r.id === wdId);
                if (!data) return;

                activeProofRecord = data;
                document.getElementById('detWdId').textContent = data.id;
                document.getElementById('detWdTime').textContent = data.created_full || data.created_short;
                document.getElementById('detWdMethod').textContent = data.method_short || simplifyDestinationLabel(data.destination);
                document.getElementById('detWdAccount').textContent = data.account_display || `${data.account_number} (${data.account_holder})`;
                document.getElementById('detWdTotal').textContent = formatRpSpaced(data.nominal);

                if (data.status === 'Berhasil') {
                    document.getElementById('detWdStatus').textContent = 'Berhasil';
                    bannerEl.className = 'wd-modal-status-banner is-success';
                    iconEl.className = 'bi bi-check-circle-fill fs-5 text-dark flex-shrink-0';
                    document.getElementById('detStatusText').innerHTML = `Dana telah ditransfer. No. Referensi Mutasi: <strong>${data.ref_number || '-'}</strong>`;

                    proofSection.classList.remove('d-none');
                    document.getElementById('proofRefNo').textContent = ': ' + (data.ref_number || '-');
                    document.getElementById('proofDestAcc').textContent = ': ' + (data.account_display || '-');
                    document.getElementById('proofAmount').textContent = ': Rp ' + Number(data.nominal || 0).toLocaleString('id-ID') + ',00';
                    document.getElementById('proofNote').textContent = ': PAYOUT INDOFX ' + data.id;
                    document.getElementById('proofVerifiedNote').textContent = `Diverifikasi oleh Admin Keuangan IndoFX • ${data.verified_at || data.created_short}`;
                } else if (data.status === 'Gagal') {
                    document.getElementById('detWdStatus').textContent = 'Gagal';
                    bannerEl.className = 'wd-modal-status-banner is-failed';
                    iconEl.className = 'bi bi-file-earmark-x-fill fs-5 text-dark flex-shrink-0';
                    const reasonText = data.reject_reason || 'Nomor rekening tidak ditemukan / nama pemilik tidak sesuai.';
                    document.getElementById('detStatusText').textContent = `${reasonText} Saldo telah dikembalikan ke Saldo Anda.`;
                    proofSection.classList.add('d-none');
                } else {
                    document.getElementById('detWdStatus').textContent = 'Menunggu Verifikasi';
                    bannerEl.className = 'wd-modal-status-banner is-pending';
                    iconEl.className = 'bi bi-hourglass-split fs-5 text-dark flex-shrink-0';
                    document.getElementById('detStatusText').textContent = 'Pengajuan sedang dalam antrean verifikasi.';
                    proofSection.classList.add('d-none');
                }

                detailModal.show();
            }

            // 7. Generator Dokumen Resi Bukti Transfer PNG yang Rapi & Presisi
            function drawRoundedRectPath(ctx, x, y, w, h, r) {
                ctx.beginPath();
                ctx.moveTo(x + r, y);
                ctx.lineTo(x + w - r, y);
                ctx.quadraticCurveTo(x + w, y, x + w, y + r);
                ctx.lineTo(x + w, y + h - r);
                ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
                ctx.lineTo(x + r, y + h);
                ctx.quadraticCurveTo(x, y + h, x, y + h - r);
                ctx.lineTo(x, y + r);
                ctx.quadraticCurveTo(x, y, x + r, y);
                ctx.closePath();
            }

            function triggerFileDownload(hrefUrl, filename) {
                const link = document.createElement('a');
                link.href = hrefUrl;
                link.download = filename;
                link.style.display = 'none';
                document.body.appendChild(link);
                link.click();
                setTimeout(() => document.body.removeChild(link), 150);
            }

            function downloadCleanPayoutReceipt(record) {
                if (!record) return;

                if (record.proof_data_url && record.proof_data_url.startsWith('data:')) {
                    triggerFileDownload(
                        record.proof_data_url,
                        record.proof_file_name || `Bukti_Transfer_${record.id}.png`
                    );
                    return;
                }

                const canvas = document.createElement('canvas');
                const dpr = 2;
                const W = 720;
                const H = 610;
                canvas.width = W * dpr;
                canvas.height = H * dpr;

                const ctx = canvas.getContext('2d');
                ctx.scale(dpr, dpr);

                ctx.fillStyle = '#F3F4F6';
                ctx.fillRect(0, 0, W, H);

                ctx.save();
                ctx.shadowColor = 'rgba(17, 24, 39, 0.08)';
                ctx.shadowBlur = 18;
                ctx.shadowOffsetY = 6;
                drawRoundedRectPath(ctx, 28, 24, W - 56, H - 48, 16);
                ctx.fillStyle = '#FFFFFF';
                ctx.fill();
                ctx.restore();

                drawRoundedRectPath(ctx, 28, 24, W - 56, H - 48, 16);
                ctx.strokeStyle = '#E5E7EB';
                ctx.lineWidth = 1.5;
                ctx.stroke();

                const headerGrad = ctx.createLinearGradient(52, 48, W - 52, 118);
                headerGrad.addColorStop(0, '#004E9A');
                headerGrad.addColorStop(1, '#00356B');
                drawRoundedRectPath(ctx, 52, 48, W - 104, 70, 10);
                ctx.fillStyle = headerGrad;
                ctx.fill();

                ctx.fillStyle = '#FFFFFF';
                ctx.font = '800 18px Inter, system-ui, -apple-system, sans-serif';
                ctx.fillText('BUKTI TRANSFER - KLIKBCA BISNIS', 74, 82);

                ctx.fillStyle = '#DBEAFE';
                ctx.font = '500 12px Inter, system-ui, -apple-system, sans-serif';
                ctx.fillText('IndoFX Digital Asset Marketplace • Sistem Pencairan Dana Penjual', 74, 103);

                drawRoundedRectPath(ctx, 52, 134, W - 104, 44, 8);
                ctx.fillStyle = '#ECFDF5';
                ctx.fill();
                ctx.strokeStyle = '#A7F3D0';
                ctx.lineWidth = 1;
                ctx.stroke();

                ctx.fillStyle = '#15803D';
                ctx.font = '800 14px Inter, system-ui, -apple-system, sans-serif';
                ctx.fillText('✓  TRANSAKSI BERHASIL DIVERIFIKASI', 72, 161);

                const detailRows = [{
                        label: 'ID Withdrawal',
                        value: record.id || '-'
                    },
                    {
                        label: 'Nama Penerima / Toko',
                        value: record.seller_name || record.seller_username || storeName
                    },
                    {
                        label: 'Waktu Pengajuan',
                        value: record.created_full || record.created_short || '-'
                    },
                    {
                        label: 'Bank / E-Wallet Tujuan',
                        value: record.method_short || simplifyDestinationLabel(record.destination) || '-'
                    },
                    {
                        label: 'Rekening / Akun Tujuan',
                        value: record.account_display || `${record.account_number || ''} (${record.account_holder || ''})`
                    },
                    {
                        label: 'No. Referensi Mutasi',
                        value: record.ref_number || '-',
                        bold: true
                    },
                    {
                        label: 'Berita Transfer',
                        value: 'PAYOUT INDOFX ' + (record.id || '')
                    }
                ];

                let y = 212;
                detailRows.forEach((row, index) => {
                    ctx.fillStyle = '#6B7280';
                    ctx.font = '500 13.5px Inter, system-ui, -apple-system, sans-serif';
                    ctx.fillText(row.label, 60, y);

                    ctx.fillStyle = '#111827';
                    ctx.font = row.bold ? '700 13.5px Inter, system-ui, -apple-system, sans-serif' : '600 13.5px Inter, system-ui, -apple-system, sans-serif';
                    ctx.fillText(':  ' + row.value, 265, y);

                    if (index < detailRows.length - 1) {
                        ctx.strokeStyle = '#F3F4F6';
                        ctx.lineWidth = 1;
                        ctx.beginPath();
                        ctx.moveTo(60, y + 13);
                        ctx.lineTo(W - 60, y + 13);
                        ctx.stroke();
                    }
                    y += 35;
                });

                drawRoundedRectPath(ctx, 52, 462, W - 104, 54, 10);
                ctx.fillStyle = '#F9FAFB';
                ctx.fill();
                ctx.strokeStyle = '#E5E7EB';
                ctx.lineWidth = 1;
                ctx.stroke();

                ctx.fillStyle = '#374151';
                ctx.font = '700 14px Inter, system-ui, -apple-system, sans-serif';
                ctx.fillText('Nominal Transfer', 72, 494);

                const nominalFormatted = 'Rp ' + Number(record.nominal || 0).toLocaleString('id-ID') + ',00';
                ctx.fillStyle = '#15803D';
                ctx.font = '800 18px Inter, system-ui, -apple-system, sans-serif';
                ctx.textAlign = 'right';
                ctx.fillText(nominalFormatted, W - 72, 495);
                ctx.textAlign = 'left';

                drawRoundedRectPath(ctx, 52, 528, W - 104, 38, 8);
                ctx.fillStyle = '#F3F4F6';
                ctx.fill();

                ctx.fillStyle = '#6B7280';
                ctx.font = '600 12px Inter, system-ui, -apple-system, sans-serif';
                const verifiedStr = `Diverifikasi oleh Admin Keuangan IndoFX • ${record.verified_at || record.created_short || ''}`;
                ctx.fillText(verifiedStr, 72, 551);

                triggerFileDownload(canvas.toDataURL('image/png'), `Bukti_Transfer_${record.id}.png`);
            }

            const btnDownloadSeller = document.getElementById('btnDownloadProofSeller');
            if (btnDownloadSeller) {
                btnDownloadSeller.addEventListener('click', function() {
                    downloadCleanPayoutReceipt(activeProofRecord);
                });
            }

            document.getElementById('sellerWithdrawalsTableBody').addEventListener('click', function(e) {
                const trigger = e.target.closest('[data-wd-id]');
                if (trigger) {
                    openSellerDetailModal(trigger.getAttribute('data-wd-id'));
                }
            });

            document.getElementById('wdStatusFilter').addEventListener('change', renderSellerWithdrawalsPage);

            window.addEventListener('storage', function(e) {
                if (e.key === PAYOUT_STORAGE_KEY || e.key === FEE_CONFIG_KEY || (e.key && e.key.startsWith('indofx_'))) {
                    renderSellerWithdrawalsPage();
                }
            });

            renderSellerWithdrawalsPage();
        });
    </script>
</body>

</html>