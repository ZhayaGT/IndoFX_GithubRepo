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
                        required>
                </div>

                <!-- Alamat Email -->
                <div class="mb-3">
                    <label for="email" class="form-label auth-label">Alamat Email</label>
                    <input type="email" class="form-control auth-input auth-input-rounded" id="email" name="email"
                        value="<?= htmlspecialchars((string) ($old['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        required>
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
                    <input class="form-check-input" type="checkbox" id="agreeTerms" name="agree_terms" value="1" required>
                    <label class="form-check-label" for="agreeTerms">
                        Saya telah menyetujui <a href="#" class="link-terms" onclick="openUserTermsModal(event)">Syarat dan Ketentuan</a>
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
                        <p class="mb-2">Perjanjian Pengguna IndoFX · Versi 1.0</p>
                        <p class="mb-2">IndoFX adalah marketplace aset digital untuk pengembang game, termasuk aset Unity, CG, shader, dan VFX. Ketentuan ini berlaku untuk penggunaan akun, perolehan aset, dan aktivitas penjual di IndoFX.</p>
                        <p class="mb-2"><strong>1. Akun dan keamanan</strong><br>
                            Gunakan informasi pendaftaran yang benar dan alamat email yang dapat diakses. Jaga kerahasiaan kata sandi dan beri tahu tim IndoFX bila kamu menduga akun digunakan tanpa izin. Kamu harus berwenang menyetujui ketentuan ini. Jika perlu persetujuan orang tua atau wali menurut hukum, mintalah persetujuan sebelum mendaftar atau bertransaksi.</p>
                        <p class="mb-2"><strong>2. Perolehan aset, pembayaran, dan unduhan</strong><br>
                            Periksa deskripsi, kompatibilitas versi Unity, render pipeline, dan lisensi pada halaman aset sebelum mengambil atau membeli aset. Untuk aset berbayar, periksa harga, biaya yang ditampilkan, dan total di checkout sebelum meneruskan pembayaran melalui Midtrans. Jika checkout bertanda Sandbox atau simulasi, transaksi tersebut untuk uji coba.</p>
                        <p class="mb-2">Aset gratis yang berhasil diklaim dan aset berbayar dengan pembayaran yang terkonfirmasi dapat diakses melalui Library akun yang memperolehnya. Gunakan invoice atau nomor pesanan sebagai referensi saat meminta bantuan. Jangan bagikan tautan unduh privat kepada pihak yang tidak berhak.</p>
                        <p class="mb-2"><strong>3. Lisensi aset</strong><br>
                            Perolehan aset memberikan hak pakai sesuai lisensi yang tercantum pada halaman aset atau disertakan dalam paket. Hak cipta tetap pada pemegang haknya. Penggunaan komersial, modifikasi, serta distribusi ulang mengikuti lisensi tersebut. Jika lisensi kurang jelas, minta penjelasan sebelum menggunakan aset.</p>
                        <p class="mb-2"><strong>4. Ketentuan penjual</strong><br>
                            Calon penjual mengisi data toko dan mengunggah contoh karya untuk ditinjau tim IndoFX. Penjual hanya dapat menawarkan aset yang dibuat sendiri atau yang boleh didistribusikan berdasarkan izin dari pemegang hak. Cantumkan lisensi, harga, isi paket, dan informasi kompatibilitas secara akurat. Jangan mengunggah berkas berbahaya atau materi yang melanggar hak orang lain.</p>
                        <p class="mb-2">Tim IndoFX meninjau pendaftaran dan aset sebelum persetujuan. Rincian penjualan, komisi, serta saldo yang dapat ditarik ditampilkan di dashboard penjual. Ajukan penarikan melalui dashboard dengan data rekening yang benar. Tim IndoFX memeriksa pengajuan sebelum dana dicairkan.</p>
                        <p class="mb-2"><strong>5. Masalah unduhan, keluhan, dan pengembalian dana</strong><br>
                            Jika sudah membayar tetapi aset belum tersedia, paket rusak, aset berbeda secara material dari deskripsinya, atau terjadi pembayaran ganda, hubungi tim IndoFX. Sertakan nomor pesanan, nama aset, dan penjelasan masalah. Jangan kirim kata sandi atau data kartu pembayaran.</p>
                        <p class="mb-2">Tim IndoFX meninjau keluhan dan, jika diperlukan, berkoordinasi dengan penjual atau penyedia pembayaran. Penyelesaian dapat berupa pemulihan akses, penggantian berkas, atau pengembalian dana sesuai keadaan dan hak konsumen yang berlaku.</p>
                        <p class="mb-2"><strong>6. Penggunaan yang diizinkan dan moderasi</strong><br>
                            Jangan menyalahgunakan akun, menyamar sebagai pihak lain, memanipulasi transaksi atau ulasan, atau mengganggu layanan. IndoFX dapat membatasi akun atau menghapus konten yang melanggar ketentuan untuk melindungi pengguna, keamanan layanan, dan hak pihak lain. Pengguna dapat meminta penjelasan melalui kontak tim IndoFX.</p>
                        <p class="mb-2"><strong>7. Data yang dibutuhkan untuk layanan</strong><br>
                            IndoFX menggunakan informasi akun, transaksi, dan data penjual untuk menyediakan akses, memproses pesanan, meninjau aset, dan menangani penarikan dana. Midtrans memproses pembayaran yang dilakukan melalui layanannya. Hubungi tim IndoFX untuk pertanyaan tentang data pribadi atau untuk mengajukan permintaan terkait hak atas datamu.</p>
                        <p class="mb-2"><strong>8. Perubahan ketentuan dan penyelesaian sengketa</strong><br>
                            Versi yang diperbarui akan ditampilkan di halaman ini. Perubahan ketentuan berlaku untuk penggunaan ke depan dengan tetap menghormati hak dari transaksi yang sudah terjadi. Ketentuan ini mengikuti hukum Indonesia. Pengguna dapat menghubungi IndoFX untuk mencoba menyelesaikan keluhan tanpa mengurangi hak untuk memakai jalur penyelesaian sengketa yang tersedia.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let userTermsModalInstance = null;

        function openUserTermsModal(e) {
            if (e) {
                e.preventDefault();
                e.stopPropagation();
            }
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
                }
            });
        });
    </script>
</body>

</html>