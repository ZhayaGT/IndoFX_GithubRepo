<?php
// 1. Validasi Sesi Pengguna
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

// 2. Data Pengguna (Untuk Avatar dan Header)
$userKey  = (string)($_SESSION['user_id'] ?? $_SESSION['name'] ?? 'default_user');
$userName = (string)($_SESSION['name'] ?? $_SESSION['user_name'] ?? 'Pengguna');
$userEmail = (string)($_SESSION['email'] ?? ($userName . '@gmail.com'));

$initials = '';
$words = preg_split('/\s+/', trim($userName)) ?: [];
foreach (array_slice($words, 0, 2) as $word) {
    $initials .= mb_strtoupper(mb_substr($word, 0, 1));
}
if ($initials === '') $initials = 'U';

// 3. Konfigurasi URL Gambar Supabase (Dinamis dari .env)
$supabaseUrl = $_ENV['SUPABASE_URL'] ?? $_SERVER['SUPABASE_URL'] ?? getenv('SUPABASE_URL') ?? '';
$storageBasePath = rtrim($supabaseUrl, '/') . '/storage/v1/object/public/asset-previews/catalog/';

// Menangkap Client Key Midtrans dari Controller/Env untuk Script Pop-Up
$midtransClientKey = $midtransClientKey ?? $_ENV['MIDTRANS_CLIENT_KEY'] ?? getenv('MIDTRANS_CLIENT_KEY') ?? '';

// 4. Data Checkout (Harus dikirim dari CheckoutController)
// Bisa berisi satu item (Beli Langsung) atau banyak item (Dari Keranjang)
$checkoutItems = $checkoutItems ?? []; 
$feeAdmin = 2500;

// Kalkulasi Total
$subtotal = 0;
foreach ($checkoutItems as $item) {
    $subtotal += (float) ($item['price'] ?? 0);
}
$grandTotal = $subtotal > 0 ? ($subtotal + $feeAdmin) : 0;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Selesaikan Pembayaran - IndoFX</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">

    <style>
        body {
            background-color: var(--ifx-cream-bg, #FAF0E6);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: 'Inter', sans-serif;
        }

        .navbar-checkout {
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

        .profile-dropdown-wrapper { position: relative; }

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
            min-width: 200px;
            z-index: 1050;
            display: none;
            padding: 6px 0;
        }

        .profile-custom-menu.show { display: block; }
        .profile-custom-item { display: block; padding: 9px 18px; color: #2b2129; text-decoration: none; font-size: 0.9rem; transition: background-color 0.15s ease; }
        .profile-custom-item:hover { background-color: #fdf5f0; color: #ed6b1d; }
        .profile-custom-item.fw-bold { border-bottom: 1px solid #f0e6df; margin-bottom: 4px; color: #1a1a1a; }

        .page-title { font-size: 1.85rem; font-weight: 800; color: #1A1A1A; letter-spacing: -0.5px; }
        .section-subtitle { font-size: 0.95rem; font-weight: 800; color: #1A1A1A; margin-bottom: 12px; }

        /* Item Pesanan Sesuai Figma */
        .order-summary-box {
            background-color: #ffffff;
            border: 1.5px solid #2B2129;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(43, 33, 41, 0.04);
            margin-bottom: 24px;
        }

        .order-summary-item {
            padding: 12px 18px;
            border-bottom: 1px solid #eee5df;
        }
        .order-summary-item:last-child { border-bottom: none; }

        .item-thumb-box {
            width: 78px;
            height: 52px;
            border-radius: 4px;
            border: 1px solid #2B2129;
            background-color: #3b2e39;
            overflow: hidden;
            flex-shrink: 0;
        }

        .item-name { font-size: 0.92rem; font-weight: 800; color: #1a1a1a; margin-bottom: 2px; }
        .item-author { font-size: 0.76rem; color: #555555; margin-bottom: 0; }
        .item-price { font-size: 0.95rem; font-weight: 800; color: #1a1a1a; }
        .item-thumb-box svg,
        .item-thumb-box img {
            width: 100%;
            height: 100%;
            display: block;
            object-fit: cover;
        }

        .badge-pipeline-tag { font-size: 0.62rem; font-weight: 700; padding: 1px 6px; border-radius: 3px; color: #ffffff; display: inline-block; }
        .tag-hdrp { background-color: #503d6d; }
        .tag-urp { background-color: #a82828; }
        .tag-builtin { background-color: #0b72b9; }

        .qris-payment-card {
            background-color: #ffffff;
            border: 1.5px solid #2B2129;
            border-radius: 8px;
            padding: 14px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 12px rgba(43, 33, 41, 0.04);
            margin-bottom: 24px;
        }
        .payment-row:last-child { margin-bottom: 0; }
        .payment-row:hover, .payment-row.selected { border-color: #ED6B1D; background-color: #fff9f6; }

        .qris-label-text {
            font-size: 0.95rem;
            font-weight: 700;
            color: #1A1A1A;
            margin: 0;
        }

        .qris-official-badge {
            background-color: #FAF2E8;
            border: 1.5px solid #D5C7BB;
            border-radius: 10px;
            padding: 6px 14px;
            display: inline-flex;
            align-items: center;
            gap: 12px;
            user-select: none;
        }

        .qris-badge-text {
            display: flex;
            flex-direction: column;
            line-height: 1.25;
            text-align: left;
        }

        .qris-badge-text span {
            color: #1A1A1A !important;
            font-size: 11px !important;
            font-weight: 600 !important;
            letter-spacing: -0.1px;
            font-family: 'Inter', -apple-system, sans-serif !important;
        }

        /* Detail Pembayaran Kanan */
        .detail-payment-card {
            background-color: #ffffff;
            border: 1.5px solid #2B2129;
            border-radius: 8px;
            padding: 24px;
            box-shadow: 0 4px 14px rgba(43, 33, 41, 0.04);
        }

        .detail-payment-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: #1A1A1A;
            margin-bottom: 18px;
        }

        .detail-line {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            font-size: 0.85rem;
            color: #4A3B32;
            margin-bottom: 10px;
        }

        .detail-line-total {
            display: flex; justify-content: space-between; align-items: center;
            font-size: 0.95rem; font-weight: 800; color: #1a1a1a;
            border-top: 1.5px solid #2B2129; padding-top: 14px; margin-top: 14px; margin-bottom: 12px;
        }

        .status-waiting { font-size: 0.78rem; font-weight: 600; color: #0b72b9; display: flex; align-items: center; gap: 6px; margin-bottom: 18px; }
        .status-dot { width: 8px; height: 8px; border-radius: 50%; background-color: #0b72b9; display: inline-block; }

        .btn-buy {
            background-color: #ED6B1D;
            color: #ffffff !important;
            font-weight: 800;
            font-size: 1rem;
            border: none;
            border-radius: 8px;
            padding: 12px;
            width: 100%;
            text-align: center;
            text-decoration: none;
            display: block;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }

        .btn-buy:hover {
            background-color: #d95d12;
        }

        .payment-disclaimer {
            font-size: 0.7rem;
            color: #555555;
            line-height: 1.4;
            margin-top: 14px;
            margin-bottom: 0;
        }

        .footer-white-solid {
            background-color: #ffffff !important;
            border-top: 1px solid #ebdcd1;
            padding: 48px 0 24px 0;
            width: 100%;
            margin-top: auto;
        }

        .footer-white-brand {
            font-size: 1.25rem;
            font-weight: 800;
            color: #1A1A1A;
            margin-bottom: 6px;
        }

        .footer-white-desc {
            font-size: 0.85rem;
            color: #3C2A21;
            margin-bottom: 8px;
        }

        .footer-white-contact {
            font-size: 0.85rem;
            color: #1A1A1A;
            margin-bottom: 46px;
        }

        .footer-white-contact strong {
            font-weight: 800;
        }

        .footer-white-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.8rem;
            color: #1A1A1A;
            flex-wrap: wrap;
            gap: 12px;
        }
    </style>

    <!-- Library Pop-Up Midtrans Snap (Sandbox) -->
    <script type="text/javascript"
      src="https://app.sandbox.midtrans.com/snap/snap.js"
      data-client-key="<?= htmlspecialchars($midtransClientKey, ENT_QUOTES, 'UTF-8') ?>"></script>
</head>

<body>

    <svg class="d-none">
        <defs>
            <g id="chk-art-castle">
                <rect width="175" height="98" fill="#241E24" />
                <ellipse cx="87" cy="55" rx="75" ry="25" fill="#433742" opacity="0.5" />
                <polygon points="45,25 35,90 55,90" fill="#151115" />
                <polygon points="87,15 72,95 102,95" fill="#100D10" />
                <polygon points="130,22 120,90 140,90" fill="#151115" />
                <circle cx="87" cy="38" r="4" fill="#C4B5A5" opacity="0.8" />
            </g>
        </defs>
    </svg>

    <!-- Header Navbar Oranye -->
    <nav class="navbar navbar-checkout sticky-top">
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
                        <span class="avatar-circle-header"><?= htmlspecialchars($initials, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="fw-bold fs-6"><?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?></span>
                    </button>

                    <div class="profile-custom-menu" id="profileDropdownMenu">
                        <a href="/creator/profile?id=<?= $_SESSION['public_id'] ?? '' ?>" class="profile-custom-item fw-bold">
                            <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        <a href="/dashboard/ubah-profil" class="profile-custom-item">Edit Profile</a>
                        <a href="/invoice" class="profile-custom-item">Histori Pembelian</a>
                        <a href="/logout" class="profile-custom-item text-danger">Keluar</a>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <main class="flex-grow-1 py-4">
        <div class="container-figma">
            <h1 class="page-title mb-4">Selesaikan Pembayaran</h1>

            <!-- FORM UTAMA CHECKOUT -->
            <form action="/checkout/process" method="POST" id="checkoutForm">
                
                <div class="row g-4 align-items-start">
                    <div class="col-12 col-lg-8">
                        
                        <div class="section-subtitle">Ringkasan Pesanan</div>
                        
                        <div class="order-summary-box">
                            <?php if (empty($checkoutItems)): ?>
                                <div class="p-4 text-center text-muted">
                                    Tidak ada item yang dipilih untuk dibeli.
                                    <br><a href="/cart" class="btn btn-sm btn-outline-secondary mt-3">Kembali ke Keranjang</a>
                                </div>
                            <?php else: ?>
                                <?php foreach ($checkoutItems as $item): ?>
                                    
                                    <input type="hidden" name="asset_ids[]" value="<?= htmlspecialchars($item['id'], ENT_QUOTES, 'UTF-8') ?>">
                                    
                                    <div class="order-summary-item d-flex align-items-center justify-content-between flex-wrap gap-2">
                                        <div class="d-flex align-items-center gap-3">
                                            
                                            <div class="item-thumb-box">
                                                <?php 
                                                    $thumbPath = $item['thumbnail'] ?? '';
                                                    $finalThumbUrl = empty($thumbPath) 
                                                        ? '' 
                                                        : ((strpos($thumbPath, 'http') === 0) ? $thumbPath : $storageBasePath . $thumbPath);
                                                ?>
                                                <?php if ($finalThumbUrl): ?>
                                                    <img src="<?= htmlspecialchars($finalThumbUrl, ENT_QUOTES, 'UTF-8') ?>" 
                                                         style="width: 100%; height: 100%; object-fit: cover;" 
                                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='block';" alt="Thumb">
                                                    <svg style="display: none; width: 100%; height: 100%;" viewBox="0 0 175 98"><use href="#chk-art-castle" /></svg>
                                                <?php else: ?>
                                                    <svg class="w-100 h-100 d-block" viewBox="0 0 175 98"><use href="#chk-art-castle" /></svg>
                                                <?php endif; ?>
                                            </div>

                                            <div>
                                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                                    <span class="item-name"><?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                                    
                                                    <?php 
                                                        $pipelines = explode(',', $item['render_pipeline'] ?? 'URP');
                                                        foreach ($pipelines as $pipe): 
                                                            $p = trim($pipe);
                                                            $cls = 'tag-urp';
                                                            if (stripos($p, 'HDRP') !== false) $cls = 'tag-hdrp';
                                                            if (stripos($p, 'Built') !== false) $cls = 'tag-builtin';
                                                    ?>
                                                        <span class="badge-pipeline-tag <?= $cls ?>"><?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?></span>
                                                    <?php endforeach; ?>
                                                </div>
                                                <p class="item-author">Oleh <?= htmlspecialchars($item['seller_name'] ?? 'Kreator', ENT_QUOTES, 'UTF-8') ?></p>
                                            </div>
                                        </div>
                                        <div class="item-price">Rp<?= number_format($item['price'] ?? 0, 0, ',', '.') ?></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Metode Pembayaran Khusus QRIS Sesuai Figma -->
                        <input type="hidden" name="payment_method" value="qris">
                        <div class="qris-payment-card">
                            <span class="qris-label-text">Bayar dengan</span>
                            
                            <div class="qris-official-badge">                               
                                <span style="font-weight: 900; font-size: 1.15rem; letter-spacing: 0.5px; color: #1A1A1A; font-family: 'Inter', sans-serif;">
                                    QRIS
                                </span>
                                <div class="qris-badge-text">
                                    <span>QR Code Standar</span>
                                    <span>Pembayaran Nasional</span>
                                </div>
                            </div>
                        </div>
                    </div>

                <!-- Kolom Kanan: Rincian Pembayaran Murni Harga Aset -->
                <div class="col-12 col-lg-4">
                    <div class="detail-payment-card">
                        <div class="detail-payment-title">Detail Pembayaran</div>
                            <div class="detail-line">
                                <span>Subtotal Aset</span>
                                <span class="fw-bold text-dark">Rp<?= number_format($subtotal, 0, ',', '.') ?></span>
                            </div>
                            <div class="detail-line">
                                <span>Biaya Layanan</span>
                                <span class="fw-bold text-dark">Rp<?= number_format($subtotal > 0 ? $feeAdmin : 0, 0, ',', '.') ?></span>
                            </div>
                            <div class="detail-line">
                                <span>Diskon</span>
                                <span class="fw-bold text-dark">- Rp0</span>
                            </div>

                            <div class="detail-line-total">
                                <span>Total Bayar</span>
                                <span class="fs-5">Rp<?= number_format($grandTotal, 0, ',', '.') ?></span>
                            </div>

                            <div class="status-waiting">
                                <span class="status-dot"></span>
                                <span>Menunggu Konfirmasi</span>
                            </div>

                            <button type="submit" id="btnSubmitPayment" class="btn-buy" <?= empty($checkoutItems) ? 'disabled' : '' ?>>
                                Lanjutkan Pembayaran
                            </button>

                            <p class="payment-disclaimer">
                                Catatan: Anda akan diarahkan ke gerbang pembayaran aman Midtrans untuk simulasi transfer (Sandbox/Simulasi).
                            </p>
                        </div>
                        <div class="detail-line">
                            <span>Biaya Layanan</span>
                            <span class="fw-bold text-dark" id="calcAdmin">Rp2.500</span>
                        </div>
                        <div class="detail-line">
                            <span id="calcTaxLabel">PPn 12%</span>
                            <span class="fw-bold text-dark" id="calcTaxAmount">Rp0</span>
                        </div>
                        <!-- Daftar Rincian Aset & Harga Dinamis -->
                        <div id="detailItemsList"></div>

                        <div class="detail-line-total">
                            <span>Total Bayar</span>
                            <span class="fs-5" id="calcTotal">Rp0</span>
                        </div>

                        <div class="status-waiting">
                            <span class="status-dot"></span>
                            <span>Menunggu Pembayaran</span>
                        </div>

                        <button type="button" id="btnSubmitPayment" class="btn-buy" onclick="handlePaymentSubmit()">Bayar</button>

                        <p class="payment-disclaimer">
                            Catatan: Anda akan diarahkan ke gerbang pembayaran aman Midtrans untuk simulasi transfer (Sandbox/Simulasi Mode).
                        </p>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <!-- FOOTER SOLID PUTIH PENUH -->
    <footer class="footer-white-solid">
        <div class="container-figma text-center">
            <h5 class="footer-white-brand">IndoFX</h5>
            <p class="footer-white-desc">
                Portal distribusi dan marketplace aset CG &amp; VFX berkualitas tinggi buatan lokal, dioptimalkan sepenuhnya untuk industri game Indonesia.
            </p>
            <div class="footer-white-contact">
                <strong>Kontak dan Email:</strong>
                <span class="ms-3 me-4">08123456xxxx</span>
                <span>helpdesk@indofx.com</span>
            </div>

            <div class="footer-white-bottom">
                <span>&copy; 2026 IndoFX. Hak Cipta Dilindungi Undang-Undang.</span>
                <span>Dibuat dengan bangga untuk Game Developer Indonesia</span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function choosePayment(el) {
            document.querySelectorAll('.payment-row').forEach(r => {
                r.classList.remove('selected');
                const radio = r.querySelector('input[type="radio"]');
                if (radio) radio.checked = false;
            });
            el.classList.add('selected');
            const radio = el.querySelector('input[type="radio"]');
            if (radio) radio.checked = true;
        const userKey = '<?= $userKey ?>';
        const cartStorageKey = 'indofx_cart_' + userKey;
        const directAssetId = '<?= htmlspecialchars((string)$directAssetId, ENT_QUOTES, 'UTF-8') ?>';
        const FEE_CONFIG_KEY = 'indofx_platform_fees';

        const catalogDB = {
            '1': {
                id: '1',
                title: 'Volumetric Rain & Storm URP',
                creator: 'Arga Studio',
                price: 150000,
                art: 'castle',
                pipelines: ['URP', 'HDRP', 'Built-in']
            },
            '2': {
                id: '2',
                title: 'Stylized Toon Water Shader',
                creator: 'Nusantara Digital',
                price: 75000,
                art: 'water',
                pipelines: ['URP', 'Built-in']
            },
            '3': {
                id: '3',
                title: 'Explosion VFX Pack Vol. 1',
                creator: 'Bayu Pratama',
                price: 200000,
                art: 'fire',
                pipelines: ['HDRP']
            },
            '4': {
                id: '4',
                title: 'Lowpoly Indonesian Village Pack',
                creator: 'Citra CG',
                price: 350000,
                art: 'castle',
                pipelines: ['URP', 'HDRP', 'Built-in']
            }
        };

        let activeItems = [];
        let catalogLookupMap = new Map();

        // Ambil Persentase Komisi Platform Dinamis dari Pengaturan Admin (Default 15%)
        function getPlatformCommissionPercent() {
            try {
                const stored = JSON.parse(localStorage.getItem(FEE_CONFIG_KEY));
                if (stored && stored.commission_percent !== undefined) {
                    return Math.max(0, Math.min(100, Number(stored.commission_percent)));
                }
            } catch (e) {}
            return 15;
        }

        function escapeHtml(text) {
            return String(text === null || text === undefined ? '' : text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function updateHeaderCartBadge() {
            const badge = document.getElementById('headerCartBadge');
            if (!badge) return;

            let count = 0;
            try {
                const items = JSON.parse(localStorage.getItem(cartStorageKey)) || [];
                if (Array.isArray(items)) {
                    count = items.length;
                }
            } catch (e) {
                count = 0;
            }

            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : String(count);
                badge.classList.add('show');
            } else {
                badge.textContent = '0';
                badge.classList.remove('show');
            }
        }

        function initCatalogLookup(done) {
            catalogLookupMap.clear();

            function indexList(list) {
                if (!Array.isArray(list)) return;
                list.forEach(entry => {
                    if (!entry) return;
                    const idKey = String(entry.id || '').toLowerCase().trim();
                    const titleKey = String(entry.title || '').toLowerCase().trim();
                    const hasImg = entry.image && typeof entry.image === 'string' &&
                        (entry.image.includes('/') || entry.image.startsWith('data:'));

                    if (idKey) {
                        const existing = catalogLookupMap.get(idKey);
                        if (!existing || (hasImg && !existing.image)) {
                            catalogLookupMap.set(idKey, entry);
                        }
                    }
                    if (titleKey) {
                        const existing = catalogLookupMap.get(titleKey);
                        if (!existing || (hasImg && !existing.image)) {
                            catalogLookupMap.set(titleKey, entry);
                        }
                    }
                });
            }

            Object.keys(localStorage).forEach(k => {
                if (k.startsWith('indofx_seller_assets_')) {
                    try {
                        indexList(JSON.parse(localStorage.getItem(k)) || []);
                    } catch (e) {}
                }
            });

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
                        indexList(payload.data);
                    }
                })
                .catch(() => {})
                .finally(() => {
                    if (typeof done === 'function') done();
                });
        }

        function enrichOrderItem(item) {
            const idKey = String(item.id || '').toLowerCase().trim();
            const titleKey = String(item.title || '').toLowerCase().trim();
            const ref = catalogLookupMap.get(idKey) || catalogLookupMap.get(titleKey) || {};

            const resolvedImage =
                (item.image && typeof item.image === 'string' && (item.image.includes('/') || item.image.startsWith('data:'))) ?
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
                creator: item.creator || item.seller_name || ref.creator || ref.seller_name || 'Arga Studio'
            };
        }

        function loadCheckoutData() {
            const urlParams = new URLSearchParams(window.location.search);
            const paramTitle = urlParams.get('title');
            const paramPrice = urlParams.get('price');
            const paramCreator = urlParams.get('creator');
            const paramPipeline = urlParams.get('pipeline');
            const paramImage = urlParams.get('image');

            if (paramTitle) {
                let cleanPrice = 0;
                if (paramPrice) {
                    cleanPrice = parseFloat(paramPrice.replace(/[^0-9]/g, '')) || 0;
                }
                const pipes = paramPipeline ? [paramPipeline] : ['Built-in'];

                activeItems = [{
                    id: directAssetId || ('asset-' + Date.now()),
                    title: paramTitle,
                    creator: paramCreator || detectCreatorByTitle(paramTitle) || 'Studio Kreator',
                    price: cleanPrice,
                    image: paramImage || '',
                    art: 'castle',
                    pipelines: pipes
                }];
                renderOrderSummary();
                return;
            }

            if (directAssetId) {
                try {
                    const publicCatalog = JSON.parse(localStorage.getItem('indofx_public_catalog')) || [];
                    const found = publicCatalog.find(item => String(item.id) === String(directAssetId));
                    if (found) {
                        let cleanPrice = 0;
                        if (typeof found.price === 'number') {
                            cleanPrice = found.price;
                        } else if (typeof found.price === 'string') {
                            cleanPrice = parseFloat(found.price.replace(/[^0-9]/g, '')) || 0;
                        }

                        activeItems = [{
                            id: found.id,
                            title: found.title,
                            creator: found.creator || found.seller || detectCreatorByTitle(found.title) || 'Studio Kreator',
                            price: cleanPrice,
                            image: found.image || '',
                            art: found.category === 'Shader' ? 'water' : 'castle',
                            pipelines: Array.isArray(found.pipelines) ? found.pipelines : [found.render_pipeline || 'Built-in']
                        }];
                        renderOrderSummary();
                        return;
                    }
                } catch (e) {}

                if (catalogDB[directAssetId]) {
                    activeItems = [catalogDB[directAssetId]];
                    renderOrderSummary();
                    return;
                }
            }

            try {
                activeItems = JSON.parse(sessionStorage.getItem('indofx_checkout_items')) || [];
            } catch (e) {
                activeItems = [];
            }

            if (activeItems.length === 0) {
                activeItems = [catalogDB['1']];
            }

            renderOrderSummary();
        }

        function detectCreatorByTitle(title) {
            let foundOwner = '';
            Object.keys(localStorage).forEach(k => {
                if (k.startsWith('indofx_seller_assets_')) {
                    try {
                        const items = JSON.parse(localStorage.getItem(k)) || [];
                        const matched = items.find(it => it.title === title);
                        if (matched) {
                            const suffix = k.replace('indofx_seller_assets_', '');
                            const prof = JSON.parse(localStorage.getItem('indofx_seller_profile_' + suffix) || '{}');
                            foundOwner = prof.store_name || suffix;
                        }
                    } catch (e) {}
                }
            });
            return foundOwner;
        }

        function renderOrderSummary() {
            const container = document.getElementById('orderSummaryContainer');
            const detailItemsList = document.getElementById('detailItemsList');
            let totalBayar = 0;

            const enrichedItems = activeItems.map(enrichOrderItem);

            container.innerHTML = enrichedItems.map(item => {
                const price = parseFloat(item.price) || 0;
                totalBayar += price;

                const hasRealImage = item.image && typeof item.image === 'string' &&
                    (item.image.includes('/') || item.image.startsWith('data:'));

                const artSvg = item.art ? ('chk-art-' + item.art) : 'chk-art-castle';
                const thumbMediaHtml = hasRealImage ?
                    `<img src="${escapeHtml(item.image)}" alt="${escapeHtml(item.title)}" loading="lazy">` :
                    `<svg viewBox="0 0 175 98"><use href="#${artSvg}" /></svg>`;

                const pipelines = Array.isArray(item.pipelines) ? item.pipelines : ['URP', 'HDRP', 'Built-in'];

                const badgeHtml = pipelines.map(p => {
                    let cls = 'tag-urp';
                    if (String(p).toLowerCase().includes('hdrp')) cls = 'tag-hdrp';
                    if (String(p).toLowerCase().includes('built')) cls = 'tag-builtin';
                    return `<span class="badge-pipeline-tag ${cls}">${escapeHtml(p)}</span>`;
                }).join(' ');

                return `
                    <div class="order-summary-item d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <div class="item-thumb-box">
                                ${thumbMediaHtml}
                            </div>
                            <div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="item-name">${escapeHtml(item.title)}</span>
                                    ${badgeHtml}
                                </div>
                                <p class="item-author">Oleh ${escapeHtml(item.creator || 'Arga Studio')}</p>
                            </div>
                        </div>
                        <div class="item-price">Rp${price.toLocaleString('id-ID')}</div>
                    </div>
                `;
            }).join('');

            // Render Detail Pembayaran Kanan Sesuai Desain Figma (Daftar Aset & Harga Murni)
            detailItemsList.innerHTML = enrichedItems.map(item => {
                const price = parseFloat(item.price) || 0;
                return `
                    <div class="detail-line">
                        <span class="text-truncate" style="max-width: 65%;">${escapeHtml(item.title)}</span>
                        <span class="fw-bold text-dark text-nowrap">Rp${price.toLocaleString('id-ID')}</span>
                    </div>
                `;
            }).join('');

            document.getElementById('calcTotal').innerText = 'Rp' + totalBayar.toLocaleString('id-ID');
        }

        function handlePaymentSubmit() {
            const btn = document.getElementById('btnSubmitPayment');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses QRIS...';

            const finalizedItems = activeItems.map(enrichOrderItem);
            const commPercent = getPlatformCommissionPercent();

            setTimeout(() => {
                // 1. Simpan ke Library Pengguna
                try {
                    const libKey = 'indofx_library_' + userKey;
                    let currentLibrary = [];
                    try {
                        currentLibrary = JSON.parse(localStorage.getItem(libKey)) || [];
                    } catch (e) {
                        currentLibrary = [];
                    }

                    finalizedItems.forEach(item => {
                        const exists = currentLibrary.some(l => String(l.id) === String(item.id) || l.title === item.title);
                        if (!exists) {
                            const safeImage = (item.image && !String(item.image).startsWith('data:')) ? item.image : '';
                            currentLibrary.unshift({
                                id: item.id,
                                title: item.title,
                                creator: item.creator,
                                type: 'Berbayar',
                                date: '<?= date("d M Y") ?>',
                                pipelines: item.pipelines || ['URP', 'HDRP', 'Built-in'],
                                image: safeImage,
                                art: item.art || 'castle'
                            });
                        }
                    });
                    localStorage.setItem(libKey, JSON.stringify(currentLibrary));
                } catch (e) {
                    console.warn('Peringatan penyimpanan library:', e);
                }

                // 2. Buat Nomor Invoice & Simpan Histori Transaksi Pembeli
                const now = new Date();
                const randNum = Math.floor(1000 + Math.random() * 9000);
                const yyyy = now.getFullYear();
                const mm = String(now.getMonth() + 1).padStart(2, '0');
                const dd = String(now.getDate()).padStart(2, '0');
                const invoiceNo = `INV-${yyyy}${mm}${dd}-${randNum}`;

                const paymentMethodLabel = 'QRIS';
                const totalAssetPrice = finalizedItems.reduce((acc, curr) => acc + (parseFloat(curr.price) || 0), 0);
                const totalPlatformFee = Math.round(totalAssetPrice * (commPercent / 100));
                const totalSellerNet = Math.max(0, totalAssetPrice - totalPlatformFee);

                const monthsIndoShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                const monthsIndo = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                const fullDateStr = `${now.getDate()} ${monthsIndo[now.getMonth()]} ${yyyy}, ${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')} WIB`;
                const shortDateStr = `${now.getDate()} ${monthsIndoShort[now.getMonth()]} ${yyyy}, ${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
                const rawDateStr = `${yyyy}-${mm}-${dd}`;

                try {
                    const txKey = 'indofx_transactions_' + userKey;
                    let transactions = [];
                    try {
                        transactions = JSON.parse(localStorage.getItem(txKey)) || [];
                    } catch (e) {
                        transactions = [];
                    }

                    const newTransaction = {
                        invoice_no: invoiceNo,
                        full_date: fullDateStr,
                        short_date: shortDateStr,
                        buyer_name: '<?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>',
                        buyer_email: '<?= htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8') ?>',
                        payment_method: paymentMethodLabel,
                        status: 'Berhasil',
                        items: finalizedItems.map(i => {
                            const itemGross = parseFloat(i.price) || 0;
                            const itemFee = Math.round(itemGross * (commPercent / 100));
                            return {
                                id: i.id,
                                title: i.title,
                                creator: i.creator,
                                price: itemGross,
                                commission_percent: commPercent,
                                platform_fee: itemFee,
                                seller_net: Math.max(0, itemGross - itemFee)
                            };
                        }),
                        subtotal: totalAssetPrice,
                        fee: 0,
                        commission_percent: commPercent,
                        platform_fee: totalPlatformFee,
                        seller_net: totalSellerNet,
                        total: totalAssetPrice
                    };

                    transactions.unshift(newTransaction);
                    localStorage.setItem(txKey, JSON.stringify(transactions));
                } catch (e) {
                    console.warn('Peringatan penyimpanan transaksi:', e);
                }

                // 3. Catat Penjualan ke Dashboard Kreator (Mencatat Harga Gross, Potongan Komisi, & Pendapatan Bersih Penjual)
                finalizedItems.forEach(item => {
                    const priceVal = parseFloat(item.price) || 0;
                    const itemCommissionCut = Math.round(priceVal * (commPercent / 100));
                    const itemNetIncome = Math.max(0, priceVal - itemCommissionCut);

                    const saleRecord = {
                        invoice_no: invoiceNo,
                        asset_id: item.id,
                        asset_title: item.title,
                        price: priceVal,
                        commission_percent: commPercent,
                        platform_fee: itemCommissionCut,
                        net_income: itemNetIncome,
                        payment_method: paymentMethodLabel,
                        date: shortDateStr,
                        date_raw: rawDateStr,
                        status: 'Settlement',
                        buyer_name: '<?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>'
                    };

                    let targetKeys = new Set();
                    if (item.creator) {
                        targetKeys.add('indofx_seller_sales_' + item.creator.toLowerCase().replace(/[^a-z0-9]/g, ''));
                        targetKeys.add('indofx_seller_sales_' + item.creator.trim());
                    }

                    Object.keys(localStorage).forEach(key => {
                        if (key.startsWith('indofx_seller_assets_')) {
                            try {
                                let sAssets = JSON.parse(localStorage.getItem(key)) || [];
                                const hasAsset = sAssets.some(sa => String(sa.id) === String(item.id) || sa.title === item.title);
                                if (hasAsset) {
                                    const sellerSuffix = key.replace('indofx_seller_assets_', '');
                                    targetKeys.add('indofx_seller_sales_' + sellerSuffix);
                                    targetKeys.add('indofx_seller_sales_' + sellerSuffix.toLowerCase().replace(/[^a-z0-9]/g, ''));

                                    const rawProf = localStorage.getItem('indofx_seller_profile_' + sellerSuffix);
                                    if (rawProf) {
                                        const p = JSON.parse(rawProf);
                                        if (p.store_name) {
                                            targetKeys.add('indofx_seller_sales_' + p.store_name.toLowerCase().replace(/[^a-z0-9]/g, ''));
                                            targetKeys.add('indofx_seller_sales_' + p.store_name.trim());
                                        }
                                    }

                                    sAssets = sAssets.map(sa => {
                                        if (String(sa.id) === String(item.id) || sa.title === item.title) {
                                            const currentCount = parseInt(String(sa.downloads || '0').replace(/[^0-9]/g, ''), 10) || 0;
                                            sa.downloads = (currentCount + 1) + 'x Terjual';
                                        }
                                        return sa;
                                    });
                                    localStorage.setItem(key, JSON.stringify(sAssets));
                                }
                            } catch (e) {}
                        }
                    });

                    targetKeys.forEach(tKey => {
                        try {
                            let sales = JSON.parse(localStorage.getItem(tKey)) || [];
                            const exists = sales.some(s => s.invoice_no === invoiceNo && s.asset_title === item.title);
                            if (!exists) {
                                sales.unshift(saleRecord);
                                localStorage.setItem(tKey, JSON.stringify(sales));
                            }
                        } catch (e) {}
                    });
                });

                // 4. Hapus Item yang Sudah Dibeli dari Keranjang & Update Badge
                try {
                    let currentCart = JSON.parse(localStorage.getItem(cartStorageKey)) || [];
                    const boughtIds = finalizedItems.map(i => String(i.id));
                    currentCart = currentCart.filter(c => !boughtIds.includes(String(c.id)));
                    localStorage.setItem(cartStorageKey, JSON.stringify(currentCart));
                    updateHeaderCartBadge();
                } catch (e) {}

                sessionStorage.removeItem('indofx_checkout_items');
                window.location.href = '/invoice';
            }, 700);
        }

        document.addEventListener('DOMContentLoaded', function() {
            const form = document.getElementById('checkoutForm');
            const btnSubmit = document.getElementById('btnSubmitPayment');
            
            if (form && btnSubmit) {
                form.addEventListener('submit', function(e) {
                    // Mencegah form memuat ulang halaman secara tradisional
                    e.preventDefault(); 
                    
                    btnSubmit.disabled = true;
                    btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses ke Midtrans...';

                    // Mengambil data form (termasuk array ID aset)
                    const formData = new FormData(form);
                    
                    // Mengirimkan permintaan via AJAX (Fetch API) ke Controller PHP
                    fetch('/checkout/process', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        // Jika Controller PHP sukses mengembalikan Snap Token
                        if (data.token) {
                            // Memicu Pop-Up Midtrans Snap
                            window.snap.pay(data.token, {
                                onSuccess: function(result){
                                    // Arahkan ke halaman histori invoice (bisa disesuaikan nanti)
                                    window.location.href = "/invoice?order_id=" + result.order_id;
                                },
                                onPending: function(result){
                                    alert("Menunggu pembayaran Anda diselesaikan!");
                                },
                                onError: function(result){
                                    alert("Pembayaran gagal!");
                                    btnSubmit.disabled = false;
                                    btnSubmit.innerText = 'Lanjutkan Pembayaran';
                                },
                                onClose: function(){
                                    btnSubmit.disabled = false;
                                    btnSubmit.innerText = 'Lanjutkan Pembayaran';
                                }
                            });
                        } else {
                            // Menangkap error dari Controller (misal: Keranjang kosong)
                            alert("Error: " + (data.error || "Gagal memproses pembayaran."));
                            btnSubmit.disabled = false;
                            btnSubmit.innerText = 'Lanjutkan Pembayaran';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert("Terjadi kesalahan jaringan.");
                        btnSubmit.disabled = false;
                        btnSubmit.innerText = 'Lanjutkan Pembayaran';
                    });
                });
            }
            window.addEventListener('storage', function(e) {
                if (e.key === cartStorageKey) {
                    updateHeaderCartBadge();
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