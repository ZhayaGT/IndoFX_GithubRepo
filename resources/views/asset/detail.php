<?php
// 1. Baca Parameter URL (Didukung penuh oleh sinkronisasi JSON & localStorage di JS)
$reqId         = $_GET['id'] ?? '1';
$reqSlug       = $_GET['slug'] ?? '';
$assetId       = $reqId;
$assetTitle    = $_GET['title'] ?? 'Memuat Aset...';
$assetCreator  = $_GET['creator'] ?? 'Kreator IndoFX';
$assetCategory = $_GET['category'] ?? 'SHADER';
$assetPriceRaw = $_GET['price'] ?? 0;
$assetUnity    = '2021.3+ / 2022.3 LTS';
$assetPipeline = $_GET['pipeline'] ?? 'URP';
$assetLicense  = 'Komersial';
$assetFormat   = '.unitypackage';
$assetArt      = 'castle';

$isGratis = false;
$numericPrice = 0;

if (is_numeric($assetPriceRaw)) {
    $numericPrice = (float)$assetPriceRaw;
    $isGratis = ($numericPrice <= 0);
} else {
    $cleanString = preg_replace('/[^0-9]/', '', (string)$assetPriceRaw);
    $numericPrice = $cleanString !== '' ? (float)$cleanString : 0;
    $isGratis = (strtolower(trim((string)$assetPriceRaw)) === 'gratis' || $numericPrice <= 0);
}

if ($isGratis && !isset($_GET['license'])) {
    $assetLicense = 'Free';
}

$isLoggedIn = isset($_SESSION['user_id']);
$userKey    = $isLoggedIn ? (string)($_SESSION['user_id'] ?? $_SESSION['name'] ?? 'default_user') : '';
$userName   = $isLoggedIn ? (string)($_SESSION['name'] ?? $_SESSION['user_name'] ?? 'Pengguna') : '';

// 2. Susun URL Checkout Dinamis
$checkoutQuery = http_build_query([
    'asset_id' => $assetId,
    'id'       => $assetId,
    'title'    => $assetTitle,
    'creator'  => $assetCreator,
    'price'    => $numericPrice,
    'pipeline' => $assetPipeline
]);
$checkoutUrl = '/checkout?' . $checkoutQuery;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($assetTitle) ?> - IndoFX</title>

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
            --indofx-text-muted: #7A685D;
            --indofx-border: #4A3B32;
            --indofx-orange: #ED6B1D;
        }

        body {
            background-color: var(--indofx-cream-bg, #FAF0E6);
            font-family: 'Inter', sans-serif;
            color: var(--indofx-text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Navbar Khusus Detail Aset Sesuai Figma: Logo Kiri, Keranjang + Nama & Dropdown Profil Kanan */
        .detail-page-body .navbar-orange #btnSellerNav,
        .detail-page-body .navbar-orange .btn-nav-library {
            display: none !important;
        }

        .detail-page-body .navbar-avatar {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            color: #ffffff;
            text-decoration: none;
        }

        .detail-nav-username {
            color: #ffffff;
            font-weight: 700;
            font-size: 0.92rem;
            line-height: 1.2;
        }

        @media (max-width: 575.98px) {
            .detail-nav-username {
                display: none;
            }
        }

        .content-detail-wrapper {
            background-color: var(--indofx-cream-bg, #FAF0E6);
            padding: 32px 0 54px 0;
            flex-grow: 1;
        }

        .main-preview-card {
            border-radius: 8px;
            overflow: hidden;
            border: 1.5px solid var(--indofx-border);
            background-color: #181418;
            min-height: 420px;
            width: 100%;
            flex: 1 1 auto;
            position: relative;
        }

        .main-preview-card>img,
        .main-preview-card>iframe,
        .main-preview-card>svg {
            position: absolute;
            inset: 0;
            width: 100% !important;
            height: 100% !important;
        }

        @media (max-width: 991.98px) {
            .main-preview-card {
                height: 360px;
                min-height: 360px;
            }
        }

        .thumb-gallery-row {
            display: flex;
            gap: 12px;
            margin-bottom: 28px;
            flex-wrap: wrap;
        }

        .thumb-card-item {
            position: relative;
            width: 84px;
            height: 54px;
            border-radius: 6px;
            overflow: hidden;
            border: 1.5px solid var(--indofx-border);
            cursor: pointer;
            background-color: #2b2129;
            transition: all 0.15s ease;
            flex-shrink: 0;
        }

        .thumb-card-item.active {
            border: 2.5px solid var(--indofx-orange);
            box-shadow: 0 0 0 2px rgba(237, 107, 29, 0.25);
        }

        .thumb-card-item:hover {
            opacity: 0.92;
        }

        /* Ikon Play di atas Thumbnail Video YouTube */
        .thumb-video-play-badge {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(0, 0, 0, 0.35);
            pointer-events: none;
        }

        .thumb-video-play-badge i {
            font-size: 1.35rem;
            color: #FF0000;
            background: #ffffff;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.45);
        }

        .detail-nav-tabs {
            display: flex;
            align-items: center;
            gap: 28px;
            margin-bottom: 16px;
        }

        .detail-nav-tabs .tab-link {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--indofx-text-muted);
            text-decoration: none;
            padding-bottom: 6px;
            border-bottom: 2px solid transparent;
            transition: all 0.15s ease;
        }

        .detail-nav-tabs .tab-link.active {
            color: var(--indofx-text-main);
            font-weight: 800;
            border-bottom: 2.5px solid var(--indofx-orange);
        }

        .detail-content-box {
            background-color: #ffffff;
            border-radius: 8px;
            border: 1.5px solid var(--indofx-border);
            font-size: 0.88rem;
            line-height: 1.65;
            color: var(--indofx-text-main);
            padding: 24px;
        }

        .section-content-title {
            font-size: 1rem;
            font-weight: 800;
            color: #1a1a1a;
            margin-bottom: 8px;
        }

        .section-text-body {
            white-space: pre-line;
            line-height: 1.7;
            color: #2b2623;
            font-size: 0.88rem;
        }

        .section-divider {
            border: none;
            border-top: 1px solid #ebdcd1;
            margin: 24px 0;
        }

        .changelog-entry-block {
            padding-bottom: 16px;
            margin-bottom: 16px;
            border-bottom: 1px solid #efe0d5;
        }

        .changelog-entry-block:last-child {
            padding-bottom: 0;
            margin-bottom: 0;
            border-bottom: none;
        }

        .asset-purchase-card {
            background-color: #ffffff;
            border: 1.5px solid var(--indofx-border);
            border-radius: 8px;
            padding: 24px;
            box-shadow: 0 4px 14px rgba(60, 42, 33, 0.05);
            width: 100%;
            display: flex;
            flex-direction: column;
        }

        .asset-purchase-card #actionButtonWrapper {
            margin-top: auto;
        }

        .asset-category-tag {
            font-size: 0.76rem;
            font-weight: 800;
            color: var(--indofx-text-main);
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .asset-detail-title {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--indofx-text-main) !important;
            line-height: 1.25;
            letter-spacing: -0.3px;
            margin-top: 2px;
            margin-bottom: 6px;
        }

        .detail-creator-line {
            font-size: 0.88rem;
            color: var(--indofx-text-muted);
            margin-bottom: 22px;
        }

        .detail-creator-line a {
            color: var(--indofx-text-main) !important;
            font-weight: 800;
            text-decoration: none;
        }

        .detail-creator-line a:hover {
            text-decoration: underline;
        }

        .price-label-text {
            font-size: 0.8rem;
            color: var(--indofx-text-muted);
            margin-bottom: 2px;
        }

        .price-amount-text {
            font-size: 1.95rem;
            font-weight: 800;
            color: var(--indofx-text-main) !important;
            letter-spacing: -0.5px;
            margin-bottom: 24px;
        }

        .specs-table-box {
            border-top: 1px solid #EBDCD1;
            margin-bottom: 24px;
        }

        .spec-item-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 11px 0;
            border-bottom: 1px solid #EBDCD1;
            font-size: 0.85rem;
        }

        .spec-item-row .label-col {
            color: var(--indofx-text-muted);
        }

        .spec-item-row .val-col {
            font-weight: 800;
            color: var(--indofx-text-main);
        }

        .btn-figma-buy-orange {
            background-color: var(--indofx-orange);
            color: #ffffff !important;
            font-weight: 800;
            font-size: 0.95rem;
            border: none;
            border-radius: 6px;
            padding: 12px 16px;
            text-align: center;
            text-decoration: none;
            display: block;
            width: 100%;
            transition: background-color 0.15s ease;
        }

        .btn-figma-buy-orange:hover {
            background-color: #D85A0E;
        }

        .btn-figma-add-cart-outline {
            background-color: #FFFDFC;
            color: var(--indofx-text-main) !important;
            border: 1.5px solid var(--indofx-border);
            font-weight: 800;
            font-size: 0.92rem;
            border-radius: 6px;
            padding: 11px 16px;
            text-align: center;
            text-decoration: none;
            display: block;
            width: 100%;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .btn-figma-add-cart-outline:hover {
            background-color: #F8EFE9;
        }

        .btn-figma-free-library {
            background-color: var(--indofx-border);
            color: #ffffff !important;
            font-weight: 800;
            font-size: 0.95rem;
            border: none;
            border-radius: 6px;
            padding: 12px 16px;
            text-align: center;
            cursor: pointer;
            width: 100%;
            display: block;
            text-decoration: none;
            transition: opacity 0.15s ease;
        }

        .btn-figma-free-library:hover {
            opacity: 0.92;
        }

        .btn-figma-guest-login {
            background-color: #FCEEE6 !important;
            color: var(--indofx-text-main, #3C2A21) !important;
            border: 1.5px solid var(--indofx-border, #3C2A21) !important;
            font-weight: 700;
            font-size: 0.88rem;
            border-radius: 6px;
            padding: 12px 14px;
            text-align: center;
            text-decoration: none !important;
            display: flex;
            align-items: center;
            justify-content: center;
            white-space: nowrap;
            width: 100%;
            transition: all 0.15s ease;
        }

        .btn-figma-guest-login:hover {
            background-color: #F8DFD2 !important;
        }

        .btn-figma-guest-login .link-masuk {
            text-decoration: underline;
            text-underline-offset: 3px;
            text-decoration-thickness: 1.5px;
            font-weight: 800;
        }

        .owned-badge-card {
            background-color: #F0FDF4;
            border: 1.5px solid #86EFAC;
            border-radius: 8px;
            padding: 14px 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            color: #15803D;
            font-weight: 700;
            font-size: 0.88rem;
            text-align: center;
            line-height: 1.35;
        }

        .owned-badge-card i {
            color: #16A34A;
            font-size: 1.25rem;
            flex-shrink: 0;
        }

        .btn-download-package {
            background-color: var(--indofx-orange, #ED6B1D) !important;
            color: #ffffff !important;
            font-weight: 800;
            font-size: 0.95rem;
            border: none;
            border-radius: 6px;
            padding: 12px 18px;
            text-align: center;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.15s ease, transform 0.1s ease;
            box-shadow: 0 4px 12px rgba(237, 107, 29, 0.25);
        }

        .btn-download-package:hover {
            background-color: #D85A0E !important;
            transform: translateY(-1px);
        }

        .rating-summary-box {
            background-color: #fdf5ef;
            border: 1px solid #ebdcd1;
            border-radius: 8px;
        }

        .rating-big-score {
            font-size: 2.3rem;
            font-weight: 800;
            color: var(--indofx-text-main);
            line-height: 1;
        }

        .rating-out-of {
            font-size: 1rem;
            font-weight: 600;
            color: var(--indofx-text-muted);
        }

        .rating-stars-gold {
            color: var(--indofx-orange);
            font-size: 0.95rem;
        }

        .rating-bar-row {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.78rem;
            margin-bottom: 4px;
        }

        .rating-bar-label {
            width: 25px;
            color: var(--indofx-text-main);
            font-weight: 600;
        }

        .rating-bar-track {
            flex-grow: 1;
            height: 6px;
            background-color: #eeddd2;
            border-radius: 999px;
            overflow: hidden;
        }

        .rating-bar-fill {
            height: 100%;
            background-color: var(--indofx-orange);
            border-radius: 999px;
        }

        .rating-bar-num {
            width: 20px;
            text-align: right;
            color: var(--indofx-text-muted);
            font-weight: 600;
        }

        .badge-owner {
            background-color: #fef3eb;
            color: var(--indofx-orange);
            border: 1px solid #fed7aa;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 2px 8px;
            border-radius: 4px;
        }

        .review-item-block {
            padding: 14px 0;
            border-bottom: 1px solid #efe0d5;
        }

        .review-item-block:last-child {
            border-bottom: none;
        }
    </style>
</head>

<body class="detail-page-body">

    <!-- Definisi Ilustrasi SVG Cadangan -->
    <svg class="d-none">
        <defs>
            <g id="art-forest">
                <rect width="700" height="420" fill="#1E2A28" />
                <ellipse cx="350" cy="240" rx="320" ry="80" fill="#4E6D66" opacity="0.45" />
                <polygon points="120,80 70,360 170,360" fill="#141E1C" />
                <polygon points="260,50 200,380 320,380" fill="#182421" />
                <polygon points="460,40 390,390 530,390" fill="#0E1615" />
                <polygon points="590,70 540,360 640,360" fill="#141E1C" />
                <ellipse cx="350" cy="290" rx="280" ry="40" fill="#88AFA6" opacity="0.3" />
                <circle cx="350" cy="180" r="12" fill="#E8F1EF" opacity="0.75" />
            </g>
            <g id="art-castle">
                <rect width="700" height="420" fill="#241E24" />
                <ellipse cx="350" cy="210" rx="300" ry="70" fill="#433742" opacity="0.5" />
                <polygon points="180,90 140,360 220,360" fill="#151115" />
                <polygon points="350,60 290,370 410,370" fill="#100D10" />
                <polygon points="520,80 480,360 560,360" fill="#151115" />
                <circle cx="350" cy="150" r="14" fill="#C4B5A5" opacity="0.8" />
            </g>
        </defs>
    </svg>

    <!-- Header Navbar Bersih Sesuai Figma (Tanpa Search Bar) -->
    <nav class="navbar navbar-orange sticky-top">
        <div class="navbar-figma-container">
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/">
                <?php require BASE_PATH . '/resources/views/partials/brand-logo.php'; ?>
            </a>

            <div class="d-flex align-items-center">
                <?php
                $authPartial = BASE_PATH . '/resources/views/partials/navbar-auth.php';
                if (file_exists($authPartial)) {
                    require $authPartial;
                }
                ?>
            </div>
        </div>
    </nav>

    <!-- Konten Detail Produk -->
    <main class="content-detail-wrapper">
        <div class="container-figma">

            <!-- BARIS 1: Preview Utama Kiri & Card Pembelian Kanan Sejajar Tinggi -->
            <div class="row g-4 align-items-stretch mb-3">

                <!-- Kolom Kiri: Stage Preview Utama -->
                <div class="col-12 col-lg-8 d-flex">
                    <div id="assetDetailMediaStage" class="main-preview-card">
                        <svg class="w-100 h-100 d-block" viewBox="0 0 700 420" preserveAspectRatio="xMidYMid slice">
                            <use href="#art-<?= htmlspecialchars($assetArt) ?>" />
                        </svg>
                    </div>
                </div>

                <!-- Kolom Kanan: Card Detail & Pembelian -->
                <div class="col-12 col-lg-4 d-flex">
                    <div class="asset-purchase-card">
                        <span class="asset-category-tag d-block" id="displayCategoryBadge"><?= htmlspecialchars($assetCategory) ?></span>
                        <h2 class="asset-detail-title" id="displayAssetTitle"><?= htmlspecialchars($assetTitle) ?></h2>

                        <div class="detail-creator-line">
                            Oleh <a href="/creator/profile?name=<?= urlencode($assetCreator) ?>" id="displayCreatorName"><?= htmlspecialchars($assetCreator) ?></a>
                        </div>

                        <div class="price-label-text">Harga Aset</div>
                        <div class="price-amount-text" id="displayAssetPrice">
                            <?php if ($isGratis): ?>
                                Gratis
                            <?php else: ?>
                                Rp<?= number_format((float)$numericPrice, 0, ',', '.') ?>
                            <?php endif; ?>
                        </div>

                        <!-- Spesifikasi Teknis Tabel -->
                        <div class="specs-table-box">
                            <div class="spec-item-row">
                                <span class="label-col">Versi Unity</span>
                                <span class="val-col" id="displayUnityVer"><?= htmlspecialchars($assetUnity) ?></span>
                            </div>
                            <div class="spec-item-row">
                                <span class="label-col">Render Pipeline</span>
                                <span class="val-col" id="displayPipeline"><?= htmlspecialchars($assetPipeline) ?></span>
                            </div>
                            <div class="spec-item-row">
                                <span class="label-col">Lisensi</span>
                                <span class="val-col" id="displayLicense"><?= htmlspecialchars($assetLicense) ?></span>
                            </div>
                            <div class="spec-item-row">
                                <span class="label-col">Format File</span>
                                <span class="val-col" id="displayFormatFile"><?= htmlspecialchars($assetFormat) ?></span>
                            </div>
                        </div>

                        <!-- Tombol Aksi -->
                        <div id="actionButtonWrapper" class="d-grid gap-2">
                            <?php if ($isGratis): ?>
                                <?php if ($isLoggedIn): ?>
                                    <button type="button" id="btnClaimLibrary" class="btn-figma-free-library" onclick="claimAsset()">
                                        Tambahkan ke Library
                                    </button>
                                <?php else: ?>
                                    <a href="/login" class="btn-figma-guest-login">
                                        <span><span class="link-masuk">Masuk</span> untuk menambahkan ke Library</span>
                                    </a>
                                <?php endif; ?>
                            <?php else: ?>
                                <a href="<?= $isLoggedIn ? htmlspecialchars($checkoutUrl, ENT_QUOTES, 'UTF-8') : '/login' ?>" class="btn-figma-buy-orange" id="btnBuyPrimary">
                                    Beli
                                </a>
                                <button type="button" class="btn-figma-add-cart-outline" onclick="addToCart()">
                                    Tambahkan ke Keranjang
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>

            <!-- BARIS 2: Thumbnail Galeri & Tab Deskripsi/Changelog/Ulasan -->
            <div class="row g-4">
                <div class="col-12 col-lg-8">
                    <!-- Baris Thumbnail Galeri Dinamis (YouTube + Seluruh Foto Unggahan / JSON) -->
                    <div class="thumb-gallery-row" id="thumbGalleryRow"></div>

                    <!-- Tab Navigasi -->
                    <div class="detail-nav-tabs">
                        <a href="javascript:void(0)" class="tab-link active" onclick="switchDetailTab(event, 'tab-deskripsi')">Deskripsi</a>
                        <a href="javascript:void(0)" class="tab-link" onclick="switchDetailTab(event, 'tab-changelog')">Changelog</a>
                        <a href="javascript:void(0)" class="tab-link" onclick="switchDetailTab(event, 'tab-ulasan')">Ulasan</a>
                    </div>

                    <!-- WADAH TAB KONTEN DINAMIS -->
                    <div class="detail-content-box" id="tabContentArea">
                        <div id="tab-deskripsi" class="tab-pane-detail active">
                            <div class="mb-4">
                                <h6 class="section-content-title">Deskripsi Aset</h6>
                                <div class="section-text-body" id="displayAssetDescription">
                                    Memuat deskripsi aset...
                                </div>
                            </div>

                            <hr class="section-divider">

                            <div>
                                <h6 class="section-content-title">Panduan Penggunaan Aset</h6>
                                <div class="section-text-body" id="displayAssetHowToUse">
                                    Memuat panduan penggunaan...
                                </div>
                            </div>
                        </div>

                        <div id="tab-changelog" class="tab-pane-detail d-none">
                            <div id="displayChangelogContainer">
                                <h6 class="fw-bold mb-2">Versi 1.2.0</h6>
                                <p class="text-muted small mb-0">Pembaruan shader dan optimasi performa partikel untuk rilis Unity 2022 LTS.</p>
                            </div>
                        </div>

                        <div id="tab-ulasan" class="tab-pane-detail d-none">
                            <div id="ratingSummaryWrapper" class="rating-summary-box p-3 mb-4">
                                <div class="row align-items-center g-3">
                                    <div class="col-12 col-sm-4 text-center text-sm-start ps-sm-3">
                                        <div class="d-flex align-items-baseline justify-content-center justify-content-sm-start gap-1">
                                            <span class="rating-big-score" id="ratingBigScore">5,0</span>
                                            <span class="rating-out-of">/ 5</span>
                                        </div>
                                        <div class="rating-stars-gold my-1">
                                            <i class="bi bi-star-fill"></i>
                                            <i class="bi bi-star-fill"></i>
                                            <i class="bi bi-star-fill"></i>
                                            <i class="bi bi-star-fill"></i>
                                            <i class="bi bi-star-fill"></i>
                                        </div>
                                        <span class="d-block text-muted small" id="totalReviewsSummaryText">Dari 0 ulasan</span>
                                    </div>

                                    <div class="col-12 col-sm-8 pe-sm-3">
                                        <div class="rating-bar-row">
                                            <span class="rating-bar-label">5 ★</span>
                                            <div class="rating-bar-track">
                                                <div class="rating-bar-fill" id="ratingBarFill_5" style="width: 0%;"></div>
                                            </div>
                                            <span class="rating-bar-num" id="ratingBarNum_5">0</span>
                                        </div>
                                        <div class="rating-bar-row">
                                            <span class="rating-bar-label">4 ★</span>
                                            <div class="rating-bar-track">
                                                <div class="rating-bar-fill" id="ratingBarFill_4" style="width: 0%;"></div>
                                            </div>
                                            <span class="rating-bar-num" id="ratingBarNum_4">0</span>
                                        </div>
                                        <div class="rating-bar-row">
                                            <span class="rating-bar-label">3 ★</span>
                                            <div class="rating-bar-track">
                                                <div class="rating-bar-fill" id="ratingBarFill_3" style="width: 0%;"></div>
                                            </div>
                                            <span class="rating-bar-num" id="ratingBarNum_3">0</span>
                                        </div>
                                        <div class="rating-bar-row">
                                            <span class="rating-bar-label">2 ★</span>
                                            <div class="rating-bar-track">
                                                <div class="rating-bar-fill" id="ratingBarFill_2" style="width: 0%;"></div>
                                            </div>
                                            <span class="rating-bar-num" id="ratingBarNum_2">0</span>
                                        </div>
                                        <div class="rating-bar-row">
                                            <span class="rating-bar-label">1 ★</span>
                                            <div class="rating-bar-track">
                                                <div class="rating-bar-fill" id="ratingBarFill_1" style="width: 0%;"></div>
                                            </div>
                                            <span class="rating-bar-num" id="ratingBarNum_1">0</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="fw-bold mb-0 text-dark">Ulasan pembeli</h5>
                                <span class="text-muted small" id="reviewsCountBadge">0 ulasan</span>
                            </div>

                            <div id="reviewsListContainer"></div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </main>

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
        const isUserLoggedIn = <?= $isLoggedIn ? 'true' : 'false' ?>;
        const userKey = <?= json_encode($userKey, JSON_UNESCAPED_UNICODE) ?>;
        const sessionUserName = <?= json_encode($userName, JSON_UNESCAPED_UNICODE) ?>;
        const currentAssetId = <?= json_encode((string)$assetId, JSON_UNESCAPED_UNICODE) ?>;
        const currentAssetSlug = <?= json_encode((string)$reqSlug, JSON_UNESCAPED_UNICODE) ?>;

        // Inisialisasi Dropdown Profil & Label Nama Dinamis Sesuai Katalog
        function initDetailNavbarDropdown() {
            const avatarBtn = document.getElementById('navbar-avatar');
            const avatarMenu = document.getElementById('navbar-avatar-menu');
            const dropdownNameEl = document.getElementById('dropdownSellerName');

            if (avatarBtn) {
                const resolvedDisplayName = (dropdownNameEl && dropdownNameEl.textContent.trim() !== '') ?
                    dropdownNameEl.textContent.trim() :
                    sessionUserName;

                if (resolvedDisplayName && !document.getElementById('detailNavUsername')) {
                    const nameSpan = document.createElement('span');
                    nameSpan.id = 'detailNavUsername';
                    nameSpan.className = 'detail-nav-username';
                    nameSpan.textContent = resolvedDisplayName;
                    avatarBtn.appendChild(nameSpan);
                }

                if (avatarMenu) {
                    avatarBtn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        const isHidden = avatarMenu.hasAttribute('hidden');
                        if (isHidden) {
                            avatarMenu.removeAttribute('hidden');
                            avatarBtn.setAttribute('aria-expanded', 'true');
                        } else {
                            avatarMenu.setAttribute('hidden', '');
                            avatarBtn.setAttribute('aria-expanded', 'false');
                        }
                    });

                    document.addEventListener('click', function(e) {
                        if (!avatarMenu.contains(e.target) && !avatarBtn.contains(e.target)) {
                            avatarMenu.setAttribute('hidden', '');
                            avatarBtn.setAttribute('aria-expanded', 'false');
                        }
                    });

                    document.addEventListener('keydown', function(e) {
                        if (e.key === 'Escape') {
                            avatarMenu.setAttribute('hidden', '');
                            avatarBtn.setAttribute('aria-expanded', 'false');
                        }
                    });
                }
            }
        }

        let activeAssetState = {
            id: currentAssetId,
            slug: currentAssetSlug,
            title: <?= json_encode($assetTitle, JSON_UNESCAPED_UNICODE) ?>,
            creator: <?= json_encode($assetCreator, JSON_UNESCAPED_UNICODE) ?>,
            category: <?= json_encode($assetCategory, JSON_UNESCAPED_UNICODE) ?>,
            price: <?= (float)$numericPrice ?>,
            isGratis: <?= $isGratis ? 'true' : 'false' ?>,
            unity_version: <?= json_encode($assetUnity, JSON_UNESCAPED_UNICODE) ?>,
            pipeline: <?= json_encode($assetPipeline, JSON_UNESCAPED_UNICODE) ?>,
            pipelines: <?= json_encode(array_values(array_filter(array_map('trim', explode(',', $assetPipeline)))), JSON_UNESCAPED_UNICODE) ?>,
            license: <?= json_encode($assetLicense, JSON_UNESCAPED_UNICODE) ?>,
            format: <?= json_encode($assetFormat, JSON_UNESCAPED_UNICODE) ?>,
            art: <?= json_encode($assetArt, JSON_UNESCAPED_UNICODE) ?>,
            image: '',
            images: [],
            video_url: '',
            changelog: [],
            baseReviews: []
        };

        let galleryMediaItems = [];

        function extractYouTubeId(url) {
            if (!url || typeof url !== 'string') return null;
            const trimmed = url.trim();
            const patterns = [
                /(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/|youtube\.com\/v\/|youtube\.com\/shorts\/)([a-zA-Z0-9_-]{11})/,
                /[?&]v=([a-zA-Z0-9_-]{11})/
            ];
            for (let i = 0; i < patterns.length; i++) {
                const match = trimmed.match(patterns[i]);
                if (match && match[1]) return match[1];
            }
            return null;
        }

        function selectGallerySlide(index) {
            const stage = document.getElementById('assetDetailMediaStage');
            const slide = galleryMediaItems[index];
            if (!stage || !slide) return;

            document.querySelectorAll('#thumbGalleryRow .thumb-card-item').forEach((el, idx) => {
                el.classList.toggle('active', idx === index);
            });

            if (slide.type === 'youtube') {
                stage.innerHTML = `
                    <iframe
                        width="100%"
                        height="100%"
                        src="https://www.youtube.com/embed/${slide.youtubeId}?rel=0"
                        title="${String(activeAssetState.title || '').replace(/"/g, '&quot;')}"
                        frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        allowfullscreen
                        style="display: block; width: 100%; height: 100%;">
                    </iframe>
                `;
            } else if (slide.type === 'image') {
                stage.innerHTML = `
                    <img src="${slide.src}" alt="${String(activeAssetState.title || '').replace(/"/g, '&quot;')}" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                `;
            } else {
                stage.innerHTML = `
                    <svg class="w-100 h-100 d-block" viewBox="0 0 700 420" preserveAspectRatio="xMidYMid slice">
                        <use href="#art-${activeAssetState.art || 'castle'}" />
                    </svg>
                `;
            }
        }

        function buildDynamicMediaGallery() {
            const thumbRow = document.getElementById('thumbGalleryRow');
            if (!thumbRow) return;

            galleryMediaItems = [];
            const ytId = extractYouTubeId(activeAssetState.video_url);

            if (ytId) {
                galleryMediaItems.push({
                    type: 'youtube',
                    youtubeId: ytId,
                    thumbSrc: `https://img.youtube.com/vi/${ytId}/hqdefault.jpg`
                });
            }

            const imgs = Array.isArray(activeAssetState.images) && activeAssetState.images.length > 0 ?
                activeAssetState.images :
                (activeAssetState.image ? [activeAssetState.image] : []);

            imgs.forEach(src => {
                if (src && (String(src).startsWith('data:') || String(src).includes('/'))) {
                    galleryMediaItems.push({
                        type: 'image',
                        src: src,
                        thumbSrc: src
                    });
                }
            });

            if (galleryMediaItems.length === 0) {
                galleryMediaItems.push({
                    type: 'svg',
                    thumbSrc: ''
                });
            }

            thumbRow.innerHTML = galleryMediaItems.map((item, idx) => {
                const activeCls = idx === 0 ? 'active' : '';
                if (item.type === 'youtube') {
                    return `
                        <div class="thumb-card-item ${activeCls}" onclick="selectGallerySlide(${idx})" title="Putar Video Pratinjau YouTube">
                            <img src="${item.thumbSrc}" alt="Video YouTube" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                            <span class="thumb-video-play-badge">
                                <i class="bi bi-play-fill"></i>
                            </span>
                        </div>
                    `;
                }
                if (item.type === 'image') {
                    return `
                        <div class="thumb-card-item ${activeCls}" onclick="selectGallerySlide(${idx})" title="Gambar ${idx + 1}">
                            <img src="${item.thumbSrc}" alt="Preview ${idx + 1}" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                        </div>
                    `;
                }
                return `
                    <div class="thumb-card-item ${activeCls}" onclick="selectGallerySlide(${idx})">
                        <svg class="w-100 h-100 d-block" viewBox="0 0 700 420" preserveAspectRatio="xMidYMid slice">
                            <use href="#art-${activeAssetState.art || 'castle'}" />
                        </svg>
                    </div>
                `;
            }).join('');

            selectGallerySlide(0);
        }

        function switchDetailTab(evt, tabId) {
            document.querySelectorAll('.detail-nav-tabs .tab-link').forEach(link => link.classList.remove('active'));
            document.querySelectorAll('.tab-pane-detail').forEach(pane => pane.classList.add('d-none'));

            if (evt && evt.currentTarget) {
                evt.currentTarget.classList.add('active');
            } else {
                const targetLink = document.querySelector(`.detail-nav-tabs .tab-link[onclick*='${tabId}']`);
                if (targetLink) targetLink.classList.add('active');
            }

            const targetPane = document.getElementById(tabId);
            if (targetPane) {
                targetPane.classList.remove('d-none');
            }
        }

        function buildDynamicCheckoutUrl() {
            const params = new URLSearchParams({
                asset_id: activeAssetState.id,
                id: activeAssetState.id,
                title: activeAssetState.title,
                creator: activeAssetState.creator,
                price: String(activeAssetState.price),
                pipeline: activeAssetState.pipeline
            });
            return '/checkout?' + params.toString();
        }

        function renderActionButtons() {
            const actionWrapper = document.getElementById('actionButtonWrapper');
            if (!actionWrapper) return;

            if (isUserLoggedIn && userKey) {
                const storageKey = 'indofx_library_' + userKey;
                let currentLibrary = [];
                try {
                    currentLibrary = JSON.parse(localStorage.getItem(storageKey)) || [];
                } catch (e) {
                    currentLibrary = [];
                }

                const isOwned = currentLibrary.some(item =>
                    String(item.id) === String(activeAssetState.id) ||
                    (item.title && activeAssetState.title && item.title.trim().toLowerCase() === activeAssetState.title.trim().toLowerCase())
                );

                if (isOwned) {
                    actionWrapper.innerHTML = `
                        <div class="owned-badge-card mb-2">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>Aset ini sudah Anda miliki di library Anda</span>
                        </div>
                        <button type="button" class="btn-download-package" onclick="downloadAssetPackage()">
                            <i class="bi bi-download"></i>
                            <span>Unduh Aset (${activeAssetState.format})</span>
                        </button>
                    `;
                    return;
                }
            }

            if (activeAssetState.isGratis) {
                if (isUserLoggedIn) {
                    actionWrapper.innerHTML = `
                        <button type="button" id="btnClaimLibrary" class="btn-figma-free-library" onclick="claimAsset()">
                            Tambahkan ke Library
                        </button>
                    `;
                } else {
                    actionWrapper.innerHTML = `
                        <a href="/login" class="btn-figma-guest-login">
                            <span><span class="link-masuk">Masuk</span> untuk menambahkan ke Library</span>
                        </a>
                    `;
                }
            } else {
                const checkoutHref = isUserLoggedIn ? buildDynamicCheckoutUrl() : '/login';
                actionWrapper.innerHTML = `
                    <a href="${checkoutHref}" class="btn-figma-buy-orange" id="btnBuyPrimary">
                        Beli
                    </a>
                    <button type="button" class="btn-figma-add-cart-outline" onclick="addToCart()">
                        Tambahkan ke Keranjang
                    </button>
                `;
            }
        }

        function renderChangelogList(changelogArr) {
            const container = document.getElementById('displayChangelogContainer');
            if (!container) return;

            if (!Array.isArray(changelogArr) || changelogArr.length === 0) {
                container.innerHTML = `
                    <h6 class="fw-bold mb-2">Versi 1.2.0</h6>
                    <p class="text-muted small mb-0">Pembaruan shader dan optimasi performa untuk rilis ${activeAssetState.unity_version}.</p>
                `;
                return;
            }

            container.innerHTML = changelogArr.map(entry => {
                const notesList = Array.isArray(entry.notes) ?
                    `<ul class="mb-0 ps-3 text-secondary small" style="line-height: 1.65;">${entry.notes.map(n => `<li>${n}</li>`).join('')}</ul>` :
                    '';
                return `
                    <div class="changelog-entry-block">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <h6 class="fw-bold mb-0 text-dark">Versi ${entry.version || '1.0.0'}</h6>
                            <span class="text-muted small">${entry.date || ''}</span>
                        </div>
                        ${notesList}
                    </div>
                `;
            }).join('');
        }

        function applyResolvedAssetData(assetData) {
            if (assetData) {
                if (assetData.id) activeAssetState.id = String(assetData.id);
                if (assetData.slug) activeAssetState.slug = String(assetData.slug);
                if (assetData.title) activeAssetState.title = assetData.title;

                const resolvedCreator = assetData.creator || assetData.studio || assetData.seller || assetData.seller_name;
                if (resolvedCreator) activeAssetState.creator = resolvedCreator;

                if (assetData.category) activeAssetState.category = assetData.category;

                let parsedPrice = null;
                if (typeof assetData.price_num === 'number') {
                    parsedPrice = assetData.price_num;
                } else if (typeof assetData.price === 'number') {
                    parsedPrice = assetData.price;
                } else if (typeof assetData.price === 'string') {
                    if (assetData.price.toLowerCase().trim() === 'gratis') {
                        parsedPrice = 0;
                    } else {
                        const digits = assetData.price.replace(/[^0-9]/g, '');
                        if (digits !== '') parsedPrice = parseFloat(digits);
                    }
                }
                if (parsedPrice !== null && !isNaN(parsedPrice)) {
                    activeAssetState.price = parsedPrice;
                    activeAssetState.isGratis = (parsedPrice <= 0);
                }

                if (assetData.license) {
                    activeAssetState.license = assetData.license;
                } else if (activeAssetState.isGratis) {
                    activeAssetState.license = 'Free';
                }

                if (Array.isArray(assetData.pipelines) && assetData.pipelines.length > 0) {
                    activeAssetState.pipelines = assetData.pipelines;
                    activeAssetState.pipeline = assetData.pipelines.join(', ');
                } else if (assetData.pipeline || assetData.render_pipeline) {
                    const pStr = assetData.pipeline || assetData.render_pipeline;
                    activeAssetState.pipeline = pStr;
                    activeAssetState.pipelines = pStr.split(',').map(s => s.trim()).filter(Boolean);
                }

                if (assetData.unity_ver || assetData.unity_version || assetData.unity_versions) {
                    activeAssetState.unity_version = assetData.unity_ver || assetData.unity_version || assetData.unity_versions;
                }
                if (assetData.format || assetData.file_format || assetData.file_info) {
                    activeAssetState.format = assetData.format || assetData.file_format ||
                        (assetData.file_info && assetData.file_info.includes('.zip') ? '.zip' : '.unitypackage');
                }
                if (assetData.image) {
                    activeAssetState.image = assetData.image;
                }
                if (Array.isArray(assetData.images) && assetData.images.length > 0) {
                    activeAssetState.images = assetData.images;
                } else if (Array.isArray(assetData.gallery) && assetData.gallery.length > 0) {
                    activeAssetState.images = assetData.gallery;
                }
                if (assetData.video_url) {
                    activeAssetState.video_url = assetData.video_url;
                }
                if (Array.isArray(assetData.changelog)) {
                    activeAssetState.changelog = assetData.changelog;
                }
                if (Array.isArray(assetData.reviews)) {
                    activeAssetState.baseReviews = assetData.reviews.map(r => ({
                        user_name: r.name || r.user_name || 'Pengguna IndoFX',
                        rating: r.rating || 5,
                        title: r.title || '',
                        comment: r.body || r.comment || '',
                        date: r.date || ''
                    }));
                }

                document.title = activeAssetState.title + ' - IndoFX';
                const catEl = document.getElementById('displayCategoryBadge');
                if (catEl) catEl.innerText = activeAssetState.category;

                const titleEl = document.getElementById('displayAssetTitle');
                if (titleEl) titleEl.innerText = activeAssetState.title;

                const creatorEl = document.getElementById('displayCreatorName');
                if (creatorEl) {
                    creatorEl.innerText = activeAssetState.creator;
                    creatorEl.href = '/creator/profile?name=' + encodeURIComponent(activeAssetState.creator);
                }

                const priceEl = document.getElementById('displayAssetPrice');
                if (priceEl) {
                    priceEl.innerText = activeAssetState.isGratis ?
                        'Gratis' :
                        ('Rp' + Number(activeAssetState.price).toLocaleString('id-ID'));
                }

                const verEl = document.getElementById('displayUnityVer');
                if (verEl) verEl.innerText = activeAssetState.unity_version;

                const pipeEl = document.getElementById('displayPipeline');
                if (pipeEl) pipeEl.innerText = activeAssetState.pipeline;

                const licEl = document.getElementById('displayLicense');
                if (licEl) licEl.innerText = activeAssetState.license;

                const fmtEl = document.getElementById('displayFormatFile');
                if (fmtEl) fmtEl.innerText = activeAssetState.format;
            }

            const descEl = document.getElementById('displayAssetDescription');
            if (descEl) {
                let rawDesc = '';
                if (assetData) {
                    if (Array.isArray(assetData.description)) {
                        rawDesc = assetData.description.join('\n\n');
                    } else if (typeof assetData.description === 'string' && assetData.description.trim() !== '') {
                        rawDesc = assetData.description.trim();
                    } else if (typeof assetData.short_description === 'string' && assetData.short_description.trim() !== '') {
                        rawDesc = assetData.short_description.trim();
                    }
                }
                descEl.innerText = rawDesc || ('Paket aset visual ' + activeAssetState.title + ' oleh ' + activeAssetState.creator + '.');
            }

            const howToUseEl = document.getElementById('displayAssetHowToUse');
            if (howToUseEl) {
                if (assetData && assetData.how_to_use && assetData.how_to_use.trim() !== '') {
                    howToUseEl.innerText = assetData.how_to_use.trim();
                } else {
                    howToUseEl.innerHTML = '1. Unduh dan buka file ' + activeAssetState.format + ' melalui Unity Editor (Assets → Import Package → Custom Package).\n2. Pastikan Render Pipeline project Anda sesuai dengan ' + activeAssetState.pipeline + '.\n3. Buka folder Demo Scene untuk melihat contoh pengaturan material dan parameter.';
                }
            }

            renderChangelogList(activeAssetState.changelog);
            buildDynamicMediaGallery();
            renderActionButtons();
            loadAssetReviews();
        }

        function loadDynamicAssetContent() {
            let assetData = null;
            const normId = String(currentAssetId || '').trim().toLowerCase();
            const normSlug = String(currentAssetSlug || '').trim().toLowerCase();
            const normTitle = String(activeAssetState.title || '').trim().toLowerCase();

            function matchAsset(item) {
                if (!item) return false;
                const itemId = String(item.id || '').trim().toLowerCase();
                const itemSlug = String(item.slug || '').trim().toLowerCase();
                const itemTitle = String(item.title || '').trim().toLowerCase();
                return (normId && itemId === normId) ||
                    (normSlug && itemSlug === normSlug) ||
                    (normTitle && itemTitle === normTitle);
            }

            // 1. Cari data di Katalog Publik (aset penjual yang sudah disetujui Admin)
            try {
                const pub = JSON.parse(localStorage.getItem('indofx_public_catalog')) || [];
                const foundPub = pub.find(matchAsset);
                if (foundPub) assetData = Object.assign({}, foundPub);
            } catch (e) {}

            // 2. Lengkapi dari Antrean Moderasi Admin
            try {
                const queue = JSON.parse(localStorage.getItem('indofx_moderation_queue')) || [];
                const foundInQueue = queue.find(matchAsset);
                if (foundInQueue) {
                    assetData = Object.assign({}, foundInQueue, assetData || {});
                    if (foundInQueue.description && !assetData.description) assetData.description = foundInQueue.description;
                    if (foundInQueue.how_to_use && !assetData.how_to_use) assetData.how_to_use = foundInQueue.how_to_use;
                    if (foundInQueue.license && !assetData.license) assetData.license = foundInQueue.license;
                    if (foundInQueue.image && !assetData.image) assetData.image = foundInQueue.image;
                    if ((!Array.isArray(assetData.images) || assetData.images.length === 0) && Array.isArray(foundInQueue.images)) {
                        assetData.images = foundInQueue.images;
                    }
                    if (foundInQueue.video_url && !assetData.video_url) assetData.video_url = foundInQueue.video_url;
                }
            } catch (e) {}

            // 3. Lengkapi dari Daftar Aset Toko Penjual
            Object.keys(localStorage).forEach(key => {
                if (key.startsWith('indofx_seller_assets_')) {
                    try {
                        const sAssets = JSON.parse(localStorage.getItem(key)) || [];
                        const foundInSeller = sAssets.find(matchAsset);
                        if (foundInSeller) {
                            assetData = Object.assign({}, foundInSeller, assetData || {});
                            if (foundInSeller.description && !assetData.description) assetData.description = foundInSeller.description;
                            if (foundInSeller.how_to_use && !assetData.how_to_use) assetData.how_to_use = foundInSeller.how_to_use;
                            if (foundInSeller.license && !assetData.license) assetData.license = foundInSeller.license;
                            if (foundInSeller.image && !assetData.image) assetData.image = foundInSeller.image;
                            if ((!Array.isArray(assetData.images) || assetData.images.length === 0) && Array.isArray(foundInSeller.images)) {
                                assetData.images = foundInSeller.images;
                            }
                            if (foundInSeller.video_url && !assetData.video_url) assetData.video_url = foundInSeller.video_url;
                        }
                    } catch (e) {}
                }
            });

            if (assetData) {
                applyResolvedAssetData(assetData);
                return;
            }

            // 4. Muat dari /assets/data/assets.json & /assets/data/asset-details.json untuk aset katalog bawaan
            Promise.all([
                fetch('/assets/data/assets.json').then(r => r.ok ? r.json() : null).catch(() => null),
                fetch('/assets/data/asset-details.json').then(r => r.ok ? r.json() : null).catch(() => null)
            ]).then(([assetsPayload, detailsPayload]) => {
                const list = (assetsPayload && Array.isArray(assetsPayload.data)) ? assetsPayload.data : [];
                const foundBase = list.find(matchAsset) || null;
                const slugKey = (foundBase && foundBase.slug) ? foundBase.slug : normSlug;
                const foundDetail = (detailsPayload && slugKey && detailsPayload[slugKey]) ? detailsPayload[slugKey] : null;

                if (foundBase || foundDetail) {
                    const combined = Object.assign({}, foundBase || {}, foundDetail || {});
                    applyResolvedAssetData(combined);
                } else {
                    applyResolvedAssetData(null);
                }
            });
        }

        function downloadAssetPackage() {
            const fmt = activeAssetState.format || '.unitypackage';
            const fileName = activeAssetState.title.toLowerCase().replace(/[^a-z0-9]/g, '_') + (fmt.startsWith('.') ? fmt : ('.' + fmt));
            const dummyContent = `=== INDOFX ASSET PACKAGE ===\nJudul: ${activeAssetState.title}\nID: ${activeAssetState.id}\nFormat: ${fmt}\nLisensi: ${activeAssetState.license}\nDiunduh oleh: ${userKey}\nTanggal: ${new Date().toLocaleString()}\n`;

            const blob = new Blob([dummyContent], {
                type: 'application/octet-stream'
            });
            const link = document.createElement('a');
            link.href = URL.createObjectURL(blob);
            link.download = fileName;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(link.href);
        }

        function loadAssetReviews() {
            const listContainer = document.getElementById('reviewsListContainer');
            if (!listContainer) return;

            let publicReviews = [];
            try {
                publicReviews = JSON.parse(localStorage.getItem('indofx_public_reviews_' + activeAssetState.id)) || [];
            } catch (e) {
                publicReviews = [];
            }

            const allReviews = [...publicReviews, ...(activeAssetState.baseReviews || [])];
            const totalCount = allReviews.length;

            const countBadge = document.getElementById('reviewsCountBadge');
            const summaryBox = document.getElementById('ratingSummaryWrapper');
            const summaryText = document.getElementById('totalReviewsSummaryText');

            if (countBadge) countBadge.innerText = totalCount + ' ulasan';

            if (totalCount === 0) {
                if (summaryBox) summaryBox.style.display = 'none';
                listContainer.innerHTML = `
                    <div class="text-center py-5 bg-white rounded-3 border" style="border-color: #ebdcd1 !important;">
                        <i class="bi bi-chat-square-text text-muted fs-1 d-block mb-2"></i>
                        <h6 class="fw-bold mb-1" style="color: var(--indofx-text-main);">Belum ada ulasan untuk aset ini</h6>
                        <p class="text-muted small m-0">Klaim aset ini ke Library Anda untuk menjadi yang pertama memberikan ulasan.</p>
                    </div>
                `;
                return;
            }

            if (summaryBox) summaryBox.style.display = 'block';

            let sumRating = 0;
            const starCounts = {
                5: 0,
                4: 0,
                3: 0,
                2: 0,
                1: 0
            };

            allReviews.forEach(r => {
                const star = Math.min(5, Math.max(1, parseInt(r.rating, 10) || 5));
                starCounts[star] = (starCounts[star] || 0) + 1;
                sumRating += star;
            });

            const avgScore = (sumRating / totalCount).toFixed(1).replace('.', ',');
            const bigScoreEl = document.getElementById('ratingBigScore');
            if (bigScoreEl) bigScoreEl.innerText = avgScore;
            if (summaryText) summaryText.innerText = `Dari ${totalCount} ulasan`;

            for (let s = 1; s <= 5; s++) {
                const pct = Math.round((starCounts[s] / totalCount) * 100);
                const fillEl = document.getElementById('ratingBarFill_' + s);
                const numEl = document.getElementById('ratingBarNum_' + s);
                if (fillEl) fillEl.style.width = pct + '%';
                if (numEl) numEl.innerText = starCounts[s];
            }

            listContainer.innerHTML = allReviews.map(rev => {
                let starsHtml = '';
                for (let s = 1; s <= 5; s++) {
                    starsHtml += s <= rev.rating ?
                        '<i class="bi bi-star-fill text-warning me-1"></i>' :
                        '<i class="bi bi-star text-muted me-1"></i>';
                }

                const titleHtml = rev.title ? `<h6 class="fw-bold mt-2 mb-1" style="font-size: 0.95rem; color: var(--indofx-text-main);">${rev.title}</h6>` : '';

                return `
                    <div class="review-item-block">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <div class="d-flex align-items-center gap-2">
                                <strong style="font-size: 0.95rem; color: var(--indofx-text-main);">${rev.user_name}</strong>
                                <span class="badge-owner">Pemilik aset</span>
                            </div>
                            <span class="text-muted small">${rev.date}</span>
                        </div>
                        <div class="mb-1" style="font-size: 0.85rem;">${starsHtml}</div>
                        ${titleHtml}
                        <p class="mb-0 text-secondary" style="font-size: 0.88rem; line-height: 1.6;">${rev.comment}</p>
                    </div>
                `;
            }).join('');
        }

        function addToCart() {
            if (!userKey) {
                window.location.href = '/login';
                return;
            }

            const cartStorageKey = 'indofx_cart_' + userKey;
            let currentCart = [];
            try {
                currentCart = JSON.parse(localStorage.getItem(cartStorageKey)) || [];
            } catch (e) {
                currentCart = [];
            }

            const safeImage = (activeAssetState.image && !String(activeAssetState.image).startsWith('data:')) ?
                activeAssetState.image :
                '';

            const cartItem = {
                id: activeAssetState.id,
                slug: activeAssetState.slug,
                title: activeAssetState.title,
                creator: activeAssetState.creator,
                category: activeAssetState.category,
                price: Number(activeAssetState.price) || 0,
                date: '<?= date("d M Y") ?>',
                pipelines: activeAssetState.pipelines.length > 0 ? activeAssetState.pipelines : ['URP'],
                image: safeImage,
                art: activeAssetState.art || 'castle'
            };

            const exists = currentCart.some(item =>
                String(item.id) === String(cartItem.id) ||
                (item.title && item.title.trim().toLowerCase() === cartItem.title.trim().toLowerCase())
            );
            if (!exists) {
                currentCart.push(cartItem);
                localStorage.setItem(cartStorageKey, JSON.stringify(currentCart));
            }

            window.location.href = '/cart';
        }

        function claimAsset() {
            if (!userKey) {
                window.location.href = '/login';
                return;
            }

            const btn = document.getElementById('btnClaimLibrary');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';
            }

            const storageKey = 'indofx_library_' + userKey;
            let currentLibrary = [];
            try {
                currentLibrary = JSON.parse(localStorage.getItem(storageKey)) || [];
            } catch (e) {
                currentLibrary = [];
            }

            const safeImg = (activeAssetState.image && !String(activeAssetState.image).startsWith('data:')) ?
                activeAssetState.image :
                '';

            const newAsset = {
                id: activeAssetState.id,
                slug: activeAssetState.slug,
                title: activeAssetState.title,
                creator: activeAssetState.creator,
                category: activeAssetState.category,
                type: 'Gratis',
                date: '<?= date("d M Y") ?>',
                pipelines: activeAssetState.pipelines.length > 0 ? activeAssetState.pipelines : ['URP'],
                image: safeImg,
                art: activeAssetState.art || 'castle'
            };

            const alreadyExists = currentLibrary.some(item =>
                String(item.id) === String(newAsset.id) ||
                (item.title && item.title.trim().toLowerCase() === newAsset.title.trim().toLowerCase())
            );
            if (!alreadyExists) {
                currentLibrary.unshift(newAsset);
                localStorage.setItem(storageKey, JSON.stringify(currentLibrary));
            }

            const rawCreator = String(activeAssetState.creator || '').trim();
            const cleanCreatorKey = rawCreator.toLowerCase().replace(/[^a-z0-9]/g, '');
            const assetKeys = [
                'indofx_seller_assets_' + cleanCreatorKey,
                'indofx_seller_assets_' + rawCreator
            ];

            assetKeys.forEach(k => {
                try {
                    let sAssets = JSON.parse(localStorage.getItem(k)) || [];
                    sAssets = sAssets.map(sa => {
                        if (String(sa.id) === String(activeAssetState.id) || sa.title === activeAssetState.title) {
                            const currentCount = parseInt(String(sa.downloads || '0').replace(/[^0-9]/g, ''), 10) || 0;
                            sa.downloads = (currentCount + 1) + 'x Unduhan';
                        }
                        return sa;
                    });
                    localStorage.setItem(k, JSON.stringify(sAssets));
                } catch (e) {}
            });

            try {
                let pubCatalog = JSON.parse(localStorage.getItem('indofx_public_catalog')) || [];
                pubCatalog = pubCatalog.map(pa => {
                    if (String(pa.id) === String(activeAssetState.id) || pa.title === activeAssetState.title) {
                        const currentCount = parseInt(String(pa.downloads || '0').replace(/[^0-9]/g, ''), 10) || 0;
                        pa.downloads = (currentCount + 1) + 'x Unduhan';
                    }
                    return pa;
                });
                localStorage.setItem('indofx_public_catalog', JSON.stringify(pubCatalog));
            } catch (e) {}

            window.location.href = '/library';
        }

        document.addEventListener('DOMContentLoaded', function() {
            initDetailNavbarDropdown();
            loadDynamicAssetContent();

            if (window.location.hash === '#tab-ulasan' || window.location.hash === '#ulasan') {
                switchDetailTab(null, 'tab-ulasan');
            }
        });
    </script>
</body>

</html>