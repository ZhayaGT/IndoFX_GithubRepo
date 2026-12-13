<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$storeName         = (string) ($storeName ?? $_SESSION['store_name'] ?? $_SESSION['name'] ?? 'Penjual');
$availableBalance  = (float) ($availableBalance ?? 0);
$processingBalance = (float) ($processingBalance ?? 0);
$successBalance    = (float) ($successBalance ?? 0);
$adminFee          = (float) ($adminFee ?? 0);
$withdrawals       = $withdrawals ?? [];
$defaultAccount    = $defaultAccount ?? [];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penarikan Saldo - IndoFX</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/dashboard.css">

    <style>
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
            background: transparent;
            border: none;
            padding: 0;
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
        .wd-badge-pending { background-color: #FEF3C7; color: #B45309; }
        .wd-badge-success { background-color: #DCFCE7; color: #15803D; }
        .wd-badge-failed  { background-color: #FEE2E2; color: #B91C1C; }
        .wd-btn-detail {
            background: transparent;
            border: none;
            color: #111827;
            font-size: 1.15rem;
            padding: 0.2rem 0.45rem;
            line-height: 1;
            cursor: pointer;
        }
        .wd-btn-detail:hover { color: #ED6B1D; }
        .wd-pagination-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 20px;
            background-color: #FAF6F3;
            border-top: 1px solid #E5E7EB;
            font-size: 0.82rem;
            color: #7A685D;
            flex-wrap: wrap;
            gap: 10px;
        }
        .wd-pagination-btns {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-page-wd {
            min-width: 32px;
            height: 32px;
            padding: 0 10px;
            border-radius: 6px;
            border: 1px solid #D8C8BD;
            background-color: #FFFFFF;
            color: #3C2A21;
            font-size: 0.82rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-page-wd:hover:not(:disabled):not(.active) {
            background-color: #F5EBE4;
            border-color: #BFA89A;
        }
        .btn-page-wd.active {
            background-color: #ED6B1D;
            border-color: #ED6B1D;
            color: #FFFFFF;
        }
        .btn-page-wd:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }
        .wd-modal-content {
            border-radius: 16px;
            border: none;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.16);
            overflow: hidden;
        }
        .wd-modal-header { padding: 1.35rem 1.65rem 1.1rem; border-bottom: 1px solid #E5E7EB; }
        .wd-modal-title  { font-size: 1.25rem; font-weight: 800; color: #111827; }
        .wd-modal-body   { padding: 1.35rem 1.65rem; background-color: #FFFFFF; }
        .wd-detail-box {
            background-color: #F7F7F7;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            padding: 1.15rem 1.35rem;
        }
        .wd-total-box {
            background-color: #F4F4F4;
            border: 1px solid #E5E7EB;
            border-radius: 10px;
            padding: 0.85rem 1.25rem;
        }
        .wd-detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            padding: 0.42rem 0;
            font-size: 0.875rem;
        }
        .wd-detail-label { color: #785A4E; font-weight: 500; font-size: 0.875rem; }
        .wd-detail-val   { color: #4A2E22; font-weight: 600; text-align: right; }
        .wd-detail-val.is-total { font-size: 0.95rem; font-weight: 800; color: #3C2A21; }
        .wd-modal-status-banner {
            border-radius: 10px;
            padding: 0.9rem 1.15rem;
            font-size: 0.84rem;
            line-height: 1.45;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .wd-modal-status-banner.is-success { background-color: #E3F5EA; border: 1px solid #C6EBD5; color: #1F2937; }
        .wd-modal-status-banner.is-pending { background-color: #FBE8D8; border: 1px solid #F2D3B8; color: #1F2937; }
        .wd-modal-status-banner.is-failed  { background-color: #FADEDE; border: 1px solid #F3C2C2; color: #1F2937; }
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
        }
        .btn-unduh-bukti:hover { background-color: #2B2B2B; color: #FFFFFF; }
        .wd-receipt-card { background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 10px; padding: 0.9rem; }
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
        .wd-receipt-key { color: #6B7280; font-weight: 500; }
        .wd-receipt-val { color: #1F2937; font-weight: 700; }
        .wd-receipt-val.is-nominal { color: #15803D; font-weight: 800; }
        .wd-receipt-footer-note {
            background-color: #F3F4F6;
            color: #6B7280;
            font-size: 0.7rem;
            font-weight: 600;
            padding: 0.55rem 0.85rem;
            border-radius: 6px;
            margin-top: 0.85rem;
        }
        .wd-modal-footer { padding: 1rem 1.65rem 1.25rem; border-top: 1px solid #E5E7EB; background-color: #FFFFFF; }
        .btn-tutup-modal {
            background-color: #FFFFFF;
            color: #111827;
            border: 1px solid #D1D5DB;
            font-weight: 700;
            font-size: 0.875rem;
            padding: 0.5rem 1.5rem;
            border-radius: 10px;
        }
        .wd-form-label { font-size: 0.85rem; font-weight: 700; color: #111827; margin-bottom: 0.45rem; }
        .wd-form-control, .wd-form-select {
            border-radius: 10px;
            border: 1px solid #D1D5DB;
            padding: 0.65rem 0.95rem;
            font-size: 0.875rem;
            color: #1F2937;
            background-color: #FFFFFF;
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
        .btn-submit-tarik {
            background-color: #ED6B1D;
            color: #FFFFFF;
            border: none;
            font-weight: 700;
            font-size: 0.875rem;
            padding: 0.55rem 1.75rem;
            border-radius: 10px;
        }
        .btn-submit-tarik:hover { background-color: #D85C12; color: #FFFFFF; }
    </style>
</head>

<body class="dashboard-body">

    <!-- 1. Header Navbar Oranye Dashboard -->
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

            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h2 class="dash-page-title mb-0">Penarikan Saldo</h2>
                <button type="button" class="btn btn-tarik-saldo" id="btnOpenWithdrawModal">
                    Tarik Saldo
                </button>
            </div>

            <?php if (!empty($_SESSION['success_msg'])): ?>
                <div class="wd-alert-banner d-flex align-items-center justify-content-between mb-4" role="alert">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-check-circle-fill text-dark fs-5"></i>
                        <span><?= htmlspecialchars((string) $_SESSION['success_msg'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <button type="button" class="btn-close position-static p-1 ms-3" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
                <?php unset($_SESSION['success_msg']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger py-2 px-3 mb-4 small" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <?= htmlspecialchars((string) $_SESSION['error_msg'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['error_msg']); ?>
            <?php endif; ?>

            <!-- 3 Kartu Ringkasan Saldo dari Database -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-md-4">
                    <div class="wd-stat-card h-100">
                        <span class="wd-stat-label d-block mb-2">Saldo Anda</span>
                        <div class="wd-stat-value">Rp<?= number_format($availableBalance, 0, ',', '.') ?></div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="wd-stat-card h-100">
                        <span class="wd-stat-label d-block mb-2">Dalam Proses</span>
                        <div class="wd-stat-value is-processing">Rp<?= number_format($processingBalance, 0, ',', '.') ?></div>
                    </div>
                </div>

                <div class="col-12 col-md-4">
                    <div class="wd-stat-card h-100">
                        <span class="wd-stat-label d-block mb-2">Berhasil Cair</span>
                        <div class="wd-stat-value">Rp<?= number_format($successBalance, 0, ',', '.') ?></div>
                    </div>
                </div>
            </div>

            <!-- Sub-header Daftar Penarikan & Filter -->
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h5 class="fw-bold text-dark mb-0 fs-6">Daftar Penarikan Saldo</h5>
                <select class="form-select wd-filter-select w-auto" id="wdStatusFilter" aria-label="Filter Status Penarikan">
                    <option value="all" selected>Semua Status</option>
                    <option value="Menunggu">Menunggu</option>
                    <option value="Berhasil">Berhasil</option>
                    <option value="Gagal">Gagal</option>
                </select>
            </div>

            <!-- Tabel Daftar Penarikan Saldo -->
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

                <div class="wd-pagination-bar" id="wdPaginationBar" style="display: none;">
                    <span id="wdPaginationInfo">Menampilkan 0 dari 0 penarikan</span>
                    <div class="wd-pagination-btns" id="wdPaginationBtns"></div>
                </div>
            </div>

        </main>
    </div>

    <!-- Modal 1: Formulir Penarikan Saldo (POST ke Backend) -->
    <div class="modal fade" id="modalTarikSaldo" tabindex="-1" aria-labelledby="modalTarikSaldoLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 540px;">
            <div class="modal-content wd-modal-content">
                <div class="wd-modal-header">
                    <h5 class="wd-modal-title mb-0" id="modalTarikSaldoLabel">Formulir Penarikan Saldo</h5>
                </div>

                <form id="formTarikSaldo" action="/dashboard/withdrawals" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="wd-modal-body">
                        <div class="mb-3">
                            <label for="wdDestinationSelect" class="wd-form-label">Bank / E-Wallet Tujuan</label>
                            <select class="form-select wd-form-select" id="wdDestinationSelect" name="destination" required>
                                <option value="Transfer Bank - BCA" selected>Transfer Bank - BCA</option>
                                <option value="Transfer Bank - Mandiri">Transfer Bank - Mandiri</option>
                                <option value="Transfer Bank - BNI">Transfer Bank - BNI</option>
                                <option value="Transfer Bank - BRI">Transfer Bank - BRI</option>
                                <option value="E-Wallet - GoPay">E-Wallet - GoPay</option>
                                <option value="E-Wallet - DANA">E-Wallet - DANA</option>
                                <option value="E-Wallet - OVO">E-Wallet - OVO</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="wdAccountNumber" class="wd-form-label">
                                Nomor Rekening / E-Wallet <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control wd-form-control" id="wdAccountNumber" name="account_number"
                                   value="<?= htmlspecialchars((string) ($defaultAccount['account_number'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                   placeholder="Masukkan nomor rekening atau nomor HP E-Wallet"
                                   pattern="[0-9]{6,25}" title="Masukkan 6-25 digit angka tanpa spasi" required>
                        </div>

                        <div class="mb-3">
                            <label for="wdAccountHolder" class="wd-form-label">
                                Nama Pemilik Rekening / E-Wallet <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control wd-form-control" id="wdAccountHolder" name="account_holder"
                                   value="<?= htmlspecialchars((string) ($defaultAccount['account_holder'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                   placeholder="Masukkan nama lengkap pemilik rekening" maxlength="100" required>
                        </div>

                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="wdNominalInput" class="wd-form-label mb-0">
                                    Nominal Penarikan <span class="text-danger">*</span>
                                </label>
                                <span class="text-muted" style="font-size: 0.78rem;">
                                    Minimal Rp100.000
                                </span>
                            </div>
                            <div class="input-group wd-nominal-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" class="form-control" id="wdNominalInput" name="nominal"
                                       placeholder="100000" min="100000" max="<?= (int) floor($availableBalance) ?>" step="1000" required>
                            </div>
                            <div class="text-danger small mt-1 d-none" id="wdNominalError"></div>
                        </div>

                        <div class="wd-total-box mt-3 d-flex justify-content-between align-items-center">
                            <span class="wd-detail-label">Total</span>
                            <span class="wd-detail-val is-total" id="summaryTotal">Rp0</span>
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

                    <div class="wd-proof-wrapper mt-3 d-none" id="detProofSection">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold text-dark" style="font-size: 0.875rem;">Bukti Transfer</span>
                            <button type="button" class="btn-unduh-bukti" id="btnDownloadProofSeller">
                                <i class="bi bi-download"></i>
                                <span>Unduh</span>
                            </button>
                        </div>

                        <div id="sellerProofImageWrap" class="mb-3 d-none text-center bg-white border rounded-3 p-2">
                            <img id="sellerProofImage" src="" alt="Bukti Transfer" class="img-fluid rounded" style="max-height: 260px; object-fit: contain;">
                        </div>

                        <div class="wd-receipt-card" id="sellerReceiptFallbackCard">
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
        const storeName        = <?= json_encode($storeName, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
        const availableBalance = <?= json_encode($availableBalance) ?>;
        const ADMIN_FEE        = 0;
        const allWithdrawals   = <?= json_encode($withdrawals, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;

        const WD_PER_PAGE = 5;
        let currentWdPage = 1;

        function escapeHtml(text) {
            return String(text === null || text === undefined ? '' : text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function formatRpCompact(amount) {
            return 'Rp' + Math.max(0, Number(amount) || 0).toLocaleString('id-ID');
        }

        function formatRpSpaced(amount) {
            return 'Rp ' + Math.max(0, Number(amount) || 0).toLocaleString('id-ID');
        }

        function renderWdPaginationControls(totalPages) {
            const container = document.getElementById('wdPaginationBtns');
            if (!container) return;

            let html = `
                <button type="button" class="btn-page-wd" ${currentWdPage === 1 ? 'disabled' : ''} onclick="goToWdPage(${currentWdPage - 1})" title="Sebelumnya">
                    <i class="bi bi-chevron-left"></i>
                </button>
            `;

            const startPage = Math.max(1, Math.min(currentWdPage - 2, totalPages - 4));
            const endPage   = Math.min(totalPages, startPage + 4);

            for (let i = startPage; i <= endPage; i++) {
                html += `
                    <button type="button" class="btn-page-wd ${i === currentWdPage ? 'active' : ''}" onclick="goToWdPage(${i})">
                        ${i}
                    </button>
                `;
            }

            html += `
                <button type="button" class="btn-page-wd" ${currentWdPage === totalPages ? 'disabled' : ''} onclick="goToWdPage(${currentWdPage + 1})" title="Berikutnya">
                    <i class="bi bi-chevron-right"></i>
                </button>
            `;

            container.innerHTML = html;
        }

        function goToWdPage(page) {
            currentWdPage = page;
            renderWithdrawalsTable();
        }

        function renderWithdrawalsTable() {
            const filterVal      = document.getElementById('wdStatusFilter').value;
            const list           = filterVal === 'all' ? allWithdrawals : allWithdrawals.filter(r => r.status === filterVal);
            const tbody          = document.getElementById('sellerWithdrawalsTableBody');
            const paginationBar  = document.getElementById('wdPaginationBar');
            const paginationInfo = document.getElementById('wdPaginationInfo');

            const totalItems = list.length;

            if (totalItems === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted small">
                            Belum ada riwayat penarikan saldo.
                        </td>
                    </tr>
                `;
                if (paginationBar) paginationBar.style.display = 'none';
                return;
            }

            const totalPages = Math.max(1, Math.ceil(totalItems / WD_PER_PAGE));
            currentWdPage    = Math.min(Math.max(1, currentWdPage), totalPages);

            const startIndex = (currentWdPage - 1) * WD_PER_PAGE;
            const endIndex   = Math.min(startIndex + WD_PER_PAGE, totalItems);
            const pageData   = list.slice(startIndex, endIndex);

            tbody.innerHTML = pageData.map(item => {
                let badgeHtml = `<span class="wd-badge wd-badge-pending">Menunggu</span>`;
                if (item.status === 'Berhasil') {
                    badgeHtml = `<span class="wd-badge wd-badge-success">Berhasil</span>`;
                } else if (item.status === 'Gagal') {
                    badgeHtml = `<span class="wd-badge wd-badge-failed">Gagal</span>`;
                }

                return `
                    <tr>
                        <td>
                            <button type="button" class="wd-id-link" data-wd-id="${escapeHtml(item.id)}">
                                ${escapeHtml(item.id)}
                            </button>
                        </td>
                        <td class="fw-bold text-dark">${escapeHtml(item.method_short)}</td>
                        <td class="text-muted">${escapeHtml(item.created_short)}</td>
                        <td class="fw-bold text-dark">${formatRpSpaced(item.nominal)}</td>
                        <td class="text-center">${badgeHtml}</td>
                        <td class="text-center">
                            <button type="button" class="wd-btn-detail" title="Detail Penarikan" data-wd-id="${escapeHtml(item.id)}">
                                <i class="bi bi-eye"></i>
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');

            if (paginationBar) paginationBar.style.display = 'flex';
            if (paginationInfo) {
                paginationInfo.textContent = `Menampilkan ${startIndex + 1}-${endIndex} dari ${totalItems} penarikan`;
            }
            renderWdPaginationControls(totalPages);
        }

        document.addEventListener('DOMContentLoaded', function() {
            renderWithdrawalsTable();

            const tarikModal   = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalTarikSaldo'));
            const detailModal  = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetailPenarikan'));
            const nominalInput = document.getElementById('wdNominalInput');
            const nominalError = document.getElementById('wdNominalError');
            const sumTotal     = document.getElementById('summaryTotal');
            const formTarik    = document.getElementById('formTarikSaldo');

            function validateNominal() {
                const rawVal    = parseInt(nominalInput.value, 10) || 0;
                const totalNeed = rawVal > 0 ? rawVal + ADMIN_FEE : 0;
                sumTotal.textContent = formatRpCompact(totalNeed);

                if (rawVal > 0 && rawVal < 100000) {
                    nominalError.textContent = 'Nominal penarikan minimal adalah Rp100.000.';
                    nominalError.classList.remove('d-none');
                    return false;
                }
                if (totalNeed > availableBalance) {
                    nominalError.textContent = `Saldo tidak mencukupi (saldo Anda ${formatRpCompact(availableBalance)}).`;
                    nominalError.classList.remove('d-none');
                    return false;
                }
                nominalError.classList.add('d-none');
                return true;
            }

            document.getElementById('btnOpenWithdrawModal').addEventListener('click', function() {
                nominalInput.value = '';
                nominalError.classList.add('d-none');
                sumTotal.textContent = 'Rp0';
                tarikModal.show();
            });

            nominalInput.addEventListener('input', validateNominal);

            formTarik.addEventListener('submit', function(e) {
                const rawVal = parseInt(nominalInput.value, 10) || 0;
                if (rawVal < 100000 || !validateNominal()) {
                    e.preventDefault();
                    nominalInput.focus();
                    return;
                }
                const btn = document.getElementById('btnSubmitWithdraw');
                btn.disabled = true;
                btn.textContent = 'Memproses...';
            });

            let activeProofRecord = null;
            document.getElementById('sellerWithdrawalsTableBody').addEventListener('click', function(e) {
                const trigger = e.target.closest('[data-wd-id]');
                if (!trigger) return;

                const wdId = trigger.getAttribute('data-wd-id');
                const data = allWithdrawals.find(r => String(r.id) === String(wdId));
                if (!data) return;

                activeProofRecord = data;
                document.getElementById('detWdId').textContent      = data.id;
                document.getElementById('detWdTime').textContent    = data.created_full || data.created_short;
                document.getElementById('detWdMethod').textContent  = data.method_short;
                document.getElementById('detWdAccount').textContent = data.account_display;
                document.getElementById('detWdTotal').textContent   = formatRpSpaced(data.nominal);

                const bannerEl     = document.getElementById('detStatusBanner');
                const iconEl       = document.getElementById('detStatusIcon');
                const proofSection = document.getElementById('detProofSection');

                if (data.status === 'Berhasil') {
                    document.getElementById('detWdStatus').textContent = 'Berhasil';
                    bannerEl.className = 'wd-modal-status-banner is-success';
                    iconEl.className   = 'bi bi-check-circle-fill fs-5 text-dark flex-shrink-0';
                    document.getElementById('detStatusText').innerHTML = `Dana telah ditransfer. No. Referensi Mutasi: <strong>${escapeHtml(data.ref_number || '-')}</strong>`;

                    proofSection.classList.remove('d-none');

                    const imgWrap = document.getElementById('sellerProofImageWrap');
                    const imgEl   = document.getElementById('sellerProofImage');
                    const cardEl  = document.getElementById('sellerReceiptFallbackCard');
                    const isPdf   = data.proof_url && /\.pdf(\?|$)/i.test(data.proof_url);

                    if (data.proof_url && !isPdf) {
                        imgEl.src = data.proof_url;
                        imgWrap.classList.remove('d-none');
                        cardEl.classList.add('d-none');
                    } else {
                        imgEl.src = '';
                        imgWrap.classList.add('d-none');
                        cardEl.classList.remove('d-none');
                    }

                    document.getElementById('proofRefNo').textContent        = ': ' + (data.ref_number || '-');
                    document.getElementById('proofDestAcc').textContent      = ': ' + (data.account_display || '-');
                    document.getElementById('proofAmount').textContent       = ': Rp ' + Number(data.nominal || 0).toLocaleString('id-ID') + ',00';
                    document.getElementById('proofNote').textContent         = ': PAYOUT INDOFX ' + data.id;
                    document.getElementById('proofVerifiedNote').textContent = `Diverifikasi oleh Admin Keuangan IndoFX • ${data.verified_at || data.created_short}`;
                } else if (data.status === 'Gagal') {
                    document.getElementById('detWdStatus').textContent = 'Gagal';
                    bannerEl.className = 'wd-modal-status-banner is-failed';
                    iconEl.className   = 'bi bi-x-circle-fill fs-5 text-danger flex-shrink-0';
                    document.getElementById('detStatusText').innerHTML = `Pengajuan penarikan ditolak${data.reject_reason ? ': <strong>' + escapeHtml(data.reject_reason) + '</strong>' : '.'}`;
                    proofSection.classList.add('d-none');
                } else {
                    document.getElementById('detWdStatus').textContent = 'Menunggu';
                    bannerEl.className = 'wd-modal-status-banner is-pending';
                    iconEl.className   = 'bi bi-hourglass-split fs-5 text-dark flex-shrink-0';
                    document.getElementById('detStatusText').textContent = 'Pengajuan penarikan saldo sedang menunggu proses verifikasi & transfer oleh Admin.';
                    proofSection.classList.add('d-none');
                }

                detailModal.show();
            });

            document.getElementById('wdStatusFilter').addEventListener('change', function() {
                currentWdPage = 1;
                renderWithdrawalsTable();
            });

            document.getElementById('btnDownloadProofSeller').addEventListener('click', function() {
                if (!activeProofRecord) return;
                if (activeProofRecord.proof_url) {
                    window.open(activeProofRecord.proof_url, '_blank', 'noopener');
                    return;
                }
                const canvas = document.createElement('canvas');
                canvas.width  = 1440;
                canvas.height = 960;
                const ctx = canvas.getContext('2d');
                ctx.scale(2, 2);

                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, 720, 480);
                ctx.fillStyle = '#004E9A';
                ctx.fillRect(32, 32, 656, 60);
                ctx.fillStyle = '#FFFFFF';
                ctx.font = '800 17px Inter, sans-serif';
                ctx.fillText('BUKTI TRANSFER - KLIKBCA BISNIS', 52, 68);

                ctx.fillStyle = '#15803D';
                ctx.font = '800 14px Inter, sans-serif';
                ctx.fillText('✓ TRANSAKSI BERHASIL DIVERIFIKASI', 44, 126);

                const rows = [
                    ['ID Withdrawal', activeProofRecord.id],
                    ['Penerima / Toko', storeName],
                    ['Tujuan Pencairan', activeProofRecord.method_short],
                    ['Rekening / Akun', activeProofRecord.account_display],
                    ['No. Referensi', activeProofRecord.ref_number || '-'],
                    ['Nominal Transfer', 'Rp ' + Number(activeProofRecord.nominal || 0).toLocaleString('id-ID') + ',00'],
                    ['Berita Transfer', 'PAYOUT INDOFX ' + activeProofRecord.id]
                ];
                let y = 166;
                rows.forEach(([k, v]) => {
                    ctx.fillStyle = '#6B7280';
                    ctx.font = '500 13px Inter, sans-serif';
                    ctx.fillText(k, 44, y);
                    ctx.fillStyle = '#111827';
                    ctx.font = '700 13px Inter, sans-serif';
                    ctx.fillText(':  ' + String(v || '-'), 220, y);
                    y += 34;
                });

                const link = document.createElement('a');
                link.href = canvas.toDataURL('image/png');
                link.download = `Bukti_Transfer_${activeProofRecord.id}.png`;
                link.click();
            });
        });
    </script>
</body>

</html>