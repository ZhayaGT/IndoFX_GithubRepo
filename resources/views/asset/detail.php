<?php
$supabaseUrl     = $_ENV['SUPABASE_URL'] ?? $_SERVER['SUPABASE_URL'] ?? getenv('SUPABASE_URL') ?? '';
$storageBasePath = rtrim($supabaseUrl, '/') . '/storage/v1/object/public/asset-previews/catalog/';

function getDetailImageUrl($path, $basePath) {
    if (empty($path)) {
        return "https://via.placeholder.com/700x420/2C3A47/FFFFFF?text=Gambar+Kosong";
    }
    if (strpos($path, 'http') === 0 || strpos($path, '/') === 0) {
        return $path;
    }
    return $basePath . $path;
}

$gallery      = !empty($detail['gallery']) ? $detail['gallery'] : [''];
$numericPrice = (float) ($asset['price'] ?? 0);
$isGratis     = ($numericPrice <= 0);
$isLoggedIn   = isset($_SESSION['user_id']);
$isSellerSelf = $isLoggedIn && isset($asset['seller_id']) && ((int) $_SESSION['user_id'] === (int) $asset['seller_id']);
$assetLicense = (string) ($asset['lisensi'] ?? ($detail['license'] ?? 'Standard Commercial'));
$fileFormat   = (string) ($detail['file_format'] ?? '.unitypackage');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?></title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS & Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- CSS Utama & CSS Detail -->
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/detail.css">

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
            height: 420px;
            width: 100%;
        }

        .thumb-gallery-row {
            display: flex;
            gap: 12px;
            margin-bottom: 28px;
            flex-wrap: wrap;
        }

        .thumb-card {
            position: relative;
            height: 68px;
            border-radius: 6px;
            overflow: hidden;
            border: 1.5px solid #c9b8ac;
            cursor: pointer;
            background-color: #2b2129;
            transition: all 0.15s ease;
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

        .thumb-card.active {
            border: 2.5px solid var(--indofx-orange);
            box-shadow: 0 0 0 2px rgba(237, 107, 29, 0.25);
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
            gap: 24px;
            margin-bottom: 14px;
        }

        .detail-nav-tabs .tab-link {
            font-size: 0.92rem;
            font-weight: 500;
            color: var(--indofx-text-muted);
            text-decoration: underline;
            text-underline-offset: 4px;
            padding-bottom: 4px;
            border-bottom: 2px solid transparent;
            transition: all 0.15s ease;
        }

        .detail-nav-tabs .tab-link.active {
            color: var(--indofx-text-main);
            font-weight: 800;
            text-decoration: none;
            border-bottom: 2px solid var(--indofx-text-main);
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
            border: 1.2px solid #7A685D;
            border-radius: 8px;
            padding: 24px;
            box-shadow: 0 4px 14px rgba(60, 42, 33, 0.05);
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
            border-top: none;
            margin-bottom: 22px;
        }

        .spec-item-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 6px 0;
            border-bottom: none;
            font-size: 0.84rem;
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
            background-color: #FCEEE6;
            color: var(--indofx-text-main) !important;
            border: 1.2px solid var(--indofx-border);
            font-weight: 700;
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
            background-color: #F6DFD2;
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

        .rating-stars {
            color: var(--indofx-orange);
            font-size: 0.92rem;
        }

        .rating-progress {
            height: 6px;
            background-color: #eeddd2;
            border-radius: 999px;
        }

        .bg-orange-rating {
            background-color: var(--indofx-orange) !important;
        }

        .rating-bar-count {
            width: 20px;
            text-align: right;
            color: var(--indofx-text-muted);
            font-weight: 600;
            font-size: 0.78rem;
        }

        .badge-owner {
            background-color: transparent;
            color: var(--indofx-orange);
            border: none;
            font-size: 0.74rem;
            font-weight: 600;
            padding: 0;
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

    <!-- 1. Header Navbar Oranye -->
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

            <?php
                if (empty($_SESSION['user_id'])) {
                    $searchPartial = BASE_PATH . '/resources/views/partials/navbar-search.php';
                    if (file_exists($searchPartial)) {
                        require $searchPartial;
                    }
                }
            ?>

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

    <!-- 2. Main Content Detail Area -->
    <main class="content-detail-wrapper py-4">
        <div class="container-figma">
            <div class="row g-4 align-items-start">

                <!-- ==================== KOLOM KIRI (8 KOLOM) ==================== -->
                <div class="col-12 col-lg-8">

                    <!-- Carousel Slider Gambar Utama Dinamis -->
                    <div id="assetDetailCarousel" class="carousel slide main-preview-card mb-3" data-bs-ride="carousel" data-bs-interval="3500">
                        <div class="carousel-inner h-100">
                            <?php foreach ($gallery as $index => $img): ?>
                                <div class="carousel-item <?= $index === 0 ? 'active' : '' ?> h-100">
                                    <img src="<?= htmlspecialchars(getDetailImageUrl($img, $storageBasePath)) ?>" class="d-block w-100 h-100" style="object-fit: cover;" alt="Preview <?= $index + 1 ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- 4 Thumbnail Galeri Dinamis -->
                    <div class="row g-2 mb-4 thumb-row" style="max-width: 480px;">
                        <?php foreach ($gallery as $index => $img): ?>
                            <div class="col-3">
                                <div class="thumb-card <?= $index === 0 ? 'active' : '' ?>" data-bs-target="#assetDetailCarousel" data-bs-slide-to="<?= $index ?>">
                                    <img src="<?= htmlspecialchars(getDetailImageUrl($img, $storageBasePath)) ?>" class="d-block w-100 h-100" style="object-fit: cover;" alt="Thumb <?= $index + 1 ?>">
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Tab Navigasi Konten -->
                    <div class="detail-nav-tabs d-flex align-items-center gap-4 mb-3">
                        <a href="javascript:void(0)" class="tab-link active" onclick="switchDetailTab(event, 'tab-deskripsi')">Deskripsi</a>
                        <a href="javascript:void(0)" class="tab-link" onclick="switchDetailTab(event, 'tab-changelog')">Changelog</a>
                        <a href="javascript:void(0)" class="tab-link" onclick="switchDetailTab(event, 'tab-ulasan')">Ulasan</a>
                    </div>

                    <!-- Kontainer Konten Tab Putih -->
                    <div class="detail-content-box p-4" id="tabContentArea">

                        <!-- TAB 1: DESKRIPSI DINAMIS -->
                        <div id="tab-deskripsi" class="tab-pane-detail active">
                            <?php if (!empty($detail['description'])): ?>
                                <?php foreach ($detail['description'] as $descParagraf): ?>
                                    <p class="mb-3"><?= nl2br(htmlspecialchars((string) $descParagraf, ENT_QUOTES, 'UTF-8')) ?></p>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="mb-0 text-muted">Belum ada deskripsi untuk aset ini.</p>
                            <?php endif; ?>

                            <?php if (!empty($asset['how_to_use'])): ?>
                                <hr class="section-divider">
                                <h6 class="section-content-title">Cara Penggunaan</h6>
                                <div class="section-text-body"><?= nl2br(htmlspecialchars((string) $asset['how_to_use'], ENT_QUOTES, 'UTF-8')) ?></div>
                            <?php endif; ?>
                        </div>

                        <!-- TAB 2: CHANGELOG DINAMIS -->
                        <div id="tab-changelog" class="tab-pane-detail d-none">
                            <h5 class="fw-bold mb-4 changelog-main-title">Riwayat pembaruan</h5>

                            <?php if (!empty($detail['changelog'])): ?>
                                <?php 
                                $totalChangelog = count($detail['changelog']);
                                foreach ($detail['changelog'] as $idx => $log): 
                                ?>
                                    <div class="changelog-item">
                                        <div class="d-flex justify-content-between align-items-baseline mb-2">
                                            <h6 class="fw-bold mb-0 changelog-version-title">Versi <?= htmlspecialchars($log['version']) ?></h6>
                                            <span class="changelog-date"><?= htmlspecialchars($log['date']) ?></span>
                                        </div>
                                        <ul class="changelog-list mb-0">
                                            <?php foreach ($log['notes'] as $note): ?>
                                                <li><?= htmlspecialchars($note) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                    <?php if ($idx < $totalChangelog - 1): ?>
                                        <hr class="changelog-divider">
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted">Belum ada riwayat pembaruan.</p>
                            <?php endif; ?>
                        </div>

                        <!-- TAB 3: ULASAN DINAMIS -->
                        <div id="tab-ulasan" class="tab-pane-detail d-none">
                            <!-- Box Ringkasan Rating Atas -->
                            <div class="rating-summary-box p-3 mb-4">
                                <div class="row align-items-center g-3">
                                    <div class="col-12 col-sm-4 text-center text-sm-start ps-sm-3">
                                        <div class="d-flex align-items-baseline justify-content-center justify-content-sm-start gap-1">
                                            <span class="rating-big-score"><?= number_format($reviewSummary['average'] ?? 0, 1, ',', '.') ?></span>
                                            <span class="rating-out-of">/ 5</span>
                                        </div>
                                        <div class="rating-stars my-1">
                                            <?php
                                            $avgRating = round($reviewSummary['average'] ?? 0);
                                            for ($i = 1; $i <= 5; $i++) {
                                                echo $i <= $avgRating ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>';
                                            }
                                            ?>
                                        </div>
                                        <span class="rating-subtext d-block">Dari <?= $reviewSummary['total'] ?? 0 ?> ulasan</span>
                                    </div>

                                    <div class="col-12 col-sm-8 pe-sm-3">
                                        <?php for ($star = 5; $star >= 1; $star--): 
                                            $count = $reviewSummary['counts'][$star] ?? 0;
                                            $percent = ($reviewSummary['total'] ?? 0) > 0 ? ($count / ($reviewSummary['total'] ?? 1)) * 100 : 0;
                                        ?>
                                            <div class="rating-bar-row d-flex align-items-center gap-2 mb-1">
                                                <span class="rating-bar-label"><?= $star ?> ★</span>
                                                <div class="progress flex-grow-1 rating-progress">
                                                    <div class="progress-bar bg-orange-rating" style="width: <?= $percent ?>%;"></div>
                                                </div>
                                                <span class="rating-bar-count"><?= $count ?></span>
                                            </div>
                                        <?php endfor; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Header List Ulasan -->
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0 changelog-main-title">Ulasan pembeli</h6>
                                <span class="changelog-date"><?= $reviewSummary['total'] ?? 0 ?> ulasan</span>
                            </div>

                            <!-- List Ulasan Dinamis -->
                            <?php if (!empty($reviews)): ?>
                                <?php 
                                $totalReviews = count($reviews);
                                foreach ($reviews as $idx => $review): 
                                ?>
                                    <div class="review-item mb-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="fw-bold reviewer-name"><?= htmlspecialchars($review['name'] ?? 'Anonim') ?></span>
                                                <span class="badge-owner">Pembeli terverifikasi</span>
                                            </div>
                                            <span class="changelog-date"><?= htmlspecialchars($review['date'] ?? '') ?></span>
                                        </div>
                                        <div class="rating-stars small mb-2">
                                            <?php
                                            $ratingScore = (int)($review['rating'] ?? 0);
                                            for ($i = 1; $i <= 5; $i++) {
                                                echo $i <= $ratingScore ? '<i class="bi bi-star-fill"></i>' : '<i class="bi bi-star"></i>';
                                            }
                                            ?>
                                        </div>
                                        <h6 class="fw-bold review-title mb-1"><?= htmlspecialchars($review['title'] ?? '') ?></h6>
                                        <p class="mb-0 review-desc">
                                            <?= nl2br(htmlspecialchars($review['body'] ?? '')) ?>
                                        </p>
                                    </div>
                                    <?php if ($idx < $totalReviews - 1): ?>
                                        <hr class="changelog-divider">
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted text-center mt-4">Belum ada ulasan untuk aset ini.</p>
                            <?php endif; ?>
                        </div>

                    </div>
                </div>

                <div class="col-12 col-lg-4">
                    <div class="asset-purchase-card p-4">
                        <span class="asset-category-tag d-block mb-1"><?= mb_strtoupper(htmlspecialchars((string) ($categoryLabel ?? 'KATEGORI'), ENT_QUOTES, 'UTF-8')) ?></span>
                        <h2 class="asset-detail-title mb-1"><?= htmlspecialchars((string) ($asset['title'] ?? 'Judul Aset'), ENT_QUOTES, 'UTF-8') ?></h2>
                        <p class="detail-creator-line mb-3">
                            Oleh <a href="/creator/profile?id=<?= htmlspecialchars((string) ($asset['seller_public_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" class="creator-link fw-bold">
                                <?= htmlspecialchars((string) ($asset['seller_name'] ?? 'Studio Kreator'), ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </p>

                        <?php if (empty($isOwned)): ?>
                            <span class="price-label-text d-block">Harga Aset</span>
                            <h3 class="price-amount-text">
                                <?= $isGratis ? 'Gratis' : 'Rp' . number_format($numericPrice, 0, ',', '.') ?>
                            </h3>
                        <?php endif; ?>

                        <!-- Urutan spesifikasi sesuai Figma: 4 baris jika belum dimiliki, 3 baris jika sudah dimiliki -->
                        <div class="specs-table-box">
                            <div class="spec-item-row">
                                <span class="label-col">Versi Unity</span>
                                <?php $unityVersion = $asset['unity_version'] ?? ($detail['unity_versions'] ?? 'Semua Versi'); ?>
                                <span class="val-col"><?= htmlspecialchars((string) $unityVersion, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="spec-item-row">
                                <span class="label-col">Render Pipeline</span>
                                <?php
                                $pipelineData = $asset['render_pipeline'] ?? ($detail['pipelines'] ?? ['Any']);
                                $pipelineText = is_array($pipelineData) ? implode(', ', $pipelineData) : (string) $pipelineData;
                                ?>
                                <span class="val-col"><?= htmlspecialchars($pipelineText, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="spec-item-row">
                                <span class="label-col">Format File</span>
                                <span class="val-col"><?= htmlspecialchars((string) ($detail['file_format'] ?? '.unitypackage'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <?php if (empty($isOwned)): ?>
                                <div class="spec-item-row">
                                    <span class="label-col">Lisensi</span>
                                    <span class="val-col" id="displayLicense"><?= htmlspecialchars((string) ($asset['lisensi'] ?? ($detail['license'] ?? 'Standard Commercial')), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Tombol Aksi Sesuai Figma -->
                        <div id="actionButtonWrapper" class="d-grid gap-2">
                            <?php if ($isSellerSelf): ?>
                                <a href="/dashboard/add-asset?edit_id=<?= (int) ($asset['id'] ?? 0) ?>" class="btn-figma-add-cart-outline">
                                    Kelola Aset Anda
                                </a>

                            <?php elseif (!empty($isOwned)): ?>
                                <a href="/library/download?id=<?= urlencode((string) ($asset['id'] ?? '')) ?>" class="btn-download-package">
                                    <i class="bi bi-download"></i>
                                    <span>Unduh</span>
                                </a>

                            <?php elseif ($isGratis): ?>
                                <?php if ($isLoggedIn): ?>
                                    <button type="button" id="btnDownloadFree" class="btn-download-package" onclick="claimAndDownload(<?= (int) ($asset['id'] ?? 0) ?>)">
                                        <i class="bi bi-download"></i>
                                        <span>Unduh</span>
                                    </button>
                                    <button type="button" id="btnClaimLibrary" class="btn-figma-free-library" onclick="claimToLibrary(<?= (int) ($asset['id'] ?? 0) ?>)">
                                        Tambahkan ke Library
                                    </button>
                                <?php else: ?>
                                    <a href="/login" class="btn-figma-guest-login">
                                        <span class="link-masuk">Masuk</span>&nbsp;untuk menambahkan ke Library
                                    </a>
                                <?php endif; ?>

                            <?php else: ?>
                                <?php $checkoutUrl = '/checkout?' . http_build_query(['asset_id' => $asset['public_id'] ?? '']); ?>
                                <a href="<?= $isLoggedIn ? htmlspecialchars($checkoutUrl, ENT_QUOTES, 'UTF-8') : '/login' ?>" class="btn-figma-buy-orange" id="btnBuyPrimary">
                                    Beli
                                </a>

                                <?php if ($isLoggedIn): ?>
                                    <form action="/cart/add" method="POST" class="d-grid m-0 p-0">
                                        <input type="hidden" name="asset_id" value="<?= (int) ($asset['id'] ?? 0) ?>">
                                        <button type="submit" class="btn-figma-add-cart-outline">
                                            Tambahkan ke Keranjang
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <a href="/login" class="btn-figma-add-cart-outline">
                                        Tambahkan ke Keranjang
                                    </a>
                                <?php endif; ?>
                            <?php endif; ?>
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

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/assets/js/navbar-auth.js"></script>
    <script>
        // 1. Fungsi Berpindah Tab (Deskripsi, Changelog, Ulasan)
        function switchDetailTab(evt, tabId) {
            document.querySelectorAll('.detail-nav-tabs .tab-link').forEach(link => link.classList.remove('active'));
            document.querySelectorAll('.tab-pane-detail').forEach(pane => pane.classList.add('d-none'));

            if (evt && evt.currentTarget) {
                 evt.currentTarget.classList.add('active');
            } else {
                 const targetLink = document.querySelector(`.detail-nav-tabs .tab-link[onclick*="${tabId}"]`);
                 if(targetLink) targetLink.classList.add('active');
            }
            
            const targetPane = document.getElementById(tabId);
            if (targetPane) {
                targetPane.classList.remove('d-none');
            }
        }

        // 2. Klaim aset gratis ke Library (Supabase entitlements)
        function claimToLibrary(assetId) {
            const btn = document.getElementById('btnClaimLibrary');
            if (btn) {
                btn.disabled = true;
                btn.innerText = 'Menambahkan...';
            }

            fetch('/api/library/add', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: assetId })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    alert('Aset berhasil ditambahkan ke Library Anda!');
                    window.location.reload(); // Refresh agar berubah ke tampilan "Sudah Dimiliki"
                } else {
                    alert(data.message || 'Gagal menambahkan ke Library.');
                    if (btn) {
                        btn.disabled = false;
                        btn.innerText = 'Tambahkan ke Library';
                    }
                }
            })
            .catch(() => {
                alert('Terjadi kesalahan jaringan.');
                if (btn) {
                    btn.disabled = false;
                    btn.innerText = 'Tambahkan ke Library';
                }
            });
        }

        // 3. Klaim aset gratis otomatis lalu langsung mulai unduhan
        function claimAndDownload(assetId) {
            fetch('/api/library/add', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: assetId })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    window.location.href = '/library/download?id=' + encodeURIComponent(assetId);
                } else {
                    alert(data.message || 'Gagal memproses unduhan.');
                }
            })
            .catch(() => alert('Terjadi kesalahan jaringan.'));
        }

        // 4. Sinkronisasi Border Aktif pada Thumbnail saat Carousel Bergeser
        document.addEventListener('DOMContentLoaded', function() {
            const detailCarousel = document.getElementById('assetDetailCarousel');
            const thumbCards = document.querySelectorAll('.thumb-row .thumb-card');

            if (detailCarousel) {
                detailCarousel.addEventListener('slide.bs.carousel', function(event) {
                    thumbCards.forEach(card => card.classList.remove('active'));
                    if (thumbCards[event.to]) {
                        thumbCards[event.to].classList.add('active');
                    }
                });
            }

            // Tangani tab dari URL hash (misal: /detail#ulasan)
            if (window.location.hash === '#tab-ulasan' || window.location.hash === '#ulasan') {
                switchDetailTab(null, 'tab-ulasan');
            }
        });
    </script>
</body>

</html>