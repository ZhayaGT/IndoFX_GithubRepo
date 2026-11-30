<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

$reqId         = $_GET['id'] ?? '1';
$reqSlug       = $_GET['slug'] ?? '';
$assetId       = $reqId;
$assetTitle    = $_GET['title'] ?? 'Memuat Aset...';
$assetCreator  = $_GET['creator'] ?? 'Kreator IndoFX';
$assetCategory = $_GET['category'] ?? 'SHADER';
$assetUnity    = '2021.3+ / 2022.3 LTS';
$assetPipeline = $_GET['pipeline'] ?? 'URP';
$assetLicense  = 'Komersial';
$assetFormat   = '.unitypackage';
$assetArt      = $_GET['art'] ?? 'castle';

$userKey = (string)($_SESSION['user_id'] ?? $_SESSION['name'] ?? 'default_user');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($assetTitle) ?> - IndoFX</title>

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
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            color: var(--indofx-text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .content-detail-wrapper {
            background-color: var(--indofx-cream-bg, #FAF0E6);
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

        .thumb-card-item {
            position: relative;
            width: 84px;
            height: 54px;
            border-radius: 6px;
            overflow: hidden;
            border: 1.5px solid var(--indofx-border);
            cursor: pointer;
            background-color: #2b2129;
            flex-shrink: 0;
            transition: all 0.15s ease;
        }

        .thumb-card-item.active {
            border: 2.5px solid var(--indofx-orange);
            box-shadow: 0 0 0 2px rgba(237, 107, 29, 0.25);
        }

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

        .asset-library-card {
            background-color: #ffffff;
            border: 1.5px solid var(--indofx-border);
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
            margin-bottom: 24px;
        }

        .detail-creator-line a {
            color: var(--indofx-text-main) !important;
            font-weight: 800;
            text-decoration: none;
        }

        .specs-table-box {
            border-top: 1px solid #EBDCD1;
            margin-bottom: 26px;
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

        .btn-download-orange {
            background-color: var(--indofx-orange);
            color: #ffffff !important;
            font-weight: 800;
            font-size: 0.95rem;
            border: none;
            border-radius: 6px;
            padding: 12px 18px;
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

        .btn-download-orange:hover {
            background-color: #D85A0E;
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
            gap: 10px;
            font-size: 0.8rem;
            margin-bottom: 5px;
        }

        .rating-bar-label {
            width: 28px;
            color: var(--indofx-text-main);
            font-weight: 700;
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
            transition: width 0.3s ease;
        }

        .rating-bar-num {
            width: 22px;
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

        @media (max-width: 767.98px) {
            .main-preview-card {
                height: 240px;
            }
        }
    </style>
</head>

<body>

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
            <g id="art-water">
                <rect width="700" height="420" fill="#14232C" />
                <ellipse cx="350" cy="240" rx="320" ry="80" fill="#234657" opacity="0.5" />
                <polygon points="180,100 130,360 230,360" fill="#0C171E" />
                <polygon points="350,70 290,370 410,370" fill="#081015" />
                <polygon points="520,90 470,360 570,360" fill="#0C171E" />
                <circle cx="350" cy="160" r="14" fill="#64B5F6" opacity="0.75" />
            </g>
            <g id="art-fire">
                <rect width="700" height="420" fill="#2D1A14" />
                <ellipse cx="350" cy="240" rx="320" ry="80" fill="#572B1B" opacity="0.5" />
                <polygon points="180,100 130,360 230,360" fill="#190E0A" />
                <polygon points="350,70 290,370 410,370" fill="#110906" />
                <polygon points="520,90 470,360 570,360" fill="#190E0A" />
                <circle cx="350" cy="160" r="14" fill="#FF8A65" opacity="0.8" />
            </g>
        </defs>
    </svg>

    <!-- Header Navbar -->
    <nav class="navbar navbar-orange sticky-top">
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

            <div class="search-box-header d-none d-md-flex align-items-center">
                <i class="bi bi-search search-icon-header"></i>
                <input type="text" class="form-control search-input-header" placeholder="Cari aset...">
            </div>

            <div class="d-flex align-items-center gap-3">
                <?php
                $authPartial = BASE_PATH . '/resources/views/partials/navbar-auth.php';
                if (file_exists($authPartial)) {
                    require $authPartial;
                }
                ?>
            </div>
        </div>
    </nav>

    <!-- Konten Detail Unduh -->
    <main class="content-detail-wrapper py-4 flex-grow-1">
        <div class="container-figma">
            <div class="row g-4 align-items-start">

                <!-- Kolom Kiri: Galeri & Tab Deskripsi -->
                <div class="col-12 col-lg-8">
                    <div id="libDetailMediaStage" class="main-preview-card mb-3">
                        <svg class="w-100 h-100 d-block" viewBox="0 0 700 420" preserveAspectRatio="xMidYMid slice">
                            <use href="#art-<?= htmlspecialchars($assetArt) ?>" />
                        </svg>
                    </div>

                    <div class="thumb-gallery-row" id="libThumbGalleryRow"></div>

                    <div class="detail-nav-tabs">
                        <a href="javascript:void(0)" class="tab-link active" onclick="switchDetailTab(event, 'tab-deskripsi')">Deskripsi</a>
                        <a href="javascript:void(0)" class="tab-link" onclick="switchDetailTab(event, 'tab-changelog')">Changelog</a>
                        <a href="javascript:void(0)" class="tab-link" onclick="switchDetailTab(event, 'tab-ulasan')">Ulasan</a>
                    </div>

                    <div class="detail-content-box" id="tabContentArea">
                        <div id="tab-deskripsi" class="tab-pane-detail active">
                            <div class="mb-4">
                                <h6 class="section-content-title">Deskripsi Aset</h6>
                                <div class="section-text-body" id="displayLibAssetDescription">
                                    Memuat deskripsi aset...
                                </div>
                            </div>

                            <hr class="section-divider">

                            <div>
                                <h6 class="section-content-title">Panduan Penggunaan Aset</h6>
                                <div class="section-text-body" id="displayLibAssetHowToUse">
                                    Memuat panduan penggunaan...
                                </div>
                            </div>
                        </div>

                        <div id="tab-changelog" class="tab-pane-detail d-none">
                            <div id="displayLibChangelogContainer">
                                <h6 class="fw-bold mb-2">Versi 1.2.0</h6>
                                <p class="text-muted small mb-0">Pembaruan performa dan dukungan Unity 2022 LTS.</p>
                            </div>
                        </div>

                        <!-- TAB ULASAN DINAMIS -->
                        <div id="tab-ulasan" class="tab-pane-detail d-none">
                            <div id="ratingSummaryWrapper" class="rating-summary-box p-3 mb-4">
                                <div class="row align-items-center g-3">
                                    <div class="col-12 col-sm-4 text-center text-sm-start ps-sm-3">
                                        <div class="d-flex align-items-baseline justify-content-center justify-content-sm-start gap-1">
                                            <span class="rating-big-score" id="ratingBigScore">0,0</span>
                                            <span class="rating-out-of">/ 5</span>
                                        </div>
                                        <div class="rating-stars-gold my-1" id="ratingSummaryStars"></div>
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

                <!-- Kolom Kanan: Card Download -->
                <div class="col-12 col-lg-4">
                    <div class="asset-library-card">
                        <span class="asset-category-tag d-block" id="displayLibCategoryBadge"><?= htmlspecialchars($assetCategory) ?></span>
                        <h2 class="asset-detail-title" id="displayLibAssetTitle"><?= htmlspecialchars($assetTitle) ?></h2>

                        <div class="detail-creator-line">
                            Oleh <a href="/creator/profile?name=<?= urlencode($assetCreator) ?>" id="displayLibCreatorName"><?= htmlspecialchars($assetCreator) ?></a>
                        </div>

                        <div class="specs-table-box">
                            <div class="spec-item-row">
                                <span class="label-col">Versi Unity</span>
                                <span class="val-col" id="displayLibUnityVer"><?= htmlspecialchars($assetUnity) ?></span>
                            </div>
                            <div class="spec-item-row">
                                <span class="label-col">Render Pipeline</span>
                                <span class="val-col" id="displayLibPipeline"><?= htmlspecialchars($assetPipeline) ?></span>
                            </div>
                            <div class="spec-item-row">
                                <span class="label-col">Lisensi</span>
                                <span class="val-col" id="displayLibLicense"><?= htmlspecialchars($assetLicense) ?></span>
                            </div>
                            <div class="spec-item-row">
                                <span class="label-col">Format File</span>
                                <span class="val-col" id="displayLibFormatFile"><?= htmlspecialchars($assetFormat) ?></span>
                            </div>
                        </div>

                        <button type="button" class="btn-download-orange" onclick="downloadFile()">
                            <i class="bi bi-download"></i>
                            <span>Unduh</span>
                        </button>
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
    <script src="/assets/js/navbar-auth.js"></script>
    <script>
        const userKey = <?= json_encode($userKey, JSON_UNESCAPED_UNICODE) ?>;
        const currentAssetId = <?= json_encode((string)$assetId, JSON_UNESCAPED_UNICODE) ?>;
        const currentAssetSlug = <?= json_encode((string)$reqSlug, JSON_UNESCAPED_UNICODE) ?>;

        let activeLibState = {
            id: currentAssetId,
            slug: currentAssetSlug,
            title: <?= json_encode($assetTitle, JSON_UNESCAPED_UNICODE) ?>,
            creator: <?= json_encode($assetCreator, JSON_UNESCAPED_UNICODE) ?>,
            category: <?= json_encode($assetCategory, JSON_UNESCAPED_UNICODE) ?>,
            unity_version: <?= json_encode($assetUnity, JSON_UNESCAPED_UNICODE) ?>,
            pipeline: <?= json_encode($assetPipeline, JSON_UNESCAPED_UNICODE) ?>,
            license: <?= json_encode($assetLicense, JSON_UNESCAPED_UNICODE) ?>,
            format: <?= json_encode($assetFormat, JSON_UNESCAPED_UNICODE) ?>,
            art: <?= json_encode($assetArt, JSON_UNESCAPED_UNICODE) ?>,
            image: '',
            images: [],
            video_url: '',
            changelog: [],
            baseReviews: []
        };

        let libGalleryItems = [];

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

        function selectLibGallerySlide(index) {
            const stage = document.getElementById('libDetailMediaStage');
            const slide = libGalleryItems[index];
            if (!stage || !slide) return;

            document.querySelectorAll('#libThumbGalleryRow .thumb-card-item').forEach((el, idx) => {
                el.classList.toggle('active', idx === index);
            });

            if (slide.type === 'youtube') {
                stage.innerHTML = `
                    <iframe
                        width="100%"
                        height="100%"
                        src="https://www.youtube.com/embed/${slide.youtubeId}?rel=0"
                        title="${String(activeLibState.title || '').replace(/"/g, '&quot;')}"
                        frameborder="0"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        allowfullscreen
                        style="display: block; width: 100%; height: 100%;">
                    </iframe>
                `;
            } else if (slide.type === 'image') {
                stage.innerHTML = `
                    <img src="${slide.src}" alt="${String(activeLibState.title || '').replace(/"/g, '&quot;')}" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                `;
            } else {
                stage.innerHTML = `
                    <svg class="w-100 h-100 d-block" viewBox="0 0 700 420" preserveAspectRatio="xMidYMid slice">
                        <use href="#art-${activeLibState.art || 'castle'}" />
                    </svg>
                `;
            }
        }

        function buildLibMediaGallery() {
            const thumbRow = document.getElementById('libThumbGalleryRow');
            if (!thumbRow) return;

            libGalleryItems = [];
            const ytId = extractYouTubeId(activeLibState.video_url);

            if (ytId) {
                libGalleryItems.push({
                    type: 'youtube',
                    youtubeId: ytId,
                    thumbSrc: `https://img.youtube.com/vi/${ytId}/hqdefault.jpg`
                });
            }

            const imgs = Array.isArray(activeLibState.images) && activeLibState.images.length > 0 ?
                activeLibState.images :
                (activeLibState.image ? [activeLibState.image] : []);

            imgs.forEach(src => {
                if (src && (String(src).startsWith('data:') || String(src).includes('/'))) {
                    libGalleryItems.push({
                        type: 'image',
                        src: src,
                        thumbSrc: src
                    });
                }
            });

            if (libGalleryItems.length === 0) {
                libGalleryItems.push({
                    type: 'svg',
                    thumbSrc: ''
                });
            }

            thumbRow.innerHTML = libGalleryItems.map((item, idx) => {
                const activeCls = idx === 0 ? 'active' : '';
                if (item.type === 'youtube') {
                    return `
                        <div class="thumb-card-item ${activeCls}" onclick="selectLibGallerySlide(${idx})" title="Putar Video Pratinjau YouTube">
                            <img src="${item.thumbSrc}" alt="Video YouTube" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                            <span class="thumb-video-play-badge">
                                <i class="bi bi-play-fill"></i>
                            </span>
                        </div>
                    `;
                }
                if (item.type === 'image') {
                    return `
                        <div class="thumb-card-item ${activeCls}" onclick="selectLibGallerySlide(${idx})" title="Gambar ${idx + 1}">
                            <img src="${item.thumbSrc}" alt="Preview ${idx + 1}" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                        </div>
                    `;
                }
                return `
                    <div class="thumb-card-item ${activeCls}" onclick="selectLibGallerySlide(${idx})">
                        <svg class="w-100 h-100 d-block" viewBox="0 0 700 420" preserveAspectRatio="xMidYMid slice">
                            <use href="#art-${activeLibState.art || 'castle'}" />
                        </svg>
                    </div>
                `;
            }).join('');

            selectLibGallerySlide(0);
        }

        function renderLibChangelogList(changelogArr) {
            const container = document.getElementById('displayLibChangelogContainer');
            if (!container) return;

            if (!Array.isArray(changelogArr) || changelogArr.length === 0) {
                container.innerHTML = `
                    <h6 class="fw-bold mb-2">Versi 1.2.0</h6>
                    <p class="text-muted small mb-0">Pembaruan performa dan dukungan ${activeLibState.unity_version}.</p>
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

        function applyAssetDataToUI(assetData) {
            if (assetData) {
                if (assetData.id) activeLibState.id = String(assetData.id);
                if (assetData.slug) activeLibState.slug = String(assetData.slug);
                if (assetData.title) activeLibState.title = assetData.title;

                const resolvedCreator = assetData.creator || assetData.studio || assetData.seller || assetData.seller_name;
                if (resolvedCreator) activeLibState.creator = resolvedCreator;
                if (assetData.category) activeLibState.category = assetData.category;

                if (assetData.license) {
                    activeLibState.license = assetData.license;
                } else if (assetData.price === 0 || String(assetData.price).toLowerCase() === 'gratis') {
                    activeLibState.license = 'Free';
                }

                if (Array.isArray(assetData.pipelines) && assetData.pipelines.length > 0) {
                    activeLibState.pipeline = assetData.pipelines.join(', ');
                } else if (assetData.pipeline || assetData.render_pipeline) {
                    activeLibState.pipeline = assetData.pipeline || assetData.render_pipeline;
                }

                if (assetData.unity_ver || assetData.unity_version || assetData.unity_versions) {
                    activeLibState.unity_version = assetData.unity_ver || assetData.unity_version || assetData.unity_versions;
                }
                if (assetData.format || assetData.file_format || assetData.file_info) {
                    activeLibState.format = assetData.format || assetData.file_format ||
                        (assetData.file_info && assetData.file_info.includes('.zip') ? '.zip' : '.unitypackage');
                }
                if (assetData.image) activeLibState.image = assetData.image;
                if (Array.isArray(assetData.images) && assetData.images.length > 0) {
                    activeLibState.images = assetData.images;
                } else if (Array.isArray(assetData.gallery) && assetData.gallery.length > 0) {
                    activeLibState.images = assetData.gallery;
                }
                if (assetData.video_url) activeLibState.video_url = assetData.video_url;
                if (Array.isArray(assetData.changelog)) activeLibState.changelog = assetData.changelog;
                if (Array.isArray(assetData.reviews)) {
                    activeLibState.baseReviews = assetData.reviews.map(r => ({
                        user_name: r.name || r.user_name || 'Pengguna IndoFX',
                        rating: r.rating || 5,
                        title: r.title || '',
                        comment: r.body || r.comment || '',
                        date: r.date || ''
                    }));
                }

                document.title = activeLibState.title + ' - IndoFX';
                document.getElementById('displayLibCategoryBadge').innerText = activeLibState.category;
                document.getElementById('displayLibAssetTitle').innerText = activeLibState.title;

                const creatorEl = document.getElementById('displayLibCreatorName');
                creatorEl.innerText = activeLibState.creator;
                creatorEl.href = '/creator/profile?name=' + encodeURIComponent(activeLibState.creator);

                document.getElementById('displayLibUnityVer').innerText = activeLibState.unity_version;
                document.getElementById('displayLibPipeline').innerText = activeLibState.pipeline;
                document.getElementById('displayLibLicense').innerText = activeLibState.license;
                document.getElementById('displayLibFormatFile').innerText = activeLibState.format;
            }

            const descEl = document.getElementById('displayLibAssetDescription');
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
                descEl.innerText = rawDesc || ('Paket aset visual ' + activeLibState.title + ' oleh ' + activeLibState.creator + ' untuk pipeline ' + activeLibState.pipeline + '.');
            }

            const howToUseEl = document.getElementById('displayLibAssetHowToUse');
            if (howToUseEl) {
                if (assetData && assetData.how_to_use && assetData.how_to_use.trim() !== '') {
                    howToUseEl.innerText = assetData.how_to_use.trim();
                } else {
                    howToUseEl.innerHTML = '1. Klik tombol Unduh untuk mendapatkan berkas ' + activeLibState.format + '.\n2. Impor berkas package ke project Unity Anda (Assets → Import Package → Custom Package).\n3. Buka demo scene atau masukkan prefab ke hierarchy.';
                }
            }

            renderLibChangelogList(activeLibState.changelog);
            buildLibMediaGallery();
            loadReviews();
        }

        function loadDynamicLibraryAssetDetail() {
            let assetData = null;
            const normId = String(currentAssetId || '').trim().toLowerCase();
            const normSlug = String(currentAssetSlug || '').trim().toLowerCase();
            const normTitle = String(activeLibState.title || '').trim().toLowerCase();

            function matchAsset(item) {
                if (!item) return false;
                const itemId = String(item.id || '').trim().toLowerCase();
                const itemSlug = String(item.slug || '').trim().toLowerCase();
                const itemTitle = String(item.title || '').trim().toLowerCase();
                return (normId && itemId === normId) ||
                    (normSlug && itemSlug === normSlug) ||
                    (normTitle && itemTitle === normTitle);
            }

            try {
                const pub = JSON.parse(localStorage.getItem('indofx_public_catalog')) || [];
                const foundPub = pub.find(matchAsset);
                if (foundPub) assetData = Object.assign({}, foundPub);
            } catch (e) {}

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
                applyAssetDataToUI(assetData);
                return;
            }

            // Lengkapi dari /assets/data/assets.json & /assets/data/asset-details.json untuk aset katalog bawaan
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
                    applyAssetDataToUI(combined);
                } else {
                    applyAssetDataToUI(null);
                }
            });
        }

        function switchDetailTab(evt, tabId) {
            document.querySelectorAll('.detail-nav-tabs .tab-link').forEach(link => link.classList.remove('active'));
            document.querySelectorAll('.tab-pane-detail').forEach(pane => pane.classList.add('d-none'));

            if (evt && evt.currentTarget) {
                evt.currentTarget.classList.add('active');
            }
            const target = document.getElementById(tabId);
            if (target) target.classList.remove('d-none');
        }

        function downloadFile() {
            const fmt = activeLibState.format || '.unitypackage';
            const fileName = activeLibState.title.toLowerCase().replace(/[^a-z0-9]/g, '_') + (fmt.startsWith('.') ? fmt : ('.' + fmt));
            const dummyPackage = `=== INDOFX ASSET FILE ===\nNama Aset: ${activeLibState.title}\nID: ${activeLibState.id}\nFormat: ${fmt}\nLisensi: ${activeLibState.license}\nDiunduh oleh: ${userKey}\nTanggal: ${new Date().toLocaleString()}\n`;

            const blob = new Blob([dummyPackage], {
                type: 'application/octet-stream'
            });
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = fileName;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }

        function loadReviews() {
            const listContainer = document.getElementById('reviewsListContainer');
            if (!listContainer) return;

            let publicReviews = [];
            try {
                publicReviews = JSON.parse(localStorage.getItem('indofx_public_reviews_' + activeLibState.id)) || [];
            } catch (e) {
                publicReviews = [];
            }

            const reviews = [...publicReviews, ...(activeLibState.baseReviews || [])];

            const countBadge = document.getElementById('reviewsCountBadge');
            const summaryBox = document.getElementById('ratingSummaryWrapper');
            const summaryText = document.getElementById('totalReviewsSummaryText');
            const total = reviews.length;

            if (countBadge) countBadge.innerText = total + ' ulasan';

            if (total === 0) {
                if (summaryBox) summaryBox.style.display = 'none';
                listContainer.innerHTML = `
                    <div class="text-center py-4 text-muted">
                        <i class="bi bi-chat-square-text fs-2 d-block mb-1"></i>
                        <p class="mb-0 fw-semibold">Belum ada ulasan untuk aset ini.</p>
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

            reviews.forEach(r => {
                const star = Math.min(5, Math.max(1, parseInt(r.rating, 10) || 5));
                starCounts[star] = (starCounts[star] || 0) + 1;
                sumRating += star;
            });

            const avgRatingFloat = sumRating / total;
            const avgScoreFormatted = avgRatingFloat.toFixed(1).replace('.', ',');

            const bigScoreEl = document.getElementById('ratingBigScore');
            if (bigScoreEl) bigScoreEl.innerText = avgScoreFormatted;
            if (summaryText) summaryText.innerText = `Dari ${total} ulasan`;

            const starsSummaryContainer = document.getElementById('ratingSummaryStars');
            if (starsSummaryContainer) {
                let starsSummaryHtml = '';
                const roundedStar = Math.round(avgRatingFloat);
                for (let s = 1; s <= 5; s++) {
                    starsSummaryHtml += s <= roundedStar ?
                        '<i class="bi bi-star-fill me-1"></i>' :
                        '<i class="bi bi-star me-1" style="color: #eeddd2;"></i>';
                }
                starsSummaryContainer.innerHTML = starsSummaryHtml;
            }

            for (let s = 1; s <= 5; s++) {
                const count = starCounts[s] || 0;
                const percentage = Math.round((count / total) * 100);

                const fillEl = document.getElementById('ratingBarFill_' + s);
                const numEl = document.getElementById('ratingBarNum_' + s);

                if (fillEl) fillEl.style.width = percentage + '%';
                if (numEl) numEl.innerText = count;
            }

            listContainer.innerHTML = reviews.map(r => {
                const rating = Math.min(5, Math.max(1, parseInt(r.rating, 10) || 5));
                let starIcons = '';
                for (let s = 1; s <= 5; s++) {
                    starIcons += s <= rating ?
                        '<i class="bi bi-star-fill text-warning me-1"></i>' :
                        '<i class="bi bi-star text-muted me-1"></i>';
                }

                return `
                    <div class="review-item-block">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <div class="d-flex align-items-center gap-2">
                                <strong style="color: var(--indofx-text-main);">${r.user_name}</strong>
                                <span class="badge-owner">Pemilik aset</span>
                            </div>
                            <span class="text-muted small">${r.date}</span>
                        </div>
                        <div class="mb-1" style="font-size: 0.85rem;">${starIcons}</div>
                        ${r.title ? `<h6 class="fw-bold mb-1" style="color: var(--indofx-text-main); font-size: 0.95rem;">${r.title}</h6>` : ''}
                        <p class="mb-0 text-secondary" style="font-size: 0.88rem; line-height: 1.6;">${r.comment}</p>
                    </div>
                `;
            }).join('');
        }

        document.addEventListener('DOMContentLoaded', function() {
            loadDynamicLibraryAssetDetail();
        });
    </script>
</body>

</html>