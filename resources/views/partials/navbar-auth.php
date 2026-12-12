<?php
$userName   = (string) ($_SESSION['name'] ?? $_SESSION['user_name'] ?? '');
$userRole   = (string) ($_SESSION['role'] ?? 'buyer');
$isLoggedIn = !empty($_SESSION['user_id']);
$userKey    = $isLoggedIn ? (string) ($_SESSION['user_id'] ?? $_SESSION['name'] ?? '') : '';
$userEmail  = $isLoggedIn ? (string) ($_SESSION['email'] ?? '') : '';

$initials = '';
if ($isLoggedIn && $userName !== '') {
    $words = preg_split('/\s+/', trim($userName)) ?: [];
    foreach (array_slice($words, 0, 2) as $word) {
        $initials .= mb_strtoupper(mb_substr($word, 0, 1));
    }
}
if ($initials === '') {
    $initials = 'U';
}
?>
<style>
    .btn-nav-cart {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .global-cart-badge {
        position: absolute;
        top: -5px;
        right: -8px;
        background-color: #ffffff;
        color: #ED6B1D;
        border: 1.5px solid #1A1A1A;
        font-size: 0.66rem;
        font-weight: 800;
        line-height: 1;
        min-width: 18px;
        height: 18px;
        padding: 0 4px;
        border-radius: 999px;
        display: none;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.18);
        pointer-events: none;
    }

    .global-cart-badge.show {
        display: inline-flex;
    }
</style>

<div class="navbar-auth"
    data-auth-state="<?= $isLoggedIn ? 'pembeli' : 'guest' ?>"
    data-user-key="<?= htmlspecialchars($userKey, ENT_QUOTES, 'UTF-8') ?>">

    <!-- Keadaan 1: Belum login (Guest) -->
    <div id="nav-guest" class="navbar-auth-group" <?= $isLoggedIn ? 'hidden' : '' ?>>
        <a href="/login" class="btn btn-nav-login">Masuk</a>
    </div>

    <!-- Keadaan 2: Sudah login (Pembeli / Penjual) -->
    <div id="nav-pembeli" class="navbar-auth-group" <?= $isLoggedIn ? '' : 'hidden' ?>>
        <!-- Tombol Desktop: Mengarah ke /dashboard jika penjual -->
        <?php if ($userRole === 'seller' || !empty($_SESSION['is_seller'])): ?>
            <a href="/dashboard" id="btnSellerNav" class="btn btn-nav-seller d-none d-md-inline-flex">Dashboard</a>
        <?php else: ?>
            <a href="/seller/register" id="btnSellerNav" class="btn btn-nav-seller d-none d-md-inline-flex">Jadi Penjual</a>
        <?php endif; ?>

        <!-- Tombol Library Saya -->
        <a href="/library" class="btn btn-nav-library d-none d-md-inline-flex">Library Saya</a>

        <!-- Ikon Keranjang Belanja + Badge Dinamis -->
        <a href="/cart" class="btn-nav-cart" title="Keranjang Belanja">
            <i class="bi bi-cart3"></i>
            <span id="globalCartBadge" class="global-cart-badge">0</span>
        </a>

        <!-- Avatar Lingkaran Profil Murni -->
        <div class="navbar-avatar-wrap">
            <button type="button" id="navbar-avatar" class="navbar-avatar"
                aria-haspopup="true" aria-expanded="false" aria-controls="navbar-avatar-menu"
                title="<?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>">
                <span class="avatar-circle-inner" id="navAvatarCircle"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></span>
            </button>

            <!-- Dropdown Menu Profil -->
            <div id="navbar-avatar-menu" class="navbar-avatar-menu" hidden>
                <a href="/creator/profile?me=1" class="navbar-menu-item font-weight-bold" id="dropdownSellerName">
                    <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
                </a>

                <!-- Khusus Tampilan Layar HP -->
                <div class="d-md-none border-bottom" id="mobileSellerLinkWrap">
                    <?php if ($userRole === 'seller' || !empty($_SESSION['is_seller'])): ?>
                        <a href="/dashboard" class="navbar-menu-item text-primary fw-bold" id="mobileSellerLink">Dashboard</a>
                    <?php else: ?>
                        <a href="/seller/register" class="navbar-menu-item text-primary fw-bold" id="mobileSellerLink">Jadi Penjual</a>
                    <?php endif; ?>
                    <a href="/library" class="navbar-menu-item fw-bold">Library Saya</a>
                </div>

                <a href="/dashboard/ubahprofile" class="navbar-menu-item" id="menuEditProfile">
                    Edit Profile
                </a>
                <a href="/invoice" class="navbar-menu-item">
                    Histori Pembelian
                </a>
                <a href="/cart" class="navbar-menu-item">
                    Keranjang
                </a>
                <a href="#footer" class="navbar-menu-item" id="menuSupportLink">
                    Dukungan
                </a>
                <a href="/logout" class="navbar-menu-item text-danger" id="btnLogoutLink">
                    Keluar
                </a>
            </div>
        </div>
    </div>

</div>

<!-- Script Sinkronisasi Profil, Status Penjual, Badge Keranjang & Dropdown -->
<script>
    (function() {
        const isLoggedIn = <?= $isLoggedIn ? 'true' : 'false' ?>;
        const userKey = <?= json_encode($userKey, JSON_UNESCAPED_UNICODE) ?>;
        const currentUserName = <?= json_encode($userName, JSON_UNESCAPED_UNICODE) ?>;
        const currentUserEmail = <?= json_encode($userEmail, JSON_UNESCAPED_UNICODE) ?>;

        if (!isLoggedIn || !userKey) {
            return;
        }

        function computeInitials(nameStr) {
            const parts = String(nameStr || '').trim().split(/\s+/).filter(Boolean);
            let res = '';
            parts.slice(0, 2).forEach(p => {
                res += p.charAt(0).toUpperCase();
            });
            return res || 'U';
        }

        function applyNavbarIdentity(displayName) {
            if (!displayName) return;
            const avatarBtn = document.getElementById('navbar-avatar');
            const avatarCircle = document.getElementById('navAvatarCircle');
            const dropdownTitle = document.getElementById('dropdownSellerName');
            const detailNavLabel = document.getElementById('detailNavUsername');

            if (avatarBtn) avatarBtn.title = displayName;
            if (avatarCircle) avatarCircle.innerText = computeInitials(displayName);
            if (dropdownTitle) dropdownTitle.innerText = displayName;
            if (detailNavLabel) detailNavLabel.textContent = displayName;
        }

        // 1. Update Badge Keranjang Dinamis
        function refreshGlobalCartBadge() {
            try {
                const cartItems = JSON.parse(localStorage.getItem('indofx_cart_' + userKey)) || [];
                const badge = document.getElementById('globalCartBadge');
                if (!badge) return;

                if (Array.isArray(cartItems) && cartItems.length > 0) {
                    badge.textContent = cartItems.length > 99 ? '99+' : String(cartItems.length);
                    badge.classList.add('show');
                } else {
                    badge.textContent = '0';
                    badge.classList.remove('show');
                }
            } catch (e) {}
        }

        // 2. Sinkronisasi Nama Profil & Status Penjual
        function syncNavbarProfileAndSeller() {
            try {
                let resolvedName = currentUserName;

                const userProfKeys = [
                    'indofx_user_profile_' + userKey,
                    currentUserName ? ('indofx_user_profile_' + currentUserName) : ''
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
                    currentUserName ? ('indofx_seller_profile_' + currentUserName) : ''
                ].filter(Boolean);

                for (let i = 0; i < sellerProfKeys.length; i++) {
                    const rawS = localStorage.getItem(sellerProfKeys[i]);
                    if (rawS) {
                        parsedSeller = JSON.parse(rawS);
                        if (parsedSeller) break;
                    }
                }

                const isSellerFlag = localStorage.getItem('indofx_is_seller_' + userKey) === 'true' ||
                    (currentUserName && localStorage.getItem('indofx_is_seller_' + currentUserName) === 'true');

                let reqRecord = null;
                try {
                    const reqs = JSON.parse(localStorage.getItem('indofx_seller_requests')) || [];
                    reqRecord = reqs.find(r =>
                        (userKey && String(r.user_key) === String(userKey)) ||
                        (currentUserEmail && r.email && r.email.toLowerCase() === currentUserEmail.toLowerCase()) ||
                        (currentUserName && r.username && r.username.toLowerCase() === currentUserName.toLowerCase())
                    ) || null;
                } catch (e) {}

                const isApprovedByAdmin =
                    (parsedSeller && (parsedSeller.is_seller === true || parsedSeller.status === 'approved')) ||
                    isSellerFlag ||
                    (reqRecord && (reqRecord.status === 'Diterima' || reqRecord.status === 'Aktif'));

                const isPendingReview = !isApprovedByAdmin && (
                    (parsedSeller && parsedSeller.status === 'pending') ||
                    (reqRecord && reqRecord.status === 'Menunggu')
                );

                const btnSeller = document.getElementById('btnSellerNav');
                const mobileSellerLink = document.getElementById('mobileSellerLink');

                if (isApprovedByAdmin) {
                    const storeName = (parsedSeller && parsedSeller.store_name) ?
                        parsedSeller.store_name :
                        ((reqRecord && (reqRecord.store_name || reqRecord.name)) || resolvedName || 'Penjual');

                    if (btnSeller) {
                        btnSeller.innerText = 'Dashboard';
                        btnSeller.href = '/dashboard';
                    }
                    if (mobileSellerLink) {
                        mobileSellerLink.innerText = 'Dashboard';
                        mobileSellerLink.href = '/dashboard';
                    }
                    applyNavbarIdentity(storeName);
                } else {
                    if (isPendingReview) {
                        if (btnSeller) {
                            btnSeller.innerText = 'Jadi Penjual';
                            btnSeller.href = '/seller/register';
                            btnSeller.title = 'Pengajuan penjual Anda sedang ditinjau Admin';
                        }
                        if (mobileSellerLink) {
                            mobileSellerLink.innerText = 'Jadi Penjual';
                            mobileSellerLink.href = '/seller/register';
                        }
                    }
                    applyNavbarIdentity(resolvedName);
                }
            } catch (e) {
                console.error('Error syncing navbar profile:', e);
            }
        }

        // 3. Toggle Dropdown Tunggal dengan stopImmediatePropagation agar Tidak Bentrok dengan app.js
        function initSingleAvatarDropdown() {
            const avatarBtn = document.getElementById('navbar-avatar');
            const avatarMenu = document.getElementById('navbar-avatar-menu');
            const supportLink = document.getElementById('menuSupportLink');
            if (!avatarBtn || !avatarMenu) return;

            avatarBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                e.stopImmediatePropagation();

                const willOpen = avatarMenu.hasAttribute('hidden');
                if (willOpen) {
                    avatarMenu.removeAttribute('hidden');
                    avatarBtn.setAttribute('aria-expanded', 'true');
                } else {
                    avatarMenu.setAttribute('hidden', '');
                    avatarBtn.setAttribute('aria-expanded', 'false');
                }
            }, true);

            if (supportLink) {
                supportLink.addEventListener('click', function(e) {
                    const targetFooter = document.getElementById('footer') || document.querySelector('footer');
                    if (targetFooter) {
                        e.preventDefault();
                        avatarMenu.setAttribute('hidden', '');
                        avatarBtn.setAttribute('aria-expanded', 'false');
                        targetFooter.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    } else {
                        window.location.href = '/#footer';
                    }
                });
            }

            document.addEventListener('click', function(e) {
                if (!avatarMenu.hasAttribute('hidden') && !avatarMenu.contains(e.target) && !avatarBtn.contains(e.target)) {
                    avatarMenu.setAttribute('hidden', '');
                    avatarBtn.setAttribute('aria-expanded', 'false');
                }
            });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && !avatarMenu.hasAttribute('hidden')) {
                    avatarMenu.setAttribute('hidden', '');
                    avatarBtn.setAttribute('aria-expanded', 'false');
                }
            });
        }

        refreshGlobalCartBadge();
        syncNavbarProfileAndSeller();
        initSingleAvatarDropdown();

        window.addEventListener('storage', function(e) {
            if (!e.key) return;
            if (e.key === 'indofx_cart_' + userKey) {
                refreshGlobalCartBadge();
            }
            if (e.key.startsWith('indofx_seller_') || e.key.startsWith('indofx_user_profile_') || e.key === 'indofx_is_seller_' + userKey) {
                syncNavbarProfileAndSeller();
            }
        });
    })();
</script>