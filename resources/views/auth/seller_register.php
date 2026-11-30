<?php
$isLoggedIn = isset($_SESSION['user_id']);
$userKey    = $isLoggedIn ? (string)($_SESSION['user_id'] ?? $_SESSION['name'] ?? 'default_user') : '';
$userName   = $isLoggedIn ? (string)($_SESSION['name'] ?? $_SESSION['user_name'] ?? '') : '';
$userEmail  = $isLoggedIn ? (string)($_SESSION['email'] ?? '') : '';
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
        <div class="container-figma d-flex align-items-center justify-content-between">
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none">
                    <path d="M12 2L20.66 7V17L12 22L3.34 17V7L12 2Z" fill="#ED6B1D" stroke="#1A1A1A" stroke-width="1.8" stroke-linejoin="round" />
                    <path d="M12 2L20.66 7L12 12L3.34 7L12 2Z" fill="#FDBA74" stroke="#1A1A1A" stroke-width="1.5" stroke-linejoin="round" />
                    <path d="M12 12V22" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L20.66 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L3.34 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 4.5L16.5 7L12 9.5L7.5 7L12 4.5Z" fill="#FED7AA" stroke="#1A1A1A" stroke-width="1" stroke-linejoin="round" />
                </svg>
                <span class="brand-text text-white fw-bold">IndoFX</span>
            </a>
        </div>
    </nav>

    <!-- 2. KONTEN UTAMA FORM DAFTAR JADI PENJUAL -->
    <main class="seller-register-wrapper flex-grow-1 d-flex align-items-center justify-content-center">
        <div class="seller-register-card">
            <h2 class="seller-register-title">Daftar Jadi Penjual</h2>
            <p class="seller-register-sub">Upload hasil karyamu agar dikenal semua orang.</p>

            <!-- Info Status Pengajuan Jika Sudah Pernah Mengajukan -->
            <div id="existingRequestNotice"></div>

            <form id="formRegisterSeller">
                <!-- 1. Nama Lengkap -->
                <div class="mb-3">
                    <label for="regName" class="form-label-custom">Nama Lengkap</label>
                    <input type="text" id="regName" class="form-control form-control-custom"
                        value="<?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>"
                        placeholder="Arga Studio" required>
                </div>

                <!-- 2. Alamat Domisili -->
                <div class="mb-3">
                    <label for="regAddress" class="form-label-custom">Alamat Domisili</label>
                    <textarea id="regAddress" class="form-control form-control-custom" rows="3"
                        placeholder="Masukkan alamat lengkap domisili Anda..." required></textarea>
                </div>

                <!-- 3. Alasan -->
                <div class="mb-3">
                    <label for="regReason" class="form-label-custom">Alasan</label>
                    <textarea id="regReason" class="form-control form-control-custom" rows="3"
                        placeholder="Alasan kamu menjadi penjual..." required></textarea>
                </div>

                <!-- 4. Contoh Aset -->
                <div class="mb-3">
                    <label for="regAssetFile" class="form-label-custom">Contoh Aset</label>
                    <input type="file" id="regAssetFile" class="form-control form-control-custom" accept=".unitypackage,.zip,.rar,.fbx" required>
                </div>

                <!-- 5. Deskripsi Aset -->
                <div class="mb-3">
                    <label for="regAssetDesc" class="form-label-custom">Deskripsi Aset</label>
                    <textarea id="regAssetDesc" class="form-control form-control-custom" rows="3"
                        placeholder="Deskripsi Aset..." required></textarea>
                </div>

                <!-- 6. URL Portofolio (Opsional) -->
                <div class="mb-3">
                    <label for="regPortfolio" class="form-label-custom">URL Portofolio (Opsional)</label>
                    <input type="url" id="regPortfolio" class="form-control form-control-custom"
                        placeholder="http://www.argastudio.com/">
                </div>

                <!-- 7. Checkbox Syarat & Ketentuan -->
                <div class="mb-3 form-check-terms">
                    <input class="form-check-input" type="checkbox" id="checkTerms" required>
                    <label class="form-check-label" for="checkTerms">
                        Saya telah menyetujui <span class="link-terms" onclick="openTermsModal()">Syarat dan Ketentuan</span>
                    </label>
                </div>

                <!-- 8. Tombol Daftar Oranye -->
                <button type="submit" id="btnRegisterSellerSubmit" class="btn-register-submit mb-2">Daftar</button>

                <!-- 9. Tautan Login -->
                <div>
                    <small class="text-muted">Sudah punya akun? <a href="/login" class="text-primary text-decoration-underline fw-semibold">Login</a></small>
                </div>
            </form>
        </div>
    </main>

    <!-- 3. FOOTER INDOFX -->
    <footer class="footer-main mt-auto">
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

    <!-- MODAL POPUP: SYARAT DAN KETENTUAN -->
    <div class="modal fade" id="modalTerms" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-terms-dialog">
            <div class="modal-content modal-terms-content shadow">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="terms-icon-badge">
                            <i class="bi bi-file-earmark-text"></i>
                        </span>
                        <span class="fw-bold fs-6 text-dark">Syarat dan Ketentuan</span>
                    </div>
                    <button type="button" class="btn-close-modal-terms" data-bs-dismiss="modal" aria-label="Close">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>

                <div class="modal-body p-0">
                    <h5 class="fw-bold mb-3 terms-heading">
                        Mohon perhatikan Syarat dan Ketentuan berikut sebelum memutuskan menjadi Penjual di IndoFX.
                    </h5>

                    <div class="terms-text-box">
                        <p class="mb-3">
                            Lorem ipsum dolor sit amet consectetur. Tempus pretium quisque tellus rhoncus. Elementum rutrum augue gravida arcu. Porttitor convallis gravida feugiat proin. Vitae a non pulvinar sagittis proin. Feugiat turpis metus sed amet tellus accumsan. Diam tellus id phasellus volutpat augue sit et adipiscing sagittis. Dictum tellus vel eget faucibus mi. Vestibulum ultrices nunc phasellus pellentesque nisl eget. Mauris tincidunt habitant vulputate at donec id adipiscing volutpat diam. Tempor ut blandit nunc elementum nunc in quam congue. Orci mattis massa sed ultrices et. Aliquam adipiscing risus egestas adipiscing urna ac. Quam augue dictum dictumst elit elementum. A sed interdum duis sed ornare arcu tincidunt maecenas.
                        </p>
                        <p class="mb-3">
                            Non eleifend quis tortor turpis fermentum. Suspendisse maecenas habitant at gravida pharetra gravida felis orci. Vel est posuere ultricies ipsum mauris. Aliquet vulputate odio pretium mauris. Sem lacus accumsan dui sem porttitor aliquam id tellus.
                        </p>
                        <p class="mb-3">
                            Interdum consequat ornare ornare tortor ultricies. In sagittis ullamcorper amet feugiat morbi libero turpis in ut. Cursus viverra platea faucibus sed at proin auctor. Tortor tortor a viverra suspendisse quis. Netus ultrices elementum urna eros a eget semper. Nunc lacus malesuada mattis urna molestie diam consequat. Nibh feugiat pellentesque laoreet ac fermentum. Ac mi commodo ac ipsum tempor adipiscing vitae dolor est. Sit sit sagittis mi eu dictum et rutrum magna elit. Nunc mauris imperdiet quis orci nec praesent nunc aenean dolor.
                        </p>
                        <p class="mb-3">
                            Dui pellentesque enim ac justo mattis tristique a dictum consectetur. Dignissim blandit elementum volutpat pulvinar velit sit vitae. Enim purus amet eget mi elit aenean convallis. Neque mi vel ipsum nunc ultricies. Arcu elit eget scelerisque morbi. Blandit venenatis amet nisl quis proin velit. Aenean morbi egestas sagittis porttitor tincidunt. In nulla vel nunc commodo ultrices tellus vitae enim id. Massa quam a porttitor arcu. Augue orci mi est viverra morbi venenatis in. Placerat sed odio urna blandit ut dignissim vulputate vitae. Tellus amet eget urna dignissim morbi risus. Feugiat eu sit in at vel euismod massa.
                        </p>
                        <p class="mb-0">
                            Et dolor enim tempor massa at mattis in. Magna pellentesque cras rhoncus eget faucibus. Molestie tempor lacus adipiscing quis consectetur in lorem molestie vulputate. Semper accumsan mauris arcu tincidunt enim diam amet tellus in. Tempus in eu sit a viverra auctor vel in. Pharetra ultrices volutpat proin ante eu gravida massa nibh mauris. Nulla erat porta fusce purus vitae cras eget amet nulla. Amet cras maecenas tincidunt enim morbi quis in at. Ipsum lacus sed amet eu nibh. Ut convallis pulvinar elit in arcu egestas nunc. Augue ornare nam magna mattis orci pretium nibh nullam. Ornare urna enim arcu amet. Luctus enim porttitor hac eros dui. In sed morbi amet adipiscing sed est feugiat egestas facilisis. Gravida in et quam mauris cras.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const currentUserKey = <?= json_encode($userKey, JSON_UNESCAPED_UNICODE) ?>;
        const currentUserName = <?= json_encode($userName, JSON_UNESCAPED_UNICODE) ?>;
        const currentUserEmail = <?= json_encode($userEmail, JSON_UNESCAPED_UNICODE) ?>;
        let modalTermsInstance = null;

        function resolveAccountEmail() {
            if (currentUserEmail && currentUserEmail.trim() !== '') {
                return currentUserEmail.trim();
            }
            try {
                const adminUsers = JSON.parse(localStorage.getItem('indofx_admin_users')) || [];
                const matched = adminUsers.find(u =>
                    (currentUserKey && String(u.id) === String(currentUserKey)) ||
                    (currentUserName && u.name && u.name.toLowerCase() === currentUserName.toLowerCase())
                );
                if (matched && matched.email) return matched.email;
            } catch (e) {}
            const slug = (currentUserName || 'kreator').toLowerCase().replace(/[^a-z0-9]/g, '') || 'kreator';
            return `${slug}@gmail.com`;
        }

        function openTermsModal() {
            if (!modalTermsInstance) {
                modalTermsInstance = new bootstrap.Modal(document.getElementById('modalTerms'));
            }
            modalTermsInstance.show();
        }

        function checkExistingSellerRequest() {
            const noticeEl = document.getElementById('existingRequestNotice');
            const submitBtn = document.getElementById('btnRegisterSellerSubmit');
            if (!noticeEl) return;

            const resolvedEmail = resolveAccountEmail();
            let requests = [];
            try {
                requests = JSON.parse(localStorage.getItem('indofx_seller_requests')) || [];
            } catch (e) {}

            const existing = requests.find(r =>
                (currentUserKey && String(r.user_key) === String(currentUserKey)) ||
                (resolvedEmail && r.email && r.email.toLowerCase() === resolvedEmail.toLowerCase())
            );

            if (!existing) return;

            if (existing.status === 'Menunggu') {
                noticeEl.innerHTML = `
                    <div class="pending-status-banner">
                        <div class="fw-bold mb-1"><i class="bi bi-hourglass-split me-1"></i> Pengajuan Anda Sedang Ditinjau Admin</div>
                        <div>Data pendaftaran untuk <strong>${existing.name || existing.full_name}</strong> sudah masuk ke antrean verifikasi. Anda akan mendapatkan akses ke Dashboard Penjual setelah disetujui oleh Administrator.</div>
                    </div>
                `;
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerText = 'Menunggu Verifikasi Admin';
                }
            } else if (existing.status === 'Ditolak') {
                noticeEl.innerHTML = `
                    <div class="rejected-status-banner">
                        <div class="fw-bold mb-1"><i class="bi bi-x-circle-fill me-1"></i> Pengajuan Sebelumnya Ditolak</div>
                        <div class="mb-1"><strong>Catatan Admin:</strong> ${existing.reject_reason || 'Silakan perbaiki data portofolio Anda.'}</div>
                        <div class="small">Anda dapat mengisi ulang formulir di bawah ini untuk mengajukan kembali.</div>
                    </div>
                `;
            } else if (existing.status === 'Diterima' || existing.status === 'Aktif') {
                window.location.href = '/dashboard';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            modalTermsInstance = new bootstrap.Modal(document.getElementById('modalTerms'));
            checkExistingSellerRequest();

            document.getElementById('formRegisterSeller').addEventListener('submit', function(e) {
                e.preventDefault();

                const termsChecked = document.getElementById('checkTerms').checked;
                if (!termsChecked) {
                    alert('Harap setujui Syarat dan Ketentuan terlebih dahulu untuk mendaftar sebagai Penjual.');
                    return;
                }

                const sellerName = document.getElementById('regName').value.trim() || currentUserName || 'Kreator IndoFX';
                const sellerEmail = resolveAccountEmail();
                const sellerAddress = document.getElementById('regAddress').value.trim();
                const sellerReason = document.getElementById('regReason').value.trim();
                const portfolioUrl = document.getElementById('regPortfolio') ? document.getElementById('regPortfolio').value.trim() : '';
                const fileInput = document.getElementById('regAssetFile');
                const assetDesc = document.getElementById('regAssetDesc').value.trim();

                const targetKey = currentUserKey || ('user_' + Date.now());

                const pendingProfile = {
                    user_id: targetKey,
                    store_name: sellerName,
                    is_seller: false,
                    status: 'pending',
                    email: sellerEmail,
                    address: sellerAddress,
                    reason: sellerReason,
                    portfolio: portfolioUrl || '-',
                    is_active: false
                };

                localStorage.setItem('indofx_seller_profile_' + targetKey, JSON.stringify(pendingProfile));
                localStorage.setItem('indofx_is_seller_' + targetKey, 'false');

                const nameParts = sellerName.split(/\s+/);
                let inits = '';
                nameParts.slice(0, 2).forEach(p => inits += p.charAt(0).toUpperCase());
                if (!inits) inits = 'US';

                let attachmentName = 'sample_asset_pack.unitypackage';
                let attachmentSize = '12,0 MB';
                if (fileInput && fileInput.files.length > 0) {
                    const f = fileInput.files[0];
                    attachmentName = f.name;
                    const mb = (f.size / (1024 * 1024)).toFixed(1).replace('.', ',');
                    attachmentSize = (mb === '0,0' ? '0,5' : mb) + ' MB';
                }

                const todayStr = new Date().toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric'
                });

                let sellerRequests = [];
                try {
                    sellerRequests = JSON.parse(localStorage.getItem('indofx_seller_requests')) || [];
                } catch (err) {
                    sellerRequests = [];
                }

                sellerRequests = sellerRequests.filter(r =>
                    !(String(r.user_key) === String(targetKey) || (r.email && sellerEmail && r.email.toLowerCase() === sellerEmail.toLowerCase()))
                );

                sellerRequests.unshift({
                    id: 'REQ-' + Date.now(),
                    user_key: targetKey,
                    name: sellerName,
                    full_name: sellerName,
                    store_name: sellerName,
                    email: sellerEmail,
                    address: sellerAddress,
                    reason: sellerReason,
                    attachment: attachmentName,
                    attachment_size: attachmentSize,
                    asset_desc: assetDesc,
                    portfolio: portfolioUrl || '-',
                    submission_date: todayStr,
                    join_date: todayStr,
                    status: 'Menunggu',
                    reject_reason: '',
                    inits: inits,
                    bg: '#FEEFD8',
                    color: '#B76E00'
                });
                localStorage.setItem('indofx_seller_requests', JSON.stringify(sellerRequests));

                alert('Pengajuan menjadi Penjual berhasil dikirim! Mohon tunggu verifikasi dari Admin IndoFX sebelum mengakses Dashboard Penjual.');
                window.location.href = '/';
            });
        });
    </script>
</body>

</html>