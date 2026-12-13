<?php
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: /login');
    exit;
}

$totalUsers        = (int) ($stats['total_users'] ?? 0);
$sellerCount       = (int) ($stats['seller_count'] ?? 0);
$buyerCount        = (int) ($stats['buyer_count'] ?? 0);
$pendingModeration = (int) ($stats['pending_moderation'] ?? 0);
$publishedAssets   = (int) ($stats['published_assets'] ?? 0);
$totalRevenue      = (float) ($stats['total_revenue'] ?? 0);
$revenueFormatted  = $totalRevenue >= 1000000
    ? 'Rp ' . number_format($totalRevenue / 1000000, 2, ',', '.') . 'jt'
    : 'Rp ' . number_format($totalRevenue, 0, ',', '.');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ringkasan Platform IndoFX - Admin</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/admin.css">

    <style>
        .admin-pagination-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 20px;
            background-color: #FAF6F3;
            border-top: 1px solid #E5D9D0;
            font-size: 0.82rem;
            color: #7A685D;
            flex-wrap: wrap;
            gap: 10px;
        }
        .admin-pagination-btns {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .btn-page-admin {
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
        .btn-page-admin:hover:not(:disabled):not(.active) {
            background-color: #F5EBE4;
            border-color: #BFA89A;
        }
        .btn-page-admin.active {
            background-color: #ED6B1D;
            border-color: #ED6B1D;
            color: #FFFFFF;
        }
        .btn-page-admin:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }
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

        <!-- Sidebar Kiri -->
        <aside class="admin-sidebar">
            <nav class="nav flex-column">
                <a href="/admin/dashboard" class="admin-sidebar-link active">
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
            <h1 class="admin-page-title">Ringkasan Platform IndoFX</h1>
            <p class="admin-page-sub">Pemantauan statistik operasional platform dan antrean moderasi aset.</p>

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

            <!-- 4 Kartu Ringkasan Riil dari Database -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Total Pengguna</div>
                        <div class="admin-stat-val"><?= number_format($totalUsers, 0, ',', '.') ?></div>
                        <div class="admin-stat-sub"><?= number_format($sellerCount, 0, ',', '.') ?> Penjual | <?= number_format($buyerCount, 0, ',', '.') ?> Pembeli</div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Antrean Moderasi</div>
                        <div class="admin-stat-val val-orange"><?= number_format($pendingModeration, 0, ',', '.') ?> Aset</div>
                        <div class="admin-stat-sub">Menunggu Peninjauan</div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Aset Terpublikasi</div>
                        <div class="admin-stat-val val-green"><?= number_format($publishedAssets, 0, ',', '.') ?></div>
                        <div class="admin-stat-sub">Tampil di Katalog</div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Total Uang Penjualan</div>
                        <div class="admin-stat-val"><?= htmlspecialchars($revenueFormatted, ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="admin-stat-sub">Akumulasi dari Semua Transaksi Platform</div>
                    </div>
                </div>
            </div>

            <!-- Header Seksi Tabel Antrean -->
            <div class="admin-section-header">
                <h5 class="admin-section-title">Antrean Moderasi Aset Terbaru</h5>
                <a href="/admin/assets" class="admin-section-link">
                    Lihat Semua Antrean Moderasi &rarr;
                </a>
            </div>

            <!-- Tabel Antrean Moderasi Dinamis -->
            <div class="admin-table-card">
                <div class="table-responsive">
                    <table class="table table-admin align-middle">
                        <thead>
                            <tr>
                                <th scope="col" style="min-width: 220px;">Aset &amp; File</th>
                                <th scope="col" class="cell-nowrap">Penjual / Studio</th>
                                <th scope="col" class="cell-nowrap">Versi Unity</th>
                                <th scope="col" class="cell-nowrap">Harga</th>
                                <th scope="col" class="cell-nowrap">Tanggal Masuk &darr;</th>
                                <th scope="col" class="cell-nowrap">Status Moderasi</th>
                                <th scope="col" class="text-end pe-3 cell-nowrap">Aksi Peninjauan</th>
                            </tr>
                        </thead>
                        <tbody id="adminRecentQueueBody">
                            <?php if (empty($recentQueue)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted small">
                                        Tidak ada antrean moderasi aset saat ini.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($recentQueue as $item): ?>
                                    <?php
                                    $pipeLower = strtolower($item['pipeline']);
                                    $pipeClass = str_contains($pipeLower, 'hdrp') ? 'badge-pipe-hdrp' : (str_contains($pipeLower, 'built') ? 'badge-pipe-builtin' : 'badge-pipe-urp');
                                    $isPublished = ($item['status'] === 'Published');
                                    $isRejected  = ($item['status'] === 'Ditolak');
                                    $publicUrl   = '/asset/detail?id=' . urlencode((string) ($item['public_id'] ?: $item['id']));
                                    ?>
                                    <tr class="admin-queue-row">
                                        <td>
                                            <div class="d-inline-flex align-items-center gap-2 flex-nowrap">
                                                <span class="fw-bold text-dark text-nowrap"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                                <span class="badge-pipe-admin <?= $pipeClass ?>"><?= htmlspecialchars($item['pipeline'], ENT_QUOTES, 'UTF-8') ?></span>
                                            </div>
                                            <div class="text-muted small" style="font-size: 0.73rem;"><?= htmlspecialchars($item['file_info'], ENT_QUOTES, 'UTF-8') ?></div>
                                        </td>
                                        <td class="fw-bold text-dark cell-nowrap"><?= htmlspecialchars($item['studio'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-dark cell-nowrap"><?= htmlspecialchars($item['unity_ver'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="fw-bold text-dark cell-nowrap"><?= htmlspecialchars($item['price_text'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="cell-nowrap">
                                            <div class="text-dark"><?= htmlspecialchars($item['date_text'], ENT_QUOTES, 'UTF-8') ?></div>
                                            <div class="text-muted small" style="font-size: 0.72rem;"><?= htmlspecialchars($item['relative_date'], ENT_QUOTES, 'UTF-8') ?></div>
                                        </td>
                                        <td class="cell-nowrap">
                                            <?php if ($isPublished): ?>
                                                <span class="badge-status-published">Published</span>
                                            <?php elseif ($isRejected): ?>
                                                <span class="badge-status-blocked">Ditolak</span>
                                            <?php else: ?>
                                                <span class="badge-status-review">Pending Review</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-3 cell-nowrap">
                                            <div class="d-inline-flex align-items-center justify-content-end gap-1">
                                                <?php if ($isPublished): ?>
                                                    <a href="<?= htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn-admin-public">
                                                        <svg width="14" height="14" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="flex-shrink-0">
                                                            <rect x="2" y="2" width="12" height="12" rx="2.5" />
                                                            <line x1="5.5" y1="5.5" x2="10.5" y2="5.5" />
                                                            <line x1="5.5" y1="8" x2="10.5" y2="8" />
                                                            <line x1="5.5" y1="10.5" x2="8.5" y2="10.5" />
                                                        </svg>
                                                        <span>Halaman Publik</span>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="/admin/assets/review?id=<?= (int) $item['id'] ?>" class="btn-admin-detail">
                                                        <i class="bi bi-file-earmark-text"></i> Detail
                                                    </a>
                                                <?php endif; ?>

                                                <button type="button"
                                                        class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1"
                                                        style="border-radius: 7px; font-weight: 700; font-size: 0.78rem; padding: 0.36rem 0.65rem;"
                                                        onclick="openDeleteAssetModal(<?= (int) $item['id'] ?>, <?= htmlspecialchars(json_encode((string) $item['title']), ENT_QUOTES, 'UTF-8') ?>)"
                                                        title="Nonaktifkan / Hapus Aset (Soft Delete)">
                                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round">
                                                        <circle cx="12" cy="12" r="9.5" />
                                                        <line x1="5.3" y1="5.3" x2="18.7" y2="18.7" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="admin-pagination-bar" id="adminQueuePaginationBar" style="display: none;">
                    <span id="adminQueuePaginationInfo">Menampilkan 0 dari 0 antrean</span>
                    <div class="admin-pagination-btns" id="adminQueuePaginationBtns"></div>
                </div>
            </div>
        </main>
    </div>

    <!-- Footer IndoFX -->
    <footer class="footer-main">
        <div class="container-figma">
            <div class="footer-center-content">
                <h5 class="footer-brand-title-center">IndoFX</h5>
                <p class="footer-brand-desc-center">
                    Portal distribusi dan marketplace aset CG &amp; VFX berkualitas tinggi buatan lokal, dioptimalkan sepenuhnya untuk industri game Indonesia.
                </p>
                <div class="footer-contact-row">
                    <strong>Kontak dan Email:</strong>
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

    <!-- Modal Konfirmasi Soft Delete Aset -->
    <div class="modal fade" id="deleteAssetModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow" style="border-radius: 14px;">
                <form method="POST" action="/admin/assets/delete">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="asset_id" id="deleteAssetIdInput" value="">
                    <input type="hidden" name="redirect_to" value="/admin/dashboard">

                    <div class="modal-header border-bottom-0 pb-0">
                        <h5 class="modal-title fw-bold text-dark fs-6">
                            <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Konfirmasi Hapus Aset
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body py-3">
                        <p class="small text-secondary mb-2">
                            Apakah Anda yakin ingin menghapus aset <strong class="text-dark" id="deleteAssetTitleText">-</strong>?
                        </p>
                        <div class="alert alert-warning py-2 px-3 mb-0 small rounded-3">
                            Aset akan disembunyikan dari katalog publik dan antrean moderasi, namun riwayat transaksi pembeli tetap aman tersimpan.
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-sm btn-light fw-semibold px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-danger fw-bold px-3">Ya, Hapus Aset</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openDeleteAssetModal(assetId, assetTitle) {
            document.getElementById('deleteAssetIdInput').value = assetId;
            document.getElementById('deleteAssetTitleText').textContent = assetTitle;
            const modal = new bootstrap.Modal(document.getElementById('deleteAssetModal'));
            modal.show();
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const ADMIN_QUEUE_PER_PAGE = 5;
        let currentAdminQueuePage  = 1;

        function renderAdminQueuePaginationControls(totalPages) {
            const container = document.getElementById('adminQueuePaginationBtns');
            if (!container) return;

            let html = `
                <button type="button" class="btn-page-admin" ${currentAdminQueuePage === 1 ? 'disabled' : ''} onclick="renderAdminQueuePagination(${currentAdminQueuePage - 1})" title="Sebelumnya">
                    <i class="bi bi-chevron-left"></i>
                </button>
            `;

            const startPage = Math.max(1, Math.min(currentAdminQueuePage - 2, totalPages - 4));
            const endPage   = Math.min(totalPages, startPage + 4);

            for (let i = startPage; i <= endPage; i++) {
                html += `
                    <button type="button" class="btn-page-admin ${i === currentAdminQueuePage ? 'active' : ''}" onclick="renderAdminQueuePagination(${i})">
                        ${i}
                    </button>
                `;
            }

            html += `
                <button type="button" class="btn-page-admin" ${currentAdminQueuePage === totalPages ? 'disabled' : ''} onclick="renderAdminQueuePagination(${currentAdminQueuePage + 1})" title="Berikutnya">
                    <i class="bi bi-chevron-right"></i>
                </button>
            `;

            container.innerHTML = html;
        }

        function renderAdminQueuePagination(page = 1) {
            const rows           = Array.from(document.querySelectorAll('#adminRecentQueueBody tr.admin-queue-row'));
            const paginationBar  = document.getElementById('adminQueuePaginationBar');
            const paginationInfo = document.getElementById('adminQueuePaginationInfo');
            const totalItems     = rows.length;

            if (totalItems === 0 || !paginationBar) {
                if (paginationBar) paginationBar.style.display = 'none';
                return;
            }

            const totalPages      = Math.max(1, Math.ceil(totalItems / ADMIN_QUEUE_PER_PAGE));
            currentAdminQueuePage = Math.min(Math.max(1, page), totalPages);

            const startIndex = (currentAdminQueuePage - 1) * ADMIN_QUEUE_PER_PAGE;
            const endIndex   = Math.min(startIndex + ADMIN_QUEUE_PER_PAGE, totalItems);

            rows.forEach((row, idx) => {
                row.style.display = (idx >= startIndex && idx < endIndex) ? '' : 'none';
            });

            paginationBar.style.display = 'flex';
            if (paginationInfo) {
                paginationInfo.textContent = `Menampilkan ${startIndex + 1}-${endIndex} dari ${totalItems} antrean`;
            }
            renderAdminQueuePaginationControls(totalPages);
        }

        document.addEventListener('DOMContentLoaded', function() {
            renderAdminQueuePagination(1);

            const btn  = document.getElementById('adminDropdownBtn');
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