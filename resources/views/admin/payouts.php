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
    <title>Verifikasi Penarikan Dana - Admin IndoFX</title>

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
        .payout-section-label {
            font-size: 1rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 0.75rem;
        }

        .payout-search-box {
            position: relative;
            width: 100%;
            max-width: 340px;
        }

        .payout-search-box i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #111827;
            font-size: 0.9rem;
            pointer-events: none;
        }

        .payout-search-input {
            width: 100%;
            background-color: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 10px;
            padding: 0.52rem 0.95rem 0.52rem 2.35rem;
            font-size: 0.8125rem;
            color: #1F2937;
            outline: none;
        }

        .payout-search-input::placeholder {
            color: #6B7280;
            text-decoration: underline;
        }

        .payout-search-input:focus {
            border-color: #ED6B1D;
            box-shadow: 0 0 0 3px rgba(237, 107, 29, 0.12);
        }

        .payout-filter-select {
            min-width: 185px;
            background-color: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 10px;
            padding: 0.52rem 2.1rem 0.52rem 0.9rem;
            font-size: 0.8125rem;
            font-weight: 500;
            color: #1F2937;
        }

        .payout-filter-select:focus {
            border-color: #ED6B1D;
            box-shadow: 0 0 0 3px rgba(237, 107, 29, 0.12);
        }

        .payout-table-card {
            background-color: #FFFFFF;
            border-radius: 12px;
            border: 1px solid #E5E7EB;
            overflow: hidden;
        }

        .table-payout thead th {
            background-color: #ED6B1D !important;
            color: #FFFFFF !important;
            font-size: 0.8125rem;
            font-weight: 600;
            padding: 0.95rem 1.35rem;
            border: none;
            white-space: nowrap;
        }

        .table-payout tbody td {
            padding: 1.05rem 1.35rem;
            font-size: 0.85rem;
            border-bottom: 1px solid #F3F4F6;
            vertical-align: middle;
        }

        .table-payout tbody tr:last-child td {
            border-bottom: none;
        }

        .payout-id-link {
            color: #2563EB;
            font-weight: 700;
            text-decoration: none;
        }

        .payout-id-link:hover {
            text-decoration: underline;
            color: #1D4ED8;
        }

        .payout-badge {
            display: inline-block;
            padding: 0.25rem 0.9rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .payout-badge-pending {
            background-color: #FEF3C7;
            color: #B45309;
        }

        .payout-badge-success {
            background-color: #DCFCE7;
            color: #15803D;
        }

        .payout-badge-failed {
            background-color: #FEE2E2;
            color: #B91C1C;
        }

        .btn-payout-eye {
            background: transparent;
            border: none;
            color: #111827;
            font-size: 1.15rem;
            padding: 0.2rem 0.45rem;
            line-height: 1;
            cursor: pointer;
        }

        .btn-payout-eye:hover {
            color: #ED6B1D;
        }

        .admin-wd-modal-content {
            border-radius: 16px;
            border: none;
            box-shadow: 0 20px 45px rgba(0, 0, 0, 0.16);
            overflow: hidden;
        }

        .admin-wd-modal-header {
            padding: 1.35rem 1.65rem 1.1rem;
            border-bottom: 1px solid #E5E7EB;
        }

        .admin-wd-modal-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: #111827;
        }

        .admin-wd-modal-body {
            padding: 1.35rem 1.65rem;
            background-color: #FFFFFF;
        }

        .admin-wd-info-box {
            background-color: #F7F7F7;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            padding: 1.15rem 1.35rem;
        }

        .admin-wd-info-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            padding: 0.38rem 0;
            font-size: 0.875rem;
        }

        .admin-wd-info-label {
            color: #785A4E;
            font-weight: 500;
        }

        .admin-wd-info-val {
            color: #4A2E22;
            font-weight: 600;
            text-align: right;
        }

        .admin-wd-info-val.is-bold {
            font-weight: 700;
        }

        .admin-wd-info-divider {
            border-top: 1px solid #E5E7EB;
            margin: 0.65rem 0 0.45rem;
        }

        .admin-wd-nominal-val {
            font-size: 1.15rem;
            font-weight: 800;
            color: #4A2E22;
        }

        .admin-wd-decision-box {
            background-color: #F7F7F7;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            padding: 1.15rem 1.25rem;
            margin-top: 1rem;
        }

        .admin-wd-toggle-wrap {
            display: grid;
            grid-template-columns: 1fr 1fr;
            background-color: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 10px;
            padding: 0.25rem;
            gap: 0.25rem;
            margin-bottom: 1rem;
        }

        .btn-wd-decision-tab {
            border: none;
            background: transparent;
            border-radius: 8px;
            padding: 0.45rem 0.75rem;
            font-size: 0.82rem;
            font-weight: 700;
            color: #1F2937;
            transition: all 0.15s ease;
        }

        .btn-wd-decision-tab.active-approve {
            background-color: #E3F5EA;
            color: #15803D;
        }

        .btn-wd-decision-tab.active-reject {
            background-color: #FADEDE;
            color: #B91C1C;
        }

        .admin-wd-field-label {
            font-size: 0.82rem;
            font-weight: 700;
            color: #111827;
            margin-bottom: 0.4rem;
            display: block;
        }

        .admin-wd-input,
        .admin-wd-textarea {
            width: 100%;
            background-color: #FFFFFF;
            border: 1px solid #D1D5DB;
            border-radius: 10px;
            padding: 0.6rem 0.9rem;
            font-size: 0.84rem;
            color: #1F2937;
        }

        .admin-wd-input:focus,
        .admin-wd-textarea:focus {
            outline: none;
            border-color: #ED6B1D;
            box-shadow: 0 0 0 3px rgba(237, 107, 29, 0.14);
        }

        .admin-wd-file-input {
            background-color: #FFFFFF;
            border: 1px solid #D1D5DB;
            border-radius: 10px;
            font-size: 0.82rem;
            padding: 0.42rem 0.75rem;
        }

        .admin-wd-banner {
            border-radius: 10px;
            padding: 0.9rem 1.15rem;
            font-size: 0.83rem;
            line-height: 1.45;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-top: 1rem;
        }

        .admin-wd-banner.is-success {
            background-color: #E3F5EA;
            border: 1px solid #C6EBD5;
            color: #1F2937;
        }

        .admin-wd-banner.is-failed {
            background-color: #FADEDE;
            border: 1px solid #F3C2C2;
            color: #1F2937;
        }

        .admin-wd-proof-box {
            background-color: #F7F7F7;
            border: 1px solid #E5E7EB;
            border-radius: 12px;
            padding: 1.15rem 1.25rem;
            margin-top: 1rem;
        }

        .btn-admin-unduh {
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

        .btn-admin-unduh:hover {
            background-color: #2B2B2B;
            color: #FFFFFF;
        }

        .admin-wd-receipt {
            background-color: #FFFFFF;
            border: 1px solid #E5E7EB;
            border-radius: 10px;
            padding: 0.9rem;
        }

        .admin-wd-receipt-head {
            background-color: #004E9A;
            color: #FFFFFF;
            font-weight: 800;
            font-size: 0.82rem;
            letter-spacing: 0.03em;
            padding: 0.65rem 1rem;
            border-radius: 4px;
            margin-bottom: 0.85rem;
        }

        .admin-wd-receipt-status {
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

        .admin-wd-receipt-grid {
            display: grid;
            grid-template-columns: 135px 1fr;
            row-gap: 0.45rem;
            font-size: 0.76rem;
        }

        .admin-wd-receipt-key {
            color: #6B7280;
            font-weight: 500;
        }

        .admin-wd-receipt-val {
            color: #1F2937;
            font-weight: 700;
        }

        .admin-wd-receipt-val.is-nominal {
            color: #15803D;
            font-weight: 800;
        }

        .admin-wd-receipt-note {
            background-color: #F3F4F6;
            color: #6B7280;
            font-size: 0.7rem;
            font-weight: 600;
            padding: 0.55rem 0.85rem;
            border-radius: 6px;
            margin-top: 0.85rem;
        }

        .admin-wd-modal-footer {
            padding: 1rem 1.65rem 1.25rem;
            border-top: 1px solid #E5E7EB;
            background-color: #FFFFFF;
            display: flex;
            justify-content: flex-end;
            gap: 0.65rem;
        }

        .btn-admin-modal-close {
            background-color: #FFFFFF;
            color: #111827;
            border: 1px solid #D1D5DB;
            font-weight: 700;
            font-size: 0.875rem;
            padding: 0.5rem 1.5rem;
            border-radius: 10px;
        }

        .btn-admin-modal-close:hover {
            background-color: #F9FAFB;
            color: #111827;
        }

        .btn-admin-modal-confirm {
            background-color: #ED6B1D;
            color: #FFFFFF;
            border: none;
            font-weight: 700;
            font-size: 0.875rem;
            padding: 0.5rem 1.65rem;
            border-radius: 10px;
        }

        .btn-admin-modal-confirm:hover {
            background-color: #D85C12;
            color: #FFFFFF;
        }
    </style>
</head>

<body class="admin-body">
    <div class="alert alert-warning m-3" role="status">Pratinjau fitur: pengaturan dan pengajuan di halaman ini disimpan di browser ini. Belum memproses atau memindahkan dana.</div>

    <!-- 1. Header Navbar Oranye Admin -->
    <nav class="navbar navbar-admin sticky-top">
        <div class="navbar-admin-container">
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/admin/dashboard">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                    <path d="M12 2L20.66 7V17L12 22L3.34 17V7L12 2Z" fill="#ED6B1D" stroke="#1A1A1A" stroke-width="1.8" stroke-linejoin="round" />
                    <path d="M12 2L20.66 7L12 12L3.34 7L12 2Z" fill="#FDBA74" stroke="#1A1A1A" stroke-width="1.5" stroke-linejoin="round" />
                    <path d="M12 12V22" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L20.66 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L3.34 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 4.5L16.5 7L12 9.5L7.5 7L12 4.5Z" fill="#FED7AA" stroke="#1A1A1A" stroke-width="1" stroke-linejoin="round" />
                </svg>
                <span class="brand-text text-white fw-bold fs-6">IndoFX</span>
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
                <a href="/admin/seller-requests" class="admin-sidebar-link">
                    <span><i class="bi bi-person-badge me-2"></i>Pengajuan Penjual</span>
                    <span class="admin-sidebar-badge" id="sidebarSellerReqBadge">0</span>
                </a>
                <a href="/admin/transactions" class="admin-sidebar-link">
                    <span><i class="bi bi-currency-dollar me-2"></i>Monitor Transaksi</span>
                </a>
                <a href="/admin/payouts" class="admin-sidebar-link active">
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
            <h1 class="admin-page-title">Verifikasi Penarikan Dana</h1>
            <p class="admin-page-sub mb-4">Verifikasi penarikan Saldo Penjual</p>

            <!-- Sub-judul Antrean & Filter Bar -->
            <div class="payout-section-label">Antrean</div>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div class="payout-search-box">
                    <i class="bi bi-search"></i>
                    <input type="text" class="payout-search-input" id="adminPayoutSearch" placeholder="Cari Nama Penjual atau ID...">
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <select class="form-select payout-filter-select w-auto" id="adminPayoutStatusFilter" aria-label="Filter Status Penarikan">
                        <option value="all" selected>Semua Status Penarikan</option>
                        <option value="Menunggu">Menunggu</option>
                        <option value="Berhasil">Berhasil</option>
                        <option value="Gagal">Gagal</option>
                    </select>

                    <select class="form-select payout-filter-select w-auto" id="adminPayoutSortFilter" aria-label="Urut Berdasarkan">
                        <option value="newest" selected>Urut Berdasarkan</option>
                        <option value="newest">Terbaru</option>
                        <option value="oldest">Terlama</option>
                    </select>
                </div>
            </div>

            <!-- Tabel Antrean Verifikasi Payout Dinamis -->
            <div class="payout-table-card">
                <div class="table-responsive">
                    <table class="table table-payout align-middle mb-0">
                        <thead>
                            <tr>
                                <th scope="col">ID Withdrawal</th>
                                <th scope="col">Nama</th>
                                <th scope="col">Tanggal &amp; Waktu</th>
                                <th scope="col" class="text-center">Status</th>
                                <th scope="col" class="text-center">Detail</th>
                            </tr>
                        </thead>
                        <tbody id="adminPayoutTableBody"></tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Modal Detail Penarikan Admin -->
    <div class="modal fade" id="modalAdminPayoutDetail" tabindex="-1" aria-labelledby="modalAdminPayoutDetailLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 540px;">
            <div class="modal-content admin-wd-modal-content">
                <div class="admin-wd-modal-header">
                    <h5 class="admin-wd-modal-title mb-0" id="modalAdminPayoutDetailLabel">Detail Penarikan</h5>
                </div>

                <div class="admin-wd-modal-body">
                    <div class="admin-wd-info-box">
                        <div class="admin-wd-info-row">
                            <span class="admin-wd-info-label">ID Withdrawal</span>
                            <span class="admin-wd-info-val" id="admWdId">-</span>
                        </div>
                        <div class="admin-wd-info-row">
                            <span class="admin-wd-info-label">Nama</span>
                            <span class="admin-wd-info-val is-bold" id="admWdSellerName">-</span>
                        </div>
                        <div class="admin-wd-info-row">
                            <span class="admin-wd-info-label">Waktu Pengajuan</span>
                            <span class="admin-wd-info-val" id="admWdTime">-</span>
                        </div>
                        <div class="admin-wd-info-row">
                            <span class="admin-wd-info-label">Bank / E-Wallet</span>
                            <span class="admin-wd-info-val" id="admWdMethod">-</span>
                        </div>
                        <div class="admin-wd-info-row">
                            <span class="admin-wd-info-label">Nomor Rekening / E-Wallet</span>
                            <span class="admin-wd-info-val" id="admWdAccount">-</span>
                        </div>
                        <div class="admin-wd-info-row">
                            <span class="admin-wd-info-label">Status</span>
                            <span class="admin-wd-info-val" id="admWdStatus">-</span>
                        </div>

                        <div class="admin-wd-info-divider"></div>

                        <div class="admin-wd-info-row pb-0">
                            <span class="admin-wd-info-label">Nominal Penarikan</span>
                            <span class="admin-wd-nominal-val" id="admWdAmount">-</span>
                        </div>
                    </div>

                    <!-- Section A: Panel Verifikasi (Khusus Status Menunggu) -->
                    <div class="admin-wd-decision-box d-none" id="admWdDecisionSection">
                        <div class="admin-wd-toggle-wrap">
                            <button type="button" class="btn-wd-decision-tab active-approve" id="tabDecisionApprove">Berhasil</button>
                            <button type="button" class="btn-wd-decision-tab" id="tabDecisionReject">Gagal</button>
                        </div>

                        <!-- Form Sub-tab Berhasil -->
                        <div id="formApproveFields">
                            <div class="mb-3">
                                <label for="admRefNumberInput" class="admin-wd-field-label">
                                    Nomor Referensi Mutasi Transfer <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="admin-wd-input" id="admRefNumberInput" placeholder="Contoh: BCA-TRF-99812731">
                            </div>
                            <div>
                                <label for="admProofFileInput" class="admin-wd-field-label">
                                    Upload Bukti Transfer <span class="text-danger">*</span>
                                </label>
                                <input type="file" class="form-control admin-wd-file-input" id="admProofFileInput" accept="image/*,.pdf">
                            </div>
                        </div>

                        <!-- Form Sub-tab Gagal -->
                        <div id="formRejectFields" class="d-none">
                            <label for="admRejectReasonInput" class="admin-wd-field-label">
                                Alasan <span class="text-danger">*</span>
                            </label>
                            <textarea class="admin-wd-textarea" id="admRejectReasonInput" rows="3" placeholder="Nomor rekening / e-wallet tidak aktif atau salah."></textarea>
                        </div>

                        <div class="text-danger small mt-2 d-none" id="admDecisionError"></div>
                    </div>

                    <!-- Section B: Banner Status Mutasi / Gagal -->
                    <div class="admin-wd-banner is-success d-none" id="admWdStatusBanner">
                        <i class="bi bi-check-circle-fill fs-5 text-dark flex-shrink-0" id="admWdBannerIcon"></i>
                        <span id="admWdBannerText">-</span>
                    </div>

                    <!-- Section C: Kartu Bukti Transfer (Khusus Status Berhasil) -->
                    <div class="admin-wd-proof-box d-none" id="admWdProofSection">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold text-dark" style="font-size: 0.875rem;">Bukti Transfer</span>
                            <button type="button" class="btn-admin-unduh" id="btnDownloadProofAdmin">
                                <i class="bi bi-download"></i>
                                <span>Unduh</span>
                            </button>
                        </div>

                        <div class="admin-wd-receipt">
                            <div class="admin-wd-receipt-head">BUKTI TRANSFER - KLIKBCA BISNIS</div>
                            <div class="admin-wd-receipt-status">
                                <i class="bi bi-check2"></i>
                                <span>TRANSAKSI BERHASIL</span>
                            </div>

                            <div class="admin-wd-receipt-grid">
                                <div class="admin-wd-receipt-key">No. Referensi</div>
                                <div class="admin-wd-receipt-val" id="admProofRef">: -</div>

                                <div class="admin-wd-receipt-key">Rekening Tujuan</div>
                                <div class="admin-wd-receipt-val" id="admProofAcc">: -</div>

                                <div class="admin-wd-receipt-key">Nominal Transfer</div>
                                <div class="admin-wd-receipt-val is-nominal" id="admProofNominal">: -</div>

                                <div class="admin-wd-receipt-key">Berita Transfer</div>
                                <div class="admin-wd-receipt-val" id="admProofNote">: -</div>
                            </div>

                            <div class="admin-wd-receipt-note" id="admProofVerifiedNote">
                                Diverifikasi oleh Admin Keuangan IndoFX
                            </div>
                        </div>
                    </div>
                </div>

                <div class="admin-wd-modal-footer">
                    <button type="button" class="btn btn-admin-modal-close" data-bs-dismiss="modal">Tutup</button>
                    <button type="button" class="btn btn-admin-modal-confirm d-none" id="btnAdmConfirmDecision">Konfirmasi</button>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. Footer -->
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
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const PAYOUT_STORAGE_KEY = 'indofx_payout_requests';

            // Dropdown Profil Admin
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

            function getAllPayoutRequests() {
                try {
                    const list = JSON.parse(localStorage.getItem(PAYOUT_STORAGE_KEY));
                    return Array.isArray(list) ? list : [];
                } catch (e) {
                    return [];
                }
            }

            function saveAllPayoutRequests(list) {
                try {
                    localStorage.setItem(PAYOUT_STORAGE_KEY, JSON.stringify(list));
                    return true;
                } catch (e) {
                    return false;
                }
            }

            function syncSidebarBadges() {
                try {
                    const modQueue = JSON.parse(localStorage.getItem('indofx_moderation_queue')) || [];
                    const pendingMod = modQueue.filter(a => a.status === 'Pending' || a.status === 'Pending Review').length;
                    document.getElementById('sidebarModerationBadge').textContent = pendingMod;
                } catch (e) {}

                try {
                    const sellerReqs = JSON.parse(localStorage.getItem('indofx_seller_requests')) || [];
                    const pendingReq = sellerReqs.filter(r => r.status === 'Menunggu').length;
                    document.getElementById('sidebarSellerReqBadge').textContent = pendingReq;
                } catch (e) {}

                const allPayouts = getAllPayoutRequests();
                const pendingPayouts = allPayouts.filter(p => p.status === 'Menunggu').length;
                document.getElementById('sidebarPayoutBadge').textContent = pendingPayouts;
            }

            function renderAdminPayoutTable() {
                syncSidebarBadges();
                const allPayouts = getAllPayoutRequests();

                const searchKeyword = document.getElementById('adminPayoutSearch').value.trim().toLowerCase();
                const statusFilter = document.getElementById('adminPayoutStatusFilter').value;
                const sortFilter = document.getElementById('adminPayoutSortFilter').value;

                let filtered = allPayouts.filter(item => {
                    const matchStatus = (statusFilter === 'all') || (item.status === statusFilter);
                    const haystack = `${item.id || ''} ${item.seller_name || ''} ${item.seller_username || ''}`.toLowerCase();
                    const matchQuery = !searchKeyword || haystack.includes(searchKeyword);
                    return matchStatus && matchQuery;
                });

                filtered.sort((a, b) => {
                    const tsA = Number(a.timestamp) || 0;
                    const tsB = Number(b.timestamp) || 0;
                    return sortFilter === 'oldest' ? (tsA - tsB) : (tsB - tsA);
                });

                const tbody = document.getElementById('adminPayoutTableBody');
                if (filtered.length === 0) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted small">
                                Belum ada pengajuan penarikan dana dari penjual.
                            </td>
                        </tr>
                    `;
                    return;
                }

                tbody.innerHTML = filtered.map(item => {
                    let badgeHtml = `<span class="payout-badge payout-badge-pending">Menunggu</span>`;
                    if (item.status === 'Berhasil') {
                        badgeHtml = `<span class="payout-badge payout-badge-success">Berhasil</span>`;
                    } else if (item.status === 'Gagal') {
                        badgeHtml = `<span class="payout-badge payout-badge-failed">Gagal</span>`;
                    }

                    return `
                        <tr>
                            <td><a href="javascript:void(0)" class="payout-id-link" data-payout-id="${item.id}">${item.id}</a></td>
                            <td class="fw-bold text-dark">${item.seller_name || item.seller_username || 'Penjual'}</td>
                            <td class="text-muted">${item.created_short || '-'}</td>
                            <td class="text-center">${badgeHtml}</td>
                            <td class="text-center">
                                <button type="button" class="btn-payout-eye" title="Detail Penarikan" data-payout-id="${item.id}">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');
            }

            // Logika Modal Verifikasi Admin
            const modalEl = document.getElementById('modalAdminPayoutDetail');
            const payoutModal = bootstrap.Modal.getOrCreateInstance(modalEl);

            const decisionSection = document.getElementById('admWdDecisionSection');
            const bannerSection = document.getElementById('admWdStatusBanner');
            const bannerIcon = document.getElementById('admWdBannerIcon');
            const bannerText = document.getElementById('admWdBannerText');
            const proofSection = document.getElementById('admWdProofSection');
            const btnConfirm = document.getElementById('btnAdmConfirmDecision');
            const decisionError = document.getElementById('admDecisionError');

            const tabApprove = document.getElementById('tabDecisionApprove');
            const tabReject = document.getElementById('tabDecisionReject');
            const formApproveFields = document.getElementById('formApproveFields');
            const formRejectFields = document.getElementById('formRejectFields');

            let currentDecisionMode = 'approve';
            let selectedPayoutId = null;
            let activeAdminPayoutRecord = null;

            function setDecisionTab(mode) {
                currentDecisionMode = mode;
                decisionError.classList.add('d-none');
                if (mode === 'approve') {
                    tabApprove.classList.add('active-approve');
                    tabReject.classList.remove('active-reject');
                    formApproveFields.classList.remove('d-none');
                    formRejectFields.classList.add('d-none');
                } else {
                    tabReject.classList.add('active-reject');
                    tabApprove.classList.remove('active-approve');
                    formRejectFields.classList.remove('d-none');
                    formApproveFields.classList.add('d-none');
                }
            }

            tabApprove.addEventListener('click', () => setDecisionTab('approve'));
            tabReject.addEventListener('click', () => setDecisionTab('reject'));

            function openAdminPayoutModal(payoutId) {
                const allPayouts = getAllPayoutRequests();
                const data = allPayouts.find(p => p.id === payoutId);
                if (!data) return;

                selectedPayoutId = data.id;
                activeAdminPayoutRecord = data;

                document.getElementById('admWdId').textContent = data.id;
                document.getElementById('admWdSellerName').textContent = data.seller_name || data.seller_username || 'Penjual';
                document.getElementById('admWdTime').textContent = data.created_full || data.created_short || '-';
                document.getElementById('admWdMethod').textContent = data.method_short || data.destination || '-';
                document.getElementById('admWdAccount').textContent = data.account_display || `${data.account_number} (${data.account_holder})`;
                document.getElementById('admWdAmount').textContent = 'Rp ' + Number(data.nominal || 0).toLocaleString('id-ID');

                decisionSection.classList.add('d-none');
                bannerSection.classList.add('d-none');
                proofSection.classList.add('d-none');
                btnConfirm.classList.add('d-none');
                decisionError.classList.add('d-none');

                if (data.status === 'Menunggu') {
                    document.getElementById('admWdStatus').textContent = 'Menunggu Verifikasi';
                    setDecisionTab('approve');
                    document.getElementById('admRefNumberInput').value = '';
                    document.getElementById('admProofFileInput').value = '';
                    document.getElementById('admRejectReasonInput').value = '';

                    decisionSection.classList.remove('d-none');
                    btnConfirm.classList.remove('d-none');
                } else if (data.status === 'Berhasil') {
                    document.getElementById('admWdStatus').textContent = 'Berhasil';
                    bannerSection.className = 'admin-wd-banner is-success';
                    bannerIcon.className = 'bi bi-check-circle-fill fs-5 text-dark flex-shrink-0';
                    bannerText.innerHTML = `Dana telah ditransfer. No. Referensi Mutasi: <strong>${data.ref_number || '-'}</strong>`;
                    bannerSection.classList.remove('d-none');

                    document.getElementById('admProofRef').textContent = ': ' + (data.ref_number || '-');
                    document.getElementById('admProofAcc').textContent = ': ' + (data.account_display || '-');
                    document.getElementById('admProofNominal').textContent = ': Rp ' + Number(data.nominal || 0).toLocaleString('id-ID') + ',00';
                    document.getElementById('admProofNote').textContent = ': PAYOUT INDOFX ' + data.id;
                    document.getElementById('admProofVerifiedNote').textContent = `Diverifikasi oleh Admin Keuangan IndoFX • ${data.verified_at || data.created_short}`;
                    proofSection.classList.remove('d-none');
                } else if (data.status === 'Gagal') {
                    document.getElementById('admWdStatus').textContent = 'Gagal';
                    bannerSection.className = 'admin-wd-banner is-failed';
                    bannerIcon.className = 'bi bi-file-earmark-x-fill fs-5 text-dark flex-shrink-0';
                    const reason = data.reject_reason || 'Nomor rekening / e-wallet tidak aktif atau salah.';
                    const formattedNominal = 'Rp ' + Number(data.nominal || 0).toLocaleString('id-ID');
                    bannerText.textContent = `${reason} (Saldo ${formattedNominal} telah dikembalikan ke penjual).`;
                    bannerSection.classList.remove('d-none');
                }

                payoutModal.show();
            }

            function commitAdminApproval(idx, refVal, fileName, dataUrl, verifiedDateStr) {
                const allPayouts = getAllPayoutRequests();
                if (!allPayouts[idx]) return;

                allPayouts[idx].status = 'Berhasil';
                allPayouts[idx].ref_number = refVal;
                allPayouts[idx].proof_file_name = fileName;
                allPayouts[idx].proof_data_url = dataUrl || '';
                allPayouts[idx].verified_at = verifiedDateStr;

                // Jika DataURL melebihi kuota localStorage, simpan tanpa DataURL agar status tetap tersimpan
                if (!saveAllPayoutRequests(allPayouts)) {
                    allPayouts[idx].proof_data_url = '';
                    saveAllPayoutRequests(allPayouts);
                }

                activeAdminPayoutRecord = allPayouts[idx];
                payoutModal.hide();
                renderAdminPayoutTable();
            }

            btnConfirm.addEventListener('click', function() {
                if (!selectedPayoutId) return;
                const allPayouts = getAllPayoutRequests();
                const idx = allPayouts.findIndex(p => p.id === selectedPayoutId);
                if (idx === -1) return;

                const now = new Date();
                const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                const verifiedDateStr = `${String(now.getDate()).padStart(2, '0')} ${months[now.getMonth()]} ${now.getFullYear()}`;

                if (currentDecisionMode === 'approve') {
                    const refVal = document.getElementById('admRefNumberInput').value.trim();
                    const fileInput = document.getElementById('admProofFileInput');

                    if (!refVal) {
                        decisionError.textContent = 'Nomor Referensi Mutasi Transfer wajib diisi.';
                        decisionError.classList.remove('d-none');
                        document.getElementById('admRefNumberInput').focus();
                        return;
                    }
                    if (!fileInput.files || fileInput.files.length === 0) {
                        decisionError.textContent = 'Silakan unggah bukti transfer terlebih dahulu.';
                        decisionError.classList.remove('d-none');
                        return;
                    }

                    const selectedFile = fileInput.files[0];
                    if (selectedFile.size <= 1.5 * 1024 * 1024) {
                        const reader = new FileReader();
                        reader.onload = function(evt) {
                            commitAdminApproval(idx, refVal, selectedFile.name, evt.target.result, verifiedDateStr);
                        };
                        reader.onerror = function() {
                            commitAdminApproval(idx, refVal, selectedFile.name, '', verifiedDateStr);
                        };
                        reader.readAsDataURL(selectedFile);
                    } else {
                        commitAdminApproval(idx, refVal, selectedFile.name, '', verifiedDateStr);
                    }
                } else {
                    const reasonVal = document.getElementById('admRejectReasonInput').value.trim();
                    if (!reasonVal) {
                        decisionError.textContent = 'Alasan penolakan wajib diisi.';
                        decisionError.classList.remove('d-none');
                        document.getElementById('admRejectReasonInput').focus();
                        return;
                    }

                    allPayouts[idx].status = 'Gagal';
                    allPayouts[idx].reject_reason = reasonVal;
                    allPayouts[idx].verified_at = verifiedDateStr;

                    saveAllPayoutRequests(allPayouts);
                    activeAdminPayoutRecord = allPayouts[idx];
                    payoutModal.hide();
                    renderAdminPayoutTable();
                }
            });

            // Generator Dokumen Resi Bukti Transfer PNG yang Rapi & Presisi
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

                // Jika Admin mengunggah file asli (gambar/PDF), langsung unduh file tersebut
                if (record.proof_data_url && record.proof_data_url.startsWith('data:')) {
                    triggerFileDownload(
                        record.proof_data_url,
                        record.proof_file_name || `Bukti_Transfer_${record.id}.png`
                    );
                    return;
                }

                // Render Resi Resmi IndoFX Payout ke PNG Resolusi Tinggi
                const canvas = document.createElement('canvas');
                const dpr = 2;
                const W = 720;
                const H = 610;
                canvas.width = W * dpr;
                canvas.height = H * dpr;

                const ctx = canvas.getContext('2d');
                ctx.scale(dpr, dpr);

                // Latar Belakang Kanvas
                ctx.fillStyle = '#F3F4F6';
                ctx.fillRect(0, 0, W, H);

                // Kartu Utama Putih dengan Shadow Halus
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

                // Header Biru KlikBCA Bisnis / IndoFX Payout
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

                // Baris Status Transaksi Berhasil
                drawRoundedRectPath(ctx, 52, 134, W - 104, 44, 8);
                ctx.fillStyle = '#ECFDF5';
                ctx.fill();
                ctx.strokeStyle = '#A7F3D0';
                ctx.lineWidth = 1;
                ctx.stroke();

                ctx.fillStyle = '#15803D';
                ctx.font = '800 14px Inter, system-ui, -apple-system, sans-serif';
                ctx.fillText('✓  TRANSAKSI BERHASIL DIVERIFIKASI', 72, 161);

                // Kontainer Rincian Transaksi
                const detailRows = [{
                        label: 'ID Withdrawal',
                        value: record.id || '-'
                    },
                    {
                        label: 'Nama Penerima / Toko',
                        value: record.seller_name || record.seller_username || '-'
                    },
                    {
                        label: 'Waktu Pengajuan',
                        value: record.created_full || record.created_short || '-'
                    },
                    {
                        label: 'Bank / E-Wallet Tujuan',
                        value: record.method_short || record.destination || '-'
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

                // Box Sorotan Nominal Transfer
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

                // Catatan Verifikasi Footer
                drawRoundedRectPath(ctx, 52, 528, W - 104, 38, 8);
                ctx.fillStyle = '#F3F4F6';
                ctx.fill();

                ctx.fillStyle = '#6B7280';
                ctx.font = '600 12px Inter, system-ui, -apple-system, sans-serif';
                const verifiedStr = `Diverifikasi oleh Admin Keuangan IndoFX • ${record.verified_at || record.created_short || ''}`;
                ctx.fillText(verifiedStr, 72, 551);

                triggerFileDownload(canvas.toDataURL('image/png'), `Bukti_Transfer_${record.id}.png`);
            }

            const btnDownloadAdmin = document.getElementById('btnDownloadProofAdmin');
            if (btnDownloadAdmin) {
                btnDownloadAdmin.addEventListener('click', function() {
                    downloadCleanPayoutReceipt(activeAdminPayoutRecord);
                });
            }

            document.getElementById('adminPayoutTableBody').addEventListener('click', function(e) {
                const trigger = e.target.closest('[data-payout-id]');
                if (trigger) {
                    openAdminPayoutModal(trigger.getAttribute('data-payout-id'));
                }
            });

            document.getElementById('adminPayoutSearch').addEventListener('input', renderAdminPayoutTable);
            document.getElementById('adminPayoutStatusFilter').addEventListener('change', renderAdminPayoutTable);
            document.getElementById('adminPayoutSortFilter').addEventListener('change', renderAdminPayoutTable);

            window.addEventListener('storage', function(e) {
                if (e.key === PAYOUT_STORAGE_KEY) {
                    renderAdminPayoutTable();
                }
            });

            renderAdminPayoutTable();
        });
    </script>
</body>

</html>
