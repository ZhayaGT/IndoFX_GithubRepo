<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

$isEdit      = !empty($asset);
$storeName   = (string) ($storeName ?? $_SESSION['store_name'] ?? $_SESSION['name'] ?? 'Penjual');
$categories  = $categories ?? [];
$assetImages = $assetImages ?? [];
$assetFile   = $assetFile ?? null;

$valTitle      = (string) ($asset['title'] ?? '');
$valCategoryId = (int) ($asset['category_id'] ?? 0);
$valDesc       = str_replace(['\\r\\n', '\\n', '\\r'], "\n", (string) ($asset['description'] ?? ''));
$valChangelog  = str_replace(['\\r\\n', '\\n', '\\r'], "\n", (string) ($assetFile['changelog'] ?? ($asset['changelog'] ?? '')));
$valHowToUse   = str_replace(['\\r\\n', '\\n', '\\r'], "\n", (string) ($asset['how_to_use'] ?? ''));
$valUnityVer   = (string) ($asset['unity_version'] ?? '');
$valLisensi    = (string) ($asset['lisensi'] ?? '');
$valPrice      = isset($asset['price']) ? (int) $asset['price'] : 150000;
$valIsFree     = $isEdit && $valPrice <= 0;
$rawVideoVal   = trim((string) ($asset['preview_video_url'] ?? ''));
$valPipelines  = $isEdit ? strtolower((string) ($asset['render_pipeline'] ?? '')) : 'built-in, urp';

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

// Bedakan apakah preview_video_url berisi link YouTube atau path file .mp4 di Supabase Storage
$isYoutubeVideo   = $rawVideoVal !== '' && (bool) preg_match('/(?:youtube\.com|youtu\.be)/i', $rawVideoVal);
$valVideoUrl      = $isYoutubeVideo ? $rawVideoVal : '';
$existingMp4Url   = (!$isYoutubeVideo && $rawVideoVal !== '') ? $resolvePreviewUrl($rawVideoVal) : '';

$existingImagesJs = [];
foreach ($assetImages as $imgRow) {
    $path = trim((string) ($imgRow['image_path'] ?? ''));
    if ($path === '') continue;
    $url = $resolvePreviewUrl($path);
    $existingImagesJs[] = [
        'dbId' => (int) ($imgRow['id'] ?? 0),
        'name' => basename($path),
        'url'  => $url,
    ];
}

// Format ukuran & tanggal berkas aktif dari tabel asset_files (mode Edit)
$activeFileName = '';
$activeFileMeta = '';
if ($isEdit && !empty($assetFile)) {
    $activeFileName = (string) ($assetFile['original_name'] ?: basename((string) ($assetFile['file_path'] ?? 'package.zip')));
    $sizeBytes      = (int) ($assetFile['file_size'] ?? 0);
    $sizeText       = $sizeBytes >= 1048576
        ? number_format($sizeBytes / 1048576, 1) . ' MB'
        : ($sizeBytes > 0 ? number_format(max(1, $sizeBytes / 1024), 0) . ' KB' : '-');
    $uploadDate     = !empty($assetFile['created_at']) ? date('d M Y', strtotime((string) $assetFile['created_at'])) : '-';
    $activeFileMeta = 'Ukuran: ' . $sizeText . ' • Diunggah: ' . $uploadDate;
}

$licenseOptions = [
    'Standard Unity Asset Store EULA',
    'MIT License',
    'CC BY 4.0',
    'Commercial Single-Seat',
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Edit & Perbarui Aset' : 'Tambah Aset Baru' ?> - IndoFX</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/dashboard.css">

    <style>
        .media-count-badge {
            background-color: #FCEEE6;
            color: #9A4A1C;
            font-size: 0.78rem;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 999px;
        }

        .multi-media-dropzone {
            background-color: #F4F4F4;
            border: 1.5px solid #D0C7C0;
            border-radius: 10px;
            padding: 16px;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .multi-media-dropzone.drag-over {
            border-color: #ED6B1D;
            background-color: #FFF7F2;
        }

        .media-dropzone-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .media-dropzone-hint {
            font-size: 0.82rem;
            color: #5C5552;
        }

        .btn-clear-all-media {
            background: transparent;
            border: none;
            color: #DC2626;
            font-size: 0.8rem;
            font-weight: 700;
            padding: 0;
            cursor: pointer;
        }

        .btn-clear-all-media:hover {
            text-decoration: underline;
        }

        .capacity-status-card {
            background-color: #FFFFFF;
            border: 1px solid #D6D6D6;
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 16px;
        }

        .capacity-progress-track {
            width: 100%;
            height: 6px;
            background-color: #E5E5E5;
            border-radius: 999px;
            overflow: hidden;
            margin-top: 8px;
        }

        .capacity-progress-fill {
            height: 100%;
            width: 0%;
            background-color: #ED6B1D;
            border-radius: 999px;
            transition: width 0.25s ease, background-color 0.2s ease;
        }

        .media-preview-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: stretch;
        }

        .btn-add-more-image {
            width: 155px;
            height: 110px;
            background-color: #FFFFFF;
            border: 1.5px dashed #B8B8B8;
            border-radius: 10px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            color: #4A4A4A;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
            flex-shrink: 0;
        }

        .btn-add-more-image:hover {
            border-color: #ED6B1D;
            color: #ED6B1D;
            background-color: #FFF9F5;
        }

        .media-thumb-card {
            position: relative;
            width: 155px;
            height: 110px;
            border-radius: 10px;
            overflow: hidden;
            border: 1.5px solid #D0C7C0;
            background-color: #1E1E1E;
            flex-shrink: 0;
        }

        .media-thumb-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .media-thumb-badge {
            position: absolute;
            left: 6px;
            bottom: 6px;
            background-color: rgba(26, 26, 26, 0.82);
            color: #FFFFFF;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 4px;
        }

        .media-thumb-badge.primary {
            background-color: #ED6B1D;
        }

        .btn-remove-media-thumb {
            position: absolute;
            top: 6px;
            right: 6px;
            width: 24px;
            height: 24px;
            border-radius: 50%;
            border: none;
            background-color: rgba(220, 38, 38, 0.92);
            color: #FFFFFF;
            font-size: 0.78rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .btn-remove-media-thumb:hover {
            background-color: #B91C1C;
        }

        .active-file-box {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border: 1px solid #D6D6D6;
            border-radius: 8px;
            background-color: #FAFAFA;
        }

        .btn-cancel-upload {
            background-color: #FFFFFF;
            color: #1A1A1A;
            border: 1.5px solid #D0C7C0;
            border-radius: 6px;
            font-weight: 700;
            font-size: 0.9rem;
            padding: 10px 24px;
            text-decoration: none;
            transition: background-color 0.15s ease;
        }

        .btn-cancel-upload:hover {
            background-color: #F7F1EC;
            color: #1A1A1A;
        }

        .btn-submit-dark {
            background-color: #18181B;
            color: #FFFFFF;
            border: 1.5px solid #18181B;
            border-radius: 6px;
            font-weight: 700;
            font-size: 0.9rem;
            padding: 10px 26px;
            transition: background-color 0.15s ease;
        }

        .btn-submit-dark:hover {
            background-color: #2E2E33;
            color: #FFFFFF;
        }
    </style>
</head>

<body class="dashboard-body">

    <!-- 1. Header Navbar Oranye Sesuai Figma -->
    <nav class="navbar navbar-orange sticky-top">
        <div class="container-fluid px-4 d-flex justify-content-between align-items-center">
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none">
                    <path d="M12 2L20.66 7V17L12 22L3.34 17V7L12 2Z" fill="#ED6B1D" stroke="#1A1A1A" stroke-width="1.8" stroke-linejoin="round" />
                    <path d="M12 2L20.66 7L12 12L3.34 7L12 2Z" fill="#FDBA74" stroke="#1A1A1A" stroke-width="1.5" stroke-linejoin="round" />
                    <path d="M12 12V22" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L20.66 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L3.34 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 4.5L16.5 7L12 9.5L7.5 7L12 4.5Z" fill="#FED7AA" stroke="#1A1A1A" stroke-width="1" stroke-linejoin="round" />
                </svg>
                <span class="brand-text">IndoFX</span>
            </a>

            <div class="d-flex align-items-center">
                <?php
                $navShowFullMenu = false;
                $authPartial = BASE_PATH . '/resources/views/partials/navbar-auth.php';
                if (file_exists($authPartial)) {
                    require $authPartial;
                }
                ?>
            </div>
        </div>
    </nav>

    <!-- 2. Konten Form Utama -->
    <main class="py-4 form-page-wrapper">
        <div class="container-form">

            <div class="mb-3">
                <h2 class="dash-page-title mb-0"><?= $isEdit ? 'Edit &amp; Perbarui Aset' : 'Tambah Aset Baru' ?></h2>
            </div>

            <?php if (!empty($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger py-2 px-3 mb-3 small">
                    <?= htmlspecialchars((string) $_SESSION['error_msg'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['error_msg']); ?>
            <?php endif; ?>

            <?php if ($isEdit): ?>
                <!-- Banner Pemberitahuan Re-moderasi Sesuai Figma -->
                <div class="alert d-flex align-items-start gap-2 mb-4 small" style="background-color: #F6D5CE; border: 1px solid #E9B5AA; color: #3D1F1A; border-radius: 8px;">
                    <i class="bi bi-exclamation-triangle-fill mt-1 text-dark"></i>
                    <div>
                        <strong>Pemberitahuan Re-moderasi:</strong> Pengubahan berkas paket utama atau penetapan harga baru akan mengubah status aset menjadi <strong>pending</strong> untuk pemeriksaan ulang oleh Admin.
                    </div>
                </div>
            <?php endif; ?>

            <form action="<?= $isEdit ? '/dashboard/edit-asset' : '/dashboard/add-asset' ?>" method="POST" enctype="multipart/form-data" id="assetForm">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="asset_id" value="<?= (int) $asset['id'] ?>">
                <?php endif; ?>

                <!-- Penanda bahwa form mengirim daftar ID gambar lama yang dipertahankan -->
                <input type="hidden" name="has_keep_images_sync" value="1">
                <input type="hidden" name="remove_preview_video" id="removePreviewVideoFlag" value="0">
                <div id="keepImagesHiddenContainer"></div>

                <!-- CARD 1: INFORMASI ASET -->
                <div class="form-section-card p-4 mb-4">
                    <h5 class="form-section-title mb-3">Informasi Aset</h5>

                    <div class="mb-3">
                        <label for="asset_title" class="form-label form-field-label">Judul Aset</label>
                        <input type="text" class="form-control form-field-input" id="asset_title" name="title"
                            value="<?= htmlspecialchars($valTitle, ENT_QUOTES, 'UTF-8') ?>" placeholder="Judul Aset Anda" required>
                    </div>

                    <div class="mb-3">
                        <label for="category_id" class="form-label form-field-label">Kategori Aset</label>
                        <select class="form-select form-field-input" id="category_id" name="category_id" required>
                            <option value="" disabled <?= $valCategoryId === 0 ? 'selected' : '' ?>>Pilih Minimal 1 Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" <?= $valCategoryId === (int) $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars((string) $cat['name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label form-field-label">Deskripsi Aset</label>
                        <textarea class="form-control form-field-input" id="description" name="description" rows="4"
                            placeholder="Tulis deskripsi lengkap aset Anda..." required><?= htmlspecialchars($valDesc, ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <!-- Field Changelog (Tampil untuk Tambah Aset Baru maupun Mode Edit) -->
                    <div class="mb-0">
                        <label for="changelog" class="form-label form-field-label">
                            <?= $isEdit ? 'Changelog Pembaruan' : 'Changelog Rilis Awal (v1.0.0)' ?>
                        </label>
                        <?php if ($isEdit && $valChangelog !== ''): ?>
                            <div class="px-3 py-2 mb-2 rounded-2 small" style="background-color: #F8F4F0; border: 1px solid #E2D5CB; color: #5C4D44;">
                                <strong>Catatan versi sebelumnya (v<?= htmlspecialchars((string) ($assetFile['version'] ?? '1.0.0'), ENT_QUOTES, 'UTF-8') ?>):</strong>
                                <div class="mt-1"><?= nl2br(htmlspecialchars($valChangelog, ENT_QUOTES, 'UTF-8')) ?></div>
                            </div>
                        <?php endif; ?>
                        <textarea class="form-control form-field-input" id="changelog" name="changelog" rows="3"
                            placeholder="<?= $isEdit
                                ? 'Tuliskan catatan perubahan untuk versi terbaru (satu poin per baris)...'
                                : 'Tuliskan catatan rilis awal aset versi 1.0.0 (satu poin per baris, opsional)...' ?>"></textarea>
                        <div class="text-muted mt-1" style="font-size: 0.76rem;">
                            <?= $isEdit
                                ? 'Kosongkan jika ingin menggunakan catatan pembaruan otomatis saat mengunggah berkas versi baru.'
                                : 'Kosongkan jika ingin menggunakan catatan bawaan: "Rilis awal paket aset versi 1.0.0."' ?>
                        </div>
                    </div>
                </div>

                <!-- CARD 2: KOMPATIBILITAS & LISENSI -->
                <div class="form-section-card p-4 mb-4">
                    <h5 class="form-section-title mb-3">Kompatibilitas &amp; Lisensi</h5>

                    <div class="mb-3">
                        <label for="unity_version" class="form-label form-field-label">Versi Unity Minimum</label>
                        <select class="form-select form-field-input" id="unity_version" name="unity_version" required>
                            <option value="" disabled <?= $valUnityVer === '' ? 'selected' : '' ?>>Pilih versi minimum yang kompatibel</option>
                            <option value="2021.3 LTS" <?= stripos($valUnityVer, '2021') !== false ? 'selected' : '' ?>>Unity 2021.3 LTS</option>
                            <option value="2022.3 LTS" <?= stripos($valUnityVer, '2022') !== false ? 'selected' : '' ?>>Unity 2022.3 LTS</option>
                            <option value="2023.2" <?= stripos($valUnityVer, '2023') !== false ? 'selected' : '' ?>>Unity 2023.2</option>
                            <option value="Unity 6" <?= stripos($valUnityVer, '6') !== false ? 'selected' : '' ?>>Unity 6</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label form-field-label d-block mb-2">Render Pipeline Didukung (Pilih semua yang sesuai) *</label>
                        <div class="d-flex align-items-center gap-4 flex-wrap">
                            <div class="form-check">
                                <input class="form-check-input form-checkbox-custom" type="checkbox" name="render_pipeline[]" value="Built-in" id="pipe_builtin"
                                    <?= stripos($valPipelines, 'built') !== false ? 'checked' : '' ?>>
                                <label class="form-check-label form-check-text" for="pipe_builtin">Built-in</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input form-checkbox-custom" type="checkbox" name="render_pipeline[]" value="URP" id="pipe_urp"
                                    <?= stripos($valPipelines, 'urp') !== false ? 'checked' : '' ?>>
                                <label class="form-check-label form-check-text" for="pipe_urp">Universal Render Pipeline (URP)</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input form-checkbox-custom" type="checkbox" name="render_pipeline[]" value="HDRP" id="pipe_hdrp"
                                    <?= stripos($valPipelines, 'hdrp') !== false ? 'checked' : '' ?>>
                                <label class="form-check-label form-check-text" for="pipe_hdrp">High Definition Render Pipeline (HDRP)</label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label for="lisensi" class="form-label form-field-label">Lisensi</label>
                        <select class="form-select form-field-input" id="lisensi" name="lisensi" required>
                            <option value="" disabled <?= $valLisensi === '' ? 'selected' : '' ?>>Lisensi aset Anda</option>
                            <?php if ($valLisensi !== '' && !in_array($valLisensi, $licenseOptions, true)): ?>
                                <option value="<?= htmlspecialchars($valLisensi, ENT_QUOTES, 'UTF-8') ?>" selected>
                                    <?= htmlspecialchars($valLisensi, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endif; ?>
                            <?php foreach ($licenseOptions as $lic): ?>
                                <option value="<?= htmlspecialchars($lic, ENT_QUOTES, 'UTF-8') ?>" <?= $valLisensi === $lic ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($lic, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- CARD 3: HARGA -->
                <div class="form-section-card p-4 mb-4">
                    <h5 class="form-section-title mb-3">Harga</h5>

                    <div class="d-flex align-items-center gap-4 mb-3">
                        <div class="form-check">
                            <input class="form-check-input form-radio-custom" type="radio" name="pricing_type" id="price_paid" value="paid"
                                <?= !$valIsFree ? 'checked' : '' ?> onchange="togglePriceInput(true)">
                            <label class="form-check-label form-check-text fw-semibold" for="price_paid">Berbayar</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input form-radio-custom" type="radio" name="pricing_type" id="price_free" value="free"
                                <?= $valIsFree ? 'checked' : '' ?> onchange="togglePriceInput(false)">
                            <label class="form-check-label form-check-text text-muted" for="price_free">Gratis</label>
                        </div>
                    </div>

                    <div id="priceInputFieldWrapper" class="<?= $valIsFree ? 'opacity-50' : '' ?>">
                        <label for="price" class="form-label form-field-label">Harga Jual (Rupiah) *</label>
                        <div class="input-group">
                            <span class="input-group-text form-addon-rp">Rp</span>
                            <input type="number" class="form-control form-field-input" id="price" name="price"
                                value="<?= $valIsFree ? 0 : $valPrice ?>" placeholder="150000" min="5000" step="1000"
                                <?= $valIsFree ? 'disabled' : 'required' ?>>
                        </div>

                        <div id="priceAlert" class="d-none mt-2 px-3 py-2 rounded-2 small fw-semibold align-items-center gap-2"
                            style="background-color: #fef2f2; border: 1px solid #fecaca; color: #991b1b;">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <span id="priceAlertText">Peringatan: Harga jual aset berbayar tidak boleh kurang dari Rp5.000.</span>
                        </div>
                    </div>
                </div>

                <!-- CARD 4: PRATINJAU MEDIA (BUCKET: asset-previews/{seller_id}/{asset_id}/...) -->
                <div class="form-section-card p-4 mb-4">
                    <h5 class="form-section-title mb-3">Pratinjau Media</h5>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label form-field-label mb-0">Gambar Pratinjau (16:9) *</label>
                            <span class="media-count-badge" id="selectedImageCountBadge">0 gambar dipilih</span>
                        </div>

                        <div class="multi-media-dropzone" id="multiImageDropzone">
                            <input type="file" id="imageFileSubmitInput" name="preview_images[]" class="d-none" accept="image/png, image/jpeg, image/webp" multiple>
                            <input type="file" id="imageFilePicker" class="d-none" accept="image/png, image/jpeg, image/webp" multiple>

                            <div class="media-dropzone-header">
                                <div class="media-dropzone-hint">
                                    JPG, PNG, WEBP &bull; Seret file ke area ini &bull; Maks. total <strong>10 MB</strong> (otomatis dikonversi ke WebP)
                                </div>
                                <button type="button" class="btn-clear-all-media d-none" id="btnClearAllImages" onclick="clearAllImages()">
                                    Hapus Semua
                                </button>
                            </div>

                            <div class="capacity-status-card">
                                <div class="d-flex justify-content-between align-items-center small">
                                    <span class="fw-semibold text-dark">Kapasitas Terpakai</span>
                                    <span class="fw-semibold text-muted" id="capacityTextLabel">0 MB / 10 MB terpakai</span>
                                </div>
                                <div class="capacity-progress-track">
                                    <div class="capacity-progress-fill" id="capacityProgressBar"></div>
                                </div>
                            </div>

                            <div class="media-preview-grid" id="mediaPreviewGrid"></div>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label for="preview_video_url" class="form-label form-field-label">Video Pratinjau (Opsional — URL YouTube atau Unggah MP4)</label>
                        <div class="row g-2">
                            <div class="col-12 col-md-7">
                                <input type="url" class="form-control form-field-input" id="preview_video_url" name="preview_video_url"
                                    value="<?= htmlspecialchars($valVideoUrl, ENT_QUOTES, 'UTF-8') ?>" placeholder="https://www.youtube.com/watch?v=...">
                            </div>
                            <div class="col-12 col-md-5">
                                <input type="file" class="form-control form-field-input" id="preview_video_file" name="preview_video_file"
                                    accept="video/mp4,video/webm">
                            </div>
                        </div>
                        <div class="text-muted mt-1" style="font-size: 0.76rem;">
                            Pilih salah satu: tempel tautan YouTube atau unggah file <code>.mp4</code> (maks. 50 MB) ke bucket <code>asset-previews</code>.
                        </div>

                        <!-- Wadah Live Preview Video YouTube -->
                        <div id="youtubePreviewBox" class="mt-3 d-none">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-semibold text-muted">
                                    <i class="bi bi-youtube text-danger me-1"></i>Pratinjau Video YouTube
                                </span>
                                <button type="button" id="btnClearYoutube" class="btn btn-sm btn-link text-danger text-decoration-none p-0 fw-semibold">
                                    Hapus Video
                                </button>
                            </div>
                            <div class="ratio ratio-16x9 rounded-3 overflow-hidden border bg-dark">
                                <iframe id="youtubePreviewFrame"
                                        src=""
                                        title="Pratinjau Video YouTube"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                        allowfullscreen>
                                </iframe>
                            </div>
                        </div>

                        <!-- Wadah Live Preview Video MP4 Langsung (Supabase Storage / Lokal) -->
                        <div id="mp4PreviewBox" class="mt-3 <?= $existingMp4Url !== '' ? '' : 'd-none' ?>">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-semibold text-muted">
                                    <i class="bi bi-film text-primary me-1"></i>Pratinjau Video MP4
                                </span>
                                <button type="button" id="btnClearMp4" class="btn btn-sm btn-link text-danger text-decoration-none p-0 fw-semibold">
                                    Hapus Video
                                </button>
                            </div>
                            <div class="ratio ratio-16x9 rounded-3 overflow-hidden border bg-dark">
                                <video id="mp4PreviewPlayer"
                                       src="<?= htmlspecialchars($existingMp4Url, ENT_QUOTES, 'UTF-8') ?>"
                                       controls
                                       preload="metadata"
                                       class="w-100 h-100"
                                       style="object-fit: contain;">
                                </video>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CARD 5: PANDUAN PENGGUNAAN & BERKAS ASET (BUCKET: game-assets/products/{seller_id}/{asset_id}/vX.Y.Z_xxx.zip) -->
                <div class="form-section-card p-4 mb-4">
                    <h5 class="form-section-title mb-3">Panduan Penggunaan &amp; Berkas Aset</h5>

                    <div class="mb-3">
                        <label for="how_to_use" class="form-label form-field-label">Panduan Penggunaan Aset</label>
                        <textarea class="form-control form-field-input" id="how_to_use" name="how_to_use" rows="4"
                            placeholder="Tulis panduan lengkap cara penggunaan aset..." required><?= htmlspecialchars($valHowToUse, ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <?php if ($isEdit): ?>
                        <?php if ($activeFileName !== ''): ?>
                            <div class="mb-3">
                                <label class="form-label form-field-label">Berkas Aset Aktif (.zip) *</label>
                                <div class="active-file-box">
                                    <div class="d-flex align-items-center gap-3">
                                        <i class="bi bi-file-earmark-zip-fill text-primary fs-4"></i>
                                        <div>
                                            <div class="fw-bold small text-dark"><?= htmlspecialchars($activeFileName, ENT_QUOTES, 'UTF-8') ?></div>
                                            <div class="text-muted" style="font-size: 0.75rem;"><?= htmlspecialchars($activeFileMeta, ENT_QUOTES, 'UTF-8') ?></div>
                                        </div>
                                    </div>
                                    <span class="badge bg-success px-3 py-2">Versi Aktif</span>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="mb-0">
                            <label for="packageFileInput" class="form-label form-field-label">Unggah Versi Berkas Baru (.zip) (Opsional)</label>
                            <input type="file" id="packageFileInput" name="package_file" class="form-control form-field-input" accept=".zip,application/zip,application/x-zip-compressed">
                            <div class="text-muted mt-1" style="font-size: 0.76rem;">
                                Kemas paket aset Unity (<code>.unitypackage</code>, prefab, tekstur) ke dalam arsip <strong>.zip</strong>. Biarkan kosong jika tidak memperbarui berkas. Maksimal 50 MB.
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="mb-0">
                            <label class="form-label form-field-label">Berkas Aset (.zip) *</label>
                            <div class="dropzone-box text-center p-4" onclick="document.getElementById('packageFileInput').click()" style="cursor: pointer;">
                                <input type="file" id="packageFileInput" name="package_file" class="d-none" accept=".zip,application/zip,application/x-zip-compressed" required>
                                <div class="dropzone-icon mb-2">
                                    <i class="bi bi-box-seam fs-3 text-secondary"></i>
                                </div>
                                <div class="dropzone-title fw-bold mb-1" id="packageNameLabel">
                                    Pilih berkas arsip .zip untuk diunggah
                                </div>
                                <div class="dropzone-hint text-muted small">
                                    Kemas <code>.unitypackage</code> atau aset Unity Anda ke dalam satu arsip <strong>.zip</strong> (maksimal 50 MB).
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- TOMBOL AKSI BAWAH SESUAI FIGMA -->
                <div class="d-flex justify-content-end align-items-center gap-3 mb-5">
                    <a href="/dashboard/assets" class="btn-cancel-upload">Batal</a>
                    <button type="submit" class="btn-submit-dark">
                        <?= $isEdit ? 'Simpan Perubahan' : 'Ajukan Pengunggahan' ?>
                    </button>
                </div>
            </form>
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
        const MAX_TOTAL_IMAGE_BYTES = 10 * 1024 * 1024; // 10 MB
        const MAX_PACKAGE_BYTES     = 50 * 1024 * 1024; // 50 MB
        const existingImagesFromDB  = <?= json_encode($existingImagesJs, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;

        let mediaItems = existingImagesFromDB.map((img, i) => ({
            uid: 'db-' + (img.dbId || i),
            existing: true,
            dbId: img.dbId,
            name: img.name,
            previewUrl: img.url,
            sizeBytes: 0,
            file: null
        }));

        const priceInput      = document.getElementById('price');
        const priceAlert      = document.getElementById('priceAlert');
        const priceAlertText  = document.getElementById('priceAlertText');
        const assetForm       = document.getElementById('assetForm');
        const fileSubmitInput = document.getElementById('imageFileSubmitInput');
        const filePickerInput = document.getElementById('imageFilePicker');

        function escapeHtml(text) {
            return String(text === null || text === undefined ? '' : text)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function formatBytesToMb(bytes) {
            if (!bytes || bytes <= 0) return '0 MB';
            const mb = bytes / (1024 * 1024);
            return (mb < 0.1 ? mb.toFixed(2) : mb.toFixed(1).replace(/\.0$/, '')) + ' MB';
        }

        function getTotalNewImageBytes() {
            return mediaItems.reduce((sum, item) => sum + (item.existing ? 0 : (item.sizeBytes || 0)), 0);
        }

        function syncHiddenInputsAndFiles() {
            const keepContainer = document.getElementById('keepImagesHiddenContainer');
            if (keepContainer) {
                keepContainer.innerHTML = mediaItems
                    .filter(item => item.existing && item.dbId > 0)
                    .map(item => `<input type="hidden" name="keep_image_ids[]" value="${item.dbId}">`)
                    .join('');
            }

            const dt = new DataTransfer();
            mediaItems.forEach(item => {
                if (!item.existing && item.file) {
                    dt.items.add(item.file);
                }
            });
            fileSubmitInput.files = dt.files;
        }

        function renderMediaGalleryUI() {
            const countBadge  = document.getElementById('selectedImageCountBadge');
            const capText     = document.getElementById('capacityTextLabel');
            const capBar      = document.getElementById('capacityProgressBar');
            const clearAllBtn = document.getElementById('btnClearAllImages');
            const grid        = document.getElementById('mediaPreviewGrid');

            const count      = mediaItems.length;
            const totalBytes = getTotalNewImageBytes();
            const pct        = Math.min(100, Math.round((totalBytes / MAX_TOTAL_IMAGE_BYTES) * 100));

            countBadge.textContent = count + ' gambar dipilih';
            capText.textContent    = `${formatBytesToMb(totalBytes)} / 10 MB terpakai`;
            capBar.style.width     = pct + '%';
            capBar.style.backgroundColor = pct >= 90 ? '#DC2626' : '#ED6B1D';

            if (clearAllBtn) {
                clearAllBtn.classList.toggle('d-none', count === 0);
            }

            const thumbsHtml = mediaItems.map((item, idx) => {
                const badgeLabel = idx === 0 ? 'Utama' : (item.existing ? `#${idx + 1}` : `#${idx + 1} (${formatBytesToMb(item.sizeBytes)})`);
                const badgeCls   = idx === 0 ? 'media-thumb-badge primary' : 'media-thumb-badge';
                return `
                    <div class="media-thumb-card" title="${escapeHtml(item.name)}">
                        <img src="${escapeHtml(item.previewUrl)}" alt="Pratinjau ${idx + 1}">
                        <span class="${badgeCls}">${escapeHtml(badgeLabel)}</span>
                        <button type="button" class="btn-remove-media-thumb" onclick="removeMediaItem('${escapeHtml(item.uid)}')" title="Hapus gambar">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                `;
            }).join('');

            grid.innerHTML = thumbsHtml + `
                <button type="button" class="btn-add-more-image" onclick="document.getElementById('imageFilePicker').click()">
                    <i class="bi bi-plus-lg fs-4"></i>
                    <span>Tambah Gambar</span>
                </button>
            `;

            syncHiddenInputsAndFiles();
        }

        function removeMediaItem(uid) {
            const target = mediaItems.find(i => i.uid === uid);
            if (target && !target.existing && target.previewUrl.startsWith('blob:')) {
                URL.revokeObjectURL(target.previewUrl);
            }
            mediaItems = mediaItems.filter(i => i.uid !== uid);
            renderMediaGalleryUI();
        }

        function clearAllImages() {
            mediaItems.forEach(item => {
                if (!item.existing && item.previewUrl.startsWith('blob:')) {
                    URL.revokeObjectURL(item.previewUrl);
                }
            });
            mediaItems = [];
            renderMediaGalleryUI();
        }

        function handleSelectedImageFiles(fileList) {
            if (!fileList || fileList.length === 0) return;

            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            let runningTotal = getTotalNewImageBytes();

            Array.from(fileList).forEach(file => {
                if (!allowedTypes.includes(file.type)) {
                    alert(`Format berkas "${file.name}" tidak didukung. Gunakan JPG, PNG, atau WEBP.`);
                    return;
                }
                if (runningTotal + file.size > MAX_TOTAL_IMAGE_BYTES) {
                    alert(`Total ukuran gambar baru melebihi batas maksimal 10 MB! Berkas "${file.name}" tidak ditambahkan.`);
                    return;
                }
                runningTotal += file.size;
                mediaItems.push({
                    uid: 'new-' + Date.now() + '-' + Math.random().toString(36).slice(2, 7),
                    existing: false,
                    dbId: 0,
                    name: file.name,
                    previewUrl: URL.createObjectURL(file),
                    sizeBytes: file.size,
                    file: file
                });
            });

            renderMediaGalleryUI();
        }

        function validatePrice() {
            const isPaid = document.getElementById('price_paid').checked;
            if (!isPaid) {
                priceAlert.classList.add('d-none');
                priceAlert.classList.remove('d-flex');
                return true;
            }

            const val = parseFloat(priceInput.value);
            if (isNaN(val) || val < 0) {
                priceAlertText.textContent = 'Peringatan: Harga jual tidak boleh bernilai minus atau kosong.';
                priceAlert.classList.remove('d-none');
                priceAlert.classList.add('d-flex');
                return false;
            }
            if (val < 5000) {
                priceAlertText.textContent = 'Peringatan: Harga jual aset berbayar tidak boleh kurang dari Rp5.000.';
                priceAlert.classList.remove('d-none');
                priceAlert.classList.add('d-flex');
                return false;
            }

            priceAlert.classList.add('d-none');
            priceAlert.classList.remove('d-flex');
            return true;
        }

        function togglePriceInput(isPaid) {
            const wrapper = document.getElementById('priceInputFieldWrapper');
            if (isPaid) {
                wrapper.classList.remove('opacity-50');
                priceInput.removeAttribute('disabled');
                priceInput.setAttribute('required', 'true');
                if (!priceInput.value || Number(priceInput.value) < 5000) {
                    priceInput.value = '150000';
                }
                validatePrice();
            } else {
                wrapper.classList.add('opacity-50');
                priceInput.value = '0';
                priceInput.setAttribute('disabled', 'true');
                priceInput.removeAttribute('required');
                priceAlert.classList.add('d-none');
                priceAlert.classList.remove('d-flex');
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            renderMediaGalleryUI();

            // Live Preview Video YouTube & MP4 Langsung
            const ytInput      = document.getElementById('preview_video_url');
            const ytPreviewBox = document.getElementById('youtubePreviewBox');
            const ytFrame      = document.getElementById('youtubePreviewFrame');
            const ytClearBtn   = document.getElementById('btnClearYoutube');

            const mp4Input      = document.getElementById('preview_video_file');
            const mp4PreviewBox = document.getElementById('mp4PreviewBox');
            const mp4Player     = document.getElementById('mp4PreviewPlayer');
            const mp4ClearBtn   = document.getElementById('btnClearMp4');
            const removeVidFlag = document.getElementById('removePreviewVideoFlag');
            let localMp4BlobUrl = null;

            function extractYoutubeId(url) {
                const clean = (url || '').trim();
                if (!clean) return null;
                const match = clean.match(/(?:youtube\.com\/(?:watch\?.*v=|embed\/|v\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/);
                return match ? match[1] : null;
            }

            function hideMp4Preview(markRemoved) {
                if (localMp4BlobUrl) {
                    URL.revokeObjectURL(localMp4BlobUrl);
                    localMp4BlobUrl = null;
                }
                if (mp4Player) {
                    mp4Player.pause();
                    mp4Player.removeAttribute('src');
                    mp4Player.load();
                }
                if (mp4PreviewBox) mp4PreviewBox.classList.add('d-none');
                if (mp4Input) mp4Input.value = '';
                if (markRemoved && removeVidFlag) removeVidFlag.value = '1';
            }

            function updateYoutubePreview() {
                if (!ytInput || !ytPreviewBox || !ytFrame) return;
                const videoId = extractYoutubeId(ytInput.value);
                if (videoId) {
                    hideMp4Preview(false);
                    if (removeVidFlag) removeVidFlag.value = '0';
                    const embedUrl = `https://www.youtube-nocookie.com/embed/${videoId}?rel=0`;
                    if (ytFrame.src !== embedUrl) {
                        ytFrame.src = embedUrl;
                    }
                    ytPreviewBox.classList.remove('d-none');
                } else {
                    ytFrame.src = '';
                    ytPreviewBox.classList.add('d-none');
                }
            }

            if (ytInput) {
                ytInput.addEventListener('input', updateYoutubePreview);
                ytInput.addEventListener('paste', () => setTimeout(updateYoutubePreview, 50));
                updateYoutubePreview();
            }

            if (ytClearBtn) {
                ytClearBtn.addEventListener('click', function() {
                    ytInput.value = '';
                    updateYoutubePreview();
                    if (removeVidFlag) removeVidFlag.value = '1';
                });
            }

            if (mp4Input) {
                mp4Input.addEventListener('change', function() {
                    const file = this.files && this.files[0];
                    if (!file) return;

                    if (file.size > MAX_PACKAGE_BYTES) {
                        alert('Ukuran file video pratinjau maksimal 50 MB.');
                        this.value = '';
                        return;
                    }

                    if (ytInput) {
                        ytInput.value = '';
                        updateYoutubePreview();
                    }
                    if (localMp4BlobUrl) {
                        URL.revokeObjectURL(localMp4BlobUrl);
                    }
                    localMp4BlobUrl = URL.createObjectURL(file);
                    mp4Player.src   = localMp4BlobUrl;
                    mp4PreviewBox.classList.remove('d-none');
                    if (removeVidFlag) removeVidFlag.value = '0';
                });
            }

            if (mp4ClearBtn) {
                mp4ClearBtn.addEventListener('click', function() {
                    hideMp4Preview(true);
                });
            }

            priceInput.addEventListener('keydown', function(e) {
                if (['-', '+', 'e', 'E'].includes(e.key)) {
                    e.preventDefault();
                }
            });
            priceInput.addEventListener('input', validatePrice);

            filePickerInput.addEventListener('change', function() {
                handleSelectedImageFiles(this.files);
                this.value = '';
            });

            const dropzone = document.getElementById('multiImageDropzone');
            if (dropzone) {
                ['dragenter', 'dragover'].forEach(evt => {
                    dropzone.addEventListener(evt, function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        dropzone.classList.add('drag-over');
                    });
                });
                ['dragleave', 'drop'].forEach(evt => {
                    dropzone.addEventListener(evt, function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        dropzone.classList.remove('drag-over');
                    });
                });
                dropzone.addEventListener('drop', function(e) {
                    if (e.dataTransfer && e.dataTransfer.files) {
                        handleSelectedImageFiles(e.dataTransfer.files);
                    }
                });
            }

            const pkgInput = document.getElementById('packageFileInput');
            const pkgLabel = document.getElementById('packageNameLabel');
            if (pkgInput) {
                pkgInput.addEventListener('change', function() {
                    const file = this.files && this.files[0];
                    if (!file) return;

                    if (!file.name.toLowerCase().endsWith('.zip')) {
                        alert('Berkas utama aset wajib dikemas dalam format .zip sesuai standar penyimpanan IndoFX.');
                        this.value = '';
                        if (pkgLabel) pkgLabel.textContent = 'Pilih berkas arsip .zip untuk diunggah';
                        return;
                    }
                    if (file.size > MAX_PACKAGE_BYTES) {
                        alert('Ukuran berkas aset maksimal 50 MB.');
                        this.value = '';
                        if (pkgLabel) pkgLabel.textContent = 'Pilih berkas arsip .zip untuk diunggah';
                        return;
                    }
                    if (pkgLabel) {
                        pkgLabel.textContent = file.name;
                    }
                });
            }

            assetForm.addEventListener('submit', function(e) {
                if (!validatePrice()) {
                    e.preventDefault();
                    priceInput.focus();
                    priceInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    return;
                }

                const checkedPipelines = document.querySelectorAll('input[name="render_pipeline[]"]:checked');
                if (checkedPipelines.length === 0) {
                    e.preventDefault();
                    alert('Pilih minimal satu Render Pipeline yang didukung.');
                    return;
                }

                if (mediaItems.length === 0) {
                    e.preventDefault();
                    alert('Unggah minimal satu gambar pratinjau aset.');
                    return;
                }

                syncHiddenInputsAndFiles();
            });
        });
    </script>
</body>

</html>