<?php
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: /login');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken     = (string) ($csrfToken ?? $_SESSION['csrf_token']);
$adminName     = (string) ($adminName ?? $_SESSION['name'] ?? 'Admin');
$adminInitials = (string) ($adminInitials ?? mb_strtoupper(mb_substr(trim($adminName), 0, 1) ?: 'A'));
$badges        = $badges ?? [];

$supabaseUrl      = rtrim((string) ($_ENV['SUPABASE_URL'] ?? $_SERVER['SUPABASE_URL'] ?? getenv('SUPABASE_URL') ?: ''), '/');
$previewPublicUrl = $supabaseUrl !== '' ? "{$supabaseUrl}/storage/v1/object/public/asset-previews/" : '';

$resolvePreviewUrl = function (?string $rawPath) use ($previewPublicUrl): string {
    $path = trim((string) $rawPath);
    if ($path === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $path) || str_starts_with($path, '/') || str_starts_with($path, 'data:')) {
        return $path;
    }
    $clean      = ltrim($path, '/');
    $clean      = preg_replace('#^asset-previews/#', '', $clean) ?? $clean;
    $objectPath = str_contains($clean, '/') ? $clean : ('catalog/' . $clean);
    return $previewPublicUrl !== '' ? $previewPublicUrl . $objectPath : '/' . $objectPath;
};

// Ubah literal "\n" atau "\r\n" dari database menjadi newline asli agar white-space: pre-line bekerja
$normalizeMultiline = function (?string $text, string $fallback): string {
    $val = trim((string) $text);
    if ($val === '') {
        return $fallback;
    }
    return str_replace(['\\r\\n', '\\n', '\\r'], "\n", $val);
};

$assetId     = (int) ($asset['id'] ?? 0);
$priceNum    = (float) ($asset['price'] ?? 0);
$priceText   = $priceNum <= 0 ? 'Gratis' : 'Rp ' . number_format($priceNum, 0, ',', '.');
$pipelines   = array_values(array_filter(array_map('trim', explode(',', (string) ($asset['render_pipeline'] ?? 'URP')))));
$primaryPipe = $pipelines[0] ?? 'URP';
$pipeLower   = strtolower($primaryPipe);
$pipeClass   = str_contains($pipeLower, 'hdrp')
    ? 'badge-pipe-hdrp'
    : (str_contains($pipeLower, 'built') ? 'badge-pipe-builtin' : 'badge-pipe-urp');

// Normalisasi galeri gambar
$rawGallery  = is_array($galleryUrls ?? null) ? $galleryUrls : [];
$galleryUrls = array_values(array_filter(array_map($resolvePreviewUrl, $rawGallery)));
$fallbackImg = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='800' height='450' viewBox='0 0 800 450'%3E%3Crect width='800' height='450' fill='%23241E24'/%3E%3Ctext x='50%25' y='50%25' dominant-baseline='middle' text-anchor='middle' fill='%23C4B5A5' font-family='sans-serif' font-size='20'%3EPreview Tidak Tersedia%3C/text%3E%3C/svg%3E";
if (empty($galleryUrls)) {
    $galleryUrls = [$fallbackImg];
}

// Normalisasi Video Preview URL (YouTube atau file .mp4/.webm di bucket asset-previews)
$videoUrl    = $resolvePreviewUrl($asset['preview_video_url'] ?? '');
$isDirectMp4 = $videoUrl !== '' && (bool) preg_match('/\.(mp4|webm|ogg)(\?.*)?$/i', $videoUrl);
$youtubeId   = '';
if ($videoUrl !== '' && preg_match('/(?:youtube\.com\/(?:watch\?.*v=|embed\/|v\/|shorts\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $videoUrl, $ytMatch)) {
    $youtubeId = $ytMatch[1];
}

// Informasi Berkas Utama Package dari asset_files
$latestFile = is_array($asset['latest_file'] ?? null) ? $asset['latest_file'] : (is_array($latestFile ?? null) ? $latestFile : null);
$hasFile    = !empty($latestFile) && (!empty($latestFile['file_path']) || !empty($latestFile['original_name']));

if ($hasFile) {
    $rawOrigName  = trim((string) ($latestFile['original_name'] ?? ''));
    $rawFilePath  = trim((string) ($latestFile['file_path'] ?? ''));
    $fileNameDisp = $rawOrigName !== '' ? $rawOrigName : basename($rawFilePath);

    if (!isset($fileSizeText) || trim((string) $fileSizeText) === '') {
        $bytes = (int) ($latestFile['file_size'] ?? $latestFile['size'] ?? 0);
        if ($bytes >= 1048576) {
            $fileSizeText = number_format($bytes / 1048576, 2, ',', '.') . ' MB';
        } elseif ($bytes > 0) {
            $fileSizeText = number_format($bytes / 1024, 1, ',', '.') . ' KB';
        } else {
            $fileSizeText = 'Ukuran tidak tercatat';
        }
    }

    if (!isset($fileDateText) || trim((string) $fileDateText) === '') {
        $uploadedAt   = (string) ($latestFile['created_at'] ?? $asset['created_at'] ?? 'now');
        $fileDateText = date('d M Y', strtotime($uploadedAt));
    }
} else {
    $fileNameDisp = 'Belum ada berkas paket diunggah';
    $fileSizeText = '-';
    $fileDateText = date('d M Y', strtotime((string) ($asset['created_at'] ?? 'now')));
}

// Status Moderasi
if (!isset($statusLabel) || trim((string) $statusLabel) === '') {
    $rawStatus   = strtolower(trim((string) ($asset['status'] ?? 'pending review')));
    $statusLabel = match ($rawStatus) {
        'published', 'approved' => 'Published',
        'rejected', 'ditolak'   => 'Ditolak',
        default                 => 'Pending Review',
    };
}
$isPublished = ($statusLabel === 'Published');
$isRejected  = ($statusLabel === 'Ditolak');

$descriptionText = $normalizeMultiline($asset['description'] ?? '', 'Penjual tidak mencantumkan deskripsi khusus.');
$howToUseText    = $normalizeMultiline($asset['how_to_use'] ?? '', 'Penjual tidak mencantumkan langkah panduan penggunaan khusus.');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Review: <?= htmlspecialchars((string) ($asset['title'] ?? 'Aset'), ENT_QUOTES, 'UTF-8') ?> - IndoFX</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="stylesheet" href="/assets/css/admin.css">

    <style>
        .section-text-dynamic {
            white-space: pre-line;
            line-height: 1.7;
            color: #2b2623;
            font-size: 0.88rem;
        }
        .review-thumb-item {
            cursor: pointer;
            transition: border-color 0.15s ease, transform 0.12s ease;
        }
        .review-thumb-item.active {
            border: 2.5px solid #ED6B1D !important;
        }
    </style>
</head>

<body class="admin-body">

    <!-- 1. Header Navbar Oranye Admin -->
    <nav class="navbar navbar-admin sticky-top">
        <div class="navbar-admin-container">
            <a class="navbar-brand m-0 d-flex align-items-center gap-2 text-decoration-none" href="/admin/dashboard">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                    <path d="M12 2L20.66 7V17L12 22L3.34 17V7L12 2Z" fill="#ED6B1D" stroke="#1A1A1A" stroke-width="1.8" stroke-linejoin="round" />
                    <path d="M12 2L20.66 7L12 12L3.34 7L12 2Z" fill="#FDBA74" stroke="#1A1A1A" stroke-width="1.5" stroke-linejoin="round" />
                    <path d="M12 12V22" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L20.66 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 12L3.34 7" stroke="#1A1A1A" stroke-width="1.5" />
                    <path d="M12 4.5L16.5 7L12 9.5L7.5 7L12 4.5Z" fill="#FED7AA" stroke="#1A1A1A" stroke-width="1" stroke-linejoin="round" />
                </svg>
                <span class="brand-text text-white fw-bold fs-6">IndoFX</span>
            </a>

            <div class="admin-dropdown-wrap">
                <button type="button" class="btn-admin-profile" id="adminDropdownBtn">
                    <span class="avatar-admin-badge"><?= htmlspecialchars($adminInitials, ENT_QUOTES, 'UTF-8') ?></span>
                    <span><?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></span>
                </button>

                <div class="admin-dropdown-menu" id="adminDropdownMenu">
                    <a href="/logout" class="admin-logout-btn text-danger">Keluar</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- 2. Kontainer Utama -->
    <div class="admin-layout-container">
        <!-- Sidebar Kiri -->
        <aside class="admin-sidebar">
            <nav class="nav flex-column">
                <a href="/admin/dashboard" class="admin-sidebar-link">
                    <span><i class="bi bi-speedometer2 me-2"></i>Ringkasan Sistem</span>
                </a>
                <a href="/admin/assets" class="admin-sidebar-link active">
                    <span><i class="bi bi-card-checklist me-2"></i>Moderasi Aset</span>
                    <span class="admin-sidebar-badge"><?= (int) ($badges['pending_assets'] ?? 0) ?></span>
                </a>
                <a href="/admin/categories" class="admin-sidebar-link">
                    <span><i class="bi bi-tags me-2"></i>Kelola Kategori</span>
                </a>
                <a href="/admin/users" class="admin-sidebar-link">
                    <span><i class="bi bi-people-fill me-2"></i>Kelola Pengguna</span>
                </a>
                <a href="/admin/seller-requests" class="admin-sidebar-link">
                    <span><i class="bi bi-person-badge me-2"></i>Pengajuan Penjual</span>
                    <span class="admin-sidebar-badge"><?= (int) ($badges['pending_sellers'] ?? 0) ?></span>
                </a>
                <a href="/admin/transactions" class="admin-sidebar-link">
                    <span><i class="bi bi-currency-dollar me-2"></i>Monitor Transaksi</span>
                </a>
                <a href="/admin/payouts" class="admin-sidebar-link">
                    <span><i class="bi bi-person-check me-2"></i>Verifikasi Payout</span>
                    <span class="admin-sidebar-badge"><?= (int) ($badges['pending_payouts'] ?? 0) ?></span>
                </a>
                <a href="/admin/service-fees" class="admin-sidebar-link">
                    <span><i class="bi bi-bank me-2"></i>Biaya Layanan</span>
                </a>
            </nav>
        </aside>

        <!-- Konten Peninjauan Dinamis -->
        <main class="admin-main-content">
            <div class="review-breadcrumb">
                <a href="/admin/dashboard">Dashboard</a> / <a href="/admin/assets">Moderasi Aset</a> / <span>Detail Review</span>
            </div>

            <h1 class="admin-page-title mb-4">Detail Review: <?= htmlspecialchars((string) ($asset['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h1>

            <?php if (!empty($_SESSION['success_msg'])): ?>
                <div class="alert alert-success py-2 px-3 mb-3 rounded-3 small">
                    <i class="bi bi-check-circle-fill me-1"></i> <?= htmlspecialchars((string) $_SESSION['success_msg'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['success_msg']); ?>
            <?php endif; ?>

            <?php if (!empty($_SESSION['error_msg'])): ?>
                <div class="alert alert-danger py-2 px-3 mb-3 rounded-3 small">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= htmlspecialchars((string) $_SESSION['error_msg'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['error_msg']); ?>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Kolom Kiri: Detail Aset, Preview, Deskripsi & Berkas -->
                <div class="col-12 col-xl-8">
                    <!-- Kartu 1: Gambar Preview -->
                    <div class="review-card">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="review-card-title mb-0">Detail Aset</h5>
                            <span class="badge-pipe-admin <?= $pipeClass ?>"><?= htmlspecialchars($primaryPipe, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>

                        <!-- Gambar Utama 16:9 -->
                        <div class="review-main-preview">
                            <img id="mainPreviewImg"
                                 src="<?= htmlspecialchars($galleryUrls[0], ENT_QUOTES, 'UTF-8') ?>"
                                 onerror="this.onerror=null; this.src='<?= htmlspecialchars($fallbackImg, ENT_QUOTES, 'UTF-8') ?>';"
                                 alt="Preview Aset">
                        </div>

                        <!-- Galeri Thumbnail -->
                        <div class="review-thumb-grid" id="reviewThumbGrid">
                            <?php foreach ($galleryUrls as $idx => $url): ?>
                                <div class="review-thumb-item <?= $idx === 0 ? 'active' : '' ?>"
                                     data-src="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>"
                                     onclick="switchAdminReviewThumb(this)">
                                    <img src="<?= htmlspecialchars($url, ENT_QUOTES, 'UTF-8') ?>"
                                         onerror="this.onerror=null; this.src='<?= htmlspecialchars($fallbackImg, ENT_QUOTES, 'UTF-8') ?>';"
                                         alt="Thumb <?= $idx + 1 ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Link / Pemutar Video Preview -->
                        <div class="review-video-box">
                            <div class="review-video-label">Video Preview URL:</div>
                            <?php if ($videoUrl !== ''): ?>
                                <a href="<?= htmlspecialchars($videoUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="review-video-link d-inline-block mb-2">
                                    <?= htmlspecialchars($videoUrl, ENT_QUOTES, 'UTF-8') ?>
                                </a>
                                <?php if ($youtubeId !== ''): ?>
                                    <div class="ratio ratio-16x9 mt-2 rounded-3 overflow-hidden bg-dark">
                                        <iframe src="https://www.youtube-nocookie.com/embed/<?= htmlspecialchars($youtubeId, ENT_QUOTES, 'UTF-8') ?>?rel=0"
                                                title="Video Pratinjau Aset"
                                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                                                allowfullscreen>
                                        </iframe>
                                    </div>
                                <?php elseif ($isDirectMp4): ?>
                                    <div class="mt-2 rounded-3 overflow-hidden bg-dark">
                                        <video controls preload="metadata" class="w-100" style="max-height: 360px;">
                                            <source src="<?= htmlspecialchars($videoUrl, ENT_QUOTES, 'UTF-8') ?>">
                                            Browser Anda tidak mendukung pemutar video HTML5.
                                        </video>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted small">Tidak ada URL video pratinjau yang dicantumkan</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Kartu 2: Deskripsi & Panduan Penggunaan -->
                    <div class="review-card">
                        <h5 class="review-card-title">Deskripsi &amp; Panduan Penggunaan</h5>

                        <div class="mb-4">
                            <div class="seller-label mb-1 fw-bold text-dark">Deskripsi Aset:</div>
                            <div class="section-text-dynamic"><?= htmlspecialchars($descriptionText, ENT_QUOTES, 'UTF-8') ?></div>
                        </div>

                        <hr style="border: none; border-top: 1px solid #ebdcd1; margin: 20px 0;">

                        <div>
                            <div class="seller-label mb-1 fw-bold text-dark">Panduan Penggunaan:</div>
                            <div class="review-guide-box">
                                <div class="section-text-dynamic"><?= htmlspecialchars($howToUseText, ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                        </div>
                    </div>

                    <!-- Kartu 3: Berkas Utama Package Unity -->
                    <div class="review-card">
                        <h5 class="review-card-title">Berkas Utama Package Unity (.zip / .unitypackage)</h5>

                        <div class="review-file-box">
                            <div class="d-flex align-items-center gap-3">
                                <div class="review-file-icon">
                                    <i class="bi bi-box-seam"></i>
                                </div>
                                <div>
                                    <div class="fw-bold <?= $hasFile ? 'text-dark' : 'text-muted' ?>"><?= htmlspecialchars($fileNameDisp, ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="text-muted small">Ukuran: <?= htmlspecialchars($fileSizeText, ENT_QUOTES, 'UTF-8') ?> | Diunggah: <?= htmlspecialchars($fileDateText, ENT_QUOTES, 'UTF-8') ?></div>
                                </div>
                            </div>
                            <?php if ($hasFile): ?>
                                <a href="/admin/assets/download?id=<?= $assetId ?>" class="btn-review-download text-decoration-none">
                                    <i class="bi bi-download"></i> Unduh &amp; Periksa Berkas
                                </a>
                            <?php else: ?>
                                <span class="btn-review-download opacity-50 pe-none" aria-disabled="true">
                                    <i class="bi bi-file-earmark-x"></i> Berkas Tidak Tersedia
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Ringkasan Harga, Spek, Lisensi & Tombol Keputusan -->
                <div class="col-12 col-xl-4">
                    <div class="review-card">
                        <h4 class="fw-bold text-dark mb-1 fs-5"><?= htmlspecialchars((string) ($asset['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h4>
                        <div class="text-muted small mb-3">Oleh <?= htmlspecialchars((string) ($asset['studio_name'] ?? 'Studio Kreator'), ENT_QUOTES, 'UTF-8') ?></div>

                        <div class="review-price-label text-muted small">Harga Aset:</div>
                        <div class="review-price-val"><?= htmlspecialchars($priceText, ENT_QUOTES, 'UTF-8') ?></div>

                        <table class="review-spec-table">
                            <tr>
                                <td>Versi Unity Minimum:</td>
                                <td><?= htmlspecialchars((string) ($asset['unity_version'] ?? '2022.3 LTS'), ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                            <tr>
                                <td>Render Pipeline:</td>
                                <td><?= htmlspecialchars(implode(', ', $pipelines), ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                            <tr>
                                <td>Lisensi:</td>
                                <td><?= htmlspecialchars((string) ($asset['lisensi'] ?? 'Komersial'), ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                            <tr>
                                <td>Tanggal Pengajuan:</td>
                                <td><?= date('d M Y', strtotime((string) ($asset['created_at'] ?? 'now'))) ?></td>
                            </tr>
                        </table>

                        <div class="mb-1">
                            <span class="seller-label mb-1">Status Moderasi Saat Ini:</span>
                            <div>
                                <?php if ($isPublished): ?>
                                    <span class="badge-status-published">Published</span>
                                <?php elseif ($isRejected): ?>
                                    <span class="badge-status-blocked">Ditolak</span>
                                <?php else: ?>
                                    <span class="badge-status-review">Pending Review</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Kartu Keputusan Admin -->
                    <div class="review-card">
                        <h5 class="review-card-title">Keputusan Admin</h5>

                        <?php if ($isPublished): ?>
                            <div class="p-3 rounded-3 mb-3 small fw-semibold" style="background-color: #e6f4ea; color: #1e7e34; border: 1px solid #b7dfbf;">
                                <i class="bi bi-check-circle-fill me-1"></i> Aset telah disetujui dan terpublikasi di katalog.
                            </div>
                            <a href="/admin/assets" class="btn btn-outline-secondary w-100 fw-bold py-2">
                                &larr; Kembali ke Daftar Moderasi
                            </a>
                        <?php elseif ($isRejected): ?>
                            <div class="p-3 rounded-3 mb-2 small fw-semibold" style="background-color: #fdecea; color: #b91c1c; border: 1px solid #f5c2c7;">
                                <i class="bi bi-x-circle-fill me-1"></i> Aset ditolak dengan catatan.
                            </div>
                            <?php if (!empty($asset['reject_reason'])): ?>
                                <div class="p-2 px-3 rounded-2 bg-light border small text-muted mb-3">
                                    <strong>Catatan:</strong> <?= htmlspecialchars((string) $asset['reject_reason'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                            <?php endif; ?>
                            <a href="/admin/assets" class="btn btn-outline-secondary w-100 fw-bold py-2">
                                &larr; Kembali ke Daftar Moderasi
                            </a>
                        <?php else: ?>
                            <button type="button" class="btn-decision-approve" data-bs-toggle="modal" data-bs-target="#modalApproveAsset">
                                <i class="bi bi-check2"></i> Setujui &amp; Publish Aset
                            </button>
                            <button type="button" class="btn-decision-reject" data-bs-toggle="modal" data-bs-target="#modalRejectAsset">
                                <i class="bi bi-x-lg"></i> Tolak Pengajuan Aset
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- MODAL KONFIRMASI SETUJUI PUBLIKASI ASET -->
    <div class="modal fade" id="modalApproveAsset" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 460px;">
            <div class="modal-content modal-category-card p-4">
                <form method="POST" action="/admin/assets/approve">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="asset_id" value="<?= $assetId ?>">
                    <input type="hidden" name="redirect_to" value="/admin/assets/review?id=<?= $assetId ?>">

                    <div class="mb-3">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3" style="width: 40px; height: 40px; background: #fff3eb; color: #ed6b1d; border: 1px solid #fbd3b8;">
                            <i class="bi bi-check2-square fs-5"></i>
                        </span>
                    </div>

                    <h5 class="fw-bold text-dark mb-2">Setujui publikasi aset?</h5>
                    <p class="text-muted small mb-3">
                        Aset yang disetujui akan langsung dipublikasikan di katalog IndoFX dan dapat diakses oleh pengguna.
                    </p>

                    <div class="p-3 rounded-3 bg-light border mb-3">
                        <div class="fw-bold text-dark small"><?= htmlspecialchars((string) ($asset['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="text-muted" style="font-size: 0.76rem;">
                            Oleh <?= htmlspecialchars((string) ($asset['studio_name'] ?? 'Studio Kreator'), ENT_QUOTES, 'UTF-8') ?> &bull; Kategori: <?= htmlspecialchars((string) ($asset['category_name'] ?? 'Umum'), ENT_QUOTES, 'UTF-8') ?>
                        </div>
                        <div class="text-muted" style="font-size: 0.76rem;">
                            Tanggal Pengajuan: <?= date('d M Y', strtotime((string) ($asset['created_at'] ?? 'now'))) ?>
                        </div>
                    </div>

                    <p class="text-muted mb-4" style="font-size: 0.78rem;">
                        Pastikan aset telah memenuhi standar kualitas dan ketentuan lisensi sebelum melanjutkan.
                    </p>

                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-dark fw-bold px-4" style="border-radius: 8px; font-size: 0.85rem;">
                            Setujui &amp; Publikasikan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL PENOLAKAN ASET -->
    <div class="modal fade" id="modalRejectAsset" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width: 460px;">
            <div class="modal-content modal-category-card p-4">
                <form method="POST" action="/admin/assets/reject">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="asset_id" value="<?= $assetId ?>">
                    <input type="hidden" name="redirect_to" value="/admin/assets/review?id=<?= $assetId ?>">

                    <h5 class="fw-bold text-dark mb-1">Tolak aset?</h5>
                    <p class="text-muted small mb-3">Berikan alasan kamu menolak pengajuan aset ini.</p>

                    <div class="mb-4">
                        <label class="form-label-admin" for="rejectAssetReasonInput">Catatan Admin*</label>
                        <textarea id="rejectAssetReasonInput" name="reject_reason" class="seller-textarea" style="height: 110px;" placeholder="Tuliskan catatan revisi/alasan penolakan di sini (wajib diisi)..." required></textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn-modal-cancel" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn-modal-confirm-delete">
                            Tolak Pengajuan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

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
        function switchAdminReviewThumb(el) {
            const mainImg = document.getElementById('mainPreviewImg');
            const srcUrl = el ? el.getAttribute('data-src') : '';
            if (mainImg && srcUrl) {
                mainImg.src = srcUrl;
            }
            document.querySelectorAll('#reviewThumbGrid .review-thumb-item').forEach(t => t.classList.remove('active'));
            if (el) el.classList.add('active');
        }

        document.addEventListener('DOMContentLoaded', function() {
            const btn = document.getElementById('adminDropdownBtn');
            const menu = document.getElementById('adminDropdownMenu');
            if (btn && menu) {
                btn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    menu.classList.toggle('show');
                });
                document.addEventListener('click', function(e) {
                    if (!menu.contains(e.target) && !btn.contains(e.target)) {
                        menu.classList.remove('show');
                    }
                });
            }
        });
    </script>
</body>

</html>