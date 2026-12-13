<?php
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: /login');
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengelolaan Kategori Aset - IndoFX</title>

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
                <a href="/admin/assets" class="admin-sidebar-link">
                    <span><i class="bi bi-card-checklist me-2"></i>Moderasi Aset</span>
                    <span class="admin-sidebar-badge"><?= (int) ($badges['pending_assets'] ?? 0) ?></span>
                </a>
                <a href="/admin/categories" class="admin-sidebar-link active">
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
            <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                <h1 class="admin-page-title mb-0">Pengelolaan Kategori Aset</h1>
                <button type="button" class="btn-category-add" data-bs-toggle="modal" data-bs-target="#modalAddCategory">
                    <i class="bi bi-plus-lg"></i> Tambah Kategori
                </button>
            </div>
            <p class="admin-page-sub">Atur kategori pengelompokan aset Unity yang tampil di katalog &amp; filter Explore IndoFX.</p>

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

            <!-- Tabel Daftar Kategori -->
            <div class="admin-table-card">
                <div class="table-responsive">
                    <table class="table table-admin align-middle">
                        <thead>
                            <tr>
                                <th scope="col" style="width: 8%;">ID</th>
                                <th scope="col" style="width: 38%;">Ikon &amp; Kategori</th>
                                <th scope="col" style="width: 26%;">Slug URL</th>
                                <th scope="col" style="width: 14%;">Total Aset</th>
                                <th scope="col" class="text-end pe-4" style="width: 14%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="adminCategoriesTableBody">
                            <?php if (empty($categories)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted small">
                                        Belum ada kategori yang ditambahkan.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($categories as $index => $cat): ?>
                                    <?php
                                    $iconClass = htmlspecialchars((string) ($cat['icon'] ?: 'bi-tags'), ENT_QUOTES, 'UTF-8');
                                    $totalAssets = (int) ($cat['published_asset_count'] ?? 0);
                                    ?>
                                    <tr class="admin-category-row">
                                        <td class="text-muted fw-bold"><?= $index + 1 ?></td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="d-inline-flex align-items-center justify-content-center rounded-2"
                                                      style="width: 30px; height: 30px; background: #FCE8DC; color: #ED6B1D; flex-shrink: 0;">
                                                    <i class="bi <?= $iconClass ?>"></i>
                                                </span>
                                                <div>
                                                    <div class="fw-bold text-dark" style="font-size: 0.88rem;"><?= htmlspecialchars((string) $cat['name'], ENT_QUOTES, 'UTF-8') ?></div>
                                                    <div class="text-muted" style="font-size: 0.74rem;"><?= htmlspecialchars((string) ($cat['description'] ?: '-'), ENT_QUOTES, 'UTF-8') ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td style="color: #c05e19; font-weight: 500;">/kategori/<?= htmlspecialchars((string) $cat['slug'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>
                                            <span class="badge-category-count"><?= number_format($totalAssets, 0, ',', '.') ?> Aset</span>
                                        </td>
                                        <td class="text-end pe-4 text-nowrap">
                                            <button type="button" class="btn-category-edit me-1"
                                                    data-id="<?= (int) $cat['id'] ?>"
                                                    data-name="<?= htmlspecialchars((string) $cat['name'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-slug="<?= htmlspecialchars((string) $cat['slug'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-icon="<?= $iconClass ?>"
                                                    data-desc="<?= htmlspecialchars((string) ($cat['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                    onclick="openEditCategoryModal(this)">
                                                <i class="bi bi-pencil-square"></i> Edit
                                            </button>
                                            <button type="button" class="btn-category-delete"
                                                    data-id="<?= (int) $cat['id'] ?>"
                                                    data-name="<?= htmlspecialchars((string) $cat['name'], ENT_QUOTES, 'UTF-8') ?>"
                                                    onclick="openDeleteCategoryModal(this)">
                                                <i class="bi bi-trash3"></i> Hapus
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="admin-pagination-bar" id="adminCategoryPaginationBar" style="display: none;">
                    <span id="adminCategoryPaginationInfo">Menampilkan 0 dari 0 kategori</span>
                    <div class="admin-pagination-btns" id="adminCategoryPaginationBtns"></div>
                </div>
            </div>
        </main>
    </div>

    <!-- 3. MODAL 1: TAMBAH KATEGORI BARU -->
    <div class="modal fade" id="modalAddCategory" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
            <div class="modal-content modal-category-card">
                <div class="modal-category-header">
                    <h5 class="modal-category-title">Tambah Kategori Baru</h5>
                </div>
                <form method="POST" action="/admin/categories/store">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <div class="modal-category-body">
                        <div class="mb-3">
                            <label class="form-label-admin">Nama Kategori *</label>
                            <input type="text" name="name" id="addCategoryName" class="form-control admin-search-input" style="padding-left: 12px;" placeholder="Contoh: Audio / SFX" required oninput="autoGenerateAddSlug(this.value)">
                        </div>

                        <div class="mb-3">
                            <label class="form-label-admin">Slug URL *</label>
                            <div class="input-group">
                                <span class="input-group-text input-slug-prefix">/kategori/</span>
                                <input type="text" name="slug" id="addCategorySlug" class="form-control input-slug-field" placeholder="audio-sfx" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label-admin">Ikon Bootstrap</label>
                            <select name="icon" class="form-select admin-select">
                                <option value="bi-tags">bi-tags (Tag Umum)</option>
                                <option value="bi-stars">bi-stars (VFX Partikel)</option>
                                <option value="bi-palette">bi-palette (Shader &amp; Warna)</option>
                                <option value="bi-code-slash">bi-code-slash (Script / Tool)</option>
                                <option value="bi-box">bi-box (3D Model)</option>
                                <option value="bi-music-note-beamed">bi-music-note-beamed (Audio)</option>
                            </select>
                        </div>

                        <div class="mb-1">
                            <label class="form-label-admin">Deskripsi Singkat</label>
                            <textarea name="description" class="form-control admin-search-input" style="padding-left: 12px; height: 90px; resize: none;" placeholder="Uraian singkat kategori..."></textarea>
                        </div>
                    </div>
                    <div class="modal-category-footer">
                        <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn-modal-submit">
                            <i class="bi bi-check2"></i> Simpan Kategori
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 4. MODAL 2: EDIT KATEGORI -->
    <div class="modal fade" id="modalEditCategory" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
            <div class="modal-content modal-category-card">
                <div class="modal-category-header">
                    <h5 class="modal-category-title">Edit Kategori</h5>
                </div>
                <form method="POST" action="/admin/categories/update">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="id" id="editCategoryId">
                    <div class="modal-category-body">
                        <div class="mb-3">
                            <label class="form-label-admin">Nama Kategori *</label>
                            <input type="text" name="name" id="editCategoryName" class="form-control admin-search-input" style="padding-left: 12px;" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label-admin">Slug URL *</label>
                            <div class="input-group">
                                <span class="input-group-text input-slug-prefix">/kategori/</span>
                                <input type="text" name="slug" id="editCategorySlug" class="form-control input-slug-field" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label-admin">Ikon Bootstrap</label>
                            <select name="icon" id="editCategoryIcon" class="form-select admin-select">
                                <option value="bi-tags">bi-tags (Tag Umum)</option>
                                <option value="bi-stars">bi-stars (VFX Partikel)</option>
                                <option value="bi-palette">bi-palette (Shader &amp; Warna)</option>
                                <option value="bi-code-slash">bi-code-slash (Script / Tool)</option>
                                <option value="bi-box">bi-box (3D Model)</option>
                                <option value="bi-music-note-beamed">bi-music-note-beamed (Audio)</option>
                            </select>
                        </div>

                        <div class="mb-1">
                            <label class="form-label-admin">Deskripsi Singkat</label>
                            <textarea name="description" id="editCategoryDesc" class="form-control admin-search-input" style="padding-left: 12px; height: 90px; resize: none;"></textarea>
                        </div>
                    </div>
                    <div class="modal-category-footer">
                        <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn-modal-submit">
                            <i class="bi bi-check2"></i> Simpan Kategori
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 5. MODAL 3: WARNING HAPUS KATEGORI -->
    <div class="modal fade" id="modalDeleteCategory" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 380px;">
            <div class="modal-content modal-category-card text-center p-4">
                <form method="POST" action="/admin/categories/delete">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="id" id="deleteCategoryId">

                    <div class="delete-warning-icon-wrap">
                        <svg width="48" height="42" viewBox="0 0 48 42" fill="none">
                            <path d="M24 2L46 39H2L24 2Z" fill="#C92A2A" stroke="#C92A2A" stroke-width="2" stroke-linejoin="round" />
                            <line x1="24" y1="14" x2="24" y2="25" stroke="#FFFFFF" stroke-width="3.5" stroke-linecap="round" />
                            <circle cx="24" cy="32" r="2.2" fill="#FFFFFF" />
                        </svg>
                    </div>

                    <h5 class="delete-warning-title">Hapus Kategori?</h5>
                    <p class="delete-warning-desc">
                        Apakah Anda yakin ingin menghapus kategori '<strong id="deleteCategoryNameDisplay">Shader</strong>'?
                    </p>

                    <div class="delete-warning-info">
                        <i class="bi bi-info-circle"></i>
                        <span>Peringatan: tindakan ini tidak dapat dibatalkan.</span>
                    </div>

                    <div class="d-flex justify-content-center gap-3">
                        <button type="button" class="btn-modal-cancel" style="border: 1.5px solid #2B2623;" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn-modal-confirm-delete">
                            <i class="bi bi-trash3"></i> Ya, Hapus
                        </button>
                    </div>
                </form>
            </div>
        </div>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let modalEditInstance = null;
        let modalDeleteInstance = null;

        const CATEGORIES_PER_PAGE = 5;
        let currentCategoryPage = 1;

        function autoGenerateAddSlug(val) {
            const slug = String(val || '')
                .toLowerCase()
                .trim()
                .replace(/[^a-z0-9\s-]/g, '')
                .replace(/\s+/g, '-');
            document.getElementById('addCategorySlug').value = slug;
        }

        function openEditCategoryModal(btn) {
            document.getElementById('editCategoryId').value = btn.getAttribute('data-id') || '';
            document.getElementById('editCategoryName').value = btn.getAttribute('data-name') || '';
            document.getElementById('editCategorySlug').value = btn.getAttribute('data-slug') || '';
            document.getElementById('editCategoryIcon').value = btn.getAttribute('data-icon') || 'bi-tags';
            document.getElementById('editCategoryDesc').value = btn.getAttribute('data-desc') || '';
            modalEditInstance.show();
        }

        function openDeleteCategoryModal(btn) {
            document.getElementById('deleteCategoryId').value = btn.getAttribute('data-id') || '';
            document.getElementById('deleteCategoryNameDisplay').innerText = btn.getAttribute('data-name') || '';
            modalDeleteInstance.show();
        }

        function renderCategoryPaginationControls(totalPages) {
            const container = document.getElementById('adminCategoryPaginationBtns');
            if (!container) return;

            let html = `
                <button type="button" class="btn-page-admin" ${currentCategoryPage === 1 ? 'disabled' : ''} onclick="renderCategoryPagination(${currentCategoryPage - 1})" title="Sebelumnya">
                    <i class="bi bi-chevron-left"></i>
                </button>
            `;

            const startPage = Math.max(1, Math.min(currentCategoryPage - 2, totalPages - 4));
            const endPage   = Math.min(totalPages, startPage + 4);

            for (let i = startPage; i <= endPage; i++) {
                html += `
                    <button type="button" class="btn-page-admin ${i === currentCategoryPage ? 'active' : ''}" onclick="renderCategoryPagination(${i})">
                        ${i}
                    </button>
                `;
            }

            html += `
                <button type="button" class="btn-page-admin" ${currentCategoryPage === totalPages ? 'disabled' : ''} onclick="renderCategoryPagination(${currentCategoryPage + 1})" title="Berikutnya">
                    <i class="bi bi-chevron-right"></i>
                </button>
            `;

            container.innerHTML = html;
        }

        function renderCategoryPagination(page = 1) {
            const rows           = Array.from(document.querySelectorAll('#adminCategoriesTableBody tr.admin-category-row'));
            const paginationBar  = document.getElementById('adminCategoryPaginationBar');
            const paginationInfo = document.getElementById('adminCategoryPaginationInfo');
            const totalItems     = rows.length;

            if (totalItems === 0 || !paginationBar) {
                if (paginationBar) paginationBar.style.display = 'none';
                return;
            }

            const totalPages    = Math.max(1, Math.ceil(totalItems / CATEGORIES_PER_PAGE));
            currentCategoryPage = Math.min(Math.max(1, page), totalPages);

            const startIndex = (currentCategoryPage - 1) * CATEGORIES_PER_PAGE;
            const endIndex   = Math.min(startIndex + CATEGORIES_PER_PAGE, totalItems);

            rows.forEach((row, idx) => {
                row.style.display = (idx >= startIndex && idx < endIndex) ? '' : 'none';
            });

            paginationBar.style.display = 'flex';
            if (paginationInfo) {
                paginationInfo.textContent = `Menampilkan ${startIndex + 1}-${endIndex} dari ${totalItems} kategori`;
            }
            renderCategoryPaginationControls(totalPages);
        }

        document.addEventListener('DOMContentLoaded', function() {
            modalEditInstance = new bootstrap.Modal(document.getElementById('modalEditCategory'));
            modalDeleteInstance = new bootstrap.Modal(document.getElementById('modalDeleteCategory'));

            renderCategoryPagination(1);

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
<!--  -->