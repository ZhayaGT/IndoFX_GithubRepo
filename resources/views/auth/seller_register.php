<?php
$userId          = (int) ($_SESSION['user_id'] ?? 0);
$userName        = (string) ($_SESSION['name'] ?? $_SESSION['user_name'] ?? '');
$userEmail       = (string) ($_SESSION['email'] ?? '');
$existingRequest = $existingRequest ?? null;
$reqStatus       = strtolower((string) ($existingRequest['status'] ?? ''));
$isPending       = ($reqStatus === 'pending review');

// Path sampel tersimpan di DB mengikuti pola: seller-samples/{user_id}/sample_xxxxxxxx.zip
$existingSamplePath = trim((string) ($existingRequest['sample_asset_path'] ?? ''));
$existingSampleName = $existingSamplePath !== '' ? basename($existingSamplePath) : '';
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Jadi Penjual - IndoFX</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Stylesheet Eksternal Murni -->
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body class="seller-register-body d-flex flex-column min-vh-100">

    <!-- 1. NAVBAR ORANYE INDOFX -->
    <nav class="navbar navbar-seller-auth sticky-top">
        <div class="navbar-figma-container">
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/">
                <?php require BASE_PATH . '/resources/views/partials/brand-logo.php'; ?>
            </a>
        </div>
    </nav>

    <!-- 2. KONTEN UTAMA FORM DAFTAR JADI PENJUAL -->
    <main class="seller-register-wrapper flex-grow-1 d-flex align-items-center justify-content-center">
        <div class="seller-register-card">
            <h2 class="seller-register-title">Daftar Jadi Penjual</h2>
            <p class="seller-register-sub">Upload hasil karyamu agar dikenal semua orang.</p>

            <!-- Flash Message dari Controller -->
            <?php if (!empty($_SESSION['success_msg'])): ?>
                <div class="alert alert-success py-2 small mb-3">
                    <i class="bi bi-check-circle-fill me-1"></i>
                    <?= htmlspecialchars((string) $_SESSION['success_msg'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['success_msg']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger py-2 small mb-3">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <?= htmlspecialchars((string) $_SESSION['error_msg'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['error_msg']); ?>
            <?php endif; ?>

            <!-- Status Pengajuan dari Database (seller_profiles) -->
            <?php if ($isPending): ?>
                <div class="pending-status-banner mb-3">
                    <div class="fw-bold mb-1"><i class="bi bi-hourglass-split me-1"></i> Pengajuan Anda Sedang Ditinjau Admin</div>
                    <div>Data pendaftaran untuk <strong><?= htmlspecialchars((string) ($existingRequest['store_name'] ?? $userName), ENT_QUOTES, 'UTF-8') ?></strong> sudah masuk ke antrean verifikasi. Anda akan mendapatkan akses ke Dashboard Penjual setelah disetujui oleh Administrator.</div>
                </div>
            <?php elseif ($reqStatus === 'rejected'): ?>
                <div class="rejected-status-banner mb-3">
                    <div class="fw-bold mb-1"><i class="bi bi-x-circle-fill me-1"></i> Pengajuan Sebelumnya Ditolak</div>
                    <div class="mb-1"><strong>Catatan Admin:</strong> <?= htmlspecialchars((string) ($existingRequest['reject_reason'] ?? 'Silakan perbaiki data portofolio Anda.'), ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="small">Anda dapat mengisi ulang formulir di bawah ini untuk mengajukan kembali.</div>
                </div>
            <?php endif; ?>

            <form id="formRegisterSeller" action="/seller/register" method="POST" enctype="multipart/form-data">
                <!-- 1. Nama Toko / Lengkap -->
                <div class="mb-3">
                    <label class="form-label-custom" for="regName">Nama Toko / Kreator</label>
                    <input type="text" name="store_name" id="regName" class="form-control form-control-custom"
                        value="<?= htmlspecialchars((string) ($existingRequest['store_name'] ?? $userName), ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Arga Studio" required <?= $isPending ? 'disabled' : '' ?>>
                </div>

                <!-- 2. Alamat Email (mengikuti akun login) -->
                <div class="mb-3">
                    <label class="form-label-custom" for="regEmail">Alamat Email</label>
                    <input type="email" id="regEmail" class="form-control form-control-custom"
                        value="<?= htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8') ?>"
                        readonly style="background-color: #faf5f0;">
                </div>

                <!-- 3. Alamat Domisili -->
                <div class="mb-3">
                    <label class="form-label-custom" for="regAddress">Alamat Domisili</label>
                    <textarea name="address" id="regAddress" class="form-control form-control-custom" rows="3"
                        placeholder="Masukkan alamat domisili lengkap..." required <?= $isPending ? 'disabled' : '' ?>><?= htmlspecialchars((string) ($existingRequest['address'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <!-- 4. Alasan -->
                <div class="mb-3">
                    <label class="form-label-custom" for="regReason">Alasan</label>
                    <textarea name="reason" id="regReason" class="form-control form-control-custom" rows="2"
                        placeholder="Alasan kamu menjadi penjual..." required <?= $isPending ? 'disabled' : '' ?>><?= htmlspecialchars((string) ($existingRequest['reason'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <!-- 5. Contoh Aset (Disimpan ke bucket game-assets/seller-samples/{user_id}/sample_xxxxxxxx.zip) -->
                <div class="mb-3">
                    <label class="form-label-custom" for="regAssetFile">Contoh Aset (.zip)</label>
                    <input type="file" name="sample_asset" id="regAssetFile" class="form-control form-control-custom"
                        accept=".zip,application/zip,application/x-zip-compressed" required <?= $isPending ? 'disabled' : '' ?>>
                    <?php if ($existingSampleName !== ''): ?>
                        <div class="small text-secondary mt-1">
                            <i class="bi bi-file-earmark-zip me-1"></i>File sebelumnya: <code><?= htmlspecialchars($existingSampleName, ENT_QUOTES, 'UTF-8') ?></code>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- 6. Deskripsi Aset -->
                <div class="mb-3">
                    <label class="form-label-custom" for="regAssetDesc">Deskripsi Aset</label>
                    <textarea name="sample_asset_desc" id="regAssetDesc" class="form-control form-control-custom" rows="3"
                        placeholder="Deskripsi singkat contoh aset..." required <?= $isPending ? 'disabled' : '' ?>><?= htmlspecialchars((string) ($existingRequest['sample_asset_desc'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <!-- 7. URL Portofolio (Opsional) -->
                <div class="mb-3">
                    <label class="form-label-custom" for="regPortfolio">URL Portofolio (Opsional)</label>
                    <input type="url" name="portfolio_url" id="regPortfolio" class="form-control form-control-custom"
                        value="<?= htmlspecialchars((string) ($existingRequest['portfolio_url'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="https://www.argastudio.com" <?= $isPending ? 'disabled' : '' ?>>
                </div>

                <!-- 8. Checkbox Syarat & Ketentuan -->
                <div class="mb-3 form-check-terms">
                    <input class="form-check-input" type="checkbox" name="agree_terms" id="checkTerms" value="1" required <?= $isPending ? 'disabled' : '' ?>>
                    <label class="form-check-label" for="checkTerms">
                        Saya menyetujui Syarat dan Ketentuan IndoFX untuk penjual.
                    </label>
                    <a href="/syarat-ketentuan#penjual" class="link-terms d-block mt-1" target="_blank" rel="noopener">
                        Baca Ketentuan Penjual <span class="visually-hidden">(tab baru)</span>
                    </a>
                </div>

                <!-- 9. Tombol Daftar Oranye -->
                <button type="submit" id="btnRegisterSellerSubmit" class="btn-register-submit mb-2" <?= $isPending ? 'disabled' : '' ?>>
                    <?= $isPending ? 'Menunggu Verifikasi Admin' : 'Daftar' ?>
                </button>
            </form>
        </div>
    </main>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('formRegisterSeller');
            const fileInput = document.getElementById('regAssetFile');
            const submitBtn = document.getElementById('btnRegisterSellerSubmit');

            if (form && fileInput) {
                form.addEventListener('submit', function(e) {
                    const file = fileInput.files && fileInput.files[0];
                    if (file && !file.name.toLowerCase().endsWith('.zip')) {
                        e.preventDefault();
                        alert('Contoh aset wajib dikemas dalam format .zip sesuai standar penyimpanan IndoFX.');
                        fileInput.value = '';
                        return;
                    }

                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.textContent = 'Mengunggah & Mengirim...';
                    }
                });
            }
        });
    </script>
</body>

</html>