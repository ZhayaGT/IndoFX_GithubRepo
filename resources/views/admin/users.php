<?php
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: /login');
    exit;
}

$q          = (string) ($filters['q'] ?? '');
$roleVal    = (string) ($filters['role'] ?? 'all');
$statusVal  = (string) ($filters['status'] ?? 'all');
$baseParams = ['q' => $q, 'role' => $roleVal, 'status' => $statusVal];

$totalUsers = (int) ($stats['total_users'] ?? 0);
$sellers    = (int) ($stats['sellers'] ?? 0);
$buyers     = (int) ($stats['buyers'] ?? 0);
$blocked    = (int) ($stats['blocked'] ?? 0);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengelolaan Pengguna Platform - IndoFX</title>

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
        <!-- Sidebar Kiri Admin -->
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
                <a href="/admin/users" class="admin-sidebar-link active">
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
            <h1 class="admin-page-title">Pengelolaan Pengguna Platform</h1>
            <p class="admin-page-sub">Kelola akun penjual, pembeli, dan administrator terdaftar di IndoFX Marketplace.</p>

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

            <!-- 4 Kartu Ringkasan Statistik Riil -->
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Total Pengguna</div>
                        <div class="admin-stat-val"><?= number_format($totalUsers, 0, ',', '.') ?></div>
                        <div class="admin-stat-sub text-muted"><?= number_format($sellers, 0, ',', '.') ?> Penjual | <?= number_format($buyers, 0, ',', '.') ?> Pembeli</div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Penjual / Studio</div>
                        <div class="admin-stat-val"><?= number_format($sellers, 0, ',', '.') ?></div>
                        <div class="admin-stat-sub text-muted">Kreator Terverifikasi</div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Pembeli Aktif</div>
                        <div class="admin-stat-val val-green"><?= number_format($buyers, 0, ',', '.') ?></div>
                        <div class="admin-stat-sub text-muted">User Publik</div>
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-xl-3">
                    <div class="admin-stat-card">
                        <div class="admin-stat-label">Pengguna Diblokir</div>
                        <div class="admin-stat-val val-red"><?= number_format($blocked, 0, ',', '.') ?></div>
                        <div class="admin-stat-sub text-muted">Pelanggaran Syarat</div>
                    </div>
                </div>
            </div>

            <!-- Bar Filter Server-Side -->
            <form method="GET" action="/admin/users" class="row g-2 align-items-center admin-filter-bar mb-3">
                <div class="col-12 col-md-6">
                    <div class="admin-search-wrap">
                        <i class="bi bi-search admin-search-icon"></i>
                        <input type="text" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" class="form-control admin-search-input" placeholder="Cari nama, email, atau studio...">
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <select class="form-select admin-select" name="role" onchange="this.form.submit()">
                        <option value="all" <?= $roleVal === 'all' ? 'selected' : '' ?>>Semua Peran</option>
                        <option value="Pembeli" <?= $roleVal === 'Pembeli' ? 'selected' : '' ?>>Pembeli</option>
                        <option value="Penjual" <?= $roleVal === 'Penjual' ? 'selected' : '' ?>>Penjual</option>
                        <option value="Admin" <?= $roleVal === 'Admin' ? 'selected' : '' ?>>Admin</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <select class="form-select admin-select" name="status" onchange="this.form.submit()">
                        <option value="all" <?= $statusVal === 'all' ? 'selected' : '' ?>>Semua Status</option>
                        <option value="Aktif" <?= $statusVal === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="Pending" <?= $statusVal === 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="Diblokir" <?= $statusVal === 'Diblokir' ? 'selected' : '' ?>>Diblokir</option>
                    </select>
                </div>
            </form>

            <!-- Tabel Pengguna Berpaginasi 5 Data per Halaman -->
            <div class="admin-table-card">
                <div class="table-responsive">
                    <table class="table table-admin align-middle">
                        <thead>
                            <tr>
                                <th scope="col" style="width: 26%;">Pengguna</th>
                                <th scope="col" style="width: 22%;">Email</th>
                                <th scope="col" style="width: 10%;">Peran</th>
                                <th scope="col" style="width: 11%;">Status Akun</th>
                                <th scope="col" style="width: 13%;">Tanggal Bergabung</th>
                                <th scope="col" style="width: 12%;">Total Transaksi</th>
                                <th scope="col" class="text-end pe-4" style="width: 6%;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted small">
                                        Tidak ada pengguna yang cocok dengan kriteria pencarian.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $u): ?>
                                    <?php
                                    $isAdmin   = ($u['role'] === 'Admin');
                                    $isBlocked = ($u['status'] === 'Diblokir');
                                    $isPending = ($u['status'] === 'Pending');
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="user-avatar-tag" style="background-color: <?= htmlspecialchars($u['badge_bg'], ENT_QUOTES, 'UTF-8') ?>; color: <?= htmlspecialchars($u['badge_color'], ENT_QUOTES, 'UTF-8') ?>;">
                                                    <?= htmlspecialchars($u['inits'], ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                                <div>
                                                    <div class="fw-bold text-dark">
                                                        <span><?= htmlspecialchars($u['name'], ENT_QUOTES, 'UTF-8') ?></span>
                                                        <?php if (!empty($u['verified'])): ?>
                                                            <i class="bi bi-check-lg ms-1 text-dark"></i>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="text-muted" style="font-size: 0.74rem;"><?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-muted"><?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><span class="role-pill"><?= htmlspecialchars($u['role'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                        <td>
                                            <?php if ($isBlocked): ?>
                                                <span class="badge-status-blocked">Diblokir</span>
                                            <?php elseif ($isPending): ?>
                                                <span class="badge-status-waiting">Pending</span>
                                            <?php else: ?>
                                                <span class="badge-status-active">Aktif</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-muted"><?= htmlspecialchars($u['join_date'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="fw-bold text-dark"><?= htmlspecialchars($u['stats_text'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-end pe-4">
                                            <?php if ($isAdmin): ?>
                                                <button type="button" class="btn-edit-user" disabled title="Akun Administrator tidak dapat diubah perannya">
                                                    <i class="bi bi-shield-lock"></i> Root
                                                </button>
                                            <?php else: ?>
                                                <button type="button" class="btn-edit-user"
                                                        data-id="<?= (int) $u['id'] ?>"
                                                        data-name="<?= htmlspecialchars($u['name'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-email="<?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-role="<?= htmlspecialchars($u['role'], ENT_QUOTES, 'UTF-8') ?>"
                                                        data-status="<?= $isBlocked ? 'Diblokir' : 'Aktif' ?>"
                                                        onclick="openEditUserModal(this)">
                                                    <i class="bi bi-pencil-square"></i> Edit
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
                        <?= $totalItems > 0 ? "Menampilkan {$startIndex}-{$endIndex} dari {$totalItems} pengguna" : 'Menampilkan 0 dari 0 pengguna' ?>
                    </span>
                    <?php if ($totalItems > 0): ?>
                        <div class="admin-pagination-btns">
                            <?php
                            $prevUrl = '/admin/users?' . http_build_query(array_merge($baseParams, ['page' => max(1, $currentPage - 1)]));
                            $nextUrl = '/admin/users?' . http_build_query(array_merge($baseParams, ['page' => min($totalPages, $currentPage + 1)]));
                            ?>
                            <a href="<?= $currentPage <= 1 ? '#' : htmlspecialchars($prevUrl, ENT_QUOTES, 'UTF-8') ?>"
                               class="btn-page-admin text-decoration-none d-inline-flex align-items-center justify-content-center <?= $currentPage <= 1 ? 'disabled pe-none opacity-50' : '' ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>

                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <?php $pageUrl = '/admin/users?' . http_build_query(array_merge($baseParams, ['page' => $i])); ?>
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

    <!-- MODAL EDIT DATA PENGGUNA (READ-ONLY NAMA & EMAIL SESUAI FIGMA) -->
    <div class="modal fade" id="modalEditUser" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
            <div class="modal-content modal-category-card">
                <div class="modal-category-header">
                    <h5 class="modal-category-title">Edit Data Pengguna</h5>
                </div>
                <form method="POST" action="/admin/users/update">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="user_id" id="editUserId">

                    <div class="modal-category-body">
                        <div class="mb-3">
                            <label class="form-label-admin d-block">Nama Pengguna / Studio</label>
                            <div id="editUserNameDisplay" class="user-readonly-name">-</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-admin d-block">Alamat Email</label>
                            <div id="editUserEmailDisplay" class="user-readonly-email">-</div>
                        </div>
                        <div class="row g-2 mb-1">
                            <div class="col-6">
                                <label for="editUserRole" class="form-label-admin">Peran Pengguna</label>
                                <select id="editUserRole" name="role" class="form-select admin-select">
                                    <option value="Penjual">Penjual</option>
                                    <option value="Pembeli">Pembeli</option>
                                </select>
                            </div>
                            <div class="col-6">
                                <label for="editUserStatus" class="form-label-admin">Status Akun</label>
                                <select id="editUserStatus" name="status" class="form-select admin-select">
                                    <option value="Aktif">Aktif</option>
                                    <option value="Diblokir">Diblokir</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-category-footer">
                        <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn-modal-submit">
                            <i class="bi bi-check2"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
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
        let modalEditUserInstance = null;

        function openEditUserModal(btn) {
            document.getElementById('editUserId').value = btn.getAttribute('data-id') || '';
            document.getElementById('editUserNameDisplay').textContent = btn.getAttribute('data-name') || '-';
            document.getElementById('editUserEmailDisplay').textContent = btn.getAttribute('data-email') || '-';
            document.getElementById('editUserRole').value = btn.getAttribute('data-role') === 'Penjual' ? 'Penjual' : 'Pembeli';
            document.getElementById('editUserStatus').value = btn.getAttribute('data-status') === 'Diblokir' ? 'Diblokir' : 'Aktif';
            modalEditUserInstance.show();
        }

        document.addEventListener('DOMContentLoaded', function() {
            modalEditUserInstance = new bootstrap.Modal(document.getElementById('modalEditUser'));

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