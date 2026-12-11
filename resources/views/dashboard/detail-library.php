<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

$asset   = $asset ?? [];
$images  = $images ?? [];
$files   = $files ?? [];
$reviews = $reviews ?? [];

$assetId        = (int) ($asset['id'] ?? 0);
$assetTitle     = (string) ($asset['title'] ?? 'Aset IndoFX');
$assetCreator   = (string) ($asset['creator_name'] ?? 'Kreator IndoFX');
$sellerPublicId = (string) ($asset['seller_public_id'] ?? '');
$assetCategory  = strtoupper((string) ($asset['category_name'] ?? 'ASET'));
$assetUnity     = (string) ($asset['unity_version'] ?? 'Semua Versi');
$assetPipeline  = (string) ($asset['render_pipeline'] ?? 'Any');
$assetDesc      = str_replace(['\\r\\n', '\\n', '\\r'], "\n", trim((string) ($asset['description'] ?? '')));
$assetHowToUse  = str_replace(['\\r\\n', '\\n', '\\r'], "\n", trim((string) ($asset['how_to_use'] ?? '')));
$rawVideoUrl    = trim((string) ($asset['preview_video_url'] ?? ''));

$latestFile = $files[0] ?? null;
$detectedExt = '';
if ($latestFile) {
    $detectedExt = trim((string) ($latestFile['extension'] ?? ''));
    if ($detectedExt === '') {
        $sourceName  = (string) ($latestFile['file_path'] ?? $latestFile['original_name'] ?? '');
        $detectedExt = pathinfo($sourceName, PATHINFO_EXTENSION);
    }
}
$assetFormat = '.' . ltrim(strtolower($detectedExt !== '' ? $detectedExt : 'zip'), '.');

// URL Publik Bucket: asset-previews/{seller_id}/{asset_id}/...
$supabaseUrl    = rtrim((string) ($_ENV['SUPABASE_URL'] ?? $_SERVER['SUPABASE_URL'] ?? getenv('SUPABASE_URL') ?: ''), '/');
$previewBaseUrl = $supabaseUrl !== '' ? "{$supabaseUrl}/storage/v1/object/public/asset-previews/" : '';

$resolvePreviewUrl = function (?string $rawPath) use ($previewBaseUrl): string {
    $path = trim((string) $rawPath);
    if ($path === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $path) || str_starts_with($path, '/') || str_starts_with($path, 'data:')) {
        return $path;
    }
    $clean = ltrim($path, '/');
    $clean = preg_replace('#^asset-previews/#', '', $clean) ?? $clean;
    return $previewBaseUrl !== '' ? $previewBaseUrl . $clean : '/' . $clean;
};

$fallbackSvgData = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='700' height='420' viewBox='0 0 700 420'%3E%3Crect width='700' height='420' fill='%23241E24'/%3E%3Cellipse cx='350' cy='210' rx='300' ry='70' fill='%23433742' opacity='0.5'/%3E%3Cpolygon points='180,90 140,360 220,360' fill='%23151115'/%3E%3Cpolygon points='350,60 290,370 410,370' fill='%23100D10'/%3E%3Cpolygon points='520,80 480,360 560,360' fill='%23151115'/%3E%3Ccircle cx='350' cy='150' r='14' fill='%23C4B5A5' opacity='0.8'/%3E%3C/svg%3E";

// Susun slide media: Video (YouTube atau MP4 langsung dari asset-previews) lebih dulu, lalu gambar
$mediaSlides = [];

if ($rawVideoUrl !== '') {
    if (preg_match('/(?:youtube\.com\/(?:watch\?.*v=|embed\/|v\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $rawVideoUrl, $m)) {
        $youtubeId     = $m[1];
        $mediaSlides[] = [
            'type'  => 'youtube',
            'src'   => 'https://www.youtube-nocookie.com/embed/' . $youtubeId . '?rel=0',
            'thumb' => 'https://img.youtube.com/vi/' . $youtubeId . '/hqdefault.jpg',
        ];
    } else {
        $resolvedVideo = $resolvePreviewUrl($rawVideoUrl);
        if ($resolvedVideo !== '') {
            $mediaSlides[] = [
                'type'  => 'video',
                'src'   => $resolvedVideo,
                'thumb' => '',
            ];
        }
    }
}

foreach ($images as $imgRow) {
    $rawImg = is_array($imgRow) ? (string) ($imgRow['image_path'] ?? '') : (string) $imgRow;
    $url    = $resolvePreviewUrl($rawImg);
    if ($url !== '') {
        $mediaSlides[] = [
            'type'  => 'image',
            'src'   => $url,
            'thumb' => $url,
        ];
    }
}

// Ringkasan Rating Ulasan di sisi server
$totalReviews = count($reviews);
$starCounts   = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$sumRating    = 0;

foreach ($reviews as $r) {
    $score = max(1, min(5, (int) ($r['rating'] ?? 5)));
    $starCounts[$score]++;
    $sumRating += $score;
}
$avgRating = $totalReviews > 0 ? round($sumRating / $totalReviews, 1) : 0;
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($assetTitle, ENT_QUOTES, 'UTF-8') ?> - IndoFX</title>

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
            --indofx-border: #7A685D;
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
            padding: 32px 0 54px 0;
        }

        .main-preview-card {
            border-radius: 8px;
            overflow: hidden;
            border: 1.2px solid #7A685D;
            background-color: #181418;
            height: 420px;
            width: 100%;
        }

        .thumb-gallery-row {
            display: flex;
            gap: 12px;
            margin-bottom: 24px;
            flex-wrap: wrap;
        }

        .thumb-card-item {
            position: relative;
            width: 96px;
            height: 62px;
            border-radius: 6px;
            overflow: hidden;
            border: 1.5px solid #c9b8ac;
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
            color: #ED6B1D;
            background: #ffffff;
            border-radius: 50%;
            width: 26px;
            height: 26px;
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
            border: 1px solid #d9c8bc;
            font-size: 0.88rem;
            line-height: 1.65;
            color: var(--indofx-text-main);
            padding: 24px;
        }

        .section-content-title {
            font-size: 0.98rem;
            font-weight: 800;
            color: #1a1a1a;
            margin-bottom: 8px;
        }

        .section-divider {
            border: none;
            border-top: 1px solid #ebdcd1;
            margin: 22px 0;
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

        .changelog-list {
            padding-left: 18px;
            margin-bottom: 0;
            color: #3C2A21;
        }

        .changelog-list li::marker {
            color: var(--indofx-orange);
        }

        .asset-library-card {
            background-color: #ffffff;
            border: 1.2px solid #7A685D;
            border-radius: 8px;
            padding: 24px;
            box-shadow: 0 4px 14px rgba(60, 42, 33, 0.05);
        }

        .asset-category-tag {
            font-size: 0.75rem;
            font-weight: 800;
            color: var(--indofx-text-main);
            letter-spacing: 0.6px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        .asset-detail-title {
            font-size: 1.45rem;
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
            margin-bottom: 20px;
        }

        .detail-creator-line a {
            color: var(--indofx-text-main) !important;
            font-weight: 800;
            text-decoration: none;
        }

        .detail-creator-line a:hover {
            text-decoration: underline;
        }

        .specs-table-box {
            margin-bottom: 22px;
        }

        .spec-item-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 6px 0;
            font-size: 0.84rem;
        }

        .spec-item-row .label-col {
            color: var(--indofx-text-muted);
        }

        .spec-item-row .val-col {
            font-weight: 800;
            color: var(--indofx-text-main);
            text-align: right;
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
            font-size: 0.92rem;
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
        }

        .rating-bar-num {
            width: 22px;
            text-align: right;
            color: var(--indofx-text-muted);
            font-weight: 600;
        }

        .badge-owner {
            color: var(--indofx-orange);
            font-size: 0.75rem;
            font-weight: 600;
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

    <!-- Header Navbar -->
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
                $authPartial = BASE_PATH . '/resources/views/partials/navbar-auth.php';
                if (file_exists($authPartial)) {
                    require $authPartial;
                }
                ?>
            </div>
        </div>
    </nav>

    <!-- Konten Detail Unduh -->
    <main class="content-detail-wrapper flex-grow-1">
        <div class="container-figma">
            <div class="row g-4 align-items-start">

                <!-- Kolom Kiri: Galeri & Tab -->
                <div class="col-12 col-lg-8">
                    <div id="assetDetailCarousel" class="carousel slide main-preview-card mb-3" data-bs-ride="false">
                        <div class="carousel-inner h-100">
                            <?php if (!empty($mediaSlides)): ?>
                                <?php foreach ($mediaSlides as $idx => $slide): ?>
                                    <div class="carousel-item h-100 <?= $idx === 0 ? 'active' : '' ?>">
                                        <?php if ($slide['type'] === 'youtube'): ?>
                                            <iframe class="w-100 h-100 border-0 youtube-slide-iframe"
                                                    src="<?= htmlspecialchars($slide['src'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-base-src="<?= htmlspecialchars($slide['src'], ENT_QUOTES, 'UTF-8') ?>"
                                                    title="Video Pratinjau Aset"
                                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                                    allowfullscreen>
                                            </iframe>
                                        <?php elseif ($slide['type'] === 'video'): ?>
                                            <video class="w-100 h-100 direct-video-slide"
                                                   controls
                                                   preload="metadata"
                                                   style="object-fit: contain; background-color: #000000;">
                                                <source src="<?= htmlspecialchars($slide['src'], ENT_QUOTES, 'UTF-8') ?>">
                                                Browser Anda tidak mendukung pemutar video HTML5.
                                            </video>
                                        <?php else: ?>
                                            <img src="<?= htmlspecialchars($slide['src'], ENT_QUOTES, 'UTF-8') ?>"
                                                 onerror="this.onerror=null; this.src='<?= htmlspecialchars($fallbackSvgData, ENT_QUOTES, 'UTF-8') ?>';"
                                                 class="w-100 h-100"
                                                 style="object-fit: cover;"
                                                 alt="Preview <?= $idx + 1 ?>">
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="carousel-item active h-100">
                                    <svg class="w-100 h-100 d-block" viewBox="0 0 700 420" preserveAspectRatio="xMidYMid slice">
                                        <use href="#art-castle" />
                                    </svg>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!empty($mediaSlides)): ?>
                        <div class="thumb-gallery-row">
                            <?php foreach ($mediaSlides as $idx => $slide): ?>
                                <div class="thumb-card-item <?= $idx === 0 ? 'active' : '' ?>" onclick="selectGallerySlide(<?= $idx ?>, this)">
                                    <?php if ($slide['type'] === 'video'): ?>
                                        <div class="w-100 h-100 d-flex align-items-center justify-content-center" style="background: #181418;">
                                            <span class="thumb-video-play-badge" title="Putar Video Pratinjau">
                                                <i class="bi bi-play-fill"></i>
                                            </span>
                                        </div>
                                    <?php else: ?>
                                        <img src="<?= htmlspecialchars($slide['thumb'], ENT_QUOTES, 'UTF-8') ?>"
                                             onerror="this.onerror=null; this.src='<?= htmlspecialchars($fallbackSvgData, ENT_QUOTES, 'UTF-8') ?>';"
                                             class="w-100 h-100"
                                             style="object-fit: cover;"
                                             alt="Thumb <?= $idx + 1 ?>">
                                        <?php if ($slide['type'] === 'youtube'): ?>
                                            <span class="thumb-video-play-badge" title="Putar Video Pratinjau">
                                                <i class="bi bi-play-fill"></i>
                                            </span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="detail-nav-tabs">
                        <a href="javascript:void(0)" class="tab-link active" onclick="switchDetailTab(event, 'tab-deskripsi')">Deskripsi</a>
                        <a href="javascript:void(0)" class="tab-link" onclick="switchDetailTab(event, 'tab-changelog')">Changelog</a>
                        <a href="javascript:void(0)" class="tab-link" onclick="switchDetailTab(event, 'tab-ulasan')">Ulasan</a>
                    </div>

                    <div class="detail-content-box" id="tabContentArea">
                        <!-- TAB 1: DESKRIPSI & CARA PENGGUNAAN -->
                        <div id="tab-deskripsi" class="tab-pane-detail">
                            <?php if ($assetDesc !== ''): ?>
                                <p class="mb-0"><?= nl2br(htmlspecialchars($assetDesc, ENT_QUOTES, 'UTF-8')) ?></p>
                            <?php else: ?>
                                <p class="text-muted mb-0">Belum ada deskripsi untuk aset ini.</p>
                            <?php endif; ?>

                            <?php if ($assetHowToUse !== ''): ?>
                                <hr class="section-divider">
                                <h6 class="section-content-title">Cara Penggunaan</h6>
                                <p class="mb-0"><?= nl2br(htmlspecialchars($assetHowToUse, ENT_QUOTES, 'UTF-8')) ?></p>
                            <?php endif; ?>
                        </div>

                        <!-- TAB 2: CHANGELOG -->
                        <div id="tab-changelog" class="tab-pane-detail d-none">
                            <h5 class="fw-bold mb-4 text-dark">Riwayat pembaruan</h5>
                            <?php if (!empty($files)): ?>
                                <?php foreach ($files as $f): ?>
                                    <?php
                                    $ver      = (string) ($f['version'] ?? '1.0.0');
                                    $logDate  = date('d F Y', strtotime((string) ($f['created_at'] ?? 'now')));
                                    $rawNotes = str_replace(['\\r\\n', '\\n', '\\r'], "\n", trim((string) ($f['changelog'] ?? '')));
                                    $notes    = $rawNotes !== ''
                                        ? array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $rawNotes))))
                                        : ['Rilis paket aset versi ' . $ver . '.'];
                                    ?>
                                    <div class="changelog-entry-block">
                                        <div class="d-flex justify-content-between align-items-baseline mb-2 gap-2 flex-wrap">
                                            <h6 class="fw-bold mb-0 text-dark">Versi <?= htmlspecialchars($ver, ENT_QUOTES, 'UTF-8') ?></h6>
                                            <span class="text-muted small"><?= htmlspecialchars($logDate, ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <ul class="changelog-list">
                                            <?php foreach ($notes as $note): ?>
                                                <li><?= htmlspecialchars($note, ENT_QUOTES, 'UTF-8') ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-muted small mb-0">Belum ada riwayat pembaruan.</p>
                            <?php endif; ?>
                        </div>

                        <!-- TAB 3: ULASAN DINAMIS -->
                        <div id="tab-ulasan" class="tab-pane-detail d-none">
                            <?php if ($totalReviews > 0): ?>
                                <div class="rating-summary-box p-3 mb-4">
                                    <div class="row align-items-center g-3">
                                        <div class="col-12 col-sm-4 text-center text-sm-start ps-sm-3">
                                            <div class="d-flex align-items-baseline justify-content-center justify-content-sm-start gap-1">
                                                <span class="rating-big-score"><?= number_format($avgRating, 1, ',', '.') ?></span>
                                                <span class="rating-out-of">/ 5</span>
                                            </div>
                                            <div class="rating-stars-gold my-1">
                                                <?php
                                                $roundedAvg = (int) round($avgRating);
                                                for ($s = 1; $s <= 5; $s++) {
                                                    echo $s <= $roundedAvg
                                                        ? '<i class="bi bi-star-fill me-1"></i>'
                                                        : '<i class="bi bi-star me-1" style="color: #eeddd2;"></i>';
                                                }
                                                ?>
                                            </div>
                                            <span class="d-block text-muted small">Dari <?= $totalReviews ?> ulasan</span>
                                        </div>

                                        <div class="col-12 col-sm-8 pe-sm-3">
                                            <?php for ($s = 5; $s >= 1; $s--):
                                                $cnt = $starCounts[$s];
                                                $pct = (int) round(($cnt / $totalReviews) * 100);
                                            ?>
                                                <div class="rating-bar-row">
                                                    <span class="rating-bar-label"><?= $s ?> ★</span>
                                                    <div class="rating-bar-track">
                                                        <div class="rating-bar-fill" style="width: <?= $pct ?>%;"></div>
                                                    </div>
                                                    <span class="rating-bar-num"><?= $cnt ?></span>
                                                </div>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h6 class="fw-bold mb-0 text-dark">Ulasan pembeli</h6>
                                <span class="text-muted small"><?= $totalReviews ?> ulasan</span>
                            </div>

                            <?php if ($totalReviews > 0): ?>
                                <?php foreach ($reviews as $r): ?>
                                    <?php $score = max(1, min(5, (int) ($r['rating'] ?? 5))); ?>
                                    <div class="review-item-block">
                                        <div class="d-flex justify-content-between align-items-center mb-1 gap-2 flex-wrap">
                                            <div class="d-flex align-items-center gap-2">
                                                <strong style="color: var(--indofx-text-main);"><?= htmlspecialchars((string) $r['user_name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                <span class="badge-owner">Pembeli terverifikasi</span>
                                            </div>
                                            <span class="text-muted small"><?= htmlspecialchars((string) $r['date'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <div class="rating-stars-gold mb-2" style="font-size: 0.85rem;">
                                            <?php for ($s = 1; $s <= 5; $s++): ?>
                                                <?= $s <= $score ? '<i class="bi bi-star-fill me-1"></i>' : '<i class="bi bi-star me-1" style="color: #d9c8bc;"></i>' ?>
                                            <?php endfor; ?>
                                        </div>
                                        <?php if (!empty($r['title'])): ?>
                                            <h6 class="fw-bold mb-1" style="color: var(--indofx-text-main); font-size: 0.94rem;">
                                                <?= htmlspecialchars((string) $r['title'], ENT_QUOTES, 'UTF-8') ?>
                                            </h6>
                                        <?php endif; ?>
                                        <p class="mb-0 text-secondary" style="font-size: 0.88rem; line-height: 1.6;">
                                            <?= nl2br(htmlspecialchars((string) $r['comment'], ENT_QUOTES, 'UTF-8')) ?>
                                        </p>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-4 text-muted">
                                    <i class="bi bi-chat-square-text fs-2 d-block mb-1"></i>
                                    <p class="mb-0 fw-semibold">Belum ada ulasan untuk aset ini.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Kartu Unduh Sesuai Figma -->
                <div class="col-12 col-lg-4">
                    <div class="asset-library-card">
                        <span class="asset-category-tag d-block"><?= htmlspecialchars($assetCategory, ENT_QUOTES, 'UTF-8') ?></span>
                        <h2 class="asset-detail-title"><?= htmlspecialchars($assetTitle, ENT_QUOTES, 'UTF-8') ?></h2>

                        <div class="detail-creator-line">
                            Oleh <a href="/creator/profile<?= $sellerPublicId !== '' ? '?id=' . urlencode($sellerPublicId) : '' ?>"><?= htmlspecialchars($assetCreator, ENT_QUOTES, 'UTF-8') ?></a>
                        </div>

                        <div class="specs-table-box">
                            <div class="spec-item-row">
                                <span class="label-col">Versi Unity</span>
                                <span class="val-col"><?= htmlspecialchars($assetUnity, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="spec-item-row">
                                <span class="label-col">Render Pipeline</span>
                                <span class="val-col"><?= htmlspecialchars($assetPipeline, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="spec-item-row">
                                <span class="label-col">Format File</span>
                                <span class="val-col"><?= htmlspecialchars($assetFormat, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                        </div>

                        <a href="/library/download?id=<?= $assetId ?>" class="btn-download-orange">
                            <i class="bi bi-download"></i>
                            <span>Unduh</span>
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <footer class="footer-main mt-auto">
        <div class="container-figma">
            <div class="footer-center-content">
                <h5 class="footer-brand-title-center">IndoFX</h5>
                <p class="footer-brand-desc-center">
                    Portal distribusi dan marketplace aset CG &amp; VFX berkualitas tinggi buatan lokal, dioptimalkan sepenuhnya untuk industri game Indonesia.
                </p>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function selectGallerySlide(index, el) {
            const carouselEl = document.getElementById('assetDetailCarousel');
            if (carouselEl) {
                const carousel = bootstrap.Carousel.getOrCreateInstance(carouselEl);
                carousel.to(index);
                carouselEl.querySelectorAll('.youtube-slide-iframe').forEach(iframe => {
                    const baseSrc = iframe.getAttribute('data-base-src');
                    if (baseSrc) iframe.src = baseSrc;
                });
                carouselEl.querySelectorAll('.direct-video-slide').forEach(video => {
                    video.pause();
                });
            }
            document.querySelectorAll('.thumb-card-item').forEach(t => t.classList.remove('active'));
            if (el) el.classList.add('active');
        }

        function switchDetailTab(evt, tabId) {
            document.querySelectorAll('.detail-nav-tabs .tab-link').forEach(link => link.classList.remove('active'));
            document.querySelectorAll('.tab-pane-detail').forEach(pane => pane.classList.add('d-none'));

            if (evt && evt.currentTarget) {
                evt.currentTarget.classList.add('active');
            } else {
                const targetLink = document.querySelector(`.detail-nav-tabs .tab-link[onclick*="${tabId}"]`);
                if (targetLink) targetLink.classList.add('active');
            }

            const target = document.getElementById(tabId);
            if (target) target.classList.remove('d-none');
        }

        document.addEventListener('DOMContentLoaded', function() {
            if (window.location.hash === '#ulasan' || window.location.hash === '#tab-ulasan') {
                switchDetailTab(null, 'tab-ulasan');
            } else if (window.location.hash === '#changelog' || window.location.hash === '#tab-changelog') {
                switchDetailTab(null, 'tab-changelog');
            }
        });
    </script>
</body>

</html>