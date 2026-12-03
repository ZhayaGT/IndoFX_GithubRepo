<?php

namespace IndoFX\Controllers;

use IndoFX\Core\Controller;
use IndoFX\Core\Database;
use IndoFX\Services\SupabaseStorage;
use PDO;

class SellerDashboardController extends Controller
{
    private function requireSeller(): void
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }
        if (strtolower((string) ($_SESSION['role'] ?? '')) !== 'seller') {
            $this->redirect('/seller/register');
        }
    }

    private function getStoreName(PDO $db, int $sellerId): string
    {
        $stmt = $db->prepare("
            SELECT COALESCE(sp.store_name, up.name, 'Toko Penjual') AS store_name
            FROM users u
            LEFT JOIN seller_profiles sp ON u.id = sp.user_id
            LEFT JOIN user_profiles up ON u.id = up.user_id
            WHERE u.id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $sellerId]);
        $storeName = (string) ($stmt->fetchColumn() ?: ($_SESSION['store_name'] ?? $_SESSION['name'] ?? 'Penjual'));
        $_SESSION['store_name'] = $storeName;
        return $storeName;
    }

    private function getCommissionPercent(PDO $db): float
    {
        $fallback = (float) ($_ENV['PLATFORM_COMMISSION_PERCENT'] ?? getenv('PLATFORM_COMMISSION_PERCENT') ?: 15);
        try {
            $stmt = $db->query("SELECT setting_value FROM platform_settings WHERE setting_key = 'commission_percent' LIMIT 1");
            $val  = $stmt ? $stmt->fetchColumn() : false;
            if ($val !== false && is_numeric($val)) {
                return max(0.0, min(100.0, (float) $val));
            }
        } catch (\Throwable $e) {
            // Tabel platform_settings opsional; gunakan nilai fallback
        }
        return max(0.0, min(100.0, $fallback));
    }

    private function calculateNetAmount(float $gross, float $commissionPercent): float
    {
        $cut = round($gross * ($commissionPercent / 100));
        return max(0.0, $gross - $cut);
    }

    private function normalizeUploadedFiles(string $fieldName): array
    {
        $normalized = [];
        if (empty($_FILES[$fieldName])) {
            return $normalized;
        }

        $fileData = $_FILES[$fieldName];
        if (is_array($fileData['name'])) {
            $count = count($fileData['name']);
            for ($i = 0; $i < $count; $i++) {
                if (($fileData['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $normalized[] = [
                    'name'     => (string) ($fileData['name'][$i] ?? ''),
                    'type'     => (string) ($fileData['type'][$i] ?? ''),
                    'tmp_name' => (string) ($fileData['tmp_name'][$i] ?? ''),
                    'error'    => (int) ($fileData['error'][$i] ?? UPLOAD_ERR_NO_FILE),
                    'size'     => (int) ($fileData['size'][$i] ?? 0),
                ];
            }
        } elseif (($fileData['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $normalized[] = [
                'name'     => (string) ($fileData['name'] ?? ''),
                'type'     => (string) ($fileData['type'] ?? ''),
                'tmp_name' => (string) ($fileData['tmp_name'] ?? ''),
                'error'    => (int) ($fileData['error'] ?? UPLOAD_ERR_NO_FILE),
                'size'     => (int) ($fileData['size'] ?? 0),
            ];
        }

        return $normalized;
    }

    private function validateVideoUrl(string $videoUrl): ?string
    {
        if ($videoUrl === '') {
            return null;
        }
        if (!filter_var($videoUrl, FILTER_VALIDATE_URL)) {
            throw new \RuntimeException('URL video pratinjau tidak valid.');
        }
        $scheme = strtolower((string) parse_url($videoUrl, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new \RuntimeException('URL video pratinjau harus menggunakan protokol http atau https.');
        }
        return $videoUrl;
    }

    private function bumpMinorVersion(string $currentVersion): string
    {
        if (preg_match('/^(\d+)\.(\d+)(?:\.(\d+))?/', trim($currentVersion), $m)) {
            return $m[1] . '.' . ((int) $m[2] + 1) . '.0';
        }
        return '1.1.0';
    }

    // 1. Halaman Dashboard Utama (/dashboard -> dashboard/main.php)
    public function index()
    {
        $this->requireSeller();
        $db                = Database::getInstance()->getConnection();
        $sellerId          = (int) $_SESSION['user_id'];
        $storeName         = $this->getStoreName($db, $sellerId);
        $commissionPercent = $this->getCommissionPercent($db);

        $assets = $this->fetchSellerAssets($db, $sellerId);

        $totalAssets     = count($assets);
        $publishedAssets = 0;
        $totalDownloads  = 0;

        foreach ($assets as $a) {
            if ($a['status'] === 'Disetujui') {
                $publishedAssets++;
            }
            $totalDownloads += (int) $a['download_count'];
        }

        $stmtSales = $db->prepare("
            SELECT
                t.public_id,
                t.invoice_number,
                a.title AS asset_title,
                td.price,
                t.payment_type,
                t.status,
                COALESCE(t.paid_at, t.created_at) AS tx_date
            FROM transaction_details td
            INNER JOIN transactions t ON td.transaction_id = t.id
            INNER JOIN assets a ON td.asset_id = a.id
            WHERE a.seller_id = :seller_id
              AND LOWER(t.status) IN ('settlement', 'capture', 'success')
            ORDER BY COALESCE(t.paid_at, t.created_at) DESC
        ");
        $stmtSales->execute([':seller_id' => $sellerId]);
        $rawSales = $stmtSales->fetchAll(PDO::FETCH_ASSOC);

        $totalSold    = count($rawSales);
        $totalRevenue = 0.0;
        $recentSales  = [];

        foreach ($rawSales as $s) {
            $grossPrice = (float) $s['price'];
            $netPrice   = $this->calculateNetAmount($grossPrice, $commissionPercent);
            $totalRevenue += $netPrice;

            $recentSales[] = [
                'public_id'      => (string) ($s['public_id'] ?? ''),
                'invoice_no'     => (string) $s['invoice_number'],
                'invoice_number' => (string) $s['invoice_number'],
                'asset_title'    => (string) $s['asset_title'],
                'price'          => $grossPrice,
                'net_price'      => $netPrice,
                'date'           => date('d M Y', strtotime((string) $s['tx_date']))
            ];
        }

        $this->view('dashboard/main', [
            'storeName'    => $storeName,
            'stats'        => [
                'total_assets'       => $totalAssets,
                'published_assets'   => $publishedAssets,
                'total_sold'         => $totalSold,
                'total_downloads'    => $totalDownloads,
                'total_revenue'      => $totalRevenue,
                'commission_percent' => $commissionPercent,
            ],
            'recentAssets' => array_slice($assets, 0, 5),
            'recentSales'  => array_slice($recentSales, 0, 5)
        ]);
    }

    // 2. Halaman Semua Aset Saya (/dashboard/assets -> dashboard/dashboard.php)
    public function assets()
    {
        $this->requireSeller();
        $db         = Database::getInstance()->getConnection();
        $sellerId   = (int) $_SESSION['user_id'];
        $storeName  = $this->getStoreName($db, $sellerId);
        $assets     = $this->fetchSellerAssets($db, $sellerId);
        $categories = $db->query("SELECT id, name, slug FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

        $this->view('dashboard/dashboard', [
            'storeName'  => $storeName,
            'assets'     => $assets,
            'categories' => $categories,
        ]);
    }

    // 3. Menampilkan Form Tambah / Edit Aset (/dashboard/add-asset)
    public function addAssetForm()
    {
        $this->requireSeller();
        $db         = Database::getInstance()->getConnection();
        $sellerId   = (int) $_SESSION['user_id'];
        $storeName  = $this->getStoreName($db, $sellerId);
        $categories = $db->query("SELECT id, name, slug FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

        $editId      = isset($_GET['edit_id']) ? (int) $_GET['edit_id'] : 0;
        $asset       = null;
        $assetImages = [];
        $assetFile   = null;

        if ($editId > 0) {
            $stmtAsset = $db->prepare("
                SELECT * FROM assets
                WHERE id = :id AND seller_id = :seller_id AND deleted_at IS NULL
                LIMIT 1
            ");
            $stmtAsset->execute([':id' => $editId, ':seller_id' => $sellerId]);
            $asset = $stmtAsset->fetch(PDO::FETCH_ASSOC);

            if (!$asset) {
                $_SESSION['error_msg'] = 'Aset tidak ditemukan atau bukan milik Anda.';
                $this->redirect('/dashboard/assets');
            }

            $stmtImgs = $db->prepare("
                SELECT id, image_path, sort_order
                FROM asset_images
                WHERE asset_id = :id
                ORDER BY sort_order ASC, id ASC
            ");
            $stmtImgs->execute([':id' => $editId]);
            $assetImages = $stmtImgs->fetchAll(PDO::FETCH_ASSOC);

            $stmtFile = $db->prepare("
                SELECT * FROM asset_files
                WHERE asset_id = :id
                ORDER BY created_at DESC, id DESC
                LIMIT 1
            ");
            $stmtFile->execute([':id' => $editId]);
            $assetFile = $stmtFile->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        $this->view('dashboard/add_asset', [
            'storeName'   => $storeName,
            'categories'  => $categories,
            'asset'       => $asset,
            'assetImages' => $assetImages,
            'assetImage'  => $assetImages[0] ?? null,
            'assetFile'   => $assetFile,
        ]);
    }

    // 4. Memproses Tambah Aset Baru (POST /dashboard/add-asset)
    public function storeAsset()
    {
        $this->requireSeller();
        $db       = Database::getInstance()->getConnection();
        $sellerId = (int) $_SESSION['user_id'];

        $title        = trim((string) ($_POST['title'] ?? ''));
        $categoryId   = (int) ($_POST['category_id'] ?? 0);
        $description  = trim((string) ($_POST['description'] ?? ''));
        $howToUse     = trim((string) ($_POST['how_to_use'] ?? ''));
        $unityVersion = trim((string) ($_POST['unity_version'] ?? '2022.3 LTS'));
        $lisensi      = trim((string) ($_POST['lisensi'] ?? 'Standard Unity Asset Store EULA'));
        $pricingType  = (string) ($_POST['pricing_type'] ?? 'paid');
        $rawPrice     = (int) ($_POST['price'] ?? 0);

        if ($title === '' || $categoryId <= 0 || $description === '' || $howToUse === '') {
            $_SESSION['error_msg'] = 'Judul, Kategori, Deskripsi, dan Panduan Penggunaan aset wajib diisi.';
            $this->redirect('/dashboard/add-asset');
        }

        if ($pricingType === 'paid' && $rawPrice < 5000) {
            $_SESSION['error_msg'] = 'Harga jual aset berbayar tidak boleh minus atau kurang dari Rp5.000.';
            $this->redirect('/dashboard/add-asset');
        }
        $price = ($pricingType === 'free') ? 0 : $rawPrice;

        $allowedPipelines = ['Built-in', 'URP', 'HDRP'];
        $rawPipelines     = is_array($_POST['render_pipeline'] ?? null) ? $_POST['render_pipeline'] : [];
        $validPipelines   = array_values(array_intersect($rawPipelines, $allowedPipelines));
        if (empty($validPipelines)) {
            $_SESSION['error_msg'] = 'Pilih minimal satu Render Pipeline yang didukung.';
            $this->redirect('/dashboard/add-asset');
        }
        $renderPipeline = implode(', ', $validPipelines);

        $previewFiles = $this->normalizeUploadedFiles('preview_images');
        if (empty($previewFiles)) {
            $previewFiles = $this->normalizeUploadedFiles('preview_image');
        }

        if (empty($previewFiles)) {
            $_SESSION['error_msg'] = 'Unggah minimal satu gambar pratinjau aset.';
            $this->redirect('/dashboard/add-asset');
        }

        $hasPackage = isset($_FILES['package_file']) && ($_FILES['package_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
        if (!$hasPackage) {
            $_SESSION['error_msg'] = 'Berkas paket aset (.unitypackage / .zip) wajib diunggah.';
            $this->redirect('/dashboard/add-asset');
        }

        $slug            = strtolower(trim((string) preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-')) . '-' . time();
        $uploadedObjects = [];
        $storage         = new SupabaseStorage();
        $maxImageTotal   = 10 * 1024 * 1024; // 10 MB total
        $maxFileSize     = 50 * 1024 * 1024; // 50 MB

        try {
            $videoUrl = $this->validateVideoUrl(trim((string) ($_POST['preview_video_url'] ?? '')));

            $totalImgSize = 0;
            foreach ($previewFiles as $img) {
                if ($img['error'] !== UPLOAD_ERR_OK) {
                    throw new \RuntimeException('Salah satu gambar pratinjau gagal diunggah.');
                }
                $imgExt = strtolower(pathinfo($img['name'], PATHINFO_EXTENSION));
                if (!in_array($imgExt, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    throw new \RuntimeException('Format gambar pratinjau harus JPG, PNG, atau WEBP.');
                }
                $totalImgSize += $img['size'];
            }
            if ($totalImgSize > $maxImageTotal) {
                throw new \RuntimeException('Total ukuran seluruh gambar pratinjau maksimal 10 MB.');
            }

            $origName = (string) $_FILES['package_file']['name'];
            $pkgExt   = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($pkgExt, ['unitypackage', 'zip', 'rar', 'fbx'], true)) {
                throw new \RuntimeException('Format berkas paket harus .unitypackage, .zip, .rar, atau .fbx.');
            }
            if ((int) $_FILES['package_file']['size'] > $maxFileSize) {
                throw new \RuntimeException('Ukuran berkas paket maksimal 50 MB.');
            }

            $db->beginTransaction();

            $stmt = $db->prepare("
                INSERT INTO assets (
                    seller_id, category_id, title, slug, description, how_to_use,
                    price, render_pipeline, unity_version, status, preview_video_url,
                    lisensi, download_count, created_at, updated_at
                ) VALUES (
                    :seller_id, :category_id, :title, :slug, :description, :how_to_use,
                    :price, :render_pipeline, :unity_version, 'pending', :preview_video_url,
                    :lisensi, 0, NOW(), NOW()
                ) RETURNING id
            ");
            $stmt->execute([
                ':seller_id'         => $sellerId,
                ':category_id'       => $categoryId,
                ':title'             => $title,
                ':slug'              => $slug,
                ':description'       => $description,
                ':how_to_use'        => $howToUse,
                ':price'             => $price,
                ':render_pipeline'   => $renderPipeline,
                ':unity_version'     => $unityVersion,
                ':preview_video_url' => $videoUrl,
                ':lisensi'           => $lisensi,
            ]);
            $assetId = (int) $stmt->fetchColumn();

            $stmtImg = $db->prepare("
                INSERT INTO asset_images (asset_id, image_path, sort_order, created_at, updated_at)
                VALUES (:asset_id, :image_path, :sort_order, NOW(), NOW())
            ");

            $sortOrder = 1;
            foreach ($previewFiles as $img) {
                $imgExt    = strtolower(pathinfo($img['name'], PATHINFO_EXTENSION));
                $imgName   = 'preview_' . $assetId . '_' . time() . '_' . $sortOrder . '_' . bin2hex(random_bytes(3)) . '.' . $imgExt;
                $imgObject = 'catalog/' . $imgName;
                $imgMime   = $img['type'] ?: 'image/jpeg';

                $storage->upload('asset-previews', $imgObject, $img['tmp_name'], $imgMime);
                $uploadedObjects[] = ['bucket' => 'asset-previews', 'path' => $imgObject];

                $stmtImg->execute([
                    ':asset_id'   => $assetId,
                    ':image_path' => $storage->storedPath('asset-previews', $imgObject),
                    ':sort_order' => $sortOrder,
                ]);
                $sortOrder++;
            }

            $pkgName   = 'asset_' . $assetId . '_' . time() . '.' . $pkgExt;
            $pkgObject = 'Files/published_assets/' . $pkgName;
            $pkgMime   = (string) ($_FILES['package_file']['type'] ?: 'application/octet-stream');

            $storage->upload('game-assets', $pkgObject, (string) $_FILES['package_file']['tmp_name'], $pkgMime);
            $uploadedObjects[] = ['bucket' => 'game-assets', 'path' => $pkgObject];

            $db->prepare("
                INSERT INTO asset_files (
                    asset_id, file_path, original_name, mime_type, extension, file_size, version, changelog, created_at, updated_at
                ) VALUES (
                    :asset_id, :file_path, :original_name, :mime_type, :extension, :file_size, :version, :changelog, NOW(), NOW()
                )
            ")->execute([
                ':asset_id'      => $assetId,
                ':file_path'     => $storage->storedPath('game-assets', $pkgObject),
                ':original_name' => $origName,
                ':mime_type'     => $pkgMime,
                ':extension'     => $pkgExt,
                ':file_size'     => (int) $_FILES['package_file']['size'],
                ':version'       => '1.0.0',
                ':changelog'     => 'Rilis awal paket aset versi 1.0.0.',
            ]);

            $db->commit();
            $_SESSION['success_msg'] = 'Aset baru berhasil diajukan dan sedang menunggu moderasi Admin.';
            $this->redirect('/dashboard/assets');
        } catch (\RuntimeException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            foreach ($uploadedObjects as $obj) {
                $storage->delete($obj['bucket'], $obj['path']);
            }
            $_SESSION['error_msg'] = $e->getMessage();
            $this->redirect('/dashboard/add-asset');
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            foreach ($uploadedObjects as $obj) {
                $storage->delete($obj['bucket'], $obj['path']);
            }
            error_log('Store Asset Error: ' . $e->getMessage());
            $_SESSION['error_msg'] = 'Terjadi kesalahan saat menyimpan aset. Silakan coba lagi.';
            $this->redirect('/dashboard/add-asset');
        }
    }

    // 5. Memproses Edit & Perbarui Aset (POST /dashboard/edit-asset)
    public function updateAsset()
    {
        $this->requireSeller();
        $db       = Database::getInstance()->getConnection();
        $sellerId = (int) $_SESSION['user_id'];
        $assetId  = (int) ($_POST['asset_id'] ?? 0);

        $stmtOld = $db->prepare("
            SELECT * FROM assets
            WHERE id = :id AND seller_id = :seller_id AND deleted_at IS NULL
            LIMIT 1
        ");
        $stmtOld->execute([':id' => $assetId, ':seller_id' => $sellerId]);
        $oldAsset = $stmtOld->fetch(PDO::FETCH_ASSOC);

        if (!$oldAsset) {
            $_SESSION['error_msg'] = 'Aset tidak ditemukan.';
            $this->redirect('/dashboard/assets');
        }

        $title        = trim((string) ($_POST['title'] ?? ''));
        $categoryId   = (int) ($_POST['category_id'] ?? $oldAsset['category_id']);
        $description  = trim((string) ($_POST['description'] ?? ''));
        $howToUse     = trim((string) ($_POST['how_to_use'] ?? ''));
        $changelog    = trim((string) ($_POST['changelog'] ?? ''));
        $unityVersion = trim((string) ($_POST['unity_version'] ?? $oldAsset['unity_version']));
        $lisensi      = trim((string) ($_POST['lisensi'] ?? $oldAsset['lisensi']));
        $pricingType  = (string) ($_POST['pricing_type'] ?? 'paid');
        $rawPrice     = (int) ($_POST['price'] ?? 0);

        if ($title === '' || $categoryId <= 0 || $description === '' || $howToUse === '') {
            $_SESSION['error_msg'] = 'Judul, Kategori, Deskripsi, dan Panduan Penggunaan aset wajib diisi.';
            $this->redirect('/dashboard/add-asset?edit_id=' . $assetId);
        }

        if ($pricingType === 'paid' && $rawPrice < 5000) {
            $_SESSION['error_msg'] = 'Harga jual aset berbayar tidak boleh minus atau kurang dari Rp5.000.';
            $this->redirect('/dashboard/add-asset?edit_id=' . $assetId);
        }
        $newPrice = ($pricingType === 'free') ? 0 : $rawPrice;

        $allowedPipelines = ['Built-in', 'URP', 'HDRP'];
        $rawPipelines     = is_array($_POST['render_pipeline'] ?? null) ? $_POST['render_pipeline'] : [];
        $validPipelines   = array_values(array_intersect($rawPipelines, $allowedPipelines));
        if (empty($validPipelines)) {
            $_SESSION['error_msg'] = 'Pilih minimal satu Render Pipeline yang didukung.';
            $this->redirect('/dashboard/add-asset?edit_id=' . $assetId);
        }
        $renderPipeline = implode(', ', $validPipelines);

        // Re-moderasi: jika harga berubah, file baru diunggah, ATAU aset sebelumnya ditolak -> status kembali 'pending'
        $hasNewPackage     = isset($_FILES['package_file']) && ($_FILES['package_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK;
        $priceChanged      = ((int) $oldAsset['price'] !== $newPrice);
        $wasRejected       = in_array(strtolower((string) $oldAsset['status']), ['rejected', 'ditolak'], true);
        $needsRemoderation = ($hasNewPackage || $priceChanged || $wasRejected);
        $newStatus         = $needsRemoderation ? 'pending' : (string) $oldAsset['status'];
        $nextRejectReason  = $needsRemoderation ? null : ($oldAsset['reject_reason'] ?? null);

        $previewFiles = $this->normalizeUploadedFiles('preview_images');
        if (empty($previewFiles)) {
            $previewFiles = $this->normalizeUploadedFiles('preview_image');
        }

        $keepImageIds = array_values(array_unique(array_filter(array_map('intval', is_array($_POST['keep_image_ids'] ?? null) ? $_POST['keep_image_ids'] : []), fn ($id) => $id > 0)));

        $uploadedObjects = [];
        $objectsToDelete = [];
        $storage         = new SupabaseStorage();
        $maxImageTotal   = 10 * 1024 * 1024;
        $maxFileSize     = 50 * 1024 * 1024;

        try {
            $videoUrl = $this->validateVideoUrl(trim((string) ($_POST['preview_video_url'] ?? '')));

            $stmtExistingImgs = $db->prepare("SELECT id, image_path FROM asset_images WHERE asset_id = :id ORDER BY sort_order ASC, id ASC");
            $stmtExistingImgs->execute([':id' => $assetId]);
            $existingImgs = $stmtExistingImgs->fetchAll(PDO::FETCH_ASSOC);

            $keptImgs = [];
            foreach ($existingImgs as $ei) {
                if (!isset($_POST['has_keep_images_sync']) || in_array((int) $ei['id'], $keepImageIds, true)) {
                    $keptImgs[] = $ei;
                } else {
                    $path = (string) $ei['image_path'];
                    if ($path !== '' && !str_starts_with($path, 'http') && !str_starts_with($path, '/')) {
                        $objectsToDelete[] = ['bucket' => 'asset-previews', 'path' => 'catalog/' . ltrim($path, '/')];
                    }
                }
            }

            if (empty($keptImgs) && empty($previewFiles)) {
                throw new \RuntimeException('Minimal satu gambar pratinjau harus tersedia.');
            }

            $totalNewImgSize = 0;
            foreach ($previewFiles as $img) {
                if ($img['error'] !== UPLOAD_ERR_OK) {
                    throw new \RuntimeException('Salah satu gambar pratinjau gagal diunggah.');
                }
                $imgExt = strtolower(pathinfo($img['name'], PATHINFO_EXTENSION));
                if (!in_array($imgExt, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    throw new \RuntimeException('Format gambar pratinjau harus JPG, PNG, atau WEBP.');
                }
                $totalNewImgSize += $img['size'];
            }
            if ($totalNewImgSize > $maxImageTotal) {
                throw new \RuntimeException('Total ukuran gambar pratinjau baru maksimal 10 MB.');
            }

            if ($hasNewPackage) {
                $origName = (string) $_FILES['package_file']['name'];
                $pkgExt   = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if (!in_array($pkgExt, ['unitypackage', 'zip', 'rar', 'fbx'], true)) {
                    throw new \RuntimeException('Format berkas paket harus .unitypackage, .zip, .rar, atau .fbx.');
                }
                if ((int) $_FILES['package_file']['size'] > $maxFileSize) {
                    throw new \RuntimeException('Ukuran berkas paket maksimal 50 MB.');
                }
            }

            $db->beginTransaction();

            $db->prepare("
                UPDATE assets SET
                    category_id       = :category_id,
                    title             = :title,
                    description       = :description,
                    how_to_use        = :how_to_use,
                    price             = :price,
                    render_pipeline   = :render_pipeline,
                    unity_version     = :unity_version,
                    status            = :status,
                    reject_reason     = :reject_reason,
                    preview_video_url = :preview_video_url,
                    lisensi           = :lisensi,
                    updated_at        = NOW()
                WHERE id = :id AND seller_id = :seller_id
            ")->execute([
                ':category_id'       => $categoryId,
                ':title'             => $title,
                ':description'       => $description,
                ':how_to_use'        => $howToUse,
                ':price'             => $newPrice,
                ':render_pipeline'   => $renderPipeline,
                ':unity_version'     => $unityVersion,
                ':status'            => $newStatus,
                ':reject_reason'     => $nextRejectReason,
                ':preview_video_url' => $videoUrl,
                ':lisensi'           => $lisensi,
                ':id'                => $assetId,
                ':seller_id'         => $sellerId,
            ]);

            foreach ($existingImgs as $ei) {
                if (isset($_POST['has_keep_images_sync']) && !in_array((int) $ei['id'], $keepImageIds, true)) {
                    $db->prepare("DELETE FROM asset_images WHERE id = :id AND asset_id = :asset_id")
                       ->execute([':id' => (int) $ei['id'], ':asset_id' => $assetId]);
                }
            }

            $sortOrder = 1;
            $stmtReorder = $db->prepare("UPDATE asset_images SET sort_order = :sort_order, updated_at = NOW() WHERE id = :id");
            foreach ($keptImgs as $ki) {
                $stmtReorder->execute([':sort_order' => $sortOrder++, ':id' => (int) $ki['id']]);
            }

            if (!empty($previewFiles)) {
                $stmtImg = $db->prepare("
                    INSERT INTO asset_images (asset_id, image_path, sort_order, created_at, updated_at)
                    VALUES (:asset_id, :image_path, :sort_order, NOW(), NOW())
                ");
                foreach ($previewFiles as $img) {
                    $imgExt    = strtolower(pathinfo($img['name'], PATHINFO_EXTENSION));
                    $imgName   = 'preview_' . $assetId . '_' . time() . '_' . $sortOrder . '_' . bin2hex(random_bytes(3)) . '.' . $imgExt;
                    $imgObject = 'catalog/' . $imgName;
                    $imgMime   = $img['type'] ?: 'image/jpeg';

                    $storage->upload('asset-previews', $imgObject, $img['tmp_name'], $imgMime);
                    $uploadedObjects[] = ['bucket' => 'asset-previews', 'path' => $imgObject];

                    $stmtImg->execute([
                        ':asset_id'   => $assetId,
                        ':image_path' => $storage->storedPath('asset-previews', $imgObject),
                        ':sort_order' => $sortOrder++,
                    ]);
                }
            }

            $stmtLastFile = $db->prepare("SELECT id, version FROM asset_files WHERE asset_id = :id ORDER BY created_at DESC, id DESC LIMIT 1");
            $stmtLastFile->execute([':id' => $assetId]);
            $lastFile = $stmtLastFile->fetch(PDO::FETCH_ASSOC);

            if ($hasNewPackage) {
                $origName   = (string) $_FILES['package_file']['name'];
                $pkgExt     = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                $pkgName    = 'asset_' . $assetId . '_' . time() . '.' . $pkgExt;
                $pkgObject  = 'Files/published_assets/' . $pkgName;
                $pkgMime    = (string) ($_FILES['package_file']['type'] ?: 'application/octet-stream');
                $nextVer    = $lastFile ? $this->bumpMinorVersion((string) ($lastFile['version'] ?? '1.0.0')) : '1.0.0';
                $logMessage = $changelog !== '' ? $changelog : ('Pembaruan paket aset versi ' . $nextVer . '.');

                $storage->upload('game-assets', $pkgObject, (string) $_FILES['package_file']['tmp_name'], $pkgMime);
                $uploadedObjects[] = ['bucket' => 'game-assets', 'path' => $pkgObject];

                $db->prepare("
                    INSERT INTO asset_files (
                        asset_id, file_path, original_name, mime_type, extension, file_size, version, changelog, created_at, updated_at
                    ) VALUES (
                        :asset_id, :file_path, :original_name, :mime_type, :extension, :file_size, :version, :changelog, NOW(), NOW()
                    )
                ")->execute([
                    ':asset_id'      => $assetId,
                    ':file_path'     => $storage->storedPath('game-assets', $pkgObject),
                    ':original_name' => $origName,
                    ':mime_type'     => $pkgMime,
                    ':extension'     => $pkgExt,
                    ':file_size'     => (int) $_FILES['package_file']['size'],
                    ':version'       => $nextVer,
                    ':changelog'     => $logMessage,
                ]);
            } elseif ($lastFile && $changelog !== '') {
                $db->prepare("UPDATE asset_files SET changelog = :changelog, updated_at = NOW() WHERE id = :id")
                   ->execute([':changelog' => $changelog, ':id' => (int) $lastFile['id']]);
            }

            $db->commit();

            foreach ($objectsToDelete as $delObj) {
                try {
                    $storage->delete($delObj['bucket'], $delObj['path']);
                } catch (\Throwable $ignore) {
                }
            }

            $_SESSION['success_msg'] = ($newStatus === 'pending' && $newStatus !== $oldAsset['status'])
                ? 'Perubahan aset disimpan dan diajukan ulang untuk moderasi Admin.'
                : 'Perubahan aset berhasil disimpan!';
            $this->redirect('/dashboard/assets');
        } catch (\RuntimeException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            foreach ($uploadedObjects as $obj) {
                $storage->delete($obj['bucket'], $obj['path']);
            }
            $_SESSION['error_msg'] = $e->getMessage();
            $this->redirect('/dashboard/add-asset?edit_id=' . $assetId);
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            foreach ($uploadedObjects as $obj) {
                $storage->delete($obj['bucket'], $obj['path']);
            }
            error_log('Update Asset Error: ' . $e->getMessage());
            $_SESSION['error_msg'] = 'Terjadi kesalahan saat memperbarui aset. Silakan coba lagi.';
            $this->redirect('/dashboard/add-asset?edit_id=' . $assetId);
        }
    }

    // Helper: Tarik daftar aset penjual beserta jumlah terjual, unduhan, dan catatan penolakan
    private function fetchSellerAssets(PDO $db, int $sellerId): array
    {
        $sql = "
            SELECT
                a.*,
                COALESCE(c.name, 'VFX Partikel') AS category_name,
                (
                    SELECT COUNT(td.id)
                    FROM transaction_details td
                    INNER JOIN transactions t ON td.transaction_id = t.id
                    WHERE td.asset_id = a.id
                      AND LOWER(t.status) IN ('settlement', 'capture', 'success')
                ) AS sold_count
            FROM assets a
            LEFT JOIN categories c ON a.category_id = c.id
            WHERE a.seller_id = :seller_id
              AND a.deleted_at IS NULL
            ORDER BY a.created_at DESC
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([':seller_id' => $sellerId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $formatted = [];
        foreach ($rows as $row) {
            $statusDb     = strtolower((string) ($row['status'] ?? 'pending'));
            $mappedStatus = 'Pending';
            if (in_array($statusDb, ['published', 'approved', 'active', 'disetujui'], true)) {
                $mappedStatus = 'Disetujui';
            } elseif (in_array($statusDb, ['rejected', 'ditolak'], true)) {
                $mappedStatus = 'Ditolak';
            }

            $price     = (float) ($row['price'] ?? 0);
            $pipelines = array_values(array_filter(array_map('trim', explode(',', (string) ($row['render_pipeline'] ?? 'Built-in')))));
            $note      = trim((string) ($row['reject_reason'] ?? $row['rejection_reason'] ?? $row['moderation_note'] ?? $row['admin_notes'] ?? ''));
            $finalNote = $note !== ''
                ? $note
                : 'Aset belum memenuhi standar kurasi IndoFX. Silakan periksa kelengkapan berkas dan pratinjau lalu ajukan ulang.';

            $formatted[] = [
                'id'               => (int) $row['id'],
                'public_id'        => (string) ($row['public_id'] ?? ''),
                'slug'             => (string) ($row['slug'] ?? ''),
                'title'            => (string) ($row['title'] ?? ''),
                'category'         => (string) ($row['category_name'] ?? 'VFX Partikel'),
                'pipelines'        => $pipelines,
                'price'            => $price,
                'price_text'       => $price <= 0 ? 'Gratis' : 'Rp' . number_format($price, 0, ',', '.'),
                'status'           => $mappedStatus,
                'reject_reason'    => $finalNote,
                'rejection_reason' => $finalNote,
                'sold_count'       => (int) ($row['sold_count'] ?? 0),
                'download_count'   => (int) ($row['download_count'] ?? 0),
                'created_at'       => date('d M Y', strtotime((string) ($row['created_at'] ?? 'now'))),
            ];
        }

        return $formatted;
    }

    // 6. Halaman Riwayat Transaksi Penjualan (/dashboard/transactions)
    public function transactions()
    {
        $this->requireSeller();
        $db                = Database::getInstance()->getConnection();
        $sellerId          = (int) $_SESSION['user_id'];
        $storeName         = $this->getStoreName($db, $sellerId);
        $commissionPercent = $this->getCommissionPercent($db);

        $assets         = $this->fetchSellerAssets($db, $sellerId);
        $totalAssets    = count($assets);
        $totalDownloads = array_sum(array_map(fn ($a) => (int) ($a['download_count'] ?? 0), $assets));

        $stmt = $db->prepare("
            SELECT
                t.public_id,
                t.invoice_number,
                t.midtrans_transaction_id,
                a.title AS asset_title,
                td.price,
                COALESCE(t.payment_type, 'QRIS') AS payment_type,
                t.status,
                COALESCE(t.paid_at, t.created_at) AS tx_date,
                COALESCE(up.name, 'Pembeli IndoFX') AS buyer_name,
                COALESCE(u.email, '-') AS buyer_email
            FROM transaction_details td
            INNER JOIN transactions t ON td.transaction_id = t.id
            INNER JOIN assets a ON td.asset_id = a.id
            LEFT JOIN users u ON t.buyer_id = u.id
            LEFT JOIN user_profiles up ON t.buyer_id = up.user_id
            WHERE a.seller_id = :seller_id
            AND LOWER(t.status) IN ('settlement', 'capture', 'success')
            ORDER BY COALESCE(t.paid_at, t.created_at) DESC
        ");
        $stmt->execute([':seller_id' => $sellerId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $transactions = [];
        foreach ($rows as $row) {
            $ts    = strtotime((string) $row['tx_date']);
            $gross = (float) $row['price'];
            $net   = $this->calculateNetAmount($gross, $commissionPercent);

            $transactions[] = [
                'public_id'          => (string) ($row['public_id'] ?? ''),
                'invoice_no'         => (string) $row['invoice_number'],
                'midtrans_ref'       => (string) ($row['midtrans_transaction_id'] ?: ('midtrans-' . strtolower((string) $row['invoice_number']))),
                'asset_title'        => (string) $row['asset_title'],
                'buyer_name'         => (string) $row['buyer_name'],
                'buyer_email'        => (string) $row['buyer_email'],
                'price'              => $gross,
                'net_price'          => $net,
                'commission_percent' => $commissionPercent,
                'payment_method'     => strtoupper(str_replace('_', ' ', (string) $row['payment_type'])),
                'date'               => date('d M Y, H:i', $ts),
                'date_raw'           => date('Y-m-d', $ts),
            ];
        }

        $this->view('dashboard/transactions', [
            'storeName'    => $storeName,
            'transactions' => $transactions,
            'sellerAssets' => $assets,
            'stats'        => [
                'total_assets'    => $totalAssets,
                'total_sold'      => count($transactions),
                'total_downloads' => $totalDownloads,
            ],
        ]);
    }

    // 7. Halaman Penarikan Saldo (/dashboard/withdrawals)
    public function withdrawals()
    {
        $this->requireSeller();
        $db                = Database::getInstance()->getConnection();
        $sellerId          = (int) $_SESSION['user_id'];
        $storeName         = $this->getStoreName($db, $sellerId);
        $commissionPercent = $this->getCommissionPercent($db);
        $adminFee          = 5000.0;

        // 1. Hitung total pendapatan bersih dari penjualan settlement
        $stmtSales = $db->prepare("
            SELECT td.price
            FROM transaction_details td
            INNER JOIN transactions t ON td.transaction_id = t.id
            INNER JOIN assets a ON td.asset_id = a.id
            WHERE a.seller_id = :seller_id
              AND LOWER(t.status) IN ('settlement', 'capture', 'success')
        ");
        $stmtSales->execute([':seller_id' => $sellerId]);
        $totalNetRevenue = 0.0;
        foreach ($stmtSales->fetchAll(PDO::FETCH_COLUMN) as $grossPrice) {
            $totalNetRevenue += $this->calculateNetAmount((float) $grossPrice, $commissionPercent);
        }

        // 2. Ambil riwayat penarikan dari tabel payout_requests
        $rawWds = [];
        try {
            $stmtWd = $db->prepare("
                SELECT *
                FROM payout_requests
                WHERE seller_id = :seller_id
                ORDER BY created_at DESC
            ");
            $stmtWd->execute([':seller_id' => $sellerId]);
            $rawWds = $stmtWd->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            error_log('Withdrawals Query Error (payout_requests): ' . $e->getMessage());
            $_SESSION['error_msg'] = 'Tabel payout_requests di database belum tersedia atau belum diperbarui. Jalankan SQL migrasi payout_requests terlebih dahulu.';
        }

        $processingBalance = 0.0;
        $successBalance    = 0.0;
        $reservedBalance   = 0.0;
        $withdrawals       = [];

        foreach ($rawWds as $w) {
            $statusRaw = strtolower(trim((string) ($w['status'] ?? 'pending')));
            $nominal   = (float) ($w['amount'] ?? 0);
            $fee       = (float) ($w['admin_fee'] ?? $adminFee);

            if (in_array($statusRaw, ['approved', 'completed', 'success', 'berhasil'], true)) {
                $statusLabel     = 'Berhasil';
                $successBalance += $nominal;
                $reservedBalance += ($nominal + $fee);
            } elseif (in_array($statusRaw, ['rejected', 'failed', 'gagal'], true)) {
                $statusLabel = 'Gagal';
            } else {
                $statusLabel        = 'Menunggu';
                $processingBalance += $nominal;
                $reservedBalance   += ($nominal + $fee);
            }

            $createdTs  = strtotime((string) ($w['created_at'] ?? 'now'));
            $verifiedTs = !empty($w['reviewed_at']) ? strtotime((string) $w['reviewed_at']) : null;
            $bankName   = (string) ($w['bank_name'] ?? 'Bank BCA');
            $accNum     = (string) ($w['account_number'] ?? '');
            $accHolder  = (string) ($w['account_holder'] ?? '');

            $withdrawals[] = [
                'id'              => (string) ($w['withdrawal_code'] ?? ('WD-' . $w['id'])),
                'method_short'    => $bankName,
                'account_display' => trim($accNum . ' (' . $accHolder . ')'),
                'nominal'         => $nominal,
                'status'          => $statusLabel,
                'created_short'   => date('d M Y, H:i', $createdTs),
                'created_full'    => date('d M Y, H:i', $createdTs) . ' WIB',
                'ref_number'      => (string) ($w['ref_number'] ?? ''),
                'reject_reason'   => (string) ($w['reject_reason'] ?? ''),
                'proof_url'       => empty($w['proof_file_path']) ? '' : '/dashboard/withdrawals/proof?id=' . (int) $w['id'],
                'verified_at'     => $verifiedTs ? date('d M Y', $verifiedTs) : '',
            ];
        }

        $availableBalance = max(0.0, $totalNetRevenue - $reservedBalance);

        // 3. Default rekening dari seller_profiles (gunakan payout_number & payout_account_name)
        $prof = [];
        try {
            $stmtProf = $db->prepare("SELECT payout_number, payout_account_name FROM seller_profiles WHERE user_id = :id LIMIT 1");
            $stmtProf->execute([':id' => $sellerId]);
            $prof = $stmtProf->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (\Throwable $e) {
            error_log('Seller Profile Payout Lookup Warning: ' . $e->getMessage());
        }

        $this->view('dashboard/withdrawals', [
            'storeName'         => $storeName,
            'availableBalance'  => $availableBalance,
            'processingBalance' => $processingBalance,
            'successBalance'    => $successBalance,
            'adminFee'          => $adminFee,
            'withdrawals'       => $withdrawals,
            'defaultAccount'    => [
                'account_number' => (string) ($prof['payout_number'] ?? ''),
                'account_holder' => (string) ($prof['payout_account_name'] ?? ''),
            ],
        ]);
    }

    // 8. Proses Pengajuan Penarikan Saldo (POST /dashboard/withdrawals)
    public function storeWithdrawal()
    {
        $this->requireSeller();

        $csrfPost = (string) ($_POST['csrf_token'] ?? '');
        if ($csrfPost === '' || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), $csrfPost)) {
            $_SESSION['error_msg'] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
            $this->redirect('/dashboard/withdrawals');
        }

        $db                = Database::getInstance()->getConnection();
        $sellerId          = (int) $_SESSION['user_id'];
        $commissionPercent = $this->getCommissionPercent($db);
        $adminFee          = 5000.0;

        $allowedDestinations = [
            'Transfer Bank - BCA'     => 'Bank BCA',
            'Transfer Bank - Mandiri' => 'Bank Mandiri',
            'Transfer Bank - BNI'     => 'Bank BNI',
            'Transfer Bank - BRI'     => 'Bank BRI',
            'E-Wallet - GoPay'        => 'GoPay',
            'E-Wallet - DANA'         => 'DANA',
            'E-Wallet - OVO'          => 'OVO',
        ];

        $destRaw       = (string) ($_POST['destination'] ?? '');
        $accountNumber = preg_replace('/\D+/', '', (string) ($_POST['account_number'] ?? ''));
        $accountHolder = strtoupper(trim((string) ($_POST['account_holder'] ?? '')));
        $nominal       = (int) ($_POST['nominal'] ?? 0);

        if (!isset($allowedDestinations[$destRaw])) {
            $_SESSION['error_msg'] = 'Metode bank atau e-wallet tujuan tidak valid.';
            $this->redirect('/dashboard/withdrawals');
        }
        if (strlen($accountNumber) < 6 || strlen($accountNumber) > 25 || $accountHolder === '') {
            $_SESSION['error_msg'] = 'Nomor rekening (6-25 digit) dan nama pemilik wajib diisi dengan benar.';
            $this->redirect('/dashboard/withdrawals');
        }
        if ($nominal < 100000) {
            $_SESSION['error_msg'] = 'Nominal penarikan minimal adalah Rp100.000.';
            $this->redirect('/dashboard/withdrawals');
        }

        try {
            $db->beginTransaction();

            // Kunci baris user agar tidak terjadi double-withdrawal bersamaan (race condition)
            $lockStmt = $db->prepare("SELECT id FROM users WHERE id = :id FOR UPDATE");
            $lockStmt->execute([':id' => $sellerId]);

            $stmtSales = $db->prepare("
                SELECT td.price
                FROM transaction_details td
                INNER JOIN transactions t ON td.transaction_id = t.id
                INNER JOIN assets a ON td.asset_id = a.id
                WHERE a.seller_id = :seller_id
                AND LOWER(t.status) IN ('settlement', 'capture', 'success')
            ");
            $stmtSales->execute([':seller_id' => $sellerId]);
            $totalNetRevenue = 0.0;
            foreach ($stmtSales->fetchAll(PDO::FETCH_COLUMN) as $grossPrice) {
                $totalNetRevenue += $this->calculateNetAmount((float) $grossPrice, $commissionPercent);
            }

            $stmtUsed = $db->prepare("
                SELECT COALESCE(SUM(amount + COALESCE(admin_fee, 5000)), 0)
                FROM payout_requests
                WHERE seller_id = :seller_id
                AND LOWER(status) IN ('pending', 'menunggu', 'approved', 'completed', 'success', 'berhasil')
            ");
            $stmtUsed->execute([':seller_id' => $sellerId]);
            $usedBalance      = (float) $stmtUsed->fetchColumn();
            $availableBalance = max(0.0, $totalNetRevenue - $usedBalance);

            if (($nominal + $adminFee) > $availableBalance) {
                $db->rollBack();
                $_SESSION['error_msg'] = 'Saldo tidak mencukupi untuk penarikan beserta biaya admin Rp5.000.';
                $this->redirect('/dashboard/withdrawals');
            }

            $wdCode = 'WD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(6)));
            $stmtInsert = $db->prepare("
                INSERT INTO payout_requests (
                    seller_id, withdrawal_code, bank_name, account_number, account_holder,
                    amount, admin_fee, status, created_at, updated_at
                ) VALUES (
                    :seller_id, :withdrawal_code, :bank_name, :account_number, :account_holder,
                    :amount, :admin_fee, 'pending', NOW(), NOW()
                )
            ");
            $stmtInsert->execute([
                ':seller_id'       => $sellerId,
                ':withdrawal_code' => $wdCode,
                ':bank_name'       => $allowedDestinations[$destRaw],
                ':account_number'  => $accountNumber,
                ':account_holder'  => $accountHolder,
                ':amount'          => $nominal,
                ':admin_fee'       => $adminFee,
            ]);

            $db->commit();
            $_SESSION['success_msg'] = 'Pengajuan penarikan saldo ' . $wdCode . ' sebesar Rp ' . number_format($nominal, 0, ',', '.') . ' berhasil dikirim dan sedang menunggu verifikasi admin.';
            $this->redirect('/dashboard/withdrawals');
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('Store Withdrawal Error: ' . $e->getMessage());
            $_SESSION['error_msg'] = 'Gagal memproses pengajuan penarikan saldo. Silakan coba lagi.';
            $this->redirect('/dashboard/withdrawals');
        }
    }
}
