<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

$isEdit       = !empty($asset);
$storeName    = (string) ($storeName ?? $_SESSION['store_name'] ?? $_SESSION['name'] ?? 'Penjual');
$categories   = $categories ?? [];
$assetImage   = $assetImage ?? null;
$assetFile    = $assetFile ?? null;

$words = preg_split('/\s+/', trim($storeName)) ?: [];
$sellerInitials = '';
foreach (array_slice($words, 0, 2) as $w) {
    $sellerInitials .= mb_strtoupper(mb_substr($w, 0, 1));
}
if ($sellerInitials === '') $sellerInitials = 'S';

// Siapkan nilai default untuk mode Edit vs Tambah
$valTitle       = $asset['title'] ?? '';
$valCategoryId  = (int) ($asset['category_id'] ?? 0);
$valDesc        = $asset['description'] ?? '';
$valHowToUse    = $asset['how_to_use'] ?? '';
$valUnityVer    = $asset['unity_version'] ?? '';
$valLisensi     = $asset['lisensi'] ?? 'Standard Unity Asset Store EULA';
$valPrice       = isset($asset['price']) ? (int) $asset['price'] : 150000;
$valIsFree      = $isEdit && $valPrice <= 0;
$valVideoUrl    = $asset['preview_video_url'] ?? '';
$valPipelines   = $isEdit ? strtolower((string) ($asset['render_pipeline'] ?? '')) : 'built-in, urp';

// URL gambar pratinjau lama (jika mode edit)
$supabaseUrl = $_ENV['SUPABASE_URL'] ?? $_SERVER['SUPABASE_URL'] ?? getenv('SUPABASE_URL') ?? '';
$storageBasePath = rtrim($supabaseUrl, '/') . '/storage/v1/object/public/asset-previews/catalog/';
$currentImgUrl = '';
if (!empty($assetImage['image_path'])) {
    $p = $assetImage['image_path'];
    if (strpos($p, 'http') === 0 || strpos($p, '/') === 0) {
        $currentImgUrl = $p;
    } else {
        $currentImgUrl = $storageBasePath . $p;
    }
}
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
        /* Badge jumlah gambar dipilih */
        .media-count-badge {
            background-color: #FCEEE6;
            color: #9A4A1C;
            font-size: 0.78rem;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 999px;
        }

        /* Wadah utama multi-upload gambar pratinjau */
        .multi-media-dropzone {
            background-color: #F4F4F4;
            border: 1.5px solid #9E9E9E;
            border-radius: 10px;
            padding: 16px;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .multi-media-dropzone.drag-over {
            border-color: #ED6B1D;
            background-color: #FFF7F2;
        }

        .media-dropzone-hint {
            font-size: 0.82rem;
            color: #5C5552;
            margin-bottom: 12px;
        }

        /* Kartu kapasitas terpakai (0 MB / 10 MB terpakai) */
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

        /* Grid thumbnail gambar + tombol tambah gambar */
        .media-preview-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: stretch;
        }

        .btn-add-more-image {
            width: 155px;
            height: 115px;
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
            height: 115px;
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
            transition: transform 0.12s ease;
        }

        .btn-remove-media-thumb:hover {
            transform: scale(1.08);
            background-color: #B91C1C;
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
    </style>
</head>

<body class="dashboard-body">

    <!-- 1. Header Navbar Oranye (Hanya Logo & Nama IndoFX) -->
    <nav class="navbar navbar-orange sticky-top">
        <div class="container-fluid px-4 d-flex justify-content-between align-items-center">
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

            <a href="/dashboard/assets" class="d-flex align-items-center gap-2 text-white text-decoration-none" title="Semua Aset Saya">
                <span class="avatar-circle"><?= htmlspecialchars($sellerInitials, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="fw-bold fs-7 tracking-wide text-uppercase"><?= htmlspecialchars($storeName, ENT_QUOTES, 'UTF-8') ?></span>
            </a>
        </div>
    </nav>

    <!-- 2. Konten Form Utama -->
    <main class="py-4 form-page-wrapper">
        <div class="container-form">

            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h2 class="dash-page-title mb-0"><?= $isEdit ? 'Edit &amp; Perbarui Aset' : 'Tambah Aset Baru' ?></h2>
                <a href="/dashboard/assets" class="btn btn-outline-secondary btn-sm px-3 fw-bold">Kembali ke Semua Aset Saya</a>
            </div>

            <?php if (!empty($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger py-2 px-3 mb-3 small">
                    <?= htmlspecialchars($_SESSION['error_msg'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['error_msg']); ?>
            <?php endif; ?>

            <?php if ($isEdit): ?>
                <!-- Banner Pemberitahuan Re-moderasi sesuai Figma -->
                <div class="alert d-flex align-items-start gap-2 mb-4 small" style="background-color: #FADBD8; border: 1px solid #F5B7B1; color: #5B2C27; border-radius: 8px;">
                    <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                    <div>
                        <strong>Pemberitahuan Re-moderasi:</strong> Pengubahan berkas paket utama atau penetapan harga baru akan mengubah status aset menjadi <strong>pending</strong> untuk pemeriksaan ulang oleh Admin.
                    </div>
                </div>
            <?php endif; ?>

            <form action="<?= $isEdit ? '/dashboard/edit-asset' : '/dashboard/add-asset' ?>" method="POST" enctype="multipart/form-data">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="asset_id" value="<?= (int) $asset['id'] ?>">
                <?php endif; ?>

                <!-- CARD 1: INFORMASI ASET -->
                <div class="form-section-card p-4 mb-4">
                    <h5 class="form-section-title mb-3">Informasi Aset</h5>

                    <div class="mb-3">
                        <label for="asset_title" class="form-label form-field-label">Judul Aset *</label>
                        <input type="text" class="form-control form-field-input" id="asset_title" name="title"
                            value="<?= htmlspecialchars($valTitle, ENT_QUOTES, 'UTF-8') ?>" placeholder="Judul Aset Anda" required>
                    </div>

                    <div class="mb-3">
                        <label for="category_id" class="form-label form-field-label">Kategori Aset *</label>
                        <select class="form-select form-field-input" id="category_id" name="category_id" required>
                            <option value="" disabled <?= $valCategoryId === 0 ? 'selected' : '' ?>>Pilih Minimal 1 Kategori</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" <?= $valCategoryId === (int) $cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['name'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-0">
                        <label for="description" class="form-label form-field-label">Deskripsi Aset *</label>
                        <textarea class="form-control form-field-input" id="description" name="description" rows="4"
                            placeholder="Tulis deskripsi lengkap aset Anda..." required><?= htmlspecialchars($valDesc, ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>
                </div>

                <!-- CARD 2: KOMPATIBILITAS & LISENSI -->
                <div class="form-section-card p-4 mb-4">
                    <h5 class="form-section-title mb-3">Kompatibilitas &amp; Lisensi</h5>

                    <div class="mb-3">
                        <label for="unity_version" class="form-label form-field-label">Versi Unity Minimum *</label>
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
                        <label for="lisensi" class="form-label form-field-label">Lisensi *</label>
                        <select class="form-select form-field-input" id="lisensi" name="lisensi" required>
                            <option value="Standard Unity Asset Store EULA" <?= $valLisensi === 'Standard Unity Asset Store EULA' ? 'selected' : '' ?>>Standard Unity Asset Store EULA</option>
                            <option value="MIT License" <?= $valLisensi === 'MIT License' ? 'selected' : '' ?>>MIT License (Open Source)</option>
                            <option value="CC BY 4.0" <?= $valLisensi === 'CC BY 4.0' ? 'selected' : '' ?>>Creative Commons (CC BY 4.0)</option>
                            <option value="Commercial Single-Seat" <?= $valLisensi === 'Commercial Single-Seat' ? 'selected' : '' ?>>Commercial Single-Seat</option>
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
                                value="<?= $valPrice ?>" placeholder="150000" min="5000" step="1000"
                                <?= $valIsFree ? 'disabled' : 'required' ?>>
                        </div>

                        <!-- Alert Peringatan Harga -->
                        <div id="priceAlert" class="d-none mt-2 px-3 py-2 rounded-2 small fw-semibold align-items-center gap-2"
                            style="background-color: #fef2f2; border: 1px solid #fecaca; color: #991b1b;">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                            <span id="priceAlertText">Peringatan: Harga jual aset berbayar tidak boleh kurang dari Rp5.000.</span>
                        </div>
                    </div>
                </div>

                <!-- CARD 4: PRATINJAU MEDIA (MULTI-GAMBAR MAKS TOTAL 10 MB) -->
                <div class="form-section-card p-4 mb-4">
                    <h5 class="form-section-title mb-3">Pratinjau Media</h5>

                    <div class="mb-3">
                        <label class="form-label form-field-label">Gambar Pratinjau Utama (16:9) <?= $isEdit ? '(Opsional)' : '*' ?></label>

                        <?php if ($isEdit && $currentImgUrl !== ''): ?>
                            <div class="d-flex align-items-center gap-3 mb-3 p-2 border rounded bg-light">
                                <img src="<?= htmlspecialchars($currentImgUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Preview" style="width: 140px; height: 80px; object-fit: cover; border-radius: 6px;">
                                <div>
                                    <div class="fw-bold small text-dark"><?= htmlspecialchars(basename($currentImgUrl), ENT_QUOTES, 'UTF-8') ?></div>
                                    <button type="button" class="btn btn-outline-danger btn-sm mt-1 py-0 px-2" onclick="document.getElementById('imageFileInput').click()">Ganti Gambar</button>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="dropzone-box text-center p-4" onclick="document.getElementById('imageFileInput').click()" style="cursor: pointer;">
                            <input type="file" id="imageFileInput" name="preview_image" class="d-none" accept="image/png, image/jpeg" <?= $isEdit ? '' : 'required' ?>>
                            <div class="dropzone-icon mb-2">
                                <i class="bi bi-card-image fs-3 text-secondary"></i>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label form-field-label mb-0">Gambar Pratinjau (16:9) *</label>
                            <span class="media-count-badge" id="selectedImageCountBadge">0 gambar dipilih</span>
                        </div>

                        <div class="multi-media-dropzone" id="multiImageDropzone">
                            <input type="file" id="imageFileInput" class="d-none" accept="image/png, image/jpeg, image/webp" multiple>

                            <div class="media-dropzone-hint">
                                JPG, PNG, WEBP &bull; Seret file ke area ini &bull; Maks. total <strong>10 MB</strong>
                            </div>

                            <!-- Bar Kapasitas Terpakai -->
                            <div class="capacity-status-card">
                                <div class="d-flex justify-content-between align-items-center small">
                                    <span class="fw-semibold text-dark">Kapasitas Terpakai</span>
                                    <span class="fw-semibold text-muted" id="capacityTextLabel">0 MB / 10 MB terpakai</span>
                                </div>
                                <div class="capacity-progress-track">
                                    <div class="capacity-progress-fill" id="capacityProgressBar"></div>
                                </div>
                            </div>

                            <!-- Grid Preview Gambar + Tombol Tambah Gambar -->
                            <div class="media-preview-grid" id="mediaPreviewGrid">
                                <button type="button" class="btn-add-more-image" id="btnAddMoreImage" onclick="document.getElementById('imageFileInput').click()">
                                    <i class="bi bi-plus-lg fs-4"></i>
                                    <span>Tambah Gambar</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label for="preview_video_url" class="form-label form-field-label">Video Pratinjau (Opsional)</label>
                        <input type="url" class="form-control form-field-input" id="preview_video_url" name="preview_video_url"
                            value="<?= htmlspecialchars($valVideoUrl, ENT_QUOTES, 'UTF-8') ?>" placeholder="https://www.youtube.com/watch?v=...">
                    </div>
                </div>

                <!-- CARD 5: PANDUAN PENGGUNAAN & BERKAS ASET -->
                <div class="form-section-card p-4 mb-4">
                    <h5 class="form-section-title mb-3">Panduan Penggunaan &amp; Berkas Aset</h5>

                    <div class="mb-3">
                        <label for="how_to_use" class="form-label form-field-label">Panduan Penggunaan Aset *</label>
                        <textarea class="form-control form-field-input" id="how_to_use" name="how_to_use" rows="4"
                            placeholder="Tulis panduan lengkap cara penggunaan aset Anda langkah demi langkah..." required><?= htmlspecialchars($valHowToUse, ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <?php if ($isEdit && !empty($assetFile)): ?>
                        <div class="mb-3">
                            <label class="form-label form-field-label">Berkas Aset Aktif</label>
                            <div class="d-flex justify-content-between align-items-center p-3 border rounded bg-light">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-file-earmark-zip-fill text-primary fs-4"></i>
                                    <div>
                                        <div class="fw-bold small"><?= htmlspecialchars($assetFile['original_name'] ?? basename($assetFile['file_path']), ENT_QUOTES, 'UTF-8') ?></div>
                                        <div class="text-muted" style="font-size: 0.75rem;">
                                            Versi <?= htmlspecialchars($assetFile['version'] ?? '1.0', ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                    </div>
                                </div>
                                <span class="badge bg-success">Versi Aktif</span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="mb-0">
                        <label class="form-label form-field-label">
                            <?= $isEdit ? 'Unggah Versi Berkas Baru (Opsional)' : 'Berkas Aset (.unitypackage / .zip) *' ?>
                        </label>
                        <div class="dropzone-box text-center p-4" onclick="document.getElementById('packageFileInput').click()" style="cursor: pointer;">
                            <input type="file" id="packageFileInput" name="package_file" class="d-none" accept=".unitypackage, .zip, .rar" <?= $isEdit ? '' : 'required' ?>>
                            <div class="dropzone-icon mb-2">
                                <i class="bi bi-box-seam fs-3 text-secondary"></i>
                            </div>
                            <div class="dropzone-title fw-bold mb-1" id="packageNameLabel">
                                <?= $isEdit ? 'Biarkan kosong jika tidak ingin memperbarui berkas' : 'Pilih berkas package untuk diunggah' ?>
                            </div>
                            <div class="dropzone-hint text-muted small">Maksimal ukuran berkas 500MB.</div>
                        </div>
                    </div>
                </div>

                <!-- TOMBOL SUBMIT -->
                <div class="d-flex justify-content-end align-items-center gap-3 mb-5">
                    <a href="/dashboard/assets" class="btn btn-profile-cancel">Batal</a>
                    <button type="submit" class="btn btn-submit-upload style="background-color: #18181B; border-color: #18181B;">
                        <i class="bi <?= $isEdit ? 'bi-check-lg' : 'bi-upload' ?> me-1"></i>
                        <?= $isEdit ? 'Simpan Perubahan' : 'Ajukan Pengunggahan' ?>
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
        const priceInput = document.getElementById('price');
        const priceAlert = document.getElementById('priceAlert');
        const priceAlertText = document.getElementById('priceAlertText');
        const assetForm = document.querySelector('form');

        function validatePrice() {
            const isPaid = document.getElementById('price_paid').checked;
            if (!isPaid) {
                priceAlert.classList.add('d-none');
                priceAlert.classList.remove('d-flex');
                return true;
            }

            const val = parseFloat(priceInput.value);

            if (isNaN(val) || val < 0) {
                priceAlertText.innerText = 'Peringatan: Harga jual tidak boleh bernilai minus atau kosong.';
                priceAlert.classList.remove('d-none');
                priceAlert.classList.add('d-flex');
                return false;
            }

            if (val < 5000) {
                priceAlertText.innerText = 'Peringatan: Harga jual aset berbayar tidak boleh kurang dari Rp5.000.';
                priceAlert.classList.remove('d-none');
                priceAlert.classList.add('d-flex');
                return false;
            }

            priceAlert.classList.add('d-none');
            priceAlert.classList.remove('d-flex');
            return true;
    <!-- Script Form Pengajuan, Multi-Gambar 10MB, Lisensi & Sinkronisasi Admin -->
    <script>
        const userKey = <?= json_encode($userKey, JSON_UNESCAPED_UNICODE) ?>;
        const sellerUsername = <?= json_encode($userName, JSON_UNESCAPED_UNICODE) ?>;
        const MAX_TOTAL_IMAGE_BYTES = 10 * 1024 * 1024; // 10 MB

        // Daftar gambar terpilih: [{ id, name, sizeBytes, dataUrl }]
        let uploadedImagesList = [];
        let uploadedPackageName = '';
        let uploadedPackageSize = '18 MB';
        let pendingImageLoads = 0;
        let editingAssetId = null;

        function formatBytesToMb(bytes) {
            if (!bytes || bytes <= 0) return '0 MB';
            const mb = bytes / (1024 * 1024);
            return (mb < 0.1 ? mb.toFixed(2) : mb.toFixed(1).replace(/\.0$/, '')) + ' MB';
        }

        function getTotalImageBytes() {
            return uploadedImagesList.reduce((sum, img) => sum + (Number(img.sizeBytes) || 0), 0);
        }

        function renderMediaGalleryUI() {
            const countBadge = document.getElementById('selectedImageCountBadge');
            const capText = document.getElementById('capacityTextLabel');
            const capBar = document.getElementById('capacityProgressBar');
            const grid = document.getElementById('mediaPreviewGrid');

            const count = uploadedImagesList.length;
            const totalBytes = getTotalImageBytes();
            const pct = Math.min(100, Math.round((totalBytes / MAX_TOTAL_IMAGE_BYTES) * 100));

            if (countBadge) {
                countBadge.textContent = count + ' gambar dipilih';
            }
            if (capText) {
                capText.textContent = `${formatBytesToMb(totalBytes)} / 10 MB terpakai`;
            }
            if (capBar) {
                capBar.style.width = pct + '%';
                capBar.style.backgroundColor = pct >= 90 ? '#DC2626' : '#ED6B1D';
            }

            if (!grid) return;

            const thumbsHtml = uploadedImagesList.map((item, idx) => {
                const badgeLabel = idx === 0 ? 'Utama' : `#${idx + 1} (${formatBytesToMb(item.sizeBytes)})`;
                const badgeCls = idx === 0 ? 'media-thumb-badge primary' : 'media-thumb-badge';
                return `
                    <div class="media-thumb-card" title="${String(item.name || '').replace(/"/g, '&quot;')}">
                        <img src="${item.dataUrl}" alt="Pratinjau ${idx + 1}">
                        <span class="${badgeCls}">${badgeLabel}</span>
                        <button type="button" class="btn-remove-media-thumb" onclick="removeUploadedImage('${item.id}')" title="Hapus gambar">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                `;
            }).join('');

            grid.innerHTML = thumbsHtml + `
                <button type="button" class="btn-add-more-image" id="btnAddMoreImage" onclick="document.getElementById('imageFileInput').click()">
                    <i class="bi bi-plus-lg fs-4"></i>
                    <span>Tambah Gambar</span>
                </button>
            `;
        }

        function removeUploadedImage(imgId) {
            uploadedImagesList = uploadedImagesList.filter(img => String(img.id) !== String(imgId));
            renderMediaGalleryUI();
        }

        // Kompresi gambar ringan agar banyak foto tetap aman di batas 5MB localStorage
        function compressImage(file, callback) {
            const reader = new FileReader();
            reader.onload = function(event) {
                const img = new Image();
                img.onload = function() {
                    const canvas = document.createElement('canvas');
                    const maxW = 640;
                    const scale = img.width > maxW ? (maxW / img.width) : 1;
                    canvas.width = Math.round(img.width * scale);
                    canvas.height = Math.round(img.height * scale);
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                    callback(canvas.toDataURL('image/jpeg', 0.68));
                };
                img.onerror = function() {
                    callback('');
                };
                img.src = event.target.result;
            };
            reader.onerror = function() {
                callback('');
            };
            reader.readAsDataURL(file);
        }

        function handleSelectedImageFiles(fileList) {
            if (!fileList || fileList.length === 0) return;

            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            let runningTotal = getTotalImageBytes();

            Array.from(fileList).forEach(file => {
                if (!allowedTypes.includes(file.type)) {
                    alert(`Format berkas "${file.name}" tidak didukung. Gunakan JPG, PNG, atau WEBP.`);
                    return;
                }

                if (runningTotal + file.size > MAX_TOTAL_IMAGE_BYTES) {
                    alert(`Total ukuran gambar melebihi batas maksimal 10 MB! Berkas "${file.name}" tidak dapat ditambahkan.`);
                    return;
                }

                runningTotal += file.size;
                pendingImageLoads++;

                compressImage(file, function(dataUrl) {
                    pendingImageLoads = Math.max(0, pendingImageLoads - 1);
                    if (dataUrl) {
                        uploadedImagesList.push({
                            id: 'img-' + Date.now() + '-' + Math.random().toString(36).slice(2, 7),
                            name: file.name,
                            sizeBytes: file.size,
                            dataUrl: dataUrl
                        });
                        renderMediaGalleryUI();
                    }
                });
            });
        }

        function validatePriceWarning() {
            const isFree = document.getElementById('price_free').checked;
            const priceInput = document.getElementById('price');
            const warningEl = document.getElementById('priceWarningAlert');
            const hintEl = document.getElementById('priceMinHint');

            if (isFree) {
                warningEl.classList.add('d-none');
                hintEl.classList.remove('d-none');
                priceInput.style.borderColor = '';
                return true;
            }

            const val = Number(priceInput.value);
            if (priceInput.value.trim() === '' || isNaN(val) || val < 5000) {
                warningEl.classList.remove('d-none');
                hintEl.classList.add('d-none');
                priceInput.style.borderColor = '#dc2626';
                return false;
            } else {
                warningEl.classList.add('d-none');
                hintEl.classList.remove('d-none');
                priceInput.style.borderColor = '';
                return true;
            }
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
            validatePriceWarning();
        }

        function syncAdminCategoriesToDropdown() {
            const selectEl = document.getElementById('category_id');
            if (!selectEl) return;

            try {
                const storedCats = JSON.parse(localStorage.getItem('indofx_admin_categories'));
                if (Array.isArray(storedCats) && storedCats.length > 0) {
                    selectEl.innerHTML = '<option selected disabled value="">Pilih Minimal 1 Kategori</option>' +
                        storedCats.map(c =>
                            `<option value="${String(c.name).replace(/"/g, '&quot;')}">${c.name}</option>`
                        ).join('');
                }
            } catch (e) {}
        }

        // Helper simpan aman agar QuotaExceededError tidak pernah menghentikan tombol Submit
        function safeSetLocalStorage(key, valueObj) {
            try {
                localStorage.setItem(key, JSON.stringify(valueObj));
                return true;
            } catch (e) {
                if (Array.isArray(valueObj) && valueObj.length > 0) {
                    const compacted = valueObj.slice(0, 6).map((item, idx) => {
                        if (idx > 0 && Array.isArray(item.images) && item.images.length > 1) {
                            return Object.assign({}, item, {
                                images: [item.images[0]]
                            });
                        }
                        return item;
                    });
                    try {
                        localStorage.setItem(key, JSON.stringify(compacted));
                        return true;
                    } catch (e2) {}
                }
                return false;
            }
        }

        function loadEditAssetIfRequested() {
            const params = new URLSearchParams(window.location.search);
            const editId = params.get('edit_id');
            if (!editId) return;

            let found = null;
            try {
                const sAssets = JSON.parse(localStorage.getItem('indofx_seller_assets_' + userKey)) || [];
                found = sAssets.find(a => String(a.id) === String(editId));
            } catch (e) {}

            if (!found) {
                try {
                    const qAssets = JSON.parse(localStorage.getItem('indofx_moderation_queue')) || [];
                    found = qAssets.find(a => String(a.id) === String(editId));
                } catch (e) {}
            }

            if (!found) return;

            editingAssetId = found.id;
            const headingEl = document.getElementById('formPageHeading');
            if (headingEl) headingEl.innerText = 'Edit / Revisi Aset';

            document.getElementById('asset_title').value = found.title || '';
            if (found.category) document.getElementById('category_id').value = found.category;
            document.getElementById('description').value = found.description || '';
            if (found.unity_version) {
                const cleanVer = String(found.unity_version).replace(/[^0-9.]/g, '');
                if (cleanVer) document.getElementById('unity_version').value = cleanVer;
            }
            if (found.license) {
                document.getElementById('asset_license').value = found.license;
            }

            const pipes = Array.isArray(found.pipelines) ? found.pipelines : [found.pipeline || 'URP'];
            document.querySelectorAll('input[name="render_pipeline"]').forEach(cb => {
                cb.checked = pipes.some(p => String(p).toLowerCase() === cb.value.toLowerCase());
            });

            const numPrice = typeof found.price_num === 'number' ?
                found.price_num :
                (parseFloat(String(found.price || '0').replace(/[^0-9]/g, '')) || 0);

            if (numPrice <= 0) {
                document.getElementById('price_free').checked = true;
                togglePriceInput(false);
            } else {
                document.getElementById('price_paid').checked = true;
                togglePriceInput(true);
                document.getElementById('price').value = numPrice;
            }

            const existingImgs = Array.isArray(found.images) && found.images.length > 0 ?
                found.images :
                (found.image ? [found.image] : []);

            uploadedImagesList = existingImgs.map((url, i) => ({
                id: 'img-existing-' + i,
                name: 'gambar_' + (i + 1) + '.jpg',
                sizeBytes: Math.round((url.length * 3) / 4),
                dataUrl: url
            }));
            renderMediaGalleryUI();

            if (found.video_url) document.getElementById('preview_video_url').value = found.video_url;
            if (found.how_to_use) document.getElementById('how_to_use').value = found.how_to_use;
            if (found.file_name) {
                uploadedPackageName = found.file_name;
                document.getElementById('packageNameLabel').innerText = found.file_name;
            }
        }

        // Cegah mengetik tanda minus (-), plus (+), atau huruf e
        priceInput.addEventListener('keydown', function(e) {
            if (['-', '+', 'e', 'E'].includes(e.key)) {
        }});

        document.addEventListener('DOMContentLoaded', function() {
            syncAdminCategoriesToDropdown();
            loadEditAssetIfRequested();

            // Ambil Nama Studio dari profil penjual
            const profileRaw = localStorage.getItem('indofx_seller_profile_' + userKey) ||
                localStorage.getItem('indofx_seller_profile');
            let storeName = sellerUsername || 'Studio Kreator';
            if (profileRaw) {
                try {
                    const prof = JSON.parse(profileRaw);
                    if (prof && prof.store_name) storeName = prof.store_name;
                } catch (e) {}
            }

            // Peringatan real-time jika harga diinput di bawah Rp5.000
            const priceInput = document.getElementById('price');
            priceInput.addEventListener('input', validatePriceWarning);
            priceInput.addEventListener('change', validatePriceWarning);
            priceInput.addEventListener('blur', validatePriceWarning);

            // Input Multi-Gambar Pratinjau
            const imgInput = document.getElementById('imageFileInput');
            imgInput.addEventListener('change', function() {
                handleSelectedImageFiles(this.files);
                this.value = '';
            });

            // Drag & Drop pada area Pratinjau Media
            const dropzone = document.getElementById('multiImageDropzone');
            if (dropzone) {
                ['dragenter', 'dragover'].forEach(evtName => {
                    dropzone.addEventListener(evtName, function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        dropzone.classList.add('drag-over');
                    });
                });

                ['dragleave', 'drop'].forEach(evtName => {
                    dropzone.addEventListener(evtName, function(e) {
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

            // Indikator Berkas Package
            const pkgInput = document.getElementById('packageFileInput');
            pkgInput.addEventListener('change', function() {
                if (this.files && this.files.length > 0) {
                    const file = this.files[0];
                    uploadedPackageName = file.name;
                    const mb = (file.size / (1024 * 1024)).toFixed(1);
                    uploadedPackageSize = (mb > 0 ? mb : '0.5') + ' MB';
                    document.getElementById('packageNameLabel').innerText = uploadedPackageName;
                }
            });

            // Form Submit Logic
            document.getElementById('formAddAsset').addEventListener('submit', function(e) {
                e.preventDefault();
            });
        });

        // Validasi langsung setiap kali angka diketik / diubah
        priceInput.addEventListener('input', validatePrice);

        // Tahan submit form jika harga belum valid
        assetForm.addEventListener('submit', function(e) {
            if (!validatePrice()) {
                e.preventDefault();
                priceInput.focus();
                priceInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });

        document.getElementById('imageFileInput').addEventListener('change', function() {
            if (this.files && this.files[0]) {
                document.getElementById('imageNameLabel').innerText = this.files[0].name;
            }
        });

        document.getElementById('packageFileInput').addEventListener('change', function() {
            if (this.files && this.files[0]) {
                document.getElementById('packageNameLabel').innerText = this.files[0].name;
            }
        });
    </script>
</body>

</html>