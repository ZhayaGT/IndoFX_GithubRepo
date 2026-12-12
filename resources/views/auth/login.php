<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - IndoFX</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Stylesheets -->
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/login.css">

    <style>
        /* Memastikan navbar rata kiri penuh seperti navbar halaman utama */
        .navbar-orange {
            background-color: #ED6B1D !important;
            padding: 12px 0 !important;
        }

        .navbar-orange .navbar-figma-container {
            display: flex !important;
            justify-content: flex-start !important;
            align-items: center !important;
            width: 100% !important;
            max-width: 100% !important;
            padding: 0 100px !important;
            margin: 0 !important;
        }

        .navbar-orange .navbar-brand {
            margin: 0 !important;
            padding: 0 !important;
            display: flex !important;
            align-items: center !important;
        }
    </style>
</head>

<body>

    <!-- Navbar Auth (Logo Rata Kiri Sesuai Navbar Utama) -->
    <nav class="navbar navbar-orange sticky-top">
        <div class="navbar-figma-container">
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/">
                <?php require BASE_PATH . '/resources/views/partials/brand-logo.php'; ?>
            </a>
        </div>
    </nav>

    <!-- Area Form Login Tengah -->
    <main class="auth-wrapper">
        <div class="auth-card">
            <h2 class="auth-title mb-1 text-center">Masuk ke Akun Anda</h2>
            <p class="auth-subtitle text-center">Gunakan akun IndoFX Anda untuk mulai mendownload aset</p>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success py-2" role="status"><?= htmlspecialchars((string) $success, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger py-2" role="alert"><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form action="/login" method="POST">
                <div class="mb-3">
                    <label for="email" class="form-label auth-label">Alamat Email</label>
                    <input type="email" class="form-control auth-input" id="email" name="email"
                        value="<?= htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="" required>
                </div>

                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="password" class="form-label auth-label m-0">Kata Sandi</label>
                        <label style="font-size: 14px; color: #4B5563; cursor: pointer; display: flex; align-items: center; gap: 6px; margin: 0; font-weight: 500;">
                            <input type="checkbox" name="remember_me" value="1" style="cursor: pointer; width: 16px; height: 16px; accent-color: #ED6B1D; margin: 0;"> 
                            Ingat Saya
                        </label>
                    </div>
                    <input type="password" class="form-control auth-input" id="password" name="password" placeholder="" required>
                </div>

                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-auth-submit">Masuk</button>
                </div>

                <p class="auth-footer-text mb-0 text-center">
                    Belum punya akun? <a href="/register" class="auth-link fw-bold">Daftar</a>
                </p>
                <p class="auth-footer-text mt-2 mb-0 text-center">
                    <a href="/syarat-ketentuan" class="auth-link">Syarat dan Ketentuan</a>
                </p>
            </form>
        </div>
    </main>

    <footer class="footer-main">
        <div class="container-figma">
            <div class="footer-center-content">
                <h5 class="footer-brand-title-center">IndoFX</h5>
                <p class="footer-brand-desc-center">
                    Portal distribusi dan marketplace aset CG &amp; VFX berkualitas tinggi buatan lokal, dioptimalkan sepenuhnya untuk industri game Indonesia.
                </p>
                <!-- Baris Kontak dan Email sesuai desain baru -->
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
</body>

</html>