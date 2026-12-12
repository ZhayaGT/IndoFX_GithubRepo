<?php
$navIsLoggedIn = !empty($_SESSION['user_id']);
$navUserId     = $navIsLoggedIn ? (int) $_SESSION['user_id'] : 0;
$navUserName   = (string) ($_SESSION['name'] ?? $_SESSION['user_name'] ?? '');
$navUserRole   = strtolower((string) ($_SESSION['role'] ?? 'buyer'));
$navPublicId   = (string) ($_SESSION['public_id'] ?? '');

$navIsAdmin    = ($navUserRole === 'admin');
$navIsSeller   = ($navUserRole === 'seller' || !empty($_SESSION['is_seller']));
$navStoreName  = (string) ($_SESSION['store_name'] ?? $navUserName);

// Nama tampilan: nama toko jika penjual, nama akun jika pembeli/admin
$navDisplayName = ($navIsSeller && $navStoreName !== '') ? $navStoreName : $navUserName;

// Inisial avatar (maksimal 2 huruf)
$navInitials = '';
if ($navIsLoggedIn && $navDisplayName !== '') {
    $navWords = preg_split('/\s+/', trim($navDisplayName)) ?: [];
    foreach (array_slice($navWords, 0, 2) as $w) {
        $navInitials .= mb_strtoupper(mb_substr($w, 0, 1));
    }
}
if ($navInitials === '') {
    $navInitials = 'U';
}

// Tampilkan tombol "Jadi Penjual / Dashboard" & "Library Saya" HANYA di Beranda, Explore, dan Profil
$navCurrentPath = '/' . trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$navFullMenuPaths = [
    '/',
    '/index.php',
    '/home',
    '/explore',
    '/catalog/explore',
    '/profile',
    '/creator/profile',
];
$navShowActionButtons = isset($navShowFullMenu)
    ? (bool) $navShowFullMenu
    : in_array(strtolower($navCurrentPath), $navFullMenuPaths, true);

// Ambil jumlah item keranjang langsung dari database Supabase (tabel cart_items)
$navCartCount = 0;
if ($navIsLoggedIn && !$navIsAdmin && class_exists(\IndoFX\Models\Cart::class)) {
    try {
        $navCartModel = new \IndoFX\Models\Cart();
        $navCartCount = $navCartModel->getCartCount($navUserId);
    } catch (\Throwable $e) {
        $navCartCount = 0;
    }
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
    data-auth-state="<?= $navIsLoggedIn ? 'pembeli' : 'guest' ?>"
    data-user-role="<?= htmlspecialchars($navUserRole, ENT_QUOTES, 'UTF-8') ?>"
    data-user-key="<?= htmlspecialchars((string) $navUserId, ENT_QUOTES, 'UTF-8') ?>">

    <!-- Keadaan 1: Belum login (Guest) -->
    <div id="nav-guest" class="navbar-auth-group" <?= $navIsLoggedIn ? 'hidden' : '' ?>>
        <a href="/login" class="btn btn-nav-login">Masuk</a>
    </div>

    <!-- Keadaan 2: Sudah login (Pembeli / Penjual / Admin) -->
    <?php if ($navIsLoggedIn): ?>
        <div id="nav-pembeli" class="navbar-auth-group">

            <!-- Tombol Aksi Utama: HANYA tampil di Beranda, Explore, dan Profil -->
            <?php if ($navShowActionButtons): ?>
                <?php if ($navIsAdmin): ?>
                    <a href="/admin/dashboard" class="btn btn-nav-seller d-none d-md-inline-flex">Panel Admin</a>
                <?php elseif ($navIsSeller): ?>
                    <a href="/dashboard" class="btn btn-nav-seller d-none d-md-inline-flex">Dashboard</a>
                    <a href="/library" class="btn btn-nav-library d-none d-md-inline-flex">Library Saya</a>
                <?php else: ?>
                    <a href="/seller/register" class="btn btn-nav-seller d-none d-md-inline-flex">Jadi Penjual</a>
                    <a href="/library" class="btn btn-nav-library d-none d-md-inline-flex">Library Saya</a>
                <?php endif; ?>
            <?php endif; ?>

            <!-- Ikon Keranjang Belanja + Badge Angka Real-Time dari Database -->
            <?php if (!$navIsAdmin): ?>
                <a href="/cart" class="btn-nav-cart" title="Keranjang Belanja">
                    <i class="bi bi-cart3"></i>
                    <?php if ($navCartCount > 0): ?>
                        <span id="serverCartBadge" class="global-cart-badge show">
                            <?= $navCartCount > 99 ? '99+' : $navCartCount ?>
                        </span>
                    <?php endif; ?>
                </a>
            <?php endif; ?>

            <!-- Avatar Lingkaran Profil -->
            <div class="navbar-avatar-wrap">
                <button type="button" id="navbar-avatar" class="navbar-avatar"
                    aria-haspopup="true" aria-expanded="false" aria-controls="navbar-avatar-menu"
                    title="<?= htmlspecialchars($navDisplayName, ENT_QUOTES, 'UTF-8') ?>">
                    <span class="avatar-circle-inner"><?= htmlspecialchars($navInitials, ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="avatar-username-label <?= ($navShowActionButtons && $navIsSeller) ? 'd-none' : 'd-none d-sm-inline' ?>">
                        <?= htmlspecialchars($navDisplayName, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </button>

                <!-- Dropdown Menu Profil -->
                <div id="navbar-avatar-menu" class="navbar-avatar-menu" hidden>
                    <?php if (!$navIsAdmin): ?>
                        <a href="/creator/profile?id=<?= htmlspecialchars($navPublicId, ENT_QUOTES, 'UTF-8') ?>" class="navbar-menu-item fw-bold">
                            <?= htmlspecialchars($navDisplayName, ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php else: ?>
                        <a href="/admin/dashboard" class="navbar-menu-item fw-bold">
                            <?= htmlspecialchars($navDisplayName, ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endif; ?>

                    <!-- Tampil di mobile pada halaman menu lengkap, dan selalu tampil di dropdown pada halaman ringkas -->
                    <div class="<?= $navShowActionButtons ? 'd-md-none ' : '' ?>border-bottom">
                        <?php if ($navIsAdmin): ?>
                            <a href="/admin/dashboard" class="navbar-menu-item text-primary fw-bold">Panel Admin</a>
                        <?php elseif ($navIsSeller): ?>
                            <a href="/dashboard" class="navbar-menu-item text-primary fw-bold">Dashboard</a>
                            <a href="/library" class="navbar-menu-item fw-bold">Library Saya</a>
                        <?php else: ?>
                            <a href="/seller/register" class="navbar-menu-item text-primary fw-bold">Jadi Penjual</a>
                            <a href="/library" class="navbar-menu-item fw-bold">Library Saya</a>
                        <?php endif; ?>
                    </div>

                    <?php if (!$navIsAdmin): ?>
                        <?php if (!$navIsSeller): ?>
                            <a href="/dashboard/ubah-profil" class="navbar-menu-item">Edit Profile</a>
                        <?php endif; ?>
                        <a href="/invoice" class="navbar-menu-item">Histori Pembelian</a>
                        <?php if (!empty($navShowCartMenuLink)): ?>
                            <a href="/cart" class="navbar-menu-item">Keranjang</a>
                        <?php endif; ?>
                    <?php endif; ?>

                    <a href="/#footer" class="navbar-menu-item" id="menuSupportLink">Dukungan</a>
                    <a href="/logout" class="navbar-menu-item text-danger">Keluar</a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    if (!window.__indofxNavbarInit) {
        window.__indofxNavbarInit = true;

        document.addEventListener('click', function(e) {
            const avatarBtn = document.getElementById('navbar-avatar');
            const avatarMenu = document.getElementById('navbar-avatar-menu');
            if (!avatarBtn || !avatarMenu) return;

            if (avatarBtn.contains(e.target)) {
                e.preventDefault();
                e.stopPropagation();
                const isHidden = avatarMenu.hasAttribute('hidden');
                if (isHidden) {
                    avatarMenu.removeAttribute('hidden');
                    avatarBtn.setAttribute('aria-expanded', 'true');
                } else {
                    avatarMenu.setAttribute('hidden', '');
                    avatarBtn.setAttribute('aria-expanded', 'false');
                }
            } else if (e.target.closest('#menuSupportLink')) {
                const footer = document.querySelector('footer');
                if (footer) {
                    e.preventDefault();
                    avatarMenu.setAttribute('hidden', '');
                    avatarBtn.setAttribute('aria-expanded', 'false');
                    footer.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            } else if (!avatarMenu.contains(e.target)) {
                avatarMenu.setAttribute('hidden', '');
                avatarBtn.setAttribute('aria-expanded', 'false');
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const avatarBtn = document.getElementById('navbar-avatar');
                const avatarMenu = document.getElementById('navbar-avatar-menu');
                if (avatarBtn && avatarMenu) {
                    avatarMenu.setAttribute('hidden', '');
                    avatarBtn.setAttribute('aria-expanded', 'false');
                }
            }
        });
    }
</script>