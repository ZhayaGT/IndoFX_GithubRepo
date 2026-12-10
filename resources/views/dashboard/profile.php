<?php
$isLoggedIn = isset($_SESSION['user_id']);
$userKey    = (string) ($_SESSION['user_id'] ?? $_SESSION['name'] ?? 'default_user');
$userName   = (string) ($_SESSION['name'] ?? $_SESSION['user_name'] ?? 'Pengguna');
$userEmail  = (string) ($_SESSION['email'] ?? ($userName . '@gmail.com'));
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Penjual - IndoFX</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Stylesheets -->
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/dashboard.css">

    <style>
        .dashboard-sidebar {
            background-color: #ffffff !important;
            border-right: 1px solid #EAE4DF !important;
            padding: 20px 14px !important;
        }

        .sidebar-nav-list {
            gap: 6px !important;
        }

        .sidebar-link {
            display: flex !important;
            align-items: center !important;
            gap: 12px !important;
            padding: 11px 16px !important;
            border-radius: 10px !important;
            color: #2B2623 !important;
            font-weight: 600 !important;
            font-size: 0.88rem !important;
            background-color: transparent !important;
            transition: all 0.18s ease !important;
        }

        .sidebar-link i {
            font-size: 1.05rem !important;
            color: #4A433E !important;
        }

        .sidebar-link:hover {
            background-color: #FFF4ED !important;
            color: #ED6B1D !important;
        }

        .sidebar-link:hover i {
            color: #ED6B1D !important;
        }

        .sidebar-link.active {
            background-color: #FCE8DC !important;
            color: #1A1A1A !important;
            font-weight: 700 !important;
        }

        .sidebar-link.active i {
            color: #1A1A1A !important;
        }
    </style>
</head>

<body class="dashboard-body">

    <!-- 1. Header Navbar Oranye Dashboard -->
    <nav class="navbar navbar-orange sticky-top">
        <div class="container-fluid px-4 d-flex justify-content-between align-items-center">

            <!-- Logo IndoFX Kiri -->
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/">
                <?php require BASE_PATH . '/resources/views/partials/brand-logo.php'; ?>
            </a>

            <!-- Profil Kreator Kanan Dinamis -->
            <a href="/" class="d-flex align-items-center gap-2 text-white text-decoration-none" title="Kembali ke Beranda">
                <span class="avatar-circle" id="navDashAvatar">AS</span>
                <span class="fw-bold fs-7 tracking-wide" id="navDashStoreName">ARGA STUDIO</span>
            </a>

        </div>
    </nav>

    <!-- 2. Kontainer Utama -->
    <div class="dashboard-layout-container">

        <!-- SIDEBAR KIRI -->
        <aside class="dashboard-sidebar">
            <ul class="nav flex-column sidebar-nav-list">
                <li class="nav-item">
                    <a href="/dashboard" class="sidebar-link">
                        <i class="bi bi-grid-fill"></i>
                        <span>Dashboard Utama</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/dashboard/assets" class="sidebar-link">
                        <i class="bi bi-stack"></i>
                        <span>Semua Aset Saya</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/dashboard/transactions" class="sidebar-link">
                        <i class="bi bi-receipt"></i>
                        <span>Riwayat Transaksi</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/dashboard/withdrawals" class="sidebar-link">
                        <i class="bi bi-wallet2"></i>
                        <span>Penarikan Saldo</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="/dashboard/profile" class="sidebar-link active">
                        <i class="bi bi-person"></i>
                        <span>Profil Penjual</span>
                    </a>
                </li>
            </ul>
        </aside>

        <!-- KONTEN KANAN -->
        <main class="dashboard-main-content">

            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div>
                    <h2 class="dash-page-title mb-1">Profil Penjual</h2>
                    <p class="text-muted small m-0">Kelola identitas publik toko dan rekening pencairan hasil penjualan Anda.</p>
                </div>
                <a href="/creator/profile?me=1" class="btn btn-outline-secondary btn-sm fw-bold px-3">
                    <i class="bi bi-eye me-1"></i>Lihat Profil Publik Toko
                </a>
            </div>

            <!-- Alert Notifikasi Berhasil -->
            <div id="saveSuccessAlert" class="alert alert-success py-2 px-3 mb-4 rounded-3 small d-none">
                <i class="bi bi-check-circle-fill me-1"></i> Perubahan profil penjual berhasil disimpan dan diperbarui!
            </div>

            <form id="formSellerProfile" onsubmit="handleSaveSellerProfile(event)">

                <!-- CARD 1: INFORMASI PENJUAL -->
                <div class="form-section-card p-4 mb-4">
                    <h5 class="form-section-title mb-3">Informasi Penjual</h5>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label for="seller_name" class="form-label form-field-label">Nama Toko / Kreator*</label>
                            <input type="text" class="form-control form-field-input" id="seller_name" name="seller_name" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="contact_email" class="form-label form-field-label">Email Kontak*</label>
                            <input type="email" class="form-control form-field-input" id="contact_email" name="contact_email" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="bio" class="form-label form-field-label">Bio &amp; Deskripsi Kreator</label>
                        <textarea class="form-control form-field-input" id="bio" name="bio" rows="3" placeholder="Ceritakan tentang spesialisasi aset yang Anda buat..."></textarea>
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="portfolio_url" class="form-label form-field-label">Tautan Portofolio (ArtStation / Behance)</label>
                            <input type="url" class="form-control form-field-input" id="portfolio_url" name="portfolio_url" placeholder="https://www.artstation.com/nama_anda">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="website_url" class="form-label form-field-label">Tautan GitHub / Website</label>
                            <input type="text" class="form-control form-field-input" id="website_url" name="website_url" placeholder="https://github.com/nama_anda">
                        </div>
                    </div>
                </div>

                <!-- CARD 2: PENCAIRAN DANA -->
                <div class="form-section-card p-4 mb-4">
                    <h5 class="form-section-title mb-3">Pencairan Dana (E-Wallet)</h5>

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="dana_number" class="form-label form-field-label">Nomor DANA / Rekening</label>
                            <input type="text" class="form-control form-field-input" id="dana_number" name="dana_number" placeholder="Contoh: 08123456789">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="dana_account_name" class="form-label form-field-label">Nama Pemilik Akun</label>
                            <input type="text" class="form-control form-field-input" id="dana_account_name" name="dana_account_name" placeholder="Sesuai nama rekening">
                        </div>
                    </div>
                </div>

                <!-- TOMBOL AKSI -->
                <div class="d-flex justify-content-end align-items-center gap-3 mb-5">
                    <a href="/dashboard" class="btn btn-profile-cancel">Batal</a>
                    <button type="submit" id="btnSubmitSeller" class="btn btn-profile-save">Simpan Perubahan</button>
                </div>

            </form>

        </main>
    </div>

    <!-- 3. Footer -->
    <footer class="footer-main" id="tentang">
        <div class="container-figma">
            <div class="footer-center-content">
                <h5 class="footer-brand-title-center">IndoFX</h5>
                <p class="footer-brand-desc-center">
                    Portal distribusi dan marketplace aset CG &amp; VFX berkualitas tinggi buatan lokal, dioptimalkan sepenuhnya untuk industri game Indonesia.
                </p>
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
        const userKey = '<?= $userKey ?>';
        const defaultName = '<?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>';
        const defaultEmail = '<?= htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8') ?>';

        document.addEventListener('DOMContentLoaded', function() {
            // 1. Ambil data profil toko tersimpan
            let storeData = {
                store_name: defaultName,
                contact_email: defaultEmail,
                bio: 'Pengembang independen aset visual Unity berbasis di Indonesia.',
                portfolio_url: '',
                website_url: '',
                dana_number: '',
                dana_account_name: defaultName
            };

            const savedRaw = localStorage.getItem('indofx_seller_profile_' + userKey);
            if (savedRaw) {
                try {
                    const parsed = JSON.parse(savedRaw);
                    storeData = Object.assign(storeData, parsed);
                } catch (e) {}
            }

            // 2. Isi formulir
            document.getElementById('seller_name').value = storeData.store_name || defaultName;
            document.getElementById('contact_email').value = storeData.contact_email || defaultEmail;
            document.getElementById('bio').value = storeData.bio || '';
            document.getElementById('portfolio_url').value = storeData.portfolio_url || '';
            document.getElementById('website_url').value = storeData.website_url || '';
            document.getElementById('dana_number').value = storeData.dana_number || '';
            document.getElementById('dana_account_name').value = storeData.dana_account_name || storeData.store_name || defaultName;

            // 3. Update header
            updateHeaderNav(storeData.store_name || defaultName);
        });

        function updateHeaderNav(name) {
            const navName = document.getElementById('navDashStoreName');
            const navAvatar = document.getElementById('navDashAvatar');
            if (navName) navName.innerText = name.toUpperCase();
            if (navAvatar) {
                const words = name.trim().split(/\s+/);
                let inits = '';
                words.slice(0, 2).forEach(w => inits += w.charAt(0).toUpperCase());
                navAvatar.innerText = inits || 'AS';
            }
        }

        function handleSaveSellerProfile(e) {
            e.preventDefault();

            const btn = document.getElementById('btnSubmitSeller');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';

            const sellerName = document.getElementById('seller_name').value.trim();
            const contactEmail = document.getElementById('contact_email').value.trim();
            const bioText = document.getElementById('bio').value.trim();
            const portfolio = document.getElementById('portfolio_url').value.trim();
            const website = document.getElementById('website_url').value.trim();
            const danaNo = document.getElementById('dana_number').value.trim();
            const danaName = document.getElementById('dana_account_name').value.trim();

            const profilePayload = {
                is_seller: true,
                store_name: sellerName || defaultName,
                owner_name: defaultName,
                contact_email: contactEmail || defaultEmail,
                bio: bioText || 'Pengembang independen aset visual game di IndoFX.',
                portfolio_url: portfolio,
                website_url: website,
                dana_number: danaNo,
                dana_account_name: danaName,
                status: 'approved',
                updated_at: new Date().toISOString()
            };

            // Simpan ke kunci profil toko penjual aktif
            localStorage.setItem('indofx_seller_profile_' + userKey, JSON.stringify(profilePayload));

            // Perbarui header
            updateHeaderNav(profilePayload.store_name);

            setTimeout(() => {
                btn.disabled = false;
                btn.innerHTML = 'Simpan Perubahan';

                const alertEl = document.getElementById('saveSuccessAlert');
                if (alertEl) {
                    alertEl.classList.remove('d-none');
                    window.scrollTo({
                        top: 0,
                        behavior: 'smooth'
                    });
                }
            }, 400);
        }
    </script>
</body>

</html>
```[cite: 29]