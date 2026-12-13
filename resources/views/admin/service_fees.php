<?php
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: /login');
    exit;
}

$commVal = (float) ($commissionPercent ?? 15);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Biaya Layanan &amp; Komisi Penjualan - Admin IndoFX</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/admin.css">

    <style>
        .sf-card { background-color: #FFFFFF; border: 1px solid #E5E7EB; border-radius: 14px; padding: 1.5rem 1.75rem; }
        .sf-label { font-size: 0.85rem; font-weight: 700; color: #111827; margin-bottom: 0.45rem; }
        .sf-input-group .input-group-text { background-color: #E5E7EB; border: 1px solid #D1D5DB; color: #374151; font-weight: 700; font-size: 0.82rem; padding: 0.62rem 0.9rem; }
        .sf-input-group.is-suffix .form-control { border-radius: 10px 0 0 10px; text-align: right; padding-right: 0.85rem; }
        .sf-input-group.is-suffix .input-group-text { border-left: none; border-radius: 0 10px 10px 0; }
        .sf-input-group .form-control { border: 1px solid #D1D5DB; padding: 0.62rem 0.9rem; font-size: 0.85rem; font-weight: 500; color: #1F2937; background-color: #FFFFFF; }
        .sf-input-group .form-control:focus, .sf-textarea:focus { border-color: #ED6B1D; box-shadow: 0 0 0 3px rgba(237, 107, 29, 0.14); }
        .sf-textarea { width: 100%; border: 1px solid #D1D5DB; border-radius: 10px; padding: 0.7rem 0.9rem; font-size: 0.84rem; color: #1F2937; resize: vertical; min-height: 92px; }
        .sf-textarea::placeholder { color: #9CA3AF; }
        .btn-sf-reset { background-color: #FFFFFF; color: #111827; border: 1px solid #D1D5DB; border-radius: 10px; font-size: 0.82rem; font-weight: 700; padding: 0.55rem 1.25rem; }
        .btn-sf-reset:hover { background-color: #F9FAFB; color: #111827; }
        .btn-sf-save { background-color: #0F0F0F; color: #FFFFFF; border: none; border-radius: 10px; font-size: 0.82rem; font-weight: 700; padding: 0.55rem 1.4rem; }
        .btn-sf-save:hover { background-color: #262626; color: #FFFFFF; }
        .sf-log-title { font-size: 0.95rem; font-weight: 800; color: #111827; margin-bottom: 1.15rem; }
        .sf-log-item { padding-bottom: 1rem; margin-bottom: 1rem; border-bottom: 1px solid #E5E7EB; }
        .sf-log-item:last-child { margin-bottom: 0; border-bottom: none; padding-bottom: 0; }
        .sf-log-meta { font-size: 0.76rem; font-weight: 700; color: #785A4E; }
        .sf-log-time { font-size: 0.74rem; color: #6B7280; font-weight: 500; white-space: nowrap; }
        .sf-log-note { display: flex; align-items: flex-start; gap: 0.5rem; margin-top: 0.45rem; font-size: 0.84rem; color: #1F2937; font-weight: 500; }
        .sf-log-dot { width: 5px; height: 5px; border-radius: 50%; background-color: #ED6B1D; margin-top: 0.48rem; flex-shrink: 0; }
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
                <a href="/admin/payouts" class="admin-sidebar-link">
                    <span><i class="bi bi-person-check me-2"></i>Verifikasi Payout</span>
                    <span class="admin-sidebar-badge"><?= (int) ($badges['pending_payouts'] ?? 0) ?></span>
                </a>
                <a href="/admin/service-fees" class="admin-sidebar-link active">
                    <span><i class="bi bi-bank me-2"></i>Biaya Layanan</span>
                </a>
            </nav>
        </aside>

        <main class="admin-main-content">
            <h1 class="admin-page-title mb-4">Pengaturan Biaya Layanan &amp; Komisi Penjualan</h1>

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

            <div class="row g-4 align-items-start">
                <!-- Kolom Kiri: Form Pengaturan Komisi -->
                <div class="col-12 col-lg-7">
                    <div class="sf-card">
                        <form method="POST" action="/admin/service-fees/update" id="sfCommissionForm">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                            <div class="mb-3">
                                <label for="sfCommissionInput" class="sf-label d-block">Persentase Komisi</label>
                                <div class="input-group sf-input-group is-suffix">
                                    <input type="number" name="commission_percent" class="form-control" id="sfCommissionInput"
                                           value="<?= htmlspecialchars((string) $commVal, ENT_QUOTES, 'UTF-8') ?>"
                                           min="0" max="100" step="0.5" required>
                                    <span class="input-group-text">%</span>
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="sfLogNoteInput" class="sf-label d-block">Catatan Log Perubahan</label>
                                <textarea name="note" class="sf-textarea" id="sfLogNoteInput" placeholder="Tambahkan catatan..."></textarea>
                            </div>

                            <div class="d-flex justify-content-end align-items-center gap-2">
                                <button type="button" class="btn btn-sf-reset" onclick="resetServiceFeeDefault()">Reset Default</button>
                                <button type="submit" class="btn btn-sf-save">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Kolom Kanan: Riwayat Log Perubahan -->
                <div class="col-12 col-lg-5">
                    <div class="sf-card">
                        <h5 class="sf-log-title">Riwayat Log Perubahan</h5>
                        <?php if (empty($logs)): ?>
                            <p class="text-muted small mb-0">Belum ada riwayat perubahan konfigurasi komisi.</p>
                        <?php else: ?>
                            <?php foreach ($logs as $log): ?>
                                <div class="sf-log-item">
                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        <span class="sf-log-meta">Komisi Platform <?= (float) $log['commission_percent'] ?>%</span>
                                        <span class="sf-log-time"><?= date('d M Y, H:i', strtotime((string) $log['created_at'])) ?></span>
                                    </div>
                                    <div class="sf-log-note">
                                        <span class="sf-log-dot"></span>
                                        <span>&ldquo;<?= htmlspecialchars((string) $log['note'], ENT_QUOTES, 'UTF-8') ?>&rdquo;</span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function resetServiceFeeDefault() {
            const commInput = document.getElementById('sfCommissionInput');
            const noteInput = document.getElementById('sfLogNoteInput');
            const form = document.getElementById('sfCommissionForm');

            if (!commInput || !noteInput || !form) return;

            commInput.value = '15';
            if (noteInput.value.trim() === '') {
                noteInput.value = 'Reset komisi platform kembali ke nilai default 15%.';
            }
            form.submit();
        }
        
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
</body>

</html>