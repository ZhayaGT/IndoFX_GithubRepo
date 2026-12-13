<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IndoFX - Marketplace Aset Unity CG &amp; VFX</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- CSS Utama IndoFX -->
    <link rel="stylesheet" href="/assets/css/style.css">
</head>

<body>
    <!-- 1. Header Navbar Oranye (Figma Layout: Logo Kiri, Search Tengah, Aksi Kanan) -->
    <nav class="navbar navbar-orange sticky-top">
        <div class="navbar-figma-container">
            <!-- Sisi Kiri: Logo & Nama IndoFX -->
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2L20.66 7V17L12 22L3.34 17V7L12 2Z" fill="#ED6B1D" stroke="#1A1A1A" stroke-width="1.8" stroke-linejoin="round" />
                    <path d="M12 2L20.66 7L12 12L3.34 7L12 2Z" fill="#FDBA74" stroke="#1A1A1A" stroke-width="1.5" stroke-linejoin="round" />
                    <path d="M12 12V22" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L20.66 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L3.34 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 4.5L16.5 7L12 9.5L7.5 7L12 4.5Z" fill="#FED7AA" stroke="#1A1A1A" stroke-width="1" stroke-linejoin="round" />
                </svg>
                <span class="brand-text">IndoFX</span>
            </a>

            <?php
                $searchPartial = BASE_PATH . '/resources/views/partials/navbar-search.php';
                if (file_exists($searchPartial)) {
                    require $searchPartial;
                }
            ?>

            <!-- Sisi Kanan: Auth Group -->
            <div class="d-flex align-items-center">
                <?php
                $authPartial = BASE_PATH . '/resources/views/partials/navbar-auth.php';
                if (file_exists($authPartial)) {
                    require $authPartial;
                } else {
                    echo '<a href="/login" class="btn btn-nav-login">Masuk</a>';
                }
                ?>
            </div>
        </div>
    </nav>

    <!-- 2. Hero Section Putih -->
    <section class="hero-section" id="beranda">
        <div class="container-figma">
            <div class="row align-items-center g-4">

                <div class="col-lg-6 pe-lg-4">
                    <h1 class="hero-title mb-3">
                        <span class="text-nowrap">Marketplace Aset Unity CG &amp;</span><br>
                        VFX untuk Developer<br>
                        Indonesia
                    </h1>
                    <p class="hero-desc mb-4">
                        Percepat pengembangan game Anda dengan aset visual lokal berkualitas tinggi. Dukungan pembayaran lokal (QRIS) serta dokumentasi lengkap dalam Bahasa Indonesia.
                    </p>
                    <div class="d-flex flex-wrap gap-3">
                        <a href="#katalog" class="btn btn-hero-orange">Jelajahi Katalog</a>
                    </div>
                </div>

                <div class="col-lg-6">
                    <div class="hero-image-wrapper w-100" style="max-width: 100%; aspect-ratio: 16 / 9; overflow: hidden; border-radius: 12px;">
                        <img src="/assets/images/hero-castle.jpeg"
                            alt="Ilustrasi Kastil IndoFX"
                            class="w-100 h-100 d-block"
                            style="object-fit: cover; object-position: center;"
                            onerror="if(!this.dataset.triedPng){this.dataset.triedPng=1;this.src='/assets/images/hero-castle.png';}else if(!this.dataset.triedWebp){this.dataset.triedWebp=1;this.src='/assets/images/hero-castle.webp';}">
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- 3. Content Body (Warm Cream) -->
    <main class="content-body-wrapper">
        <div class="container-figma">

            <!-- Kategori -->
            <section class="category-section text-center">
                <h3 class="section-heading-center mb-1">Telusuri Berdasarkan Kategori</h3>
                <p class="section-sub-center mb-4">Temukan spesifikasi aset yang tepat untuk game engine Anda</p>
                <div class="d-flex justify-content-center gap-3 mb-4 flex-wrap">
                    <?php if (!empty($categories) && is_array($categories)): ?>
                        <?php foreach ($categories as $cat): ?>
                            <?php
                            $catSlug = trim((string) ($cat['slug'] ?? ''));
                            $catName = trim((string) ($cat['name'] ?? $catSlug));
                            if ($catSlug === '') {
                                continue;
                            }
                            ?>
                            <a href="/catalog/explore?category[]=<?= urlencode($catSlug) ?>" class="btn category-pill">
                                <?= htmlspecialchars($catName, ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <a href="/catalog/explore?is_free=1" class="btn category-pill">Gratis</a>
                </div>
            </section>

            <!-- Aset Terbaru -->
            <section class="catalog-block mb-5" id="katalog">
                <div class="d-flex justify-content-between align-items-end mb-3">
                    <div>
                        <h4 class="catalog-heading mb-1">Aset CG &amp; VFX Terbaru</h4>
                        <p class="catalog-subheading m-0">Aset terbaru yang diunggah oleh kreator game berbakat Indonesia</p>
                    </div>
                    <a href="/catalog/explore?sort=terbaru" class="catalog-side-link">Selengkapnya</a>
                </div>

                <div class="row g-3">
                    <?php foreach ($latestAssets as $asset): ?>
                        <div class="col-12 col-sm-6 col-lg-3"> 
                            <div class="asset-card-figma h-100 d-flex flex-column">
                                
                                <!-- 1. Perbaikan URL Gambar & htmlspecialchars -->
                                <a href="/asset/detail?id=<?= urlencode((string) ($asset['public_id'] ?? '')) ?>" class="asset-thumb-wrapper d-block">
                                    <?php $img = asset_image_url($asset['thumbnail'] ?? ($asset['thumbnail_path'] ?? '')); ?>
                                    <img src="<?= htmlspecialchars($img['src'], ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars((string) ($asset['title'] ?? 'Aset IndoFX'), ENT_QUOTES, 'UTF-8') ?>"
                                        fetchpriority="high"
                                        decoding="async"
                                        style="width: 100%; height: 175px; aspect-ratio: 16 / 10; object-fit: cover;">
                                </a>

                                <div class="asset-card-body d-flex flex-column justify-content-between flex-grow-1">
                                    <div>
                                        <!-- 2. Nama Kreator Dinamis -->
                                        <a href="/creator/profile?id=<?= htmlspecialchars($asset['seller_public_id'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="text-decoration-none text-muted small seller-link-hover">
                                            <?= htmlspecialchars($asset['seller_name'] ?? 'Kreator', ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                        
                                        <a href="/asset/detail?id=<?= $asset['public_id'] ?>" class="text-decoration-none d-block">
                                            <h6 class="asset-name"><?= htmlspecialchars($asset['title'] ?? '') ?></h6>
                                        </a>

                                        <!-- 3. Badge Pipeline Dinamis -->
                                        <div class="d-flex gap-1 mb-2 flex-wrap">
                                            <?php 
                                            $pipeline = $asset['render_pipeline'] ?? '';
                                            
                                            // Perhatikan penambahan kata -pipeline- pada nama class
                                            if (stripos($pipeline, 'Built-in') !== false) {
                                                echo '<span class="badge-pipeline badge-pipeline-builtin">Built-In</span> ';
                                            }
                                            if (stripos($pipeline, 'URP') !== false) {
                                                echo '<span class="badge-pipeline badge-pipeline-urp">URP</span> ';
                                            }
                                            if (stripos($pipeline, 'HDRP') !== false) {
                                                echo '<span class="badge-pipeline badge-pipeline-hdrp">HDRP</span> ';
                                            }
                                            if (stripos($pipeline, 'Any') !== false) {
                                                echo '<span class="badge-pipeline bg-secondary text-white border-0 px-2 rounded-1" style="font-size: 0.75rem;">Any</span>';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                    
                                    <!-- 4. Format Harga Dinamis (Mencegah "Rp0") -->
                                    <div class="d-flex justify-content-between align-items-center pt-1">
                                        <span class="asset-price">
                                            <?= (!isset($asset['price']) || $asset['price'] == 0) ? 'Gratis' : 'Rp' . number_format($asset['price'], 0, ',', '.') ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Aset Gratis Unggulan -->
            <section class="catalog-block mb-4">
                <div class="d-flex justify-content-between align-items-end mb-3">
                    <div>
                        <h4 class="catalog-heading mb-1">Aset Gratis Unggulan</h4>
                        <p class="catalog-subheading m-0">Mulai kembangkan prototype game Anda tanpa biaya</p>
                    </div>
                    <a href="/catalog/explore?price_filter_radio=free" class="catalog-side-link">Selengkapnya</a>
                </div>

                <div class="row g-3">
                    <?php foreach ($freeAssets as $asset): ?>
                        <div class="col-12 col-sm-6 col-lg-3"> 
                            <div class="asset-card-figma h-100 d-flex flex-column">
                                
                                <!-- 1. Perbaikan URL Gambar & htmlspecialchars -->
                                <a href="/asset/detail?id=<?= urlencode((string) ($asset['public_id'] ?? '')) ?>" class="asset-thumb-wrapper d-block">
                                    <?php $img = asset_image_url($asset['thumbnail'] ?? ($asset['thumbnail_path'] ?? '')); ?>
                                    <img src="<?= htmlspecialchars($img['src'], ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars((string) ($asset['title'] ?? 'Aset IndoFX'), ENT_QUOTES, 'UTF-8') ?>"
                                        loading="lazy"
                                        decoding="async"
                                        style="width: 100%; height: 175px; aspect-ratio: 16 / 10; object-fit: cover;">
                                </a>
                                
                                <div class="asset-card-body d-flex flex-column justify-content-between flex-grow-1">
                                    <div>
                                        <!-- 2. Nama Kreator Dinamis -->
                                        <a href="/creator/profile?id=<?= htmlspecialchars($asset['seller_public_id'] ?? '', ENT_QUOTES, 'UTF-8') ?>" class="text-decoration-none text-muted small seller-link-hover">
                                            <?= htmlspecialchars($asset['seller_name'] ?? 'Kreator', ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                        
                                        <a href="/asset/detail?id=<?= $asset['public_id'] ?>" class="text-decoration-none d-block">
                                            <h6 class="asset-name"><?= htmlspecialchars($asset['title'] ?? '') ?></h6>
                                        </a>
                                        
                                        <!-- 3. Badge Pipeline Dinamis -->
                                        <div class="d-flex gap-1 mb-2 flex-wrap">
                                            <?php 
                                            $pipeline = $asset['render_pipeline'] ?? '';
                                            
                                            // Perhatikan penambahan kata -pipeline- pada nama class
                                            if (stripos($pipeline, 'Built-in') !== false) {
                                                echo '<span class="badge-pipeline badge-pipeline-builtin">Built-In</span> ';
                                            }
                                            if (stripos($pipeline, 'URP') !== false) {
                                                echo '<span class="badge-pipeline badge-pipeline-urp">URP</span> ';
                                            }
                                            if (stripos($pipeline, 'HDRP') !== false) {
                                                echo '<span class="badge-pipeline badge-pipeline-hdrp">HDRP</span> ';
                                            }
                                            if (stripos($pipeline, 'Any') !== false) {
                                                echo '<span class="badge-pipeline bg-secondary text-white border-0 px-2 rounded-1" style="font-size: 0.75rem;">Any</span>';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                    
                                    <!-- 4. Format Harga Dinamis (Mencegah "Rp0") -->
                                    <div class="d-flex justify-content-between align-items-center pt-1">
                                        <span class="asset-price">
                                            <?= (!isset($asset['price']) || $asset['price'] == 0) ? 'Gratis' : 'Rp' . number_format($asset['price'], 0, ',', '.') ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

        </div>
    </main>

    <footer class="footer-main">
        <div class="container-figma">
            <div class="footer-center-content">
                <h5 class="footer-brand-title-center">IndoFX</h5>
                <p class="footer-brand-desc-center">
                    Portal distribusi dan marketplace aset CG &amp; VFX berkualitas tinggi buatan lokal, dioptimalkan sepenuhnya untuk industri game Indonesia.
                </p>
                <!-- Baris Kontak dan Email sesuai desain baru -->
                <div style="font-size: 0.85rem; color: #1a1a1a; margin-top: 10px;">
                    <strong style="font-weight: 800;">Kontak dan Email:</strong>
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

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/assets/js/navbar-auth.js"></script>
    <!-- Katalog dari data dummy -->
    <!-- <script src="/assets/js/catalog.js" defer></script> -->
</body>

</html>