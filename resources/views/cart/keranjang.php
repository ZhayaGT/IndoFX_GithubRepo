<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

$userKey   = (string) ($_SESSION['user_id'] ?? $_SESSION['name'] ?? 'default_user');
$userName  = (string) ($_SESSION['name'] ?? $_SESSION['user_name'] ?? 'Pengguna');
$userEmail = (string) ($_SESSION['email'] ?? '');
$userRole  = (string) ($_SESSION['role'] ?? 'buyer');
$isSellerSession = ($userRole === 'seller' || !empty($_SESSION['is_seller']));

$initials = '';
$words = preg_split('/\s+/', trim($userName)) ?: [];
foreach (array_slice($words, 0, 2) as $word) {
    $initials .= mb_strtoupper(mb_substr($word, 0, 1));
}
if ($initials === '') {
    $initials = 'U';
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang - IndoFX</title>

    <!-- Google Fonts & Bootstrap Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">

    <style>
        :root {
            --indofx-cream-bg: #FAF0E6;
            --indofx-text-main: #3C2A21;
            --indofx-border: #4A3B32;
            --indofx-orange: #ED6B1D;
            --indofx-danger: #9E1B1B;
        }

        body {
            background-color: var(--indofx-cream-bg, #FAF0E6);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: 'Inter', sans-serif;
            color: var(--indofx-text-main);
        }

        /* ========================================================
           NAVBAR FIGMA (KHUSUS CART: LOGO + CART + PROFILE)
           ======================================================== */
        .navbar-figma-cart {
            background-color: #ED6B1D;
            padding: 12px 0;
            position: sticky;
            top: 0;
            z-index: 1030;
        }

        .cart-icon-wrapper {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .cart-badge-count {
            position: absolute;
            top: -5px;
            right: -9px;
            background-color: #ffffff;
            color: #ED6B1D;
            border: 1.5px solid #1A1A1A;
            font-size: 0.68rem;
            font-weight: 800;
            line-height: 1;
            min-width: 19px;
            height: 19px;
            padding: 0 5px;
            border-radius: 999px;
            display: none;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.18);
            pointer-events: none;
        }

        .cart-badge-count.show {
            display: inline-flex;
        }

        .avatar-circle-header {
            width: 36px;
            height: 36px;
            background-color: #CFCFCF;
            color: #2D2D2D;
            font-weight: 700;
            font-size: 0.85rem;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .profile-dropdown-wrapper {
            position: relative;
        }

        .btn-profile-trigger {
            background: transparent;
            border: none;
            padding: 0;
            display: flex;
            align-items: center;
            gap: 8px;
            color: #ffffff;
            cursor: pointer;
        }

        .profile-custom-menu {
            position: absolute;
            top: calc(100% + 12px);
            right: 0;
            background-color: #ffffff;
            border: 1px solid #e0d0c5;
            border-radius: 8px;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
            min-width: 210px;
            z-index: 1050;
            display: none;
            padding: 6px 0;
            overflow: hidden;
        }

        .profile-custom-menu.show {
            display: block;
        }

        .profile-custom-item {
            display: block;
            padding: 9px 18px;
            color: #2b2129;
            text-decoration: none;
            font-size: 0.86rem;
            font-weight: 500;
            border-bottom: 1px solid #f2ebe5;
            transition: background-color 0.15s ease, color 0.15s ease;
        }

        .profile-custom-item:last-child {
            border-bottom: none;
        }

        .profile-custom-item:hover {
            background-color: #faf3ec;
            color: #ed6b1d;
        }

        .profile-custom-item.fw-bold-header {
            font-weight: 800;
            font-size: 0.95rem;
            color: #1a1a1a;
            padding-bottom: 10px;
        }

        /* ========================================================
           KONTEN KERANJANG
           ======================================================== */
        .cart-page-title {
            font-size: 1.85rem;
            font-weight: 800;
            color: var(--indofx-text-main);
            line-height: 1.2;
        }

        .cart-page-sub {
            font-size: 0.88rem;
            color: #7A685D;
            margin-top: 4px;
        }

        .cart-item-card {
            background-color: #ffffff;
            border: 1.5px solid var(--indofx-border);
            border-radius: 8px;
            padding: 12px 18px 12px 14px;
            display: flex;
            align-items: center;
            gap: 16px;
            box-shadow: 0 4px 12px rgba(60, 42, 33, 0.04);
            margin-bottom: 12px;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .cart-item-card:hover {
            box-shadow: 0 6px 16px rgba(60, 42, 33, 0.09);
        }

        .cart-item-thumb {
            width: 175px;
            height: 98px;
            flex-shrink: 0;
            border-radius: 6px;
            overflow: hidden;
            background-color: #241E24;
            display: block;
            text-decoration: none;
        }

        .cart-item-thumb svg,
        .cart-item-thumb img {
            width: 100%;
            height: 100%;
            display: block;
            object-fit: cover;
            transition: transform 0.2s ease;
        }

        .cart-item-thumb:hover img,
        .cart-item-thumb:hover svg {
            transform: scale(1.03);
        }

        .cart-item-content {
            flex-grow: 1;
            min-width: 0;
        }

        .cart-status-line {
            font-size: 0.74rem;
            margin-bottom: 2px;
        }

        .cart-status-badge {
            color: #16a34a;
            font-size: 0.76rem;
            font-weight: 800;
            letter-spacing: 0.5px;
        }

        .cart-asset-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: var(--indofx-text-main);
            text-decoration: none;
            transition: color 0.15s ease;
        }

        .cart-asset-title:hover {
            color: var(--indofx-orange);
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .cart-asset-creator {
            font-size: 0.76rem;
            color: #7A685D;
        }

        .badge-tag-custom {
            display: inline-block;
            font-size: 0.62rem;
            font-weight: 800;
            padding: 2px 7px;
            border-radius: 4px;
            color: #ffffff;
            line-height: 1.2;
        }

        .badge-hdrp {
            background-color: #4f378b;
        }

        .badge-urp {
            background-color: #a3161c;
        }

        .badge-builtin {
            background-color: #0088ff;
        }

        .cart-checkbox {
            width: 18px;
            height: 18px;
            accent-color: #0d6efd;
            cursor: pointer;
        }

        .btn-cart-delete {
            background-color: #dc2626;
            color: #ffffff !important;
            font-size: 0.82rem;
            font-weight: 700;
            padding: 7px 18px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            transition: opacity 0.15s ease;
        }

        .btn-cart-delete:hover {
            opacity: 0.88;
        }

        .btn-cart-checkout {
            background-color: var(--indofx-orange);
            color: #ffffff !important;
            font-weight: 700;
            font-size: 0.95rem;
            padding: 10px 32px;
            border-radius: 6px;
            text-decoration: none;
            border: none;
            display: inline-block;
            box-shadow: 0 4px 12px rgba(237, 107, 29, 0.3);
            transition: all 0.15s ease;
            cursor: pointer;
        }

        .btn-cart-checkout:hover {
            background-color: #d85a0e;
            transform: translateY(-1px);
        }

        .empty-cart-card {
            border: 1.5px dashed var(--indofx-border);
            border-radius: 8px;
            background-color: transparent;
            min-height: 380px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding: 40px 20px;
        }

        /* ========================================================
           RESPONSIF LAYAR HP (< 768px) TANPA MENGUBAH DESKTOP
           ======================================================== */
        @media (max-width: 767.98px) {
            .navbar-figma-cart .brand-text {
                display: inline-block !important;
                font-size: 1rem;
            }

            .navbar-figma-cart .btn-profile-trigger span.fw-bold {
                max-width: 105px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
                font-size: 0.85rem !important;
            }

            .cart-page-title {
                font-size: 1.5rem;
            }

            .cart-item-card {
                flex-direction: column;
                align-items: stretch;
                padding: 14px;
                gap: 12px;
            }

            .cart-item-thumb {
                width: 100%;
                height: 150px;
            }

            .cart-item-content {
                width: 100%;
                min-width: 0;
            }

            .cart-item-actions {
                width: 100%;
                justify-content: space-between;
                padding-top: 10px;
                border-top: 1px solid #f0e6df;
            }

            #cartFooterArea {
                justify-content: stretch !important;
            }

            .btn-cart-checkout {
                width: 100%;
                text-align: center;
            }
        }

        /* ========================================================
           MODAL KONFIRMASI HAPUS
           ======================================================== */
        .modal-delete-figma .modal-content {
            border: 1px solid #e0d0c5;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
            background-color: #ffffff;
            padding: 24px 20px 20px 20px;
            text-align: center;
        }

        .delete-icon-triangle {
            color: var(--indofx-danger);
            font-size: 3.2rem;
            line-height: 1;
            margin-bottom: 12px;
        }

        .modal-delete-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: #1A1A1A;
            margin-bottom: 14px;
        }

        .delete-info-box {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: var(--indofx-danger);
            margin-bottom: 24px;
        }

        .delete-info-box i {
            font-size: 1.4rem;
            flex-shrink: 0;
        }

        .delete-info-box span {
            font-size: 0.88rem;
            font-weight: 600;
            text-align: left;
            line-height: 1.35;
        }

        .delete-modal-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 14px;
        }

        .btn-cancel-delete {
            background-color: #ffffff;
            color: #1A1A1A;
            border: 1.5px solid #2B2129;
            font-weight: 700;
            font-size: 0.95rem;
            padding: 8px 24px;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .btn-cancel-delete:hover {
            background-color: #f7f1ec;
        }

        .btn-confirm-delete {
            background-color: #ffffff;
            color: var(--indofx-danger) !important;
            border: 1.5px solid var(--indofx-danger);
            font-weight: 700;
            font-size: 0.95rem;
            padding: 8px 20px;
            border-radius: 8px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.15s ease;
        }

        .btn-confirm-delete:hover {
            background-color: #fff5f5;
            border-color: #7f1414;
            color: #7f1414 !important;
        }
    </style>
</head>

<body>

    <!-- SVG Gambar Fallback jika Aset Tidak Memiliki Gambar Upload -->
    <svg class="d-none">
        <defs>
            <g id="cart-art-castle">
                <rect width="175" height="98" fill="#241E24" />
                <ellipse cx="87" cy="55" rx="75" ry="25" fill="#433742" opacity="0.5" />
                <polygon points="45,25 35,90 55,90" fill="#151115" />
                <polygon points="87,15 72,95 102,95" fill="#100D10" />
                <polygon points="130,22 120,90 140,90" fill="#151115" />
                <circle cx="87" cy="38" r="4" fill="#C4B5A5" opacity="0.8" />
            </g>
            <g id="cart-art-water">
                <rect width="175" height="98" fill="#14232C" />
                <ellipse cx="87" cy="55" rx="75" ry="25" fill="#234657" opacity="0.5" />
                <polygon points="45,25 35,90 55,90" fill="#0C171E" />
                <polygon points="87,15 72,95 102,95" fill="#081015" />
                <polygon points="130,22 120,90 140,90" fill="#0C171E" />
                <circle cx="87" cy="38" r="4" fill="#64B5F6" opacity="0.8" />
            </g>
            <g id="cart-art-fire">
                <rect width="175" height="98" fill="#2D1A14" />
                <ellipse cx="87" cy="55" rx="75" ry="25" fill="#572B1B" opacity="0.5" />
                <polygon points="45,25 35,90 55,90" fill="#190E0A" />
                <polygon points="87,15 72,95 102,95" fill="#110906" />
                <polygon points="130,22 120,90 140,90" fill="#190E0A" />
                <circle cx="87" cy="38" r="4" fill="#FF8A65" opacity="0.8" />
            </g>
        </defs>
    </svg>

    <!-- Header Navbar Sesuai Figma (Logo + Cart dengan Badge + Profil Dinamis) -->
    <nav class="navbar-figma-cart">
        <div class="container-figma d-flex justify-content-between align-items-center w-100">
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                    <path d="M12 2L20.66 7V17L12 22L3.34 17V7L12 2Z" fill="#ED6B1D" stroke="#1A1A1A" stroke-width="1.8" stroke-linejoin="round" />
                    <path d="M12 2L20.66 7L12 12L3.34 7L12 2Z" fill="#FDBA74" stroke="#1A1A1A" stroke-width="1.5" stroke-linejoin="round" />
                    <path d="M12 12V22" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L20.66 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L3.34 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 4.5L16.5 7L12 9.5L7.5 7L12 4.5Z" fill="#FED7AA" stroke="#1A1A1A" stroke-width="1" stroke-linejoin="round" />
                </svg>
                <span class="brand-text text-white fw-bold">IndoFX</span>
            </a>

            <div class="d-flex align-items-center gap-3">
                <a href="/cart" class="text-white text-decoration-none cart-icon-wrapper" title="Keranjang">
                    <i class="bi bi-cart3 fs-4"></i>
                    <span id="headerCartBadge" class="cart-badge-count">0</span>
                </a>

                <div class="profile-dropdown-wrapper">
                    <button type="button" class="btn-profile-trigger" id="profileDropdownBtn" aria-expanded="false">
                        <span class="avatar-circle-header" id="cartNavAvatarCircle"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="fw-bold fs-6" id="cartNavUserName"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></span>
                    </button>

                    <!-- Dropdown Menu Sama Seperti Catalog (Tanpa Item Keranjang) -->
                    <div class="profile-custom-menu" id="profileDropdownMenu">
                        <a href="/creator/profile?me=1" class="profile-custom-item fw-bold-header" id="cartDropdownUserName">
                            <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
                        </a>

                        <!-- Khusus Tampilan Layar HP (Sama dengan Catalog) -->
                        <div class="d-md-none">
                            <?php if ($isSellerSession): ?>
                                <a href="/dashboard" class="profile-custom-item text-primary fw-bold" id="cartSellerMenuLink">Dashboard</a>
                            <?php else: ?>
                                <a href="/seller/register" class="profile-custom-item text-primary fw-bold" id="cartSellerMenuLink">Jadi Penjual</a>
                            <?php endif; ?>
                            <a href="/library" class="profile-custom-item fw-bold">Library Saya</a>
                        </div>

                        <a href="/dashboard/ubahprofile" class="profile-custom-item">
                            Edit Profile
                        </a>
                        <a href="/invoice" class="profile-custom-item">
                            Histori Pembelian
                        </a>
                        <a href="/#tentang" class="profile-custom-item">
                            Dukungan
                        </a>
                        <a href="/logout" class="profile-custom-item text-danger">
                            Keluar
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- Konten Utama Keranjang -->
    <main class="flex-grow-1 py-5">
        <div class="container-figma">
            <div class="mb-4">
                <h1 class="cart-page-title mb-0">Keranjang</h1>
                <p class="cart-page-sub mb-0">Semua aset visual Unity yang Anda Ingin Beli</p>
            </div>

            <div id="cartListContainer"></div>

            <div id="cartFooterArea" class="d-flex justify-content-end align-items-center mt-4">
                <button type="button" class="btn-cart-checkout" onclick="proceedCheckout()">Checkout</button>
            </div>
        </div>
    </main>

    <!-- Modal Konfirmasi Hapus Sesuai Desain Figma -->
    <div class="modal fade modal-delete-figma" id="deleteConfirmModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 380px;">
            <div class="modal-content">
                <div class="delete-icon-triangle">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                </div>

                <h4 class="modal-delete-title">Hapus Aset dari Keranjang?</h4>

                <div class="delete-info-box">
                    <i class="bi bi-info-circle"></i>
                    <span>Anda dapat menambahkannya<br>kembali kapan saja.</span>
                </div>

                <div class="delete-modal-actions">
                    <button type="button" class="btn-cancel-delete" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn-confirm-delete" onclick="executeDeleteCartItem()">
                        <i class="bi bi-trash3"></i>
                        <span>Ya, Hapus</span>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const userKey = <?= json_encode($userKey, JSON_UNESCAPED_UNICODE) ?>;
        const defaultUserName = <?= json_encode($userName, JSON_UNESCAPED_UNICODE) ?>;
        const currentUserEmail = <?= json_encode($userEmail, JSON_UNESCAPED_UNICODE) ?>;
        const cartStorageKey = 'indofx_cart_' + userKey;
        let itemPendingDeleteId = null;
        let catalogLookupMap = new Map();

        function computeInitials(nameStr) {
            const parts = String(nameStr || '').trim().split(/\s+/).filter(Boolean);
            let res = '';
            parts.slice(0, 2).forEach(p => {
                res += p.charAt(0).toUpperCase();
            });
            return res || 'U';
        }

        function syncCartNavbarIdentity() {
            try {
                let resolvedName = defaultUserName;

                const userProfKeys = [
                    'indofx_user_profile_' + userKey,
                    defaultUserName ? ('indofx_user_profile_' + defaultUserName) : ''
                ].filter(Boolean);

                for (let i = 0; i < userProfKeys.length; i++) {
                    const rawU = localStorage.getItem(userProfKeys[i]);
                    if (rawU) {
                        const parsedU = JSON.parse(rawU);
                        if (parsedU && parsedU.name) {
                            resolvedName = parsedU.name;
                            break;
                        }
                    }
                }

                let parsedSeller = null;
                const sellerProfKeys = [
                    'indofx_seller_profile_' + userKey,
                    defaultUserName ? ('indofx_seller_profile_' + defaultUserName) : ''
                ].filter(Boolean);

                for (let i = 0; i < sellerProfKeys.length; i++) {
                    const rawS = localStorage.getItem(sellerProfKeys[i]);
                    if (rawS) {
                        parsedSeller = JSON.parse(rawS);
                        if (parsedSeller) break;
                    }
                }

                const isSellerFlag = localStorage.getItem('indofx_is_seller_' + userKey) === 'true' ||
                    (defaultUserName && localStorage.getItem('indofx_is_seller_' + defaultUserName) === 'true');

                let reqRecord = null;
                try {
                    const reqs = JSON.parse(localStorage.getItem('indofx_seller_requests')) || [];
                    reqRecord = reqs.find(r =>
                        (userKey && String(r.user_key) === String(userKey)) ||
                        (currentUserEmail && r.email && r.email.toLowerCase() === currentUserEmail.toLowerCase()) ||
                        (defaultUserName && r.username && r.username.toLowerCase() === defaultUserName.toLowerCase())
                    ) || null;
                } catch (e) {}

                const isApprovedByAdmin =
                    (parsedSeller && (parsedSeller.is_seller === true || parsedSeller.status === 'approved')) ||
                    isSellerFlag ||
                    (reqRecord && (reqRecord.status === 'Diterima' || reqRecord.status === 'Aktif'));

                const sellerLinkEl = document.getElementById('cartSellerMenuLink');
                let finalDisplayName = resolvedName;

                if (isApprovedByAdmin) {
                    finalDisplayName = (parsedSeller && parsedSeller.store_name) ?
                        parsedSeller.store_name :
                        ((reqRecord && (reqRecord.store_name || reqRecord.name)) || resolvedName || 'Penjual');

                    if (sellerLinkEl) {
                        sellerLinkEl.textContent = 'Dashboard';
                        sellerLinkEl.href = '/dashboard';
                    }
                }

                const avatarEl = document.getElementById('cartNavAvatarCircle');
                const navNameEl = document.getElementById('cartNavUserName');
                const dropNameEl = document.getElementById('cartDropdownUserName');

                if (avatarEl) avatarEl.textContent = computeInitials(finalDisplayName);
                if (navNameEl) navNameEl.textContent = finalDisplayName;
                if (dropNameEl) dropNameEl.textContent = finalDisplayName;
            } catch (e) {
                console.error('Error syncing cart navbar identity:', e);
            }
        }

        function escapeHtml(text) {
            return String(text === null || text === undefined ? '' : text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function getCartData() {
            try {
                return JSON.parse(localStorage.getItem(cartStorageKey)) || [];
            } catch (e) {
                return [];
            }
        }

        function enrichCartItem(item) {
            const idKey = String(item.id || '').toLowerCase().trim();
            const titleKey = String(item.title || '').toLowerCase().trim();
            const ref = catalogLookupMap.get(idKey) || catalogLookupMap.get(titleKey) || {};

            const resolvedImage =
                (item.image && (item.image.includes('/') || item.image.startsWith('data:'))) ?
                item.image :
                (ref.image || '');

            const resolvedPipelines =
                (Array.isArray(item.pipelines) && item.pipelines.length > 0) ?
                item.pipelines :
                (Array.isArray(ref.pipelines) && ref.pipelines.length > 0 ?
                    ref.pipelines : [item.render_pipeline || ref.render_pipeline || 'URP']);

            return {
                ...ref,
                ...item,
                image: resolvedImage,
                pipelines: resolvedPipelines,
                category: item.category || ref.category || 'VFX Partikel',
                creator: item.creator || item.seller_name || ref.creator || ref.seller_name || 'Arga Studio',
                price: item.price !== undefined ? item.price : (ref.price !== undefined ? ref.price : 0),
                slug: item.slug || ref.slug || item.id || ''
            };
        }

        function buildAssetDetailUrl(item) {
            const primaryPipeline = (Array.isArray(item.pipelines) && item.pipelines[0]) ? item.pipelines[0] : 'URP';
            return '/asset/detail?slug=' + encodeURIComponent(item.slug || '') +
                '&id=' + encodeURIComponent(item.id || '') +
                '&title=' + encodeURIComponent(item.title || '') +
                '&category=' + encodeURIComponent(item.category || '') +
                '&creator=' + encodeURIComponent(item.creator || '') +
                '&price=' + encodeURIComponent(item.price !== undefined ? item.price : 0) +
                '&pipeline=' + encodeURIComponent(primaryPipeline);
        }

        function updateCartBadge(items) {
            const badge = document.getElementById('headerCartBadge');
            if (!badge) return;

            const list = Array.isArray(items) ? items : getCartData();
            const count = list.length;

            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : String(count);
                badge.classList.add('show');
            } else {
                badge.textContent = '0';
                badge.classList.remove('show');
            }
        }

        function renderCart() {
            const listContainer = document.getElementById('cartListContainer');
            const footerArea = document.getElementById('cartFooterArea');
            const rawItems = getCartData();

            updateCartBadge(rawItems);

            if (rawItems.length === 0) {
                if (footerArea) footerArea.style.display = 'none';
                listContainer.innerHTML = `
                    <div class="empty-cart-card">
                        <i class="bi bi-cart-x text-dark fs-1 mb-2"></i>
                        <h5 class="fw-bold text-dark mb-1">Keranjang Belanja Anda Kosong</h5>
                        <p class="text-muted small m-0 mb-3">
                            Temukan aset visual pilihan untuk game Anda di <a href="/catalog/explore" class="text-dark fw-bold text-decoration-none">Katalog</a>
                        </p>
                        <a href="/catalog/explore" class="btn btn-hero-orange">Jelajahi Aset</a>
                    </div>
                `;
                return;
            }

            if (footerArea) footerArea.style.display = 'flex';

            const items = rawItems.map(enrichCartItem);

            listContainer.innerHTML = items.map(item => {
                const detailUrl = buildAssetDetailUrl(item);
                const hasRealImage = item.image && typeof item.image === 'string' &&
                    (item.image.includes('/') || item.image.startsWith('data:'));

                const artSvg = item.art ? ('cart-art-' + item.art) : 'cart-art-castle';
                const thumbMediaHtml = hasRealImage ?
                    `<img src="${escapeHtml(item.image)}" alt="${escapeHtml(item.title)}" loading="lazy">` :
                    `<svg class="w-100 h-100 d-block" viewBox="0 0 175 98"><use href="#${artSvg}" /></svg>`;

                const badgesHtml = item.pipelines.map(p => {
                    let cls = 'badge-urp';
                    if (String(p).toLowerCase().includes('hdrp')) cls = 'badge-hdrp';
                    if (String(p).toLowerCase().includes('built')) cls = 'badge-builtin';
                    return `<span class="badge-tag-custom ${cls}">${escapeHtml(p)}</span>`;
                }).join(' ');

                return `
                    <div class="cart-item-card" id="cart-item-${escapeHtml(item.id)}">
                        <a href="${detailUrl}" class="cart-item-thumb" title="Lihat detail ${escapeHtml(item.title)}">
                            ${thumbMediaHtml}
                        </a>

                        <div class="cart-item-content">
                            <div class="cart-status-line">
                                <span class="cart-status-badge">DIBELI</span>
                                <span class="text-muted ms-2">Perolehan: ${escapeHtml(item.date || '02 Nov 2026')}</span>
                            </div>

                            <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                <a href="${detailUrl}" class="cart-asset-title m-0">${escapeHtml(item.title)}</a>
                                <div class="d-flex gap-1">${badgesHtml}</div>
                            </div>

                            <p class="cart-asset-creator m-0">Oleh ${escapeHtml(item.creator)}</p>
                        </div>

                        <div class="d-flex align-items-center gap-3 cart-item-actions">
                            <label class="d-inline-flex align-items-center gap-2 m-0" style="cursor: pointer;">
                                <input type="checkbox" class="cart-checkbox" checked value="${escapeHtml(item.id)}">
                                <span class="d-md-none small fw-semibold text-dark">Pilih aset</span>
                            </label>
                            <button type="button" class="btn-cart-delete" onclick="openDeleteModal('${escapeHtml(item.id)}')">
                                Hapus
                            </button>
                        </div>
                    </div>
                `;
            }).join('');
        }

        function initCatalogLookup(done) {
            catalogLookupMap.clear();

            function indexList(list) {
                if (!Array.isArray(list)) return;
                list.forEach(entry => {
                    if (!entry) return;
                    if (entry.id) catalogLookupMap.set(String(entry.id).toLowerCase().trim(), entry);
                    if (entry.title) catalogLookupMap.set(String(entry.title).toLowerCase().trim(), entry);
                });
            }

            try {
                indexList(JSON.parse(localStorage.getItem('indofx_moderation_queue')) || []);
            } catch (e) {}

            try {
                indexList(JSON.parse(localStorage.getItem('indofx_public_catalog')) || []);
            } catch (e) {}

            fetch('/assets/data/assets.json')
                .then(res => res.ok ? res.json() : null)
                .then(payload => {
                    if (payload && Array.isArray(payload.data)) {
                        payload.data.forEach(entry => {
                            const idKey = String(entry.id || '').toLowerCase().trim();
                            const titleKey = String(entry.title || '').toLowerCase().trim();
                            if (idKey && !catalogLookupMap.has(idKey)) catalogLookupMap.set(idKey, entry);
                            if (titleKey && !catalogLookupMap.has(titleKey)) catalogLookupMap.set(titleKey, entry);
                        });
                    }
                })
                .catch(() => {})
                .finally(() => {
                    if (typeof done === 'function') done();
                });
        }

        function openDeleteModal(assetId) {
            itemPendingDeleteId = assetId;
            const modalEl = document.getElementById('deleteConfirmModal');
            const modal = new bootstrap.Modal(modalEl);
            modal.show();
        }

        function executeDeleteCartItem() {
            if (!itemPendingDeleteId) return;

            let items = getCartData();
            items = items.filter(item => String(item.id) !== String(itemPendingDeleteId));
            localStorage.setItem(cartStorageKey, JSON.stringify(items));

            const modalEl = document.getElementById('deleteConfirmModal');
            const modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();

            itemPendingDeleteId = null;
            renderCart();
        }

        function proceedCheckout() {
            const items = getCartData().map(enrichCartItem);
            if (items.length === 0) {
                alert('Keranjang Anda kosong!');
                return;
            }

            const checkedBoxes = document.querySelectorAll('.cart-checkbox:checked');
            if (checkedBoxes.length === 0) {
                alert('Pilih minimal satu aset yang ingin di-checkout!');
                return;
            }

            const selectedIds = Array.from(checkedBoxes).map(cb => cb.value);
            const checkoutItems = items.filter(item => selectedIds.includes(String(item.id)));

            sessionStorage.setItem('indofx_checkout_items', JSON.stringify(checkoutItems));
            window.location.href = '/checkout';
        }

        document.addEventListener('DOMContentLoaded', function() {
            syncCartNavbarIdentity();
            renderCart();
            initCatalogLookup(renderCart);

            window.addEventListener('storage', function(e) {
                if (!e.key) return;
                if (e.key === cartStorageKey) {
                    renderCart();
                }
                if (e.key.startsWith('indofx_seller_') || e.key.startsWith('indofx_user_profile_') || e.key === 'indofx_is_seller_' + userKey) {
                    syncCartNavbarIdentity();
                }
            });

            // Dropdown Profil Header
            const dropdownBtn = document.getElementById('profileDropdownBtn');
            const dropdownMenu = document.getElementById('profileDropdownMenu');

            if (dropdownBtn && dropdownMenu) {
                dropdownBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    dropdownMenu.classList.toggle('show');
                });

                document.addEventListener('click', function(e) {
                    if (!dropdownMenu.contains(e.target) && !dropdownBtn.contains(e.target)) {
                        dropdownMenu.classList.remove('show');
                    }
                });
            }
        });
    </script>
</body>

</html>