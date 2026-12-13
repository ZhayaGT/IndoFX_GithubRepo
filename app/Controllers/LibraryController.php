<?php

namespace IndoFX\Controllers;

use IndoFX\Core\Controller;
use IndoFX\Models\Asset;
use IndoFX\Models\Library;
use IndoFX\Services\AssetStorage;

class LibraryController extends Controller
{
    // Halaman utama Library Saya (/library)
    public function index()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }

        $userId   = (int) $_SESSION['user_id'];
        $libModel = new Library();
        $rawItems = $libModel->getUserLibrary($userId);

        if (!function_exists('asset_image_url') && defined('BASE_PATH')) {
            require_once BASE_PATH . '/app/Helpers/format.php';
        }

        $libraryItems = [];
        foreach ($rawItems as $item) {
            $pipelines = array_values(array_filter(array_map('trim', explode(',', (string) ($item['render_pipeline'] ?? 'URP')))));
            $thumb     = (string) ($item['thumbnail'] ?? '');
            $thumbUrl  = $thumb === '' ? '' : asset_image_url($thumb)['src'];

            $isFree     = ((int) $item['price'] === 0) || strtolower((string) $item['source']) === 'free';
            $isOwnAsset = isset($item['seller_id']) && ((int) $item['seller_id'] === $userId);

            $libraryItems[] = [
                'id'           => (int) $item['asset_id'],
                'title'        => (string) $item['title'],
                'creator'      => (string) $item['creator_name'],
                'category'     => strtoupper((string) ($item['category_name'] ?? 'ASET')),
                'pipelines'    => $pipelines,
                'type'         => $isFree ? 'Gratis' : 'Berbayar',
                'source_text'  => $isFree ? 'GRATIS' : 'DIBELI',
                'date'         => date('d M Y', strtotime((string) $item['granted_at'])),
                'thumbnail'    => $thumbUrl,
                'is_reviewed'  => filter_var($item['is_reviewed'], FILTER_VALIDATE_BOOLEAN),
                'is_own_asset' => $isOwnAsset,
            ];
        }

        $this->view('dashboard/library', [
            'libraryItems' => $libraryItems,
            'canReview'    => true,
        ]);
    }

    // Halaman detail & unduh aset di Library (/library/detail?id=...)
    public function detail()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }

        $assetId = (int) ($_GET['id'] ?? 0);
        if ($assetId <= 0) {
            $this->redirect('/library');
        }

        $libModel = new Library();
        $asset    = $libModel->getOwnedAssetDetail((int) $_SESSION['user_id'], $assetId);

        if (!$asset) {
            $this->redirect('/library');
        }

        $images     = $libModel->getAssetImages($assetId);
        $files      = $libModel->getAssetFiles($assetId);
        $rawReviews = $libModel->getAssetReviews($assetId);

        $reviews = array_map(function ($r) {
            return [
                'user_name' => (string) ($r['user_name'] ?? 'Pengguna IndoFX'),
                'rating'    => max(1, min(5, (int) ($r['rating'] ?? 5))),
                'title'     => (string) ($r['title'] ?? ''),
                'comment'   => (string) ($r['comment'] ?? ''),
                'date'      => date('d F Y', strtotime((string) ($r['created_at'] ?? 'now'))),
            ];
        }, $rawReviews);

        $this->view('dashboard/detail-library', [
            'asset'   => $asset,
            'images'  => $images,
            'files'   => $files,
            'reviews' => $reviews,
        ]);
    }

    // API POST: Klaim aset gratis ke Library (/api/library/add)
    public function claimFree()
    {
        header('Content-Type: application/json');
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
            return;
        }

        $input   = json_decode((string) file_get_contents('php://input'), true);
        $assetId = (int) ((is_array($input) ? ($input['id'] ?? 0) : 0) ?: ($_POST['asset_id'] ?? 0));
        $userId  = (int) $_SESSION['user_id'];

        if ($assetId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'ID aset tidak valid']);
            return;
        }

        $assetModel = new Asset();
        $asset      = $assetModel->getAssetByInternalId($assetId);

        $isPublished    = $asset && in_array(strtolower((string) ($asset['status'] ?? '')), ['published', 'approved'], true);
        $isNotDeleted   = $asset && empty($asset['deleted_at']);
        $isSellerActive = $asset && (!isset($asset['seller_is_active']) || filter_var($asset['seller_is_active'], FILTER_VALIDATE_BOOLEAN));

        if (!$asset || !$isPublished || !$isNotDeleted || !$isSellerActive) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Aset tidak ditemukan atau tidak tersedia']);
            return;
        }

        if ((int) $asset['price'] > 0) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Aset berbayar tidak dapat diklaim gratis']);
            return;
        }

        $libModel = new Library();
        if (!$libModel->getOwnedAssetDetail($userId, $assetId)) {
            $libModel->grantEntitlement($userId, $assetId, 'free', null);
        }

        echo json_encode(['success' => true, 'message' => 'Aset berhasil ditambahkan ke Library']);
    }

    // API POST: Simpan ulasan pembeli/seller ke tabel reviews (/api/reviews/add)
    public function submitReview()
    {
        header('Content-Type: application/json');
        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
            return;
        }

        $input = json_decode((string) file_get_contents('php://input'), true);
        if (!is_array($input)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Format data tidak valid']);
            return;
        }

        $userId  = (int) $_SESSION['user_id'];
        $assetId = (int) ($input['asset_id'] ?? 0);
        $rating  = max(1, min(5, (int) ($input['rating'] ?? 5)));
        $title   = trim((string) ($input['title'] ?? ''));
        $comment = trim((string) ($input['comment'] ?? ''));

        if ($assetId <= 0 || $comment === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Feedback tidak boleh kosong']);
            return;
        }

        if (mb_strlen($title) > 150 || mb_strlen($comment) > 2000) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Judul maksimal 150 karakter dan feedback maksimal 2000 karakter']);
            return;
        }

        $assetModel = new Asset();
        $assetData  = $assetModel->getAssetByInternalId($assetId);
        if (!$assetData) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'Aset tidak ditemukan']);
            return;
        }

        if ((int) ($assetData['seller_id'] ?? 0) === $userId) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Anda tidak dapat mengulas aset buatan toko Anda sendiri']);
            return;
        }

        $libModel = new Library();
        if (!$libModel->getOwnedAssetDetail($userId, $assetId)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Anda belum memiliki aset ini']);
            return;
        }

        if ($libModel->hasUserReviewed($userId, $assetId)) {
            http_response_code(409);
            echo json_encode(['success' => false, 'message' => 'Anda sudah pernah mengulas aset ini']);
            return;
        }

        try {
            $libModel->createReview($userId, $assetId, $rating, $title, $comment);
            echo json_encode(['success' => true, 'message' => 'Ulasan berhasil disimpan']);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23505') {
                http_response_code(409);
                echo json_encode(['success' => false, 'message' => 'Anda sudah pernah mengulas aset ini']);
            } else {
                error_log('Submit Review Error: ' . $e->getMessage());
                http_response_code(500);
                echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan saat menyimpan ulasan']);
            }
        }
    }

    // Endpoint Unduh Aset Asli + Catat ke download_logs (/library/download?id=...)
    public function download()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }

        $userId   = (int) $_SESSION['user_id'];
        $assetId  = (int) ($_GET['id'] ?? 0);
        $libModel = new Library();
        $asset    = $libModel->getOwnedAssetDetail($userId, $assetId);

        if (!$asset) {
            http_response_code(403);
            die('Anda tidak memiliki akses ke aset ini.');
        }

        $files = $libModel->getAssetFiles($assetId);
        if (empty($files)) {
            http_response_code(404);
            die('File aset belum tersedia di server.');
        }

        $latestFile = $files[0];
        $filePath   = (string) $latestFile['file_path'];
        $ipAddress  = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');

        $relative = ltrim($filePath, '/');
        if (str_starts_with($relative, 'uploads/')) {
            $relative = 'public/' . $relative;
        }
        $local = realpath(BASE_PATH . '/' . $relative);
        foreach (['public/uploads/asset_files', 'storage/uploads/assets'] as $folder) {
            $root = realpath(BASE_PATH . '/' . $folder);
            if ($root && $local && str_starts_with($local, $root . DIRECTORY_SEPARATOR) && is_file($local)) {
                $libModel->recordDownload($asset['entitlement_id'], $assetId, $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
                header('Content-Type: application/octet-stream');
                header('X-Content-Type-Options: nosniff');
                header('Content-Disposition: attachment; filename="' . rawurlencode(basename($latestFile['original_name'])) . '"');
                header('Content-Length: ' . filesize($local));
                readfile($local);
                exit;
            }
        }
        if (str_starts_with($relative, 'public/uploads/') || str_starts_with($relative, 'storage/uploads/')) {
            http_response_code(404);
            exit('Berkas unggahan belum tersedia pada server hosting.');
        }

        // Kompatibilitas URL penuh atau path lokal lama
        if (str_starts_with($filePath, 'http')) {
            $libModel->recordDownload((int) $asset['entitlement_id'], $assetId, $ipAddress);
            header('Location: ' . $filePath);
            exit;
        }

        $filePath = ltrim($filePath, '/');
        $filePath = preg_replace('#^(game-assets/|Files/)#i', '', $filePath) ?? $filePath;
        if (!str_starts_with($filePath, 'products/')) {
            $filePath = 'products/' . $filePath;
        }

        try {
            $storage   = new AssetStorage();
            $signedUrl = $storage->createSignedUrl('game-assets', $filePath, 120);
        } catch (\Exception $e) {
            error_log('Library Download Error: ' . $e->getMessage());
            $signedUrl = null;
        }

        if (!$signedUrl) {
            http_response_code(500);
            die('Gagal membuat tautan unduhan aset.');
        }

        // Catat log hanya setelah Signed URL benar-benar berhasil dibuat
        $libModel->recordDownload((int) $asset['entitlement_id'], $assetId, $ipAddress);

        header('Location: ' . $signedUrl);
        exit;
    }
}
