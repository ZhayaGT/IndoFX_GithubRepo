<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Baru - IndoFX</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Stylesheets Eksternal -->
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/login.css">

    <style>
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

        .auth-card-register {
            max-width: 500px;
            width: 100%;
            border-radius: 14px;
            padding: 36px 34px 30px;
        }

        .auth-input-rounded {
            border-radius: 10px !important;
            padding: 10px 14px !important;
            font-size: 0.88rem !important;
        }

        .password-field-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .password-field-wrapper .auth-input-password {
            padding-right: 40px !important;
        }

        .btn-toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            padding: 0;
            color: #6c757d;
            font-size: 1.05rem;
            line-height: 1;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: color 0.15s ease;
        }

        .btn-toggle-password:hover {
            color: #1A1A1A;
        }

        .btn-toggle-password:focus {
            outline: none;
        }

        .btn-auth-register {
            background-color: #ED6B1D;
            color: #ffffff !important;
            font-weight: 700;
            font-size: 0.94rem;
            border: none;
            border-radius: 10px;
            padding: 11px;
            box-shadow: 0 4px 12px rgba(237, 107, 29, 0.25);
            transition: background-color 0.15s ease;
        }

        .btn-auth-register:hover {
            background-color: #D85A0E;
        }

        .password-match-feedback {
            font-size: 0.76rem;
            margin-top: 6px;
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

    <!-- Area Form Register Tengah -->
    <main class="auth-wrapper">
        <div class="auth-card auth-card-register">
            <h2 class="auth-title mb-1">Daftar Akun Baru</h2>
            <p class="auth-subtitle mb-4">Akses ribuan aset Unity terbaik karya anak bangsa</p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger py-2 small" role="alert"><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <div id="clientValidationAlert" class="alert alert-danger py-2 small d-none" role="alert"></div>

            <form id="formRegisterUser" action="/register" method="POST">
                <!-- Nama Lengkap -->
                <div class="mb-3">
                    <label for="name" class="form-label auth-label">Nama Lengkap</label>
                    <input type="text" class="form-control auth-input auth-input-rounded" id="name" name="name"
                        value="<?= htmlspecialchars((string) ($old['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="" required>
                </div>

                <!-- Alamat Email -->
                <div class="mb-3">
                    <label for="email" class="form-label auth-label">Alamat Email</label>
                    <input type="email" class="form-control auth-input auth-input-rounded" id="email" name="email"
                        value="<?= htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="   " required>
                </div>

                <!-- Buat Kata Sandi & Ulangi Kata Sandi -->
                <div class="row g-2 mb-3">
                    <div class="col-12 col-sm-6">
                        <label for="password" class="form-label auth-label">Buat Kata Sandi</label>
                        <div class="password-field-wrapper">
                            <input type="password" class="form-control auth-input auth-input-rounded auth-input-password" id="password" name="password"
                                placeholder="Minimal 8 karakter" minlength="8" required>
                            <button type="button" class="btn-toggle-password" data-target="password" aria-label="Tampilkan kata sandi" title="Tampilkan / Sembunyikan">
                                <i class="bi bi-eye-slash"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="password_confirmation" class="form-label auth-label">Ulangi Kata Sandi</label>
                        <div class="password-field-wrapper">
                            <input type="password" class="form-control auth-input auth-input-rounded auth-input-password" id="password_confirmation" name="password_confirmation"
                                placeholder="Ulangi kata sandi" minlength="8" required>
                            <button type="button" class="btn-toggle-password" data-target="password_confirmation" aria-label="Tampilkan ulangi kata sandi" title="Tampilkan / Sembunyikan">
                                <i class="bi bi-eye-slash"></i>
                            </button>
                        </div>
                    </div>
                    <div class="col-12">
                        <div id="passwordMatchHint" class="password-match-feedback d-none"></div>
                    </div>
                </div>

                <!-- Checkbox Syarat dan Ketentuan -->
                <div class="mb-3 form-check-terms">
                    <input class="form-check-input" type="checkbox" id="agreeTerms" name="agree_terms" required>
                    <label class="form-check-label" for="agreeTerms">
                        Saya telah menyetujui <span class="link-terms" onclick="openUserTermsModal()">Syarat dan Ketentuan</span>
                    </label>
                </div>

                <!-- Tombol Daftar -->
                <div class="d-grid mb-2">
                    <button type="submit" id="btnSubmitRegister" class="btn btn-auth-register">Daftar</button>
                </div>

                <!-- Tautan Login -->
                <p class="auth-footer-text text-start mb-0" style="font-size: 0.8rem;">
                    Sudah punya akun? <a href="/login" class="text-primary text-decoration-underline fw-semibold">Login</a>
                </p>
            </form>
        </div>
    </main>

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
                    <span class="mx-3">08123456xxxx</span>
                    <span>helpdesk@indofx.com</span>
                </div>
            </div>
            <div class="footer-bottom-bar">
                <span>&copy; 2026 IndoFX. Hak Cipta Dilindungi Undang-Undang.</span>
                <span>Dibuat dengan bangga untuk Game Developer Indonesia</span>
            </div>
        </div>
    </footer>

    <!-- Modal Pop-Up Syarat dan Ketentuan -->
    <div class="modal fade" id="modalUserTerms" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-terms-dialog">
            <div class="modal-content modal-terms-content shadow">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="terms-icon-badge">
                            <i class="bi bi-file-earmark-text"></i>
                        </span>
                        <span class="fw-bold fs-6 text-dark">Syarat dan Ketentuan</span>
                    </div>
                    <button type="button" class="btn-close-modal-terms" data-bs-dismiss="modal" aria-label="Tutup">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="modal-body p-0">
                    <h5 class="fw-bold mb-3 terms-heading">
                        Mohon perhatikan Syarat dan Ketentuan berikut sebelum mendaftar akun di IndoFX.
                    </h5>

                    <div class="terms-text-box">
                        <p class="mb-2"><strong>1. Ketentuan Umum Akun</strong><br>
                            Pengguna wajib memberikan informasi identitas dan alamat email yang valid saat melakukan pendaftaran akun di platform IndoFX.</p>
                        <p class="mb-2"><strong>2. Lisensi Penggunaan Aset</strong><br>
                            Setiap aset CG, VFX, Shader, maupun Script Unity yang diunduh atau dibeli terikat pada lisensi penggunaan sesuai ketentuan kreator dan marketplace IndoFX. Dilarang mendistribusikan ulang berkas mentah tanpa izin tertulis.</p>
                        <p class="mb-2"><strong>3. Keamanan Kata Sandi</strong><br>
                            Pengguna bertanggung jawab penuh atas kerahasiaan kata sandi serta seluruh aktivitas transaksi yang terjadi pada akun masing-masing.</p>
                        <p class="mb-0"><strong>4. Kebijakan Transaksi</strong><br>
                            Seluruh pembayaran aset berbayar diproses melalui gerbang pembayaran resmi Midtrans sesuai nominal tagihan yang tertera pada halaman checkout.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let userTermsModalInstance = null;

        function openUserTermsModal() {
            if (!userTermsModalInstance) {
                userTermsModalInstance = new bootstrap.Modal(document.getElementById('modalUserTerms'));
            }
            userTermsModalInstance.show();
        }

        document.addEventListener('DOMContentLoaded', function() {
            userTermsModalInstance = new bootstrap.Modal(document.getElementById('modalUserTerms'));

            // Toggle Lihat / Sembunyikan Kata Sandi
            document.querySelectorAll('.btn-toggle-password').forEach(function(btn) {
                btn.addEventListener('click', function() {
                    const targetId = btn.getAttribute('data-target');
                    const input = document.getElementById(targetId);
                    const icon = btn.querySelector('i');
                    if (!input || !icon) return;

                    if (input.type === 'password') {
                        input.type = 'text';
                        icon.classList.remove('bi-eye-slash');
                        icon.classList.add('bi-eye');
                    } else {
                        input.type = 'password';
                        icon.classList.remove('bi-eye');
                        icon.classList.add('bi-eye-slash');
                    }
                });
            });

            const form = document.getElementById('formRegisterUser');
            const nameInput = document.getElementById('name');
            const emailInput = document.getElementById('email');
            const passInput = document.getElementById('password');
            const confirmInput = document.getElementById('password_confirmation');
            const matchHint = document.getElementById('passwordMatchHint');
            const termsCheck = document.getElementById('agreeTerms');
            const alertBox = document.getElementById('clientValidationAlert');

            function validatePasswordMatchLive() {
                const p1 = passInput.value;
                const p2 = confirmInput.value;

                if (!p2) {
                    matchHint.classList.add('d-none');
                    return true;
                }

                matchHint.classList.remove('d-none');
                if (p1 === p2) {
                    matchHint.className = 'password-match-feedback text-success fw-semibold';
                    matchHint.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Kata sandi cocok.';
                    return true;
                } else {
                    matchHint.className = 'password-match-feedback text-danger fw-semibold';
                    matchHint.innerHTML = '<i class="bi bi-exclamation-circle-fill me-1"></i>Konfirmasi kata sandi belum cocok.';
                    return false;
                }
            }

            passInput.addEventListener('input', validatePasswordMatchLive);
            confirmInput.addEventListener('input', validatePasswordMatchLive);

            form.addEventListener('submit', function(e) {
                alertBox.classList.add('d-none');

                const p1 = passInput.value;
                const p2 = confirmInput.value;

                if (p1.length < 8) {
                    e.preventDefault();
                    alertBox.textContent = 'Kata sandi minimal harus terdiri dari 8 karakter.';
                    alertBox.classList.remove('d-none');
                    passInput.focus();
                    return;
                }

                if (p1 !== p2) {
                    e.preventDefault();
                    alertBox.textContent = 'Ulangi Kata Sandi tidak cocok dengan Buat Kata Sandi.';
                    alertBox.classList.remove('d-none');
                    confirmInput.focus();
                    return;
                }

                if (!termsCheck.checked) {
                    e.preventDefault();
                    alertBox.textContent = 'Harap centang persetujuan Syarat dan Ketentuan terlebih dahulu.';
                    alertBox.classList.remove('d-none');
                    termsCheck.focus();
                    return;
                }

                // Sinkronkan pendaftar baru ke storage lokal agar langsung terpantau di panel Admin
                try {
                    const regName = nameInput.value.trim();
                    const regEmail = emailInput.value.trim();
                    const todayStr = new Date().toLocaleDateString('id-ID', {
                        day: '2-digit',
                        month: 'short',
                        year: 'numeric'
                    });

                    let regUsers = JSON.parse(localStorage.getItem('indofx_registered_users')) || [];
                    if (!regUsers.some(u => u.email && u.email.toLowerCase() === regEmail.toLowerCase())) {
                        regUsers.unshift({
                            id: Date.now(),
                            name: regName,
                            email: regEmail,
                            role: 'Pembeli',
                            status: 'Aktif',
                            join_date: todayStr
                        });
                        localStorage.setItem('indofx_registered_users', JSON.stringify(regUsers));
                    }

                    let adminUsers = JSON.parse(localStorage.getItem('indofx_admin_users')) || [];
                    if (!adminUsers.some(u => u.email && u.email.toLowerCase() === regEmail.toLowerCase())) {
                        adminUsers.push({
                            id: Date.now(),
                            name: regName,
                            email: regEmail,
                            role: 'Pembeli',
                            status: 'Aktif',
                            join_date: todayStr,
                            stats: '0 Aset'
                        });
                        localStorage.setItem('indofx_admin_users', JSON.stringify(adminUsers));
                    }
                } catch (err) {}
            });
        });
    </script>
</body>

</html>