<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$publicId = (string) ($_SESSION['public_id'] ?? $user['public_id'] ?? '');
$userData = $user ?? $_SESSION;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Profil Pembeli - IndoFX</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/dashboard.css">

    <style>
        .buyer-profile-card {
            background-color: #ffffff;
            border: 1px solid #e5d9d0;
            border-radius: 12px;
            padding: 28px 32px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
            margin-bottom: 22px;
        }
        .profile-form-label {
            font-size: 0.82rem;
            font-weight: 700;
            color: #374151;
            margin-bottom: 6px;
            display: block;
        }
        .profile-form-input {
            border: 1px solid #d1d5db;
            border-radius: 6px;
            padding: 9px 12px;
            font-size: 0.875rem;
            color: #1f2937;
            width: 100%;
        }
        .profile-form-input:focus {
            outline: none;
            border-color: #ed6b1d;
            box-shadow: 0 0 0 3px rgba(237, 107, 29, 0.14);
        }
        .btn-profile-cancel {
            background-color: #ffffff;
            color: #1f2937;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-weight: 700;
            font-size: 0.875rem;
            padding: 9px 22px;
            text-decoration: none;
        }
        .btn-profile-cancel:hover {
            background-color: #f9fafb;
            color: #111827;
        }
        .btn-profile-dark-save {
            background-color: #18181b;
            color: #ffffff;
            border: 1px solid #18181b;
            border-radius: 6px;
            font-weight: 700;
            font-size: 0.875rem;
            padding: 9px 24px;
        }
        .btn-profile-dark-save:hover {
            background-color: #27272a;
            color: #ffffff;
        }
    </style>
</head>

<body class="dashboard-body d-flex flex-column min-vh-100">

    <!-- 1. Header Navbar Oranye -->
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

    <!-- 2. Konten Utama -->
    <main class="flex-grow-1 py-5">
        <div class="container-figma" style="max-width: 900px;">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h2 class="dash-page-title mb-1">Kelola Profil Pembeli</h2>
                    <p class="text-muted small m-0">Perbarui nama tampilan dan bio profil akun Anda.</p>
                </div>
                <?php if ($publicId !== ''): ?>
                    <a href="/creator/profile?id=<?= htmlspecialchars($publicId, ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline-secondary btn-sm fw-bold px-3">
                        <i class="bi bi-person-badge me-1"></i>Lihat Profil Saya
                    </a>
                <?php endif; ?>
            </div>

            <?php if (!empty($_SESSION['success_msg'])): ?>
                <div class="alert alert-success py-2 px-3 mb-4 rounded-3 small">
                    <i class="bi bi-check-circle-fill me-1"></i> <?= htmlspecialchars((string) $_SESSION['success_msg'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['success_msg']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger py-2 px-3 mb-4 rounded-3 small">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars((string) $_SESSION['error_msg'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['error_msg']); ?>
            <?php endif; ?>

            <form action="/dashboard/ubah-profil" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <div class="buyer-profile-card mb-4">
                    <div class="mb-3">
                        <label class="profile-form-label" for="buyer_name">Nama Pengguna*</label>
                        <input type="text" class="profile-form-input" id="buyer_name" name="name"
                               value="<?= htmlspecialchars((string) ($userData['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                               maxlength="100" required>
                    </div>
                    <div>
                        <label class="profile-form-label" for="buyer_bio">Bio</label>
                        <?php
                        $rawCurrentBio = trim((string) ($userData['bio'] ?? ''));
                        $currentBio    = $rawCurrentBio !== ''
                            ? $rawCurrentBio
                            : (trim((string) ($_SESSION['bio'] ?? '')) !== '' ? (string) $_SESSION['bio'] : 'Halo saya adalah pengguna baru');
                        ?>
                        <textarea class="profile-form-input" id="buyer_bio" name="bio" rows="5" maxlength="1000"
                                  placeholder="Ceritakan sedikit tentang diri Anda..."><?= htmlspecialchars($currentBio, ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2">
                    <a href="/" class="btn-profile-cancel">Batal</a>
                    <button type="submit" class="btn-profile-dark-save">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </main>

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
</body>

</html>