<?php
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: /login');
    exit;
}

$q          = (string) ($filters['q'] ?? '');
$statusVal  = (string) ($filters['status'] ?? 'all');
$sortVal    = (string) ($filters['sort'] ?? 'newest');
$baseParams = ['q' => $q, 'status' => $statusVal, 'sort' => $sortVal];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Penarikan Dana - Admin IndoFX</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/admin.css">

    <style>
        .payout-section-label { font-size: 1rem; font-weight: 700; color: #111827; margin-bottom: 0.75rem; }
        .payout-search-box { position: relative; width: 100%; max-width: 340px; }
        .payout-search-box i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #111827; font-size: 0.9rem; pointer-events: none; }
        .payout-search-input { width: 100%; background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 10px; padding: 0.52rem 0.95rem 0.52rem 2.35rem; font-size: 0.8125rem; color: #1F2937; outline: none; }
        .payout-search-input::placeholder { color: #6B7280; text-decoration: underline; }
        .payout-search-input:focus { border-color: #ED6B1D; box-shadow: 0 0 0 3px rgba(237, 107, 29, 0.12); }
        .payout-filter-select { min-width: 185px; background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 10px; padding: 0.52rem 2.1rem 0.52rem 0.9rem; font-size: 0.8125rem; font-weight: 500; color: #1F2937; }
        .payout-filter-select:focus { border-color: #ED6B1D; box-shadow: 0 0 0 3px rgba(237, 107, 29, 0.12); }
        .payout-table-card { background-color: #FFFFFF; border-radius: 12px; border: 1px solid #E5E7EB; overflow: hidden; }
        .table-payout thead th { background-color: #ED6B1D !important; color: #FFFFFF !important; font-size: 0.8125rem; font-weight: 600; padding: 0.95rem 1.35rem; border: none; white-space: nowrap; }
        .table-payout tbody td { padding: 1.05rem 1.35rem; font-size: 0.85rem; border-bottom: 1px solid #F3F4F6; vertical-align: middle; }
        .table-payout tbody tr:last-child td { border-bottom: none; }
        .payout-id-link { color: #2563EB; font-weight: 700; text-decoration: none; }
        .payout-id-link:hover { text-decoration: underline; color: #1D4ED8; }
        .payout-badge { display: inline-block; padding: 0.25rem 0.9rem; border-radius: 999px; font-size: 0.75rem; font-weight: 600; }
        .payout-badge-pending { background-color: #FEF3C7; color: #B45309; }
        .payout-badge-success { background-color: #DCFCE7; color: #15803D; }
        .payout-badge-failed { background-color: #FEE2E2; color: #B91C1C; }
        .btn-payout-eye { background: transparent; border: none; color: #111827; font-size: 1.15rem; padding: 0.2rem 0.45rem; line-height: 1; cursor: pointer; }
        .btn-payout-eye:hover { color: #ED6B1D; }
        .admin-wd-modal-content { border-radius: 16px; border: none; box-shadow: 0 20px 45px rgba(0, 0, 0, 0.16); overflow: hidden; }
        .admin-wd-modal-header { padding: 1.35rem 1.65rem 1.1rem; border-bottom: 1px solid #E5E7EB; }
        .admin-wd-modal-title { font-size: 1.25rem; font-weight: 800; color: #111827; }
        .admin-wd-modal-body { padding: 1.35rem 1.65rem; background-color: #FFFFFF; }
        .admin-wd-info-box { background-color: #F7F7F7; border: 1px solid #E5E7EB; border-radius: 12px; padding: 1.15rem 1.35rem; }
        .admin-wd-info-row { display: flex; justify-content: space-between; align-items: center; gap: 1rem; padding: 0.38rem 0; font-size: 0.875rem; }
        .admin-wd-info-label { color: #785A4E; font-weight: 500; }
        .admin-wd-info-val { color: #4A2E22; font-weight: 600; text-align: right; }
        .admin-wd-info-val.is-bold { font-weight: 700; }
        .admin-wd-info-divider { border-top: 1px solid #E5E7EB; margin: 0.65rem 0 0.45rem; }
        .admin-wd-nominal-val { font-size: 1.15rem; font-weight: 800; color: #4A2E22; }
        .admin-wd-decision-box { background-color: #F7F7F7; border: 1px solid #E5E7EB; border-radius: 12px; padding: 1.15rem 1.25rem; margin-top: 1rem; }
        .admin-wd-toggle-wrap { display: grid; grid-template-columns: 1fr 1fr; background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 10px; padding: 0.25rem; gap: 0.25rem; margin-bottom: 1rem; }
        .btn-wd-decision-tab { border: none; background: transparent; border-radius: 8px; padding: 0.45rem 0.75rem; font-size: 0.82rem; font-weight: 700; color: #1F2937; transition: all 0.15s ease; }
        .btn-wd-decision-tab.active-approve { background-color: #E3F5EA; color: #15803D; }
        .btn-wd-decision-tab.active-reject { background-color: #FADEDE; color: #B91C1C; }
        .admin-wd-field-label { font-size: 0.82rem; font-weight: 700; color: #111827; margin-bottom: 0.4rem; display: block; }
        .admin-wd-input, .admin-wd-textarea { width: 100%; background-color: #FFFFFF; border: 1px solid #D1D5DB; border-radius: 10px; padding: 0.6rem 0.9rem; font-size: 0.84rem; color: #1F2937; }
        .admin-wd-input:focus, .admin-wd-textarea:focus { outline: none; border-color: #ED6B1D; box-shadow: 0 0 0 3px rgba(237, 107, 29, 0.14); }
        .admin-wd-file-input { background-color: #FFFFFF; border: 1px solid #D1D5DB; border-radius: 10px; font-size: 0.82rem; padding: 0.42rem 0.75rem; }
        .admin-wd-banner { border-radius: 10px; padding: 0.9rem 1.15rem; font-size: 0.83rem; line-height: 1.45; display: flex; align-items: center; gap: 0.75rem; margin-top: 1rem; }
        .admin-wd-banner.is-success { background-color: #E3F5EA; border: 1px solid #C6EBD5; color: #1F2937; }
        .admin-wd-banner.is-failed { background-color: #FADEDE; border: 1px solid #F3C2C2; color: #1F2937; }
        .admin-wd-proof-box { background-color: #F7F7F7; border: 1px solid #E5E7EB; border-radius: 12px; padding: 1.15rem 1.25rem; margin-top: 1rem; }
        .btn-admin-unduh { background-color: #4B4B4B; color: #FFFFFF; font-size: 0.75rem; font-weight: 600; padding: 0.32rem 0.85rem; border-radius: 999px; border: none; display: inline-flex; align-items: center; gap: 0.35rem; text-decoration: none; }
        .btn-admin-unduh:hover { background-color: #2B2B2B; color: #FFFFFF; }
        .admin-wd-receipt { background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 10px; padding: 0.9rem; }
        .admin-wd-receipt-head { background-color: #004E9A; color: #FFFFFF; font-weight: 800; font-size: 0.82rem; letter-spacing: 0.03em; padding: 0.65rem 1rem; border-radius: 4px; margin-bottom: 0.85rem; }
        .admin-wd-receipt-status { color: #15803D; font-weight: 800; font-size: 0.8rem; padding-bottom: 0.65rem; border-bottom: 1px solid #E5E7EB; margin-bottom: 0.75rem; display: flex; align-items: center; gap: 0.4rem; }
        .admin-wd-receipt-grid { display: grid; grid-template-columns: 135px 1fr; row-gap: 0.45rem; font-size: 0.76rem; }
        .admin-wd-receipt-key { color: #6B7280; font-weight: 500; }
        .admin-wd-receipt-val { color: #1F2937; font-weight: 700; }
        .admin-wd-receipt-val.is-nominal { color: #15803D; font-weight: 800; }
        .admin-wd-receipt-note { background-color: #F3F4F6; color: #6B7280; font-size: 0.7rem; font-weight: 600; padding: 0.55rem 0.85rem; border-radius: 6px; margin-top: 0.85rem; }
        .admin-wd-modal-footer { padding: 1rem 1.65rem 1.25rem; border-top: 1px solid #E5E7EB; background-color: #FFFFFF; display: flex; justify-content: flex-end; gap: 0.65rem; }
        .btn-admin-modal-close { background-color: #FFFFFF; color: #111827; border: 1px solid #D1D5DB; font-weight: 700; font-size: 0.875rem; padding: 0.5rem 1.5rem; border-radius: 10px; }
        .btn-admin-modal-confirm { background-color: #ED6B1D; color: #FFFFFF; border: none; font-weight: 700; font-size: 0.875rem; padding: 0.5rem 1.65rem; border-radius: 10px; }
        .btn-admin-modal-confirm:hover { background-color: #D85C12; color: #FFFFFF; }
    </style>
</head>

<body class="admin-body">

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
                    <span class="avatar-admin-badge"><?= htmlspecialchars($adminInitials, ENT_QUOTES, 'UTF-8') ?></span>
                    <span><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></span>
                </button>

                <div class="admin-dropdown-menu" id="adminDropdownMenu">
                    <a href="/logout" class="admin-logout-btn text-danger">Keluar</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- 2. Kontainer Layout Utama -->
    <div class="admin-layout-container">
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
                <a href="/admin/transactions" class="admin-sidebar-link">
                    <span><i class="bi bi-currency-dollar me-2"></i>Monitor Transaksi</span>
                </a>
                <a href="/admin/payouts" class="admin-sidebar-link active">
                    <span><i class="bi bi-person-check me-2"></i>Verifikasi Payout</span>
                    <span class="admin-sidebar-badge"><?= (int) ($badges['pending_payouts'] ?? 0) ?></span>
                </a>
                <a href="/admin/service-fees" class="admin-sidebar-link">
                    <span><i class="bi bi-bank me-2"></i>Biaya Layanan</span>
                </a>
            </nav>
        </aside>

        <main class="admin-main-content">
            <h1 class="admin-page-title">Verifikasi Penarikan Dana</h1>
            <p class="admin-page-sub mb-4">Verifikasi penarikan Saldo Penjual</p>

            <?php if (!empty($_SESSION['success_msg'])): ?>
                <div class="alert alert-success py-2 px-3 mb-3 rounded-3 small">
                    <i class="bi bi-check-circle-fill me-1"></i> <?= htmlspecialchars((string) $_SESSION['success_msg'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['success_msg']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger py-2 px-3 mb-3 rounded-3 small">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars((string) $_SESSION['error_msg'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['error_msg']); ?>
            <?php endif; ?>

            <div class="payout-section-label">Antrean</div>

            <form method="GET" action="/admin/payouts" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div class="payout-search-box">
                    <i class="bi bi-search"></i>
                    <input type="text" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" class="payout-search-input" placeholder="Cari Nama Penjual atau ID...">
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <select class="form-select payout-filter-select w-auto" name="status" onchange="this.form.submit()">
                        <option value="all" <?= $statusVal === 'all' ? 'selected' : '' ?>>Semua Status Penarikan</option>
                        <option value="Menunggu" <?= $statusVal === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                        <option value="Berhasil" <?= $statusVal === 'Berhasil' ? 'selected' : '' ?>>Berhasil</option>
                        <option value="Gagal" <?= $statusVal === 'Gagal' ? 'selected' : '' ?>>Gagal</option>
                    </select>

                    <select class="form-select payout-filter-select w-auto" name="sort" onchange="this.form.submit()">
                        <option value="newest" <?= $sortVal === 'newest' ? 'selected' : '' ?>>Urut Berdasarkan (Terbaru)</option>
                        <option value="oldest" <?= $sortVal === 'oldest' ? 'selected' : '' ?>>Terlama</option>
                    </select>
                </div>
            </form>

            <!-- Tabel Antrean Verifikasi Payout -->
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
                        <tbody>
                            <?php if (empty($payouts)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted small">
                                        Belum ada pengajuan penarikan dana dari penjual.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($payouts as $item): ?>
                                    <tr>
                                        <td>
                                            <a href="javascript:void(0)" class="payout-id-link"
                                               data-id="<?= (int) $item['id'] ?>"
                                               data-code="<?= htmlspecialchars($item['payout_code'], ENT_QUOTES, 'UTF-8') ?>"
                                               data-seller="<?= htmlspecialchars($item['seller_name'], ENT_QUOTES, 'UTF-8') ?>"
                                               data-time="<?= htmlspecialchars($item['created_full'], ENT_QUOTES, 'UTF-8') ?>"
                                               data-method="<?= htmlspecialchars($item['method'], ENT_QUOTES, 'UTF-8') ?>"
                                               data-account="<?= htmlspecialchars($item['account_display'], ENT_QUOTES, 'UTF-8') ?>"
                                               data-nominal="<?= htmlspecialchars($item['nominal_text'], ENT_QUOTES, 'UTF-8') ?>"
                                               data-status="<?= htmlspecialchars($item['status'], ENT_QUOTES, 'UTF-8') ?>"
                                               data-ref="<?= htmlspecialchars($item['ref_number'], ENT_QUOTES, 'UTF-8') ?>"
                                               data-has-proof="<?= $item['has_proof'] ? '1' : '0' ?>"
                                               data-reason="<?= htmlspecialchars($item['reject_reason'], ENT_QUOTES, 'UTF-8') ?>"
                                               data-verified="<?= htmlspecialchars($item['verified_at'], ENT_QUOTES, 'UTF-8') ?>"
                                               onclick="openAdminPayoutModal(this)">
                                                <?= htmlspecialchars($item['payout_code'], ENT_QUOTES, 'UTF-8') ?>
                                            </a>
                                        </td>
                                        <td class="fw-bold text-dark"><?= htmlspecialchars($item['seller_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-muted"><?= htmlspecialchars($item['created_short'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-center">
                                            <?php if ($item['status'] === 'Berhasil'): ?>
                                                <span class="payout-badge payout-badge-success">Berhasil</span>
                                            <?php elseif ($item['status'] === 'Gagal'): ?>
                                                <span class="payout-badge payout-badge-failed">Gagal</span>
                                            <?php else: ?>
                                                <span class="payout-badge payout-badge-pending">Menunggu</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn-payout-eye" title="Detail Penarikan"
                                                    data-id="<?= (int) $item['id'] ?>"
                                                    data-code="<?= htmlspecialchars($item['payout_code'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-seller="<?= htmlspecialchars($item['seller_name'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-time="<?= htmlspecialchars($item['created_full'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-method="<?= htmlspecialchars($item['method'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-account="<?= htmlspecialchars($item['account_display'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-nominal="<?= htmlspecialchars($item['nominal_text'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-status="<?= htmlspecialchars($item['status'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-ref="<?= htmlspecialchars($item['ref_number'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-has-proof="<?= $item['has_proof'] ? '1' : '0' ?>"
                                                    data-reason="<?= htmlspecialchars($item['reject_reason'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-verified="<?= htmlspecialchars($item['verified_at'], ENT_QUOTES, 'UTF-8') ?>"
                                                    onclick="openAdminPayoutModal(this)">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalItems > 0): ?>
                    <div class="admin-pagination-bar">
                        <span>Menampilkan <?= $startIndex ?>-<?= $endIndex ?> dari <?= $totalItems ?> pengajuan</span>
                        <div class="admin-pagination-btns">
                            <?php
                            $prevUrl = '/admin/payouts?' . http_build_query(array_merge($baseParams, ['page' => max(1, $currentPage - 1)]));
                            $nextUrl = '/admin/payouts?' . http_build_query(array_merge($baseParams, ['page' => min($totalPages, $currentPage + 1)]));
                            ?>
                            <a href="<?= $currentPage <= 1 ? '#' : htmlspecialchars($prevUrl, ENT_QUOTES, 'UTF-8') ?>"
                               class="btn-page-admin text-decoration-none d-inline-flex align-items-center justify-content-center <?= $currentPage <= 1 ? 'disabled pe-none opacity-50' : '' ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <?php $pageUrl = '/admin/payouts?' . http_build_query(array_merge($baseParams, ['page' => $i])); ?>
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
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <!-- Modal Detail Penarikan Admin -->
    <div class="modal fade" id="modalAdminPayoutDetail" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 540px;">
            <div class="modal-content admin-wd-modal-content">
                <div class="admin-wd-modal-header">
                    <h5 class="admin-wd-modal-title mb-0">Detail Penarikan</h5>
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

                        <!-- Form Approve (POST Multipart + CSRF) -->
                        <form method="POST" action="/admin/payouts/approve" enctype="multipart/form-data" id="formApproveFields">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="payout_id" id="approvePayoutId">
                            <div class="mb-3">
                                <label for="admRefNumberInput" class="admin-wd-field-label">
                                    Nomor Referensi Mutasi Transfer <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="ref_number" class="admin-wd-input" id="admRefNumberInput" placeholder="Contoh: BCA-TRF-99812731" required>
                            </div>
                            <div>
                                <label for="admProofFileInput" class="admin-wd-field-label">
                                    Upload Bukti Transfer <span class="text-danger">*</span>
                                </label>
                                <input type="file" name="proof_file" class="form-control admin-wd-file-input" id="admProofFileInput" accept="image/jpeg,image/png,image/webp,application/pdf" required>
                            </div>
                        </form>

                        <!-- Form Reject (POST + CSRF) -->
                        <form method="POST" action="/admin/payouts/reject" id="formRejectFields" class="d-none">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="payout_id" id="rejectPayoutId">
                            <label for="admRejectReasonInput" class="admin-wd-field-label">
                                Alasan <span class="text-danger">*</span>
                            </label>
                            <textarea name="reject_reason" class="admin-wd-textarea" id="admRejectReasonInput" rows="3" placeholder="Nomor rekening / e-wallet tidak aktif atau salah." required></textarea>
                        </form>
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
                            <a href="#" id="btnDownloadProofAdmin" target="_blank" rel="noopener" class="btn-admin-unduh">
                                <i class="bi bi-download"></i>
                                <span>Unduh</span>
                            </a>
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
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let payoutModal = null;
        let currentDecisionMode = 'approve';

        function setDecisionTab(mode) {
            currentDecisionMode = mode;
            const tabApprove = document.getElementById('tabDecisionApprove');
            const tabReject = document.getElementById('tabDecisionReject');
            const formApprove = document.getElementById('formApproveFields');
            const formReject = document.getElementById('formRejectFields');

            if (mode === 'approve') {
                tabApprove.classList.add('active-approve');
                tabReject.classList.remove('active-reject');
                formApprove.classList.remove('d-none');
                formReject.classList.add('d-none');
            } else {
                tabReject.classList.add('active-reject');
                tabApprove.classList.remove('active-approve');
                formReject.classList.remove('d-none');
                formApprove.classList.add('d-none');
            }
        }

        function openAdminPayoutModal(el) {
            const id = el.getAttribute('data-id') || '';
            const code = el.getAttribute('data-code') || '-';
            const seller = el.getAttribute('data-seller') || '-';
            const time = el.getAttribute('data-time') || '-';
            const method = el.getAttribute('data-method') || '-';
            const account = el.getAttribute('data-account') || '-';
            const nominal = el.getAttribute('data-nominal') || '-';
            const status = el.getAttribute('data-status') || 'Menunggu';
            const ref = el.getAttribute('data-ref') || '-';
            const hasProof = el.getAttribute('data-has-proof') === '1';
            const reason = el.getAttribute('data-reason') || 'Nomor rekening / e-wallet tidak aktif atau salah.';
            const verified = el.getAttribute('data-verified') || '-';

            document.getElementById('approvePayoutId').value = id;
            document.getElementById('rejectPayoutId').value = id;

            document.getElementById('admWdId').textContent = code;
            document.getElementById('admWdSellerName').textContent = seller;
            document.getElementById('admWdTime').textContent = time;
            document.getElementById('admWdMethod').textContent = method;
            document.getElementById('admWdAccount').textContent = account;
            document.getElementById('admWdAmount').textContent = nominal;

            const decisionSection = document.getElementById('admWdDecisionSection');
            const bannerSection = document.getElementById('admWdStatusBanner');
            const bannerIcon = document.getElementById('admWdBannerIcon');
            const bannerText = document.getElementById('admWdBannerText');
            const proofSection = document.getElementById('admWdProofSection');
            const btnConfirm = document.getElementById('btnAdmConfirmDecision');

            decisionSection.classList.add('d-none');
            bannerSection.classList.add('d-none');
            proofSection.classList.add('d-none');
            btnConfirm.classList.add('d-none');
            btnConfirm.disabled = false;
            btnConfirm.textContent = 'Konfirmasi';

            if (status === 'Menunggu') {
                document.getElementById('admWdStatus').textContent = 'Menunggu Verifikasi';
                setDecisionTab('approve');
                document.getElementById('admRefNumberInput').value = '';
                document.getElementById('admProofFileInput').value = '';
                document.getElementById('admRejectReasonInput').value = '';
                decisionSection.classList.remove('d-none');
                btnConfirm.classList.remove('d-none');
            } else if (status === 'Berhasil') {
                document.getElementById('admWdStatus').textContent = 'Berhasil';
                bannerSection.className = 'admin-wd-banner is-success';
                bannerIcon.className = 'bi bi-check-circle-fill fs-5 text-dark flex-shrink-0';
                bannerText.innerHTML = 'Dana telah ditransfer. No. Referensi Mutasi: <strong>' + ref.replace(/</g, '&lt;') + '</strong>';
                bannerSection.classList.remove('d-none');

                document.getElementById('admProofRef').textContent = ': ' + ref;
                document.getElementById('admProofAcc').textContent = ': ' + account;
                document.getElementById('admProofNominal').textContent = ': ' + nominal + ',00';
                document.getElementById('admProofNote').textContent = ': PAYOUT INDOFX ' + code;
                document.getElementById('admProofVerifiedNote').textContent = 'Diverifikasi oleh Admin Keuangan IndoFX • ' + verified;

                const dlBtn = document.getElementById('btnDownloadProofAdmin');
                if (hasProof) {
                    dlBtn.href = '/admin/payouts/proof?id=' + encodeURIComponent(id);
                    dlBtn.classList.remove('disabled', 'pe-none', 'opacity-50');
                } else {
                    dlBtn.href = '#';
                    dlBtn.classList.add('disabled', 'pe-none', 'opacity-50');
                }
                proofSection.classList.remove('d-none');
            } else {
                document.getElementById('admWdStatus').textContent = 'Gagal';
                bannerSection.className = 'admin-wd-banner is-failed';
                bannerIcon.className = 'bi bi-file-earmark-x-fill fs-5 text-dark flex-shrink-0';
                bannerText.textContent = `${reason} (Saldo ${nominal} telah dikembalikan ke penjual).`;
                bannerSection.classList.remove('d-none');
            }

            payoutModal.show();
        }

        document.addEventListener('DOMContentLoaded', function() {
            payoutModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalAdminPayoutDetail'));

            document.getElementById('tabDecisionApprove').addEventListener('click', () => setDecisionTab('approve'));
            document.getElementById('tabDecisionReject').addEventListener('click', () => setDecisionTab('reject'));

            const btnConfirm = document.getElementById('btnAdmConfirmDecision');
            const formApprove = document.getElementById('formApproveFields');
            const formReject = document.getElementById('formRejectFields');
            const proofInput = document.getElementById('admProofFileInput');

            btnConfirm.addEventListener('click', function() {
                if (currentDecisionMode === 'approve') {
                    formApprove.requestSubmit();
                } else {
                    formReject.requestSubmit();
                }
            });

            formApprove.addEventListener('submit', function(e) {
                const file = proofInput.files && proofInput.files[0];
                if (file && file.size > 5 * 1024 * 1024) {
                    e.preventDefault();
                    alert('Ukuran file bukti transfer maksimal 5MB.');
                    return;
                }
                btnConfirm.disabled = true;
                btnConfirm.textContent = 'Mengunggah...';
            });

            formReject.addEventListener('submit', function() {
                btnConfirm.disabled = true;
                btnConfirm.textContent = 'Memproses...';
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