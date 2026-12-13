<?php
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: /login');
    exit;
}

$q          = (string) ($filters['q'] ?? '');
$statusVal  = (string) ($filters['status'] ?? 'all');
$catIdVal   = (int) ($filters['category_id'] ?? 0);
$baseParams = ['q' => $q, 'status' => $statusVal, 'category_id' => $catIdVal];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Antrean Moderasi Aset - IndoFX</title>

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

    <!-- 2. Kontainer Layout Utama -->
    <div class="admin-layout-container">
        <!-- Sidebar Kiri -->
        <aside class="admin-sidebar">
            <nav class="nav flex-column">
                <a href="/admin/dashboard" class="admin-sidebar-link">
                    <span><i class="bi bi-speedometer2 me-2"></i>Ringkasan Sistem</span>
                </a>
                <a href="/admin/assets" class="admin-sidebar-link active">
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
            <h1 class="admin-page-title">Daftar Antrean Moderasi Aset</h1>
            <p class="admin-page-sub">Klik tombol Detail pada aset untuk membuka subpage peninjauan dan pengambilan keputusan moderasi.</p>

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

            <!-- Bar Filter Server-Side -->
            <form method="GET" action="/admin/assets" id="filterModerationForm" class="row g-2 align-items-center admin-filter-bar mb-3">
                <div class="col-12 col-md-6">
                    <div class="admin-search-wrap">
                        <i class="bi bi-search admin-search-icon"></i>
                        <input type="text" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" class="form-control admin-search-input" placeholder="Cari Nama Aset atau Studio...">
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <select class="form-select admin-select" name="status" onchange="this.form.submit()">
                        <option value="all" <?= $statusVal === 'all' ? 'selected' : '' ?>>Semua Status Moderasi</option>
                        <option value="Pending Review" <?= $statusVal === 'Pending Review' ? 'selected' : '' ?>>Pending Review</option>
                        <option value="Published" <?= $statusVal === 'Published' ? 'selected' : '' ?>>Published</option>
                        <option value="Ditolak" <?= $statusVal === 'Ditolak' ? 'selected' : '' ?>>Ditolak</option>
                        <option value="Dihapus" <?= $statusVal === 'Dihapus' ? 'selected' : '' ?>>Dihapus (Arsip)</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <select class="form-select admin-select" name="category_id" onchange="this.form.submit()">
                        <option value="0">Semua Kategori</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= (int) $cat['id'] ?>" <?= $catIdVal === (int) $cat['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string) $cat['name'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <!-- Tabel Antrean Moderasi -->
            <div class="admin-table-card">
                <div class="table-responsive">
                    <table class="table table-admin align-middle">
                        <thead>
                            <tr>
                                <th scope="col" style="min-width: 230px;">Aset &amp; File</th>
                                <th scope="col" class="cell-nowrap">Penjual / Studio</th>
                                <th scope="col" class="cell-nowrap">Versi Unity</th>
                                <th scope="col" class="cell-nowrap">Harga</th>
                                <th scope="col" class="cell-nowrap" aria-sort="descending">
                                    <button type="button" class="admin-date-sort" data-sort-visible-dates title="Urutkan tanggal di halaman ini">
                                        Tanggal Masuk <span aria-hidden="true">&darr;</span>
                                    </button>
                                </th>
                                <th scope="col" class="cell-nowrap">Status Moderasi</th>
                                <th scope="col" class="text-end pe-3 cell-nowrap">Aksi Peninjauan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($assets)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted small">
                                        Tidak ada antrean moderasi yang cocok dengan kriteria pencarian.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($assets as $item): ?>
                                    <?php
                                    $pipeLower = strtolower($item['pipeline']);
                                    $pipeClass = str_contains($pipeLower, 'hdrp') ? 'badge-pipe-hdrp' : (str_contains($pipeLower, 'built') ? 'badge-pipe-builtin' : 'badge-pipe-urp');
                                    $isPublished = ($item['status'] === 'Published');
                                    $isRejected  = ($item['status'] === 'Ditolak');
                                    $publicUrl   = '/asset/detail?id=' . urlencode((string) ($item['public_id'] ?: $item['id']));
                                    ?>
                                    <tr data-sort-date="<?= (int) strtotime($item['date_text']) ?>">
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
                                            <?php if (!empty($item['is_deleted'])): ?>
                                                <span class="badge bg-secondary">Dihapus</span>
                                            <?php elseif ($isPublished): ?>
                                                <span class="badge-status-published">Published</span>
                                            <?php elseif ($isRejected): ?>
                                                <span class="badge-status-blocked">Ditolak</span>
                                            <?php else: ?>
                                                <span class="badge-status-review">Pending Review</span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- INI KOLOM AKSI PENINJAUAN (Baris 198-215) -->
                                        <td class="text-end pe-3 cell-nowrap">
                                            <?php if (!empty($item['is_deleted'])): ?>
                                                <form method="POST" action="/admin/assets/restore" class="d-inline">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                    <input type="hidden" name="asset_id" value="<?= (int) $item['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-success fw-bold" style="border-radius: 7px; font-size: 0.78rem;">
                                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Pulihkan
                                                    </button>
                                                </form>
                                            <?php else: ?>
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
                                            <?php endif; ?>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline-danger ms-1"
                                                    aria-label="Hapus aset"
                                                    title="Hapus aset"
                                                    onclick="openDeleteAssetModal(<?= (int) $item['id'] ?>, <?= htmlspecialchars(json_encode((string) $item['title'], JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES, 'UTF-8') ?>)">
                                                <i class="bi bi-trash" aria-hidden="true"></i>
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
                        <?= $totalItems > 0 ? "Menampilkan {$startIndex}-{$endIndex} dari {$totalItems} aset" : 'Menampilkan 0 dari 0 aset' ?>
                    </span>
                    <?php if ($totalItems > 0): ?>
                        <div class="admin-pagination-btns">
                            <?php
                            $prevUrl = '/admin/assets?' . http_build_query(array_merge($baseParams, ['page' => max(1, $currentPage - 1)]));
                            $nextUrl = '/admin/assets?' . http_build_query(array_merge($baseParams, ['page' => min($totalPages, $currentPage + 1)]));
                            ?>
                            <a href="<?= $currentPage <= 1 ? '#' : htmlspecialchars($prevUrl, ENT_QUOTES, 'UTF-8') ?>"
                               class="btn-page-admin text-decoration-none d-inline-flex align-items-center justify-content-center <?= $currentPage <= 1 ? 'disabled pe-none opacity-50' : '' ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>

                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <?php $pageUrl = '/admin/assets?' . http_build_query(array_merge($baseParams, ['page' => $i])); ?>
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
                    <input type="hidden" name="redirect_to" value="/admin/assets">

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
        document.addEventListener('DOMContentLoaded', function() {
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
    <script src="/assets/js/admin-date-sort.js" defer></script>
</body>

</html>
<!--  -->