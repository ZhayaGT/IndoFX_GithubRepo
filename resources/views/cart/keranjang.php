<?php
// 1. Validasi Sesi Pengguna
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

// 2. Muat Helper Format & URL Gambar Supabase
if (!function_exists('asset_image_url')) {
    $helperPath = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 3)) . '/app/Helpers/format.php';
    if (file_exists($helperPath)) {
        require_once $helperPath;
    }
}

// 3. Data Keranjang dari CartController
$cartData    = $cartItems ?? [];
$cartCount   = count($cartData);
$isCartEmpty = empty($cartData);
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

        .badge-hdrp { background-color: #4f378b; }
        .badge-urp { background-color: #a3161c; }
        .badge-builtin { background-color: #0088ff; }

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
            text-decoration: none;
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

        /* Pagination Keranjang */
        .cart-pagination-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 18px;
            padding-top: 14px;
            border-top: 1px solid #E5D6CA;
        }

        .cart-pagination-info {
            font-size: 0.84rem;
            color: #7A685D;
            font-weight: 500;
        }

        .cart-pagination-controls {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .cart-page-btn {
            min-width: 36px;
            height: 36px;
            padding: 0 11px;
            border-radius: 7px;
            border: 1.2px solid #D9C8BC;
            background-color: #ffffff;
            color: #3C2A21;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .cart-page-btn:hover:not(:disabled):not(.active) {
            border-color: #ED6B1D;
            color: #ED6B1D;
            background-color: #FFF8F3;
        }

        .cart-page-btn.active {
            background-color: #ED6B1D;
            border-color: #ED6B1D;
            color: #ffffff;
            font-weight: 700;
        }

        .cart-page-btn:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        .cart-page-ellipsis {
            padding: 0 4px;
            font-size: 0.85rem;
            color: #8C7B70;
            user-select: none;
        }

        @media (max-width: 767.98px) {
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

            .cart-pagination-bar {
                justify-content: center;
                text-align: center;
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
           MODAL KONFIRMASI HAPUS SESUAI FIGMA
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
            font-size: 0.86rem;
        }

        .delete-modal-actions {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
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
        }
    </style>
</head>

<body>
    <!-- SVG Fallback untuk Gambar yang Gagal Dimuat -->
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
        </defs>
    </svg>

    <!-- Header Navbar Oranye -->
    <nav class="navbar navbar-orange sticky-top">
        <div class="navbar-figma-container">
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

            <div class="d-flex align-items-center">
                <?php
                $authPartial = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 3)) . '/resources/views/partials/navbar-auth.php';
                if (file_exists($authPartial)) {
                    require $authPartial;
                } else {
                    echo '<a href="/login" class="btn btn-nav-login">Masuk</a>';
                }
                ?>
            </div>
        </div>
    </nav>

    <!-- Konten Utama Keranjang -->
    <main class="flex-grow-1 py-5">
        <div class="container-figma" id="cartTopAnchor">
            <div class="mb-4">
                <h1 class="cart-page-title mb-0">Keranjang</h1>
                <p class="cart-page-sub mb-0">Semua aset visual Unity yang Anda Ingin Beli</p>
            </div>

            <?php if (!empty($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger py-2 small mb-3" role="alert">
                    <?= htmlspecialchars((string) $_SESSION['error_msg'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['error_msg']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['success_msg'])): ?>
                <div class="alert alert-success py-2 small mb-3" role="alert">
                    <?= htmlspecialchars((string) $_SESSION['success_msg'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['success_msg']); ?>
            <?php endif; ?>

            <!-- Form kirim Array ID yang dicentang ke endpoint Checkout -->
            <form action="/checkout" method="POST" id="cartForm">
                <div id="cartListContainer">
                    <?php if ($isCartEmpty): ?>
                        <div class="empty-cart-card">
                            <i class="bi bi-cart-x text-dark fs-1 mb-2"></i>
                            <h5 class="fw-bold text-dark mb-1">Keranjang Belanja Anda Kosong</h5>
                            <p class="text-muted small m-0 mb-3">Temukan aset visual pilihan untuk game Anda di Katalog</p>
                            <a href="/catalog/explore" class="btn btn-hero-orange">Jelajahi Aset</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($cartData as $item): ?>
                            <?php
                            $itemId        = (int) ($item['id'] ?? 0);
                            $itemPublicId  = (string) ($item['public_id'] ?? '');
                            $detailUrl     = '/asset/detail?id=' . urlencode($itemPublicId);
                            $thumbPath     = trim((string) ($item['thumbnail'] ?? ''));
                            $finalThumbUrl = $thumbPath === ''
                                ? ''
                                : (function_exists('asset_image_url') ? asset_image_url($thumbPath)['src'] : $thumbPath);
                            $addedDate     = date('d M Y', strtotime((string) ($item['added_at'] ?? 'now')));
                            ?>
                            <div class="cart-item-card" id="cart-item-<?= $itemId ?>">
                                <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="cart-item-thumb">
                                    <?php if ($finalThumbUrl !== ''): ?>
                                        <img src="<?= htmlspecialchars($finalThumbUrl, ENT_QUOTES, 'UTF-8') ?>"
                                             decoding="async"
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                                             alt="<?= htmlspecialchars((string) ($item['title'] ?? 'Thumbnail'), ENT_QUOTES, 'UTF-8') ?>">
                                        <svg style="display: none; width: 100%; height: 100%;" viewBox="0 0 175 98"><use href="#cart-art-castle" /></svg>
                                    <?php else: ?>
                                        <svg class="w-100 h-100 d-block" viewBox="0 0 175 98"><use href="#cart-art-castle" /></svg>
                                    <?php endif; ?>
                                </a>

                                <div class="cart-item-content">
                                    <div class="cart-status-line">
                                        <span class="cart-status-badge">DIBELI</span>
                                        <span class="text-muted ms-2">
                                            Perolehan: <?= htmlspecialchars($addedDate, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </div>

                                    <div class="d-flex align-items-center flex-wrap gap-2 mb-1">
                                        <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="cart-asset-title m-0">
                                            <?= htmlspecialchars((string) ($item['title'] ?? 'Aset Unity'), ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                        <div class="d-flex gap-1 flex-wrap">
                                            <?php
                                            $pipelines = array_filter(array_map('trim', explode(',', (string) ($item['render_pipeline'] ?? 'URP'))));
                                            foreach ($pipelines as $p):
                                                $cls = 'badge-urp';
                                                if (stripos($p, 'HDRP') !== false) $cls = 'badge-hdrp';
                                                if (stripos($p, 'Built') !== false) $cls = 'badge-builtin';
                                            ?>
                                                <span class="badge-tag-custom <?= $cls ?>"><?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <p class="cart-asset-creator m-0">
                                        Oleh <?= htmlspecialchars((string) ($item['seller_name'] ?? 'Kreator IndoFX'), ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                </div>

                                <div class="d-flex align-items-center gap-3 cart-item-actions">
                                    <input type="checkbox" name="selected_items[]" class="cart-checkbox" checked value="<?= $itemId ?>" aria-label="Pilih aset">
                                    <button type="button" class="btn-cart-delete" onclick="openDeleteModal(<?= $itemId ?>)">
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <?php if (!$isCartEmpty): ?>
                    <div id="cartPaginationContainer"></div>
                    <div id="cartFooterArea" class="d-flex justify-content-end align-items-center mt-4">
                        <button type="submit" class="btn-cart-checkout">Checkout</button>
                    </div>
                <?php endif; ?>
            </form>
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

                <form action="/cart/remove" method="POST" class="delete-modal-actions w-100">
                    <input type="hidden" name="asset_id" id="deleteTargetId" value="">
                    <button type="button" class="btn-cancel-delete" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn-confirm-delete">
                        <i class="bi bi-trash3"></i>
                        <span>Ya, Hapus</span>
                    </button>
                </form>
            </div>
        </div>
    </div>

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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/assets/js/navbar-auth.js"></script>
    <script>
        let deleteModalInstance = null;
        const CART_PER_PAGE = 5;
        let currentCartPage = 1;

        function openDeleteModal(assetId) {
            document.getElementById('deleteTargetId').value = String(assetId);
            const modalEl = document.getElementById('deleteConfirmModal');
            if (!deleteModalInstance) {
                deleteModalInstance = new bootstrap.Modal(modalEl);
            }
            deleteModalInstance.show();
        }

        function buildCartPageNumbers(currentPage, totalPages) {
            const pages = [];
            if (totalPages <= 7) {
                for (let i = 1; i <= totalPages; i++) pages.push(i);
                return pages;
            }

            pages.push(1);
            if (currentPage > 3) pages.push('...');

            const start = Math.max(2, currentPage - 1);
            const end = Math.min(totalPages - 1, currentPage + 1);
            for (let i = start; i <= end; i++) pages.push(i);

            if (currentPage < totalPages - 2) pages.push('...');
            pages.push(totalPages);
            return pages;
        }

        function renderCartPagination(page, shouldScroll = false) {
            const cards = Array.from(document.querySelectorAll('#cartListContainer .cart-item-card'));
            const paginationContainer = document.getElementById('cartPaginationContainer');
            const totalItems = cards.length;

            if (totalItems === 0 || !paginationContainer) return;

            const totalPages = Math.max(1, Math.ceil(totalItems / CART_PER_PAGE));
            currentCartPage = Math.min(Math.max(1, page), totalPages);

            const startIdx = (currentCartPage - 1) * CART_PER_PAGE;
            const endIdx = Math.min(startIdx + CART_PER_PAGE, totalItems);

            cards.forEach((card, idx) => {
                card.style.display = (idx >= startIdx && idx < endIdx) ? 'flex' : 'none';
            });

            if (totalPages <= 1) {
                paginationContainer.innerHTML = `
                    <div class="cart-pagination-bar">
                        <span class="cart-pagination-info">Menampilkan ${startIdx + 1}–${endIdx} dari ${totalItems} aset</span>
                    </div>
                `;
            } else {
                const pageNumbers = buildCartPageNumbers(currentCartPage, totalPages);
                const pageButtonsHtml = pageNumbers.map(p => {
                    if (p === '...') {
                        return `<span class="cart-page-ellipsis">...</span>`;
                    }
                    const activeCls = p === currentCartPage ? 'active' : '';
                    return `<button type="button" class="cart-page-btn ${activeCls}" onclick="renderCartPagination(${p}, true)">${p}</button>`;
                }).join('');

                paginationContainer.innerHTML = `
                    <div class="cart-pagination-bar">
                        <span class="cart-pagination-info">Menampilkan ${startIdx + 1}–${endIdx} dari ${totalItems} aset</span>
                        <div class="cart-pagination-controls" aria-label="Navigasi Halaman Keranjang">
                            <button type="button" class="cart-page-btn" ${currentCartPage === 1 ? 'disabled' : ''} onclick="renderCartPagination(${currentCartPage - 1}, true)" title="Sebelumnya">
                                <i class="bi bi-chevron-left"></i>
                            </button>
                            ${pageButtonsHtml}
                            <button type="button" class="cart-page-btn" ${currentCartPage === totalPages ? 'disabled' : ''} onclick="renderCartPagination(${currentCartPage + 1}, true)" title="Berikutnya">
                                <i class="bi bi-chevron-right"></i>
                            </button>
                        </div>
                    </div>
                `;
            }

            if (shouldScroll) {
                const anchor = document.getElementById('cartTopAnchor');
                if (anchor) {
                    const topPos = anchor.getBoundingClientRect().top + window.scrollY - 90;
                    window.scrollTo({ top: Math.max(0, topPos), behavior: 'smooth' });
                }
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            renderCartPagination(1, false);

            const cartForm = document.getElementById('cartForm');
            if (cartForm) {
                cartForm.addEventListener('submit', function(e) {
                    const checkedBoxes = document.querySelectorAll('.cart-checkbox:checked');
                    if (checkedBoxes.length === 0) {
                        e.preventDefault();
                        alert('Silakan pilih minimal satu aset yang ingin dibeli (centang kotak).');
                    }
                });
            }
        });
    </script>
</body>

</html>