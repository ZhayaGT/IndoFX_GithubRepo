<?php
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: /login');
    exit;
}

$q          = (string) ($filters['q'] ?? '');
$statusVal  = (string) ($filters['status'] ?? 'all');
$baseParams = ['q' => $q, 'status' => $statusVal];

$totalReqs     = (int) ($stats['total_requests'] ?? 0);
$pendingCount  = (int) ($stats['pending_count'] ?? 0);
$approvedCount = (int) ($stats['approved_count'] ?? 0);
$rejectedCount = (int) ($stats['rejected_count'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan &amp; Verifikasi Penjual - IndoFX</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/admin.css">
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
                <a href="/admin/seller-requests" class="admin-sidebar-link active">
                    <span><i class="bi bi-person-badge me-2"></i>Pengajuan Penjual</span>
                    <span class="admin-sidebar-badge"><?= (int) ($badges['pending_sellers'] ?? 0) ?></span>
                </a>
                <a href="/admin/transactions" class="admin-sidebar-link">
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
            <h1 class="admin-page-title">Pengajuan &amp; Verifikasi Penjual</h1>
            <p class="admin-page-sub">Tinjau portofolio, contoh aset, dan kelayakan kreator sebelum memberikan akses unggah ke katalog IndoFX.</p>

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

            <!-- 4 Kartu Ringkasan Pengajuan Penjual -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Total Pengajuan</div>
                        <div class="admin-stat-val"><?= number_format($totalReqs, 0, ',', '.') ?></div>
                        <div class="admin-stat-sub text-muted">Seluruh Pendaftar Kreator</div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Menunggu Verifikasi</div>
                        <div class="admin-stat-val val-orange"><?= number_format($pendingCount, 0, ',', '.') ?></div>
                        <div class="admin-stat-sub text-muted">Perlu Tinjauan Admin</div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Penjual Diterima</div>
                        <div class="admin-stat-val val-green"><?= number_format($approvedCount, 0, ',', '.') ?></div>
                        <div class="admin-stat-sub text-muted">Kreator Terverifikasi</div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Pengajuan Ditolak</div>
                        <div class="admin-stat-val val-red"><?= number_format($rejectedCount, 0, ',', '.') ?></div>
                        <div class="admin-stat-sub text-muted">Belum Memenuhi Syarat</div>
                    </div>
                </div>
            </div>

            <!-- Bar Filter Server-Side -->
            <form method="GET" action="/admin/seller-requests" class="row g-2 align-items-center admin-filter-bar mb-3">
                <div class="col-12 col-md-8">
                    <div class="admin-search-wrap">
                        <i class="bi bi-search admin-search-icon"></i>
                        <input type="text" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" class="form-control admin-search-input" placeholder="Cari nama, email, atau studio...">
                    </div>
                </div>
                <div class="col-12 col-md-4 text-md-end">
                    <select class="form-select admin-select d-inline-block w-auto" name="status" style="min-width: 170px;" onchange="this.form.submit()">
                        <option value="all" <?= $statusVal === 'all' ? 'selected' : '' ?>>Semua Status</option>
                        <option value="Menunggu" <?= $statusVal === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                        <option value="Diterima" <?= $statusVal === 'Diterima' ? 'selected' : '' ?>>Diterima</option>
                        <option value="Ditolak" <?= $statusVal === 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
                    </select>
                </div>
            </form>

            <!-- Tabel Pengajuan Penjual -->
            <div class="admin-table-card">
                <div class="table-responsive">
                    <table class="table table-admin align-middle">
                        <thead>
                            <tr>
                                <th scope="col" style="width: 28%;">Pengguna / Studio</th>
                                <th scope="col" style="width: 26%;">Email</th>
                                <th scope="col" style="width: 16%;">Status Akun</th>
                                <th scope="col" style="width: 18%;">Tanggal Pengajuan</th>
                                <th scope="col" class="text-end pe-4" style="width: 12%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($requests)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted small">
                                        Tidak ada pengajuan penjual yang cocok dengan kriteria pencarian.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($requests as $item): ?>
                                    <?php
                                    $isApproved = ($item['status'] === 'Diterima');
                                    $isRejected = ($item['status'] === 'Ditolak');
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="user-avatar-tag" style="background-color: <?= htmlspecialchars($item['bg'], ENT_QUOTES, 'UTF-8') ?>; color: <?= htmlspecialchars($item['color'], ENT_QUOTES, 'UTF-8') ?>;">
                                                    <?= htmlspecialchars($item['inits'], ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                                <span class="fw-bold text-dark"><?= htmlspecialchars($item['display_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                            </div>
                                        </td>
                                        <td class="text-muted"><?= htmlspecialchars($item['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <?php if ($isApproved): ?>
                                                <span class="badge-status-active">Diterima</span>
                                            <?php elseif ($isRejected): ?>
                                                <span class="badge-status-blocked">Ditolak</span>
                                            <?php else: ?>
                                                <span class="badge-status-waiting">Menunggu</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-muted"><?= htmlspecialchars($item['submission_date'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-end pe-4">
                                            <?php if ($isApproved): ?>
                                                <span class="btn-action-check" title="Pengajuan Telah Diterima">
                                                    <i class="bi bi-check-lg"></i>
                                                </span>
                                            <?php else: ?>
                                                <button type="button" class="btn-action-view"
                                                        data-user-id="<?= (int) $item['user_id'] ?>"
                                                        data-full-name="<?= htmlspecialchars($item['full_name'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-store-name="<?= htmlspecialchars($item['store_name'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-email="<?= htmlspecialchars($item['email'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-address="<?= htmlspecialchars($item['address'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-reason="<?= htmlspecialchars($item['reason'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-has-sample="<?= $item['has_sample'] ? '1' : '0' ?>"
                                                        data-attachment="<?= htmlspecialchars($item['attachment_name'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-asset-desc="<?= htmlspecialchars($item['asset_desc'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-portfolio="<?= htmlspecialchars($item['portfolio_url'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-date="<?= htmlspecialchars($item['submission_date'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-status="<?= htmlspecialchars($item['status'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-reject-reason="<?= htmlspecialchars($item['reject_reason'], ENT_QUOTES, 'UTF-8') ?>"
                                                        onclick="openViewSellerModal(this)">
                                                    <i class="bi bi-eye"></i> Lihat
                                                </button>
                                            <?php endif; ?>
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
                        <?= $totalItems > 0 ? "Menampilkan {$startIndex}-{$endIndex} dari {$totalItems} pengajuan" : 'Menampilkan 0 dari 0 pengajuan' ?>
                    </span>
                    <?php if ($totalItems > 0): ?>
                        <div class="admin-pagination-btns">
                            <?php
                            $prevUrl = '/admin/seller-requests?' . http_build_query(array_merge($baseParams, ['page' => max(1, $currentPage - 1)]));
                            $nextUrl = '/admin/seller-requests?' . http_build_query(array_merge($baseParams, ['page' => min($totalPages, $currentPage + 1)]));
                            ?>
                            <a href="<?= $currentPage <= 1 ? '#' : htmlspecialchars($prevUrl, ENT_QUOTES, 'UTF-8') ?>"
                               class="btn-page-admin text-decoration-none d-inline-flex align-items-center justify-content-center <?= $currentPage <= 1 ? 'disabled pe-none opacity-50' : '' ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>

                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <?php $pageUrl = '/admin/seller-requests?' . http_build_query(array_merge($baseParams, ['page' => $i])); ?>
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

    <!-- 3. MODAL DETAIL PENGAJUAN PENJUAL -->
    <div class="modal fade" id="modalViewSeller" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 620px;">
            <div class="modal-content seller-modal-card">
                <div class="seller-modal-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2">
                        <div class="seller-header-icon-box">
                            <i class="bi bi-file-earmark-text"></i>
                        </div>
                        <h5 class="seller-modal-title">Detail Pengajuan Penjual</h5>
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
                                <span class="seller-label">Nama Lengkap / Studio</span>
                                <p class="seller-val fw-bold" id="detailFullName">-</p>
                            </div>
                            <div class="col-6">
                                <span class="seller-label">Alamat Email</span>
                                <p class="seller-val" id="detailEmail">-</p>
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
                        <span class="seller-label">Lampiran Contoh Aset</span>
                        <div class="d-flex align-items-start gap-2 mt-1">
                            <i class="bi bi-file-earmark-zip text-danger fs-5 lh-1"></i>
                            <div>
                                <a href="#" id="detailAttachmentLink" class="seller-attachment-link">-</a>
                                <span class="seller-attachment-size d-block small text-muted" id="detailAttachmentHint">Klik nama berkas untuk mengunduh &amp; memeriksa paket</span>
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

                    <!-- Form Catatan Admin & Tombol Keputusan -->
                    <div class="mt-3" id="boxAdminNoteInput">
                        <label class="seller-label mb-2" for="sellerAdminNote">Catatan Admin</label>
                        <textarea id="sellerAdminNote" class="seller-textarea" placeholder="Wajib diisi jika pengajuan ditolak..."></textarea>

                        <div class="seller-reject-alert">
                            <i class="bi bi-info-circle"></i>
                            <span>Catatan alasan wajib diisi sebelum menolak pengajuan.</span>
                        </div>
                    </div>
                </div>

                <div class="seller-modal-footer" id="modalSellerFooter">
                    <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal" id="btnCloseRejectedModal" style="display: none;">Tutup</button>

                    <div id="pendingDecisionForms" class="d-flex justify-content-end gap-2 w-100">
                        <form method="POST" action="/admin/seller-requests/reject" id="formRejectSeller" onsubmit="return prepareRejectSellerSubmit()">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="user_id" id="rejectSellerUserId">
                            <input type="hidden" name="reject_reason" id="rejectSellerReasonHidden">
                            <button type="submit" class="btn-seller-reject">
                                <i class="bi bi-x-lg"></i> Tolak
                            </button>
                        </form>

                        <form method="POST" action="/admin/seller-requests/approve" id="formApproveSeller">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="user_id" id="approveSellerUserId">
                            <button type="submit" class="btn-seller-approve">
                                <i class="bi bi-check2"></i> Setujui
                            </button>
                        </form>
                    </div>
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
        let modalViewInstance = null;

        function openViewSellerModal(btn) {
            const userId = btn.getAttribute('data-user-id') || '';
            const fullName = btn.getAttribute('data-full-name') || '-';
            const storeName = btn.getAttribute('data-store-name') || '-';
            const status = btn.getAttribute('data-status') || 'Menunggu';
            const hasSample = btn.getAttribute('data-has-sample') === '1';
            const attachmentName = btn.getAttribute('data-attachment') || 'Tidak ada berkas';

            document.getElementById('approveSellerUserId').value = userId;
            document.getElementById('rejectSellerUserId').value = userId;

            document.getElementById('detailFullName').textContent = storeName !== '-' ? `${fullName} (${storeName})` : fullName;
            document.getElementById('detailEmail').textContent = btn.getAttribute('data-email') || '-';
            document.getElementById('detailAddress').textContent = btn.getAttribute('data-address') || '-';
            document.getElementById('detailReason').textContent = btn.getAttribute('data-reason') || '-';
            document.getElementById('detailAssetDesc').textContent = btn.getAttribute('data-asset-desc') || '-';
            document.getElementById('detailPortfolio').textContent = btn.getAttribute('data-portfolio') || '-';
            document.getElementById('detailSubmissionDate').textContent = btn.getAttribute('data-date') || '-';

            const attachLink = document.getElementById('detailAttachmentLink');
            const attachHint = document.getElementById('detailAttachmentHint');
            attachLink.textContent = attachmentName;
            if (hasSample) {
                attachLink.href = `/admin/seller-sample/download?user_id=${encodeURIComponent(userId)}`;
                attachLink.classList.remove('pe-none', 'text-muted');
                attachHint.style.display = 'block';
            } else {
                attachLink.href = '#';
                attachLink.classList.add('pe-none', 'text-muted');
                attachHint.style.display = 'none';
            }

            const badgeContainer = document.getElementById('detailStatusBadgeModal');
            const boxRejected = document.getElementById('boxRejectedReason');
            const boxNoteInput = document.getElementById('boxAdminNoteInput');
            const btnCloseOnly = document.getElementById('btnCloseRejectedModal');
            const decisionForms = document.getElementById('pendingDecisionForms');

            if (status === 'Ditolak') {
                badgeContainer.innerHTML = '<span class="badge-status-blocked">Ditolak</span>';
                boxRejected.style.display = 'block';
                document.getElementById('displayRejectedReasonText').textContent = btn.getAttribute('data-reject-reason') || 'Alasan penolakan tidak dicantumkan.';
                boxNoteInput.style.display = 'none';
                btnCloseOnly.style.display = 'inline-block';
                decisionForms.classList.remove('d-flex');
                decisionForms.style.display = 'none';
            } else {
                badgeContainer.innerHTML = '<span class="badge-status-waiting">Menunggu Verifikasi</span>';
                boxRejected.style.display = 'none';
                boxNoteInput.style.display = 'block';
                btnCloseOnly.style.display = 'none';
                decisionForms.style.display = '';
                decisionForms.classList.add('d-flex');

                const noteEl = document.getElementById('sellerAdminNote');
                noteEl.value = '';
                noteEl.classList.remove('is-invalid-note');
            }

            modalViewInstance.show();
        }

        function prepareRejectSellerSubmit() {
            const noteEl = document.getElementById('sellerAdminNote');
            const val = noteEl.value.trim();
            if (!val) {
                noteEl.classList.add('is-invalid-note');
                noteEl.focus();
                return false;
            }
            document.getElementById('rejectSellerReasonHidden').value = val;
            return true;
        }

        document.addEventListener('DOMContentLoaded', function() {
            modalViewInstance = new bootstrap.Modal(document.getElementById('modalViewSeller'));

            const noteEl = document.getElementById('sellerAdminNote');
            if (noteEl) {
                noteEl.addEventListener('input', function() {
                    if (this.value.trim()) {
                        this.classList.remove('is-invalid-note');
                    }
                });
            }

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