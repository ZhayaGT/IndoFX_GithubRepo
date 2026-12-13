<?php
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: /login');
    exit;
}

$adminName = (string) ($_SESSION['name'] ?? 'Super Admin IndoFX');
$adminInitials = 'AP';
$words = preg_split('/\s+/', trim($adminName)) ?: [];
if (count($words) >= 2) {
    $adminInitials = mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1));
} elseif (!empty($words[0])) {
    $adminInitials = mb_strtoupper(mb_substr($words[0], 0, 2));
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengelolaan Kategori Aset - IndoFX</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Stylesheet Admin -->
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

<body class="admin-body">

    <!-- 1. Header Navbar Oranye Admin -->
    <nav class="navbar navbar-admin sticky-top">
        <div class="navbar-admin-container">
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/admin/dashboard">
                <?php require BASE_PATH . '/resources/views/partials/brand-logo.php'; ?>
            </a>

            <!-- Profil Admin Kanan & Dropdown Menu Logout -->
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
                <a href="/admin/categories" class="admin-sidebar-link active">
                    <span><i class="bi bi-tags me-2"></i>Kelola Kategori</span>
                </a>
                <a href="/admin/users" class="admin-sidebar-link">
                    <span><i class="bi bi-people-fill me-2"></i>Kelola Pengguna</span>
                </a>
                <a href="/admin/seller-requests" class="admin-sidebar-link">
                    <span><i class="bi bi-person-badge me-2"></i>Pengajuan Penjual</span>
                    <span class="admin-sidebar-badge" id="sidebarSellerBadge">0</span>
                </a>
                <a href="/admin/transactions" class="admin-sidebar-link">
                    <span><i class="bi bi-currency-dollar me-2"></i>Monitor Transaksi</span>
                </a>
                <a href="/admin/payouts" class="admin-sidebar-link">
                    <span><i class="bi bi-person-check me-2"></i>Verifikasi Payout</span>
                    <span class="admin-sidebar-badge" id="sidebarPayoutBadge">2</span>
                </a>
                <a href="/admin/service-fees" class="admin-sidebar-link">
                    <span><i class="bi bi-bank me-2"></i>Biaya Layanan</span>
                </a>
            </nav>
        </aside>

        <!-- Konten Utama Kanan -->
        <main class="admin-main-content">
            <!-- Header Judul & Tombol + Tambah Kategori -->
            <div class="d-flex justify-content-between align-items-center mb-1 flex-wrap gap-2">
                <h1 class="admin-page-title mb-0">Pengelolaan Kategori Aset</h1>
                <button type="button" class="btn-category-add" onclick="openAddCategoryModal()">
                    <i class="bi bi-plus-lg"></i> Tambah Kategori
                </button>
            </div>
            <p class="admin-page-sub">Atur kategori pengelompokan aset Unity yang tampil di katalog &amp; filter Explore IndoFX.</p>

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
                        <tbody id="categoryTableBody">
                            <!-- Diisi dinamis oleh JavaScript -->
                        </tbody>
                    </table>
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
                <form id="formAddCategory" onsubmit="saveNewCategory(event)">
                    <div class="modal-category-body">
                        <div class="mb-3">
                            <label class="form-label-admin">Nama Kategori *</label>
                            <input type="text" id="addCategoryName" class="form-control admin-search-input" style="padding-left: 12px;" placeholder="Contoh: Audio / SFX" required oninput="autoGenerateAddSlug(this.value)">
                        </div>

                        <div class="mb-3">
                            <label class="form-label-admin">Slug URL *</label>
                            <div class="input-group">
                                <span class="input-group-text input-slug-prefix">/kategori/</span>
                                <input type="text" id="addCategorySlug" class="form-control input-slug-field" placeholder="audio-sfx" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label-admin">Ikon Bootstrap</label>
                            <select id="addCategoryIcon" class="form-select admin-select">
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
                            <textarea id="addCategoryDesc" class="form-control admin-search-input" style="padding-left: 12px; height: 90px; resize: none;" placeholder="Uraian singkat kategori..."></textarea>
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
                <form id="formEditCategory" onsubmit="saveEditCategory(event)">
                    <input type="hidden" id="editCategoryId">
                    <div class="modal-category-body">
                        <div class="mb-3">
                            <label class="form-label-admin">Nama Kategori *</label>
                            <input type="text" id="editCategoryName" class="form-control admin-search-input" style="padding-left: 12px;" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label-admin">Slug URL *</label>
                            <div class="input-group">
                                <span class="input-group-text input-slug-prefix">/kategori/</span>
                                <input type="text" id="editCategorySlug" class="form-control input-slug-field" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label-admin">Ikon Bootstrap</label>
                            <select id="editCategoryIcon" class="form-select admin-select">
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
                            <textarea id="editCategoryDesc" class="form-control admin-search-input" style="padding-left: 12px; height: 90px; resize: none;"></textarea>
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
                <input type="hidden" id="deleteCategoryId">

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
                    <button type="button" class="btn-modal-confirm-delete" onclick="confirmDeleteCategory()">
                        <i class="bi bi-trash3"></i> Ya, Hapus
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

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // 1. Kategori Bawaan Sistem (Tanpa Angka Statis)
        const defaultCategories = [{
                id: 1,
                name: 'Shader',
                desc: 'Shader Graph & HLSL custom Code',
                slug: 'shader',
                icon: 'bi-palette'
            },
            {
                id: 2,
                name: 'VFX Partikel',
                desc: 'Visual Effects & Particle Systems',
                slug: 'vfx-partikel',
                icon: 'bi-stars'
            },
            {
                id: 3,
                name: 'Script / Tool',
                desc: 'Editor Extensions & System Scripts',
                slug: 'script-tool',
                icon: 'bi-code-slash'
            },
            {
                id: 4,
                name: '3D Model',
                desc: 'Environment, Character & Prop 3D',
                slug: '3d-model',
                icon: 'bi-box'
            }
        ];

        let categories = [];
        let modalAddInstance = null;
        let modalEditInstance = null;
        let modalDeleteInstance = null;

        function slugifyText(text) {
            return String(text || '')
                .toLowerCase()
                .trim()
                .replace(/[^a-z0-9\s-]/g, '')
                .replace(/\s+/g, '-');
        }

        // 2. KUMPULKAN SEMUA ASET RIIL DARI KATALOG & MODERASI (TANPA DUPLIKASI)
        function getAllUniqueAssets() {
            const uniqueMap = new Map();

            // A. Katalog Publik (aset yang sudah tayang di Explore)
            try {
                const publicCatalog = JSON.parse(localStorage.getItem('indofx_public_catalog')) || [];
                publicCatalog.forEach(item => {
                    const key = String(item.id || item.title || '').toLowerCase().trim();
                    if (key && !uniqueMap.has(key)) {
                        uniqueMap.set(key, item);
                    }
                });
            } catch (e) {}

            // B. Antrean Moderasi (aset yang berstatus Published / Disetujui)
            try {
                const queue = JSON.parse(localStorage.getItem('indofx_moderation_queue')) || [];
                queue.forEach(item => {
                    if (item.status === 'Published' || item.status === 'Disetujui') {
                        const key = String(item.id || item.title || '').toLowerCase().trim();
                        if (key && !uniqueMap.has(key)) {
                            uniqueMap.set(key, item);
                        }
                    }
                });
            } catch (e) {}

            // C. Storage Toko Penjual (aset berstatus Disetujui / Published)
            Object.keys(localStorage).forEach(storageKey => {
                if (storageKey.startsWith('indofx_seller_assets_')) {
                    try {
                        const sellerAssets = JSON.parse(localStorage.getItem(storageKey)) || [];
                        sellerAssets.forEach(item => {
                            if (item.status === 'Disetujui' || item.status === 'Published') {
                                const key = String(item.id || item.title || '').toLowerCase().trim();
                                if (key && !uniqueMap.has(key)) {
                                    uniqueMap.set(key, item);
                                }
                            }
                        });
                    } catch (e) {}
                }
            });

            return Array.from(uniqueMap.values());
        }

        // 3. HITUNG JUMLAH ASET PER KATEGORI SECARA DINAMIS
        function countAssetsByCategory(cat, allAssets) {
            const targetName = String(cat.name || '').toLowerCase().trim();
            const targetSlug = slugifyText(cat.slug || cat.name);

            return allAssets.filter(asset => {
                const assetCat = String(asset.category || '').toLowerCase().trim();
                const assetCatSlug = slugifyText(assetCat);

                // Cocokkan nama persis, slug persis, atau variasi umum (mis. "Model 3D" vs "3D Model")
                if (assetCat === targetName || assetCatSlug === targetSlug) return true;
                if ((targetSlug === '3d-model' && assetCatSlug === 'model-3d') ||
                    (targetSlug === 'model-3d' && assetCatSlug === '3d-model')) {
                    return true;
                }
                return false;
            }).length;
        }

        function syncSidebarBadges() {
            try {
                const queue = JSON.parse(localStorage.getItem('indofx_moderation_queue')) || [];
                const pCount = queue.filter(q => q.status === 'Pending' || q.status === 'Pending Review').length;
                document.getElementById('sidebarModerationBadge').innerText = pCount;
            } catch (e) {}

            try {
                const sReqs = JSON.parse(localStorage.getItem('indofx_seller_requests')) || [];
                const pReqs = sReqs.filter(r => r.status === 'Menunggu').length;
                document.getElementById('sidebarSellerBadge').innerText = pReqs;
            } catch (e) {}
        }

        function persistCategories() {
            localStorage.setItem('indofx_admin_categories', JSON.stringify(categories));
        }

        function loadCategories() {
            try {
                const raw = localStorage.getItem('indofx_admin_categories');
                if (raw) {
                    categories = JSON.parse(raw);
                } else {
                    categories = [...defaultCategories];
                    persistCategories();
                }
            } catch (e) {
                categories = [...defaultCategories];
            }

            syncSidebarBadges();
            renderCategoryTable();
        }

        function renderCategoryTable() {
            const tbody = document.getElementById('categoryTableBody');
            const allAssets = getAllUniqueAssets();

            if (categories.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="5" class="text-center py-4 text-muted small">
                            Belum ada kategori yang ditambahkan.
                        </td>
                    </tr>
                `;
                return;
            }

            tbody.innerHTML = categories.map((cat, index) => {
                const totalAssets = countAssetsByCategory(cat, allAssets);
                const iconClass = cat.icon || 'bi-tags';

                return `
                    <tr>
                        <td class="text-muted fw-bold">${index + 1}</td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="d-inline-flex align-items-center justify-content-center rounded-2"
                                      style="width: 30px; height: 30px; background: #FCE8DC; color: #ED6B1D; flex-shrink: 0;">
                                    <i class="bi ${iconClass}"></i>
                                </span>
                                <div>
                                    <div class="fw-bold text-dark" style="font-size: 0.88rem;">${cat.name}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">${cat.desc || '-'}</div>
                                </div>
                            </div>
                        </td>
                        <td style="color: #c05e19; font-weight: 500;">/kategori/${cat.slug}</td>
                        <td>
                            <span class="badge-category-count">${totalAssets} Aset</span>
                        </td>
                        <td class="text-end pe-4 text-nowrap">
                            <button type="button" class="btn-category-edit me-1" onclick="openEditCategoryModal(${cat.id})">
                                <i class="bi bi-pencil-square"></i> Edit
                            </button>
                            <button type="button" class="btn-category-delete" onclick="openDeleteCategoryModal(${cat.id})">
                                <i class="bi bi-trash3"></i> Hapus
                            </button>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        // AKSI 1: Buka Modal Tambah
        function openAddCategoryModal() {
            document.getElementById('formAddCategory').reset();
            modalAddInstance.show();
        }

        function autoGenerateAddSlug(val) {
            document.getElementById('addCategorySlug').value = slugifyText(val);
        }

        function saveNewCategory(e) {
            e.preventDefault();
            const name = document.getElementById('addCategoryName').value.trim();
            const slug = slugifyText(document.getElementById('addCategorySlug').value);
            const icon = document.getElementById('addCategoryIcon').value;
            const desc = document.getElementById('addCategoryDesc').value.trim();

            if (!name || !slug) return;

            const isDuplicate = categories.some(c =>
                c.name.toLowerCase() === name.toLowerCase() || c.slug === slug
            );
            if (isDuplicate) {
                alert('Kategori atau Slug URL tersebut sudah terdaftar.');
                return;
            }

            categories.push({
                id: Date.now(),
                name: name,
                desc: desc,
                slug: slug,
                icon: icon
            });

            persistCategories();
            renderCategoryTable();
            modalAddInstance.hide();
        }

        // AKSI 2: Buka Modal Edit
        function openEditCategoryModal(id) {
            const cat = categories.find(c => Number(c.id) === Number(id));
            if (!cat) return;

            document.getElementById('editCategoryId').value = cat.id;
            document.getElementById('editCategoryName').value = cat.name;
            document.getElementById('editCategorySlug').value = cat.slug;
            document.getElementById('editCategoryIcon').value = cat.icon || 'bi-tags';
            document.getElementById('editCategoryDesc').value = cat.desc || '';

            modalEditInstance.show();
        }

        function saveEditCategory(e) {
            e.preventDefault();
            const id = Number(document.getElementById('editCategoryId').value);
            const name = document.getElementById('editCategoryName').value.trim();
            const slug = slugifyText(document.getElementById('editCategorySlug').value);
            const icon = document.getElementById('editCategoryIcon').value;
            const desc = document.getElementById('editCategoryDesc').value.trim();

            if (!name || !slug) return;

            categories = categories.map(cat => {
                if (Number(cat.id) === id) {
                    return {
                        ...cat,
                        name: name,
                        slug: slug,
                        icon: icon,
                        desc: desc
                    };
                }
                return cat;
            });

            persistCategories();
            renderCategoryTable();
            modalEditInstance.hide();
        }

        // AKSI 3: Buka Modal Hapus
        function openDeleteCategoryModal(id) {
            const cat = categories.find(c => Number(c.id) === Number(id));
            if (!cat) return;

            document.getElementById('deleteCategoryId').value = cat.id;
            document.getElementById('deleteCategoryNameDisplay').innerText = cat.name;

            modalDeleteInstance.show();
        }

        function confirmDeleteCategory() {
            const id = Number(document.getElementById('deleteCategoryId').value);
            categories = categories.filter(c => Number(c.id) !== id);

            persistCategories();
            renderCategoryTable();
            modalDeleteInstance.hide();
        }

        document.addEventListener('DOMContentLoaded', function() {
            modalAddInstance = new bootstrap.Modal(document.getElementById('modalAddCategory'));
            modalEditInstance = new bootstrap.Modal(document.getElementById('modalEditCategory'));
            modalDeleteInstance = new bootstrap.Modal(document.getElementById('modalDeleteCategory'));

            loadCategories();

            // Perbarui otomatis jika ada aset baru yang disetujui di tab lain
            window.addEventListener('storage', function(e) {
                if (e.key === 'indofx_public_catalog' || e.key === 'indofx_moderation_queue') {
                    renderCategoryTable();
                }
            });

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
        });
    </script>
</body>

</html>
<!--  -->