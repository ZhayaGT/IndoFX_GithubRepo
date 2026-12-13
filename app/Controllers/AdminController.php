<?php

namespace IndoFX\Controllers;

use IndoFX\Core\Controller;
use IndoFX\Core\Database;
use IndoFX\Models\Admin;
use IndoFX\Services\AssetStorage;
use PDO;

class AdminController extends Controller
{
    private Admin $model;

    public function __construct()
    {
        $this->model = new Admin();
    }

    private function requireAdmin(): array
    {
        if (!isset($_SESSION['user_id']) || strtolower((string) ($_SESSION['role'] ?? '')) !== 'admin') {
            $this->redirect('/login');
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $adminName = (string) ($_SESSION['name'] ?? 'Super Admin IndoFX');
        $words     = preg_split('/\s+/', trim($adminName)) ?: [];
        $initials  = 'AP';
        if (count($words) >= 2) {
            $initials = mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1));
        } elseif (!empty($words[0])) {
            $initials = mb_strtoupper(mb_substr($words[0], 0, 2));
        }

        return [
            'adminName'     => $adminName,
            'adminInitials' => $initials,
            'csrfToken'     => $_SESSION['csrf_token'],
            'badges'        => $this->model->getSidebarBadges(),
        ];
    }

    private function verifyCsrf(string $redirectTo): void
    {
        $token = (string) ($_POST['csrf_token'] ?? '');
        if ($token === '' || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), $token)) {
            $_SESSION['error_msg'] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
            $this->redirect($redirectTo);
        }
    }

    private function formatBytes(int $bytes): string
    {
        if ($bytes <= 0) {
            return '0 KB';
        }
        $units = ['B', 'KB', 'MB', 'GB'];
        $pow   = min((int) floor(log($bytes, 1024)), count($units) - 1);
        return round($bytes / (1024 ** $pow), 1) . ' ' . $units[$pow];
    }

    private function formatRelativeIndoDate(string $timestampStr): string
    {
        $ts = strtotime($timestampStr);
        if (!$ts) {
            return 'Hari ini';
        }
        $todayStart  = strtotime(date('Y-m-d 00:00:00'));
        $targetStart = strtotime(date('Y-m-d 00:00:00', $ts));
        $diffDays    = (int) floor(($todayStart - $targetStart) / 86400);

        if ($diffDays <= 0) {
            return 'Hari ini';
        }
        if ($diffDays === 1) {
            return 'Kemarin';
        }
        return $diffDays . ' hari yang lalu';
    }

    private function resolvePreviewImageUrl(string $rawPath): string
    {
        $path = trim($rawPath);
        if ($path === '') {
            return 'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?auto=format&fit=crop&w=1200&q=80';
        }
        if (preg_match('#^https?://#i', $path) || str_starts_with($path, '/') || str_starts_with($path, 'data:')) {
            return $path;
        }
        $clean = ltrim($path, '/');
        $clean = preg_replace('#^asset-previews/#', '', $clean) ?? $clean;

        $baseUrl = rtrim((string) ($_ENV['SUPABASE_URL'] ?? $_SERVER['SUPABASE_URL'] ?? getenv('SUPABASE_URL') ?: ''), '/');
        if ($baseUrl !== '') {
            return $baseUrl . '/storage/v1/object/public/asset-previews/' . $clean;
        }
        return '/uploads/' . $clean;
    }

    private function mapModerationRow(array $row): array
    {
        $statusRaw   = strtolower((string) ($row['status'] ?? 'pending'));
        $statusLabel = 'Pending Review';
        if (in_array($statusRaw, ['published', 'approved', 'disetujui'], true)) {
            $statusLabel = 'Published';
        } elseif (in_array($statusRaw, ['rejected', 'ditolak'], true)) {
            $statusLabel = 'Ditolak';
        }

        $pipelines = array_values(array_filter(array_map('trim', explode(',', (string) ($row['render_pipeline'] ?? 'URP')))));
        $primaryPipe = $pipelines[0] ?? 'URP';
        $priceNum    = (float) ($row['price'] ?? 0);
        $fileName    = (string) ($row['file_original_name'] ?? 'package_asset.unitypackage');
        $fileSize    = $this->formatBytes((int) ($row['file_size_bytes'] ?? 0));

        return [
            'id'            => (int) $row['id'],
            'public_id'     => (string) ($row['public_id'] ?? ''),
            'slug'          => (string) ($row['slug'] ?? ''),
            'title'         => (string) ($row['title'] ?? ''),
            'pipeline'      => $primaryPipe,
            'pipelines'     => implode(', ', $pipelines),
            'category'      => (string) ($row['category_name'] ?? 'Umum'),
            'file_info'     => 'File: ' . $fileName . ' (' . $fileSize . ')',
            'studio'        => (string) ($row['studio_name'] ?? 'Studio Kreator'),
            'unity_ver'     => str_starts_with(strtolower((string) $row['unity_version']), 'unity')
                ? (string) $row['unity_version']
                : 'Unity ' . (string) ($row['unity_version'] ?? '2022.3 LTS'),
            'price_num'     => $priceNum,
            'price_text'    => $priceNum <= 0 ? 'Gratis' : 'Rp' . number_format($priceNum, 0, ',', '.'),
            'date_text'     => date('d M Y', strtotime((string) ($row['created_at'] ?? 'now'))),
            'relative_date' => $this->formatRelativeIndoDate((string) ($row['created_at'] ?? 'now')),
            'status'        => $statusLabel,
            'is_deleted'    => !empty($row['deleted_at']),
        ];
    }

    // 1. GET /admin & /admin/dashboard
    public function dashboard(): void
    {
        $common = $this->requireAdmin();
        $stats  = $this->model->getDashboardStats();
        $queue  = $this->model->getModerationQueue([], 50, 0);

        $recentQueue = array_map(fn ($r) => $this->mapModerationRow($r), $queue['items']);

        $this->view('admin/dashboard', array_merge($common, [
            'stats'       => $stats,
            'recentQueue' => $recentQueue,
        ]));
    }

    // 2. GET /admin/assets
    public function assets(): void
    {
        $common  = $this->requireAdmin();
        $perPage = 5;
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $offset  = ($page - 1) * $perPage;

        $filters = [
            'q'           => trim((string) ($_GET['q'] ?? '')),
            'status'      => trim((string) ($_GET['status'] ?? 'all')),
            'category_id' => (int) ($_GET['category_id'] ?? 0),
        ];

        $result     = $this->model->getModerationQueue($filters, $perPage, $offset);
        $totalItems = $result['total'];
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        if ($page > $totalPages) {
            $page   = $totalPages;
            $offset = ($page - 1) * $perPage;
            $result = $this->model->getModerationQueue($filters, $perPage, $offset);
        }

        $items      = array_map(fn ($r) => $this->mapModerationRow($r), $result['items']);
        $categories = $this->model->getAllCategoriesWithCounts();

        $this->view('admin/assets', array_merge($common, [
            'assets'      => $items,
            'categories'  => $categories,
            'filters'     => $filters,
            'currentPage' => $page,
            'totalPages'  => $totalPages,
            'totalItems'  => $totalItems,
            'startIndex'  => $totalItems > 0 ? $offset + 1 : 0,
            'endIndex'    => min($offset + $perPage, $totalItems),
        ]));
    }

    // 3. GET /admin/assets/review?id=...
    public function reviewAsset(): void
    {
        $common  = $this->requireAdmin();
        $assetId = (int) ($_GET['id'] ?? 0);

        if ($assetId <= 0) {
            $_SESSION['error_msg'] = 'ID aset tidak valid.';
            $this->redirect('/admin/assets');
        }

        $asset = $this->model->getAssetForReview($assetId);
        if (!$asset) {
            $_SESSION['error_msg'] = 'Aset tidak ditemukan atau telah dihapus.';
            $this->redirect('/admin/assets');
        }

        $galleryUrls = [];
        foreach ($asset['images'] as $img) {
            $galleryUrls[] = $this->resolvePreviewImageUrl((string) ($img['image_path'] ?? ''));
        }
        if (empty($galleryUrls)) {
            $galleryUrls[] = $this->resolvePreviewImageUrl('');
        }

        $statusRaw   = strtolower((string) ($asset['status'] ?? 'pending'));
        $statusLabel = 'Pending Review';
        if (in_array($statusRaw, ['published', 'approved', 'disetujui'], true)) {
            $statusLabel = 'Published';
        } elseif (in_array($statusRaw, ['rejected', 'ditolak'], true)) {
            $statusLabel = 'Ditolak';
        }

        $latestFile = $asset['latest_file'];
        $fileSizeText = $latestFile ? $this->formatBytes((int) ($latestFile['file_size'] ?? 0)) : '0 KB';
        $fileDateText = $latestFile && !empty($latestFile['created_at'])
            ? date('d M Y', strtotime((string) $latestFile['created_at']))
            : date('d M Y', strtotime((string) ($asset['created_at'] ?? 'now')));

        $this->view('admin/asset_review', array_merge($common, [
            'asset'        => $asset,
            'galleryUrls'  => $galleryUrls,
            'statusLabel'  => $statusLabel,
            'fileSizeText' => $fileSizeText,
            'fileDateText' => $fileDateText,
        ]));
    }

    // 4. POST /admin/assets/approve
    public function approveAsset(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf('/admin/assets');

        $assetId    = (int) ($_POST['asset_id'] ?? 0);
        $adminId    = (int) ($_SESSION['user_id'] ?? 0);
        $redirectTo = (string) ($_POST['redirect_to'] ?? '/admin/assets');
        if (!str_starts_with($redirectTo, '/admin/')) {
            $redirectTo = '/admin/assets';
        }

        if ($assetId <= 0 || !$this->model->approveAsset($assetId, $adminId)) {
            $_SESSION['error_msg'] = 'Gagal menyetujui aset. Pastikan aset masih tersedia.';
            $this->redirect($redirectTo);
        }

        $_SESSION['success_msg'] = 'Aset berhasil disetujui dan langsung dipublikasikan di Katalog!';
        $this->redirect($redirectTo);
    }

    // 5. POST /admin/assets/reject
    public function rejectAsset(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf('/admin/assets');

        $assetId    = (int) ($_POST['asset_id'] ?? 0);
        $adminId    = (int) ($_SESSION['user_id'] ?? 0);
        $reason     = trim((string) ($_POST['reject_reason'] ?? ''));
        $redirectTo = (string) ($_POST['redirect_to'] ?? '/admin/assets');
        if (!str_starts_with($redirectTo, '/admin/')) {
            $redirectTo = '/admin/assets';
        }

        if ($assetId <= 0 || $reason === '') {
            $_SESSION['error_msg'] = 'Alasan penolakan wajib diisi agar kreator dapat melakukan perbaikan.';
            $this->redirect($redirectTo);
        }

        if (!$this->model->rejectAsset($assetId, $reason, $adminId)) {
            $_SESSION['error_msg'] = 'Gagal menolak aset. Pastikan aset masih tersedia.';
            $this->redirect($redirectTo);
        }

        $_SESSION['success_msg'] = 'Pengajuan aset ditolak dan catatan perbaikan telah dikirimkan ke penjual.';
        $this->redirect($redirectTo);
    }

    // 5b. POST /admin/assets/delete (Soft Delete Aset oleh Admin)
    public function deleteAsset(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf('/admin/assets');

        $assetId    = (int) ($_POST['asset_id'] ?? 0);
        $redirectTo = (string) ($_POST['redirect_to'] ?? '/admin/assets');
        if (!str_starts_with($redirectTo, '/admin/')) {
            $redirectTo = '/admin/assets';
        }

        if ($assetId <= 0 || !$this->model->softDeleteAsset($assetId)) {
            $_SESSION['error_msg'] = 'Gagal menghapus aset. Aset mungkin sudah dihapus sebelumnya.';
            $this->redirect($redirectTo);
        }

        $_SESSION['success_msg'] = 'Aset berhasil dihapus dari katalog dan antrean moderasi.';
        $this->redirect($redirectTo);
    }

    // 5c. POST /admin/assets/restore (Pulihkan Aset dari Soft Delete)
    public function restoreAsset(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf('/admin/assets');

        $assetId = (int) ($_POST['asset_id'] ?? 0);
        if ($assetId <= 0 || !$this->model->restoreAsset($assetId)) {
            $_SESSION['error_msg'] = 'Gagal memulihkan aset.';
            $this->redirect('/admin/assets?status=Dihapus');
        }

        $_SESSION['success_msg'] = 'Aset berhasil dipulihkan kembali ke katalog/antrean moderasi.';
        $this->redirect('/admin/assets');
    }

    // 6. GET /admin/assets/download?id=... (Unduh Berkas Paket untuk Verifikasi Admin)
    public function downloadAssetPackage(): void
    {
        $this->requireAdmin();
        $assetId = (int) ($_GET['id'] ?? 0);
        if ($assetId <= 0) {
            http_response_code(400);
            die('ID aset tidak valid.');
        }

        $asset = $this->model->getAssetForReview($assetId);
        $file  = $asset['latest_file'] ?? null;
        if (!$asset || !$file || empty($file['file_path'])) {
            http_response_code(404);
            die('Berkas paket aset tidak ditemukan.');
        }

        $path = ltrim((string) $file['file_path'], '/');
        if (str_starts_with($path, 'uploads/asset_files/') || str_starts_with($path, 'storage/uploads/assets/')) {
            $this->serveLocalPackage($path);
            return;
        }
        try {
            $storage   = new AssetStorage();
            $signedUrl = $storage->createSignedUrl('game-assets', $path, 120);
        } catch (\Throwable $e) {
            error_log('Admin Asset Download Error: ' . $e->getMessage());
            $signedUrl = null;
        }

        if (!$signedUrl) {
            http_response_code(500);
            die('Gagal membuat tautan unduhan aman dari Supabase Storage.');
        }

        header('Location: ' . $signedUrl);
        exit;
    }

    // 7. GET /admin/categories
    public function categories(): void
    {
        $common     = $this->requireAdmin();
        $categories = $this->model->getAllCategoriesWithCounts();

        $this->view('admin/categories', array_merge($common, [
            'categories' => $categories,
        ]));
    }

    // 8. POST /admin/categories/store
    public function storeCategory(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf('/admin/categories');

        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9-]+/', '-', (string) ($_POST['slug'] ?? $name)), '-'));
        $icon = trim((string) ($_POST['icon'] ?? 'bi-tags'));
        $desc = trim((string) ($_POST['description'] ?? ''));

        $allowedIcons = ['bi-tags', 'bi-stars', 'bi-palette', 'bi-code-slash', 'bi-box', 'bi-music-note-beamed'];
        if (!in_array($icon, $allowedIcons, true)) {
            $icon = 'bi-tags';
        }

        if ($name === '' || $slug === '') {
            $_SESSION['error_msg'] = 'Nama kategori dan Slug URL wajib diisi.';
            $this->redirect('/admin/categories');
        }

        if ($this->model->categoryExists($name, $slug)) {
            $_SESSION['error_msg'] = 'Nama kategori atau Slug URL tersebut sudah terdaftar.';
            $this->redirect('/admin/categories');
        }

        $this->model->createCategory($name, $slug, $icon, $desc);
        $_SESSION['success_msg'] = 'Kategori "' . $name . '" berhasil ditambahkan.';
        $this->redirect('/admin/categories');
    }

    // 9. POST /admin/categories/update
    public function updateCategory(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf('/admin/categories');

        $id   = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9-]+/', '-', (string) ($_POST['slug'] ?? $name)), '-'));
        $icon = trim((string) ($_POST['icon'] ?? 'bi-tags'));
        $desc = trim((string) ($_POST['description'] ?? ''));

        $allowedIcons = ['bi-tags', 'bi-stars', 'bi-palette', 'bi-code-slash', 'bi-box', 'bi-music-note-beamed'];
        if (!in_array($icon, $allowedIcons, true)) {
            $icon = 'bi-tags';
        }

        if ($id <= 0 || $name === '' || $slug === '') {
            $_SESSION['error_msg'] = 'Data kategori tidak valid.';
            $this->redirect('/admin/categories');
        }

        if ($this->model->categoryExists($name, $slug, $id)) {
            $_SESSION['error_msg'] = 'Nama kategori atau Slug URL sudah digunakan kategori lain.';
            $this->redirect('/admin/categories');
        }

        $this->model->updateCategory($id, $name, $slug, $icon, $desc);
        $_SESSION['success_msg'] = 'Perubahan kategori "' . $name . '" berhasil disimpan.';
        $this->redirect('/admin/categories');
    }

    // 10. POST /admin/categories/delete
    public function deleteCategory(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf('/admin/categories');

        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            $_SESSION['error_msg'] = 'ID kategori tidak valid.';
            $this->redirect('/admin/categories');
        }

        try {
            $this->model->deleteCategory($id);
            $_SESSION['success_msg'] = 'Kategori berhasil dihapus.';
        } catch (\RuntimeException $e) {
            $_SESSION['error_msg'] = $e->getMessage();
        } catch (\Throwable $e) {
            error_log('Delete Category Error: ' . $e->getMessage());
            $_SESSION['error_msg'] = 'Gagal menghapus kategori.';
        }

        $this->redirect('/admin/categories');
    }

    // 11. GET /admin/seller-sample/download?user_id=...
    public function downloadSellerSample(): void
    {
        $this->requireAdmin();

        $targetUserId = (int) ($_GET['user_id'] ?? 0);
        if ($targetUserId <= 0) {
            http_response_code(400);
            die('ID pengguna tidak valid.');
        }

        $db   = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT sample_asset_path FROM seller_profiles WHERE user_id = :id LIMIT 1");
        $stmt->execute([':id' => $targetUserId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || empty($row['sample_asset_path'])) {
            http_response_code(404);
            die('File contoh aset tidak ditemukan.');
        }

        $path = (string) $row['sample_asset_path'];

        if (preg_match('~^(?:Files/seller_samples|seller-samples/[0-9]+)/([a-zA-Z0-9_.-]+)$~D', $path, $matches)
            && is_file(BASE_PATH . '/public/uploads/seller_samples/' . $matches[1])) {
            $path = '/uploads/seller_samples/' . $matches[1];
        }
        if (str_starts_with($path, '/uploads/seller_samples/')) {
            $this->serveLocalPackage(ltrim($path, '/'));
            return;
        }

        $path = ltrim($path, '/');
        if (!str_starts_with($path, 'Files/') && !str_starts_with($path, 'seller-samples/')) {
            $path = 'Files/' . $path;
        }

        try {
            $storage   = new AssetStorage();
            $signedUrl = $storage->createSignedUrl('game-assets', $path, 120);
        } catch (\Throwable $e) {
            error_log('Admin Sample Download Error: ' . $e->getMessage());
            $signedUrl = null;
        }

        if (!$signedUrl) {
            http_response_code(500);
            die('Gagal membuat tautan unduhan dari Supabase Storage.');
        }

        header('Location: ' . $signedUrl);
        exit;
    }

    private function makeInitials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];
        if (count($words) >= 2) {
            return mb_strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1));
        }
        return !empty($words[0]) ? mb_strtoupper(mb_substr($words[0], 0, 2)) : 'US';
    }

    private function formatCompactRupiah(float $amount): string
    {
        if ($amount >= 1000000) {
            return 'Rp' . number_format($amount / 1000000, 1, ',', '.') . 'jt';
        }
        if ($amount >= 1000) {
            return 'Rp' . number_format($amount / 1000, 0, ',', '.') . 'rb';
        }
        return 'Rp' . number_format($amount, 0, ',', '.');
    }

    // 12. GET /admin/users
    public function users(): void
    {
        $common  = $this->requireAdmin();
        $perPage = 5;
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $offset  = ($page - 1) * $perPage;

        $filters = [
            'q'      => trim((string) ($_GET['q'] ?? '')),
            'role'   => trim((string) ($_GET['role'] ?? 'all')),
            'status' => trim((string) ($_GET['status'] ?? 'all')),
        ];

        $stats      = $this->model->getUserManagementStats();
        $result     = $this->model->getPaginatedUsers($filters, $perPage, $offset);
        $totalItems = $result['total'];
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        if ($page > $totalPages) {
            $page   = $totalPages;
            $offset = ($page - 1) * $perPage;
            $result = $this->model->getPaginatedUsers($filters, $perPage, $offset);
        }

        $palette = [
            ['bg' => '#FCE8DC', 'color' => '#ED6B1D'],
            ['bg' => '#FEEFD8', 'color' => '#B76E00'],
            ['bg' => '#FCE4D6', 'color' => '#C55A11'],
            ['bg' => '#FADBD8', 'color' => '#C0392B'],
            ['bg' => '#F5CBA7', 'color' => '#B9770E'],
        ];

        $users = [];
        foreach ($result['items'] as $idx => $row) {
            $roleRaw   = strtolower((string) ($row['role'] ?? 'buyer'));
            $roleLabel = $roleRaw === 'admin' ? 'Admin' : ($roleRaw === 'seller' ? 'Penjual' : 'Pembeli');

            $statusRaw   = strtolower((string) ($row['account_status'] ?? 'active'));
            $statusLabel = in_array($statusRaw, ['blocked', 'diblokir', 'suspended', 'inactive'], true)
                ? 'Diblokir'
                : (in_array($statusRaw, ['pending', 'menunggu'], true) ? 'Pending' : 'Aktif');

            $assetCount = (int) ($row['asset_count'] ?? 0);
            $totalSales = (float) ($row['total_sales'] ?? 0);
            $trxCount   = (int) ($row['trx_count'] ?? 0);
            $totalSpent = (float) ($row['total_spent'] ?? 0);

            if ($roleLabel === 'Admin') {
                $statsText = 'System Root';
            } elseif ($roleLabel === 'Penjual') {
                $statsText = $assetCount . ' Aset' . ($totalSales > 0 ? ' (' . $this->formatCompactRupiah($totalSales) . ')' : '');
            } else {
                $statsText = $trxCount . ' Pembelian' . ($totalSpent > 0 ? ' (' . $this->formatCompactRupiah($totalSpent) . ')' : '');
            }

            $colors = $palette[$idx % count($palette)];
            $name   = (string) ($row['display_name'] ?? 'Pengguna');

            $users[] = [
                'id'          => (int) $row['id'],
                'name'        => $name,
                'email'       => (string) ($row['email'] ?? '-'),
                'role'        => $roleLabel,
                'status'      => $statusLabel,
                'verified'    => ($roleLabel === 'Penjual' && strtolower((string) ($row['seller_verification_status'] ?? '')) === 'approved'),
                'join_date'   => date('d M Y', strtotime((string) ($row['created_at'] ?? 'now'))),
                'stats_text'  => $statsText,
                'inits'       => $this->makeInitials($name),
                'badge_bg'    => $colors['bg'],
                'badge_color' => $colors['color'],
            ];
        }

        $this->view('admin/users', array_merge($common, [
            'stats'       => $stats,
            'users'       => $users,
            'filters'     => $filters,
            'currentPage' => $page,
            'totalPages'  => $totalPages,
            'totalItems'  => $totalItems,
            'startIndex'  => $totalItems > 0 ? $offset + 1 : 0,
            'endIndex'    => min($offset + $perPage, $totalItems),
        ]));
    }

    // 13. POST /admin/users/update
    public function updateUser(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf('/admin/users');

        $userId      = (int) ($_POST['user_id'] ?? 0);
        $roleLabel   = trim((string) ($_POST['role'] ?? ''));
        $statusLabel = trim((string) ($_POST['status'] ?? ''));

        if ($userId <= 0 || !in_array($roleLabel, ['Penjual', 'Pembeli'], true) || !in_array($statusLabel, ['Aktif', 'Diblokir'], true)) {
            $_SESSION['error_msg'] = 'Data perubahan pengguna tidak valid.';
            $this->redirect('/admin/users');
        }

        try {
            $this->model->updateUserRoleAndStatus($userId, $roleLabel, $statusLabel);
            $_SESSION['success_msg'] = 'Perubahan peran dan status akun pengguna berhasil disimpan.';
        } catch (\RuntimeException $e) {
            $_SESSION['error_msg'] = $e->getMessage();
        } catch (\Throwable $e) {
            error_log('Admin Update User Error: ' . $e->getMessage());
            $_SESSION['error_msg'] = 'Gagal menyimpan perubahan akun pengguna.';
        }

        $this->redirect('/admin/users');
    }

    // 14. GET /admin/seller-requests
    public function sellerRequests(): void
    {
        $common  = $this->requireAdmin();
        $perPage = 5;
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $offset  = ($page - 1) * $perPage;

        $filters = [
            'q'      => trim((string) ($_GET['q'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? 'all')),
        ];

        $stats      = $this->model->getSellerRequestStats();
        $result     = $this->model->getPaginatedSellerRequests($filters, $perPage, $offset);
        $totalItems = $result['total'];
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        if ($page > $totalPages) {
            $page   = $totalPages;
            $offset = ($page - 1) * $perPage;
            $result = $this->model->getPaginatedSellerRequests($filters, $perPage, $offset);
        }

        $palette = [
            ['bg' => '#FCE8DC', 'color' => '#ED6B1D'],
            ['bg' => '#FEEFD8', 'color' => '#B76E00'],
            ['bg' => '#FCE4D6', 'color' => '#C55A11'],
            ['bg' => '#F5CBA7', 'color' => '#B9770E'],
        ];

        $requests = [];
        foreach ($result['items'] as $idx => $row) {
            $verRaw = strtolower((string) ($row['verification_status'] ?? 'pending'));
            $statusLabel = 'Menunggu';
            if (in_array($verRaw, ['approved', 'active', 'diterima'], true)) {
                $statusLabel = 'Diterima';
            } elseif (in_array($verRaw, ['rejected', 'ditolak'], true)) {
                $statusLabel = 'Ditolak';
            }

            $storeName  = trim((string) ($row['store_name'] ?? ''));
            $fullName   = trim((string) ($row['full_name'] ?? 'Calon Kreator'));
            $dispName   = $storeName !== '' ? $storeName : $fullName;
            $samplePath = trim((string) ($row['sample_asset_path'] ?? ''));
            $sampleName = $samplePath !== '' ? basename($samplePath) : 'Tidak ada lampiran berkas';
            $colors     = $palette[$idx % count($palette)];
            $createdAt  = (string) ($row['created_at'] ?? $row['user_created_at'] ?? 'now');

            $requests[] = [
                'user_id'         => (int) $row['user_id'],
                'display_name'    => $dispName,
                'full_name'       => $fullName,
                'store_name'      => $storeName ?: '-',
                'email'           => (string) ($row['email'] ?? '-'),
                'address'         => trim((string) ($row['domicile_address'] ?? $row['address'] ?? '')) ?: 'Alamat tidak dicantumkan',
                'reason'          => trim((string) ($row['reason'] ?? '')) ?: 'Tidak ada alasan pendaftaran yang dicantumkan.',
                'has_sample'      => ($samplePath !== ''),
                'attachment_name' => $sampleName,
                'asset_desc'      => trim((string) ($row['sample_asset_desc'] ?? '')) ?: 'Kumpulan aset CG/VFX buatan pengembang lokal.',
                'portfolio_url'   => trim((string) ($row['portfolio_url'] ?? $row['website_url'] ?? '')) ?: '-',
                'submission_date' => date('d M Y', strtotime($createdAt)),
                'status'          => $statusLabel,
                'reject_reason'   => (string) ($row['reject_reason'] ?? ''),
                'inits'           => $this->makeInitials($dispName),
                'bg'              => $colors['bg'],
                'color'           => $colors['color'],
            ];
        }

        $this->view('admin/seller_requests', array_merge($common, [
            'stats'       => $stats,
            'requests'    => $requests,
            'filters'     => $filters,
            'currentPage' => $page,
            'totalPages'  => $totalPages,
            'totalItems'  => $totalItems,
            'startIndex'  => $totalItems > 0 ? $offset + 1 : 0,
            'endIndex'    => min($offset + $perPage, $totalItems),
        ]));
    }

    // 15. POST /admin/seller-requests/approve
    public function approveSellerRequest(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf('/admin/seller-requests');

        $userId  = (int) ($_POST['user_id'] ?? 0);
        $adminId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId <= 0 || !$this->model->approveSellerRequest($userId, $adminId)) {
            $_SESSION['error_msg'] = 'Gagal menyetujui pengajuan penjual.';
            $this->redirect('/admin/seller-requests');
        }

        $_SESSION['success_msg'] = 'Pengajuan penjual disetujui! Akun pengguna kini aktif sebagai Penjual.';
        $this->redirect('/admin/seller-requests');
    }

    // 16. POST /admin/seller-requests/reject
    public function rejectSellerRequest(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf('/admin/seller-requests');

        $userId  = (int) ($_POST['user_id'] ?? 0);
        $adminId = (int) ($_SESSION['user_id'] ?? 0);
        $reason  = trim((string) ($_POST['reject_reason'] ?? ''));

        if ($userId <= 0 || $reason === '') {
            $_SESSION['error_msg'] = 'Catatan alasan penolakan wajib diisi sebelum menolak pengajuan.';
            $this->redirect('/admin/seller-requests');
        }

        if (!$this->model->rejectSellerRequest($userId, $reason, $adminId)) {
            $_SESSION['error_msg'] = 'Gagal menolak pengajuan penjual.';
            $this->redirect('/admin/seller-requests');
        }

        $_SESSION['success_msg'] = 'Pengajuan penjual telah ditolak dengan catatan alasan untuk pemohon.';
        $this->redirect('/admin/seller-requests');
    }

    private function formatPaymentMethodLabel(string $rawType): string
    {
        $t = strtolower(trim($rawType));
        return match (true) {
            str_contains($t, 'qris'), str_contains($t, 'gopay') => 'QRIS / GoPay',
            str_contains($t, 'shopeepay')                       => 'ShopeePay',
            str_contains($t, 'dana')                            => 'DANA E-Wallet',
            str_contains($t, 'bca')                             => 'BCA Virtual Account',
            str_contains($t, 'bni')                             => 'BNI Virtual Account',
            str_contains($t, 'bri')                             => 'BRI Virtual Account',
            str_contains($t, 'mandiri'), str_contains($t, 'echannel') => 'Mandiri Bill / VA',
            str_contains($t, 'permata')                         => 'Permata Virtual Account',
            str_contains($t, 'credit_card'), str_contains($t, 'card') => 'Kartu Kredit',
            str_contains($t, 'bank_transfer')                   => 'Transfer Bank (VA)',
            default                                             => ucwords(str_replace('_', ' ', $t ?: 'QRIS / GoPay')),
        };
    }

    // 17. GET /admin/transactions
    public function transactions(): void
    {
        $common      = $this->requireAdmin();
        $commPercent = $this->model->getCommissionPercent();
        $perPage     = 5;
        $page        = max(1, (int) ($_GET['page'] ?? 1));
        $offset      = ($page - 1) * $perPage;

        $filters = [
            'q'      => trim((string) ($_GET['q'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? 'all')),
            'method' => trim((string) ($_GET['method'] ?? 'all')),
        ];

        $stats      = $this->model->getTransactionStats($commPercent);
        $result     = $this->model->getPaginatedTransactions($filters, $perPage, $offset);
        $totalItems = $result['total'];
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        if ($page > $totalPages) {
            $page   = $totalPages;
            $offset = ($page - 1) * $perPage;
            $result = $this->model->getPaginatedTransactions($filters, $perPage, $offset);
        }

        $items = [];
        foreach ($result['items'] as $row) {
            $stRaw = strtolower((string) ($row['status'] ?? 'pending'));
            $stLabel = 'Pending';
            if (in_array($stRaw, ['settlement', 'capture', 'success'], true)) {
                $stLabel = 'Settlement';
            } elseif (in_array($stRaw, ['expire', 'expired', 'cancel', 'cancelled', 'deny', 'failure', 'gagal'], true)) {
                $stLabel = 'Expire';
            }

            $gross = (float) ($row['amount'] ?? 0);
            $fee   = round($gross * ($commPercent / 100));
            $nett  = max(0, $gross - $fee);
            $ts    = strtotime((string) ($row['paid_at'] ?: $row['created_at'] ?: 'now'));

            $items[] = [
                'order_id'    => (string) ($row['invoice_number'] ?? ('TRX-' . $row['id'])),
                'time'        => date('d M Y, H:i', $ts) . ' WIB',
                'asset_title' => (string) ($row['asset_titles'] ?? 'Paket Aset Digital'),
                'seller'      => (string) ($row['seller_names'] ?? 'Studio Kreator'),
                'buyer'       => (string) ($row['buyer_name'] ?? 'Pembeli'),
                'buyer_email' => (string) ($row['buyer_email'] ?? '-'),
                'method'      => $this->formatPaymentMethodLabel((string) ($row['payment_type'] ?? 'qris')),
                'raw_type'    => (string) ($row['payment_type'] ?? 'qris'),
                'gross'       => $gross,
                'fee'         => $fee,
                'nett'        => $nett,
                'status'      => $stLabel,
                'ref_id'      => ($row['midtrans_transaction_id'] !== '')
                    ? (string) $row['midtrans_transaction_id']
                    : 'midtrans-' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '', (string) $row['invoice_number'])),
                'public_id'   => (string) ($row['public_id'] ?? ''),
            ];
        }

        $this->view('admin/transactions', array_merge($common, [
            'stats'             => $stats,
            'transactions'      => $items,
            'commissionPercent' => $commPercent,
            'sellerPercent'     => max(0, 100 - $commPercent),
            'filters'           => $filters,
            'currentPage'       => $page,
            'totalPages'        => $totalPages,
            'totalItems'        => $totalItems,
            'startIndex'        => $totalItems > 0 ? $offset + 1 : 0,
            'endIndex'          => min($offset + $perPage, $totalItems),
        ]));
    }

    // 18. GET /admin/transactions/export
    public function exportTransactionsCsv(): void
    {
        $this->requireAdmin();
        $commPercent = $this->model->getCommissionPercent();
        $filters = [
            'q'      => trim((string) ($_GET['q'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? 'all')),
            'method' => trim((string) ($_GET['method'] ?? 'all')),
        ];
        $result = $this->model->getPaginatedTransactions($filters, 5000, 0);

        $sanitizeCsv = static function (string $val): string {
            if ($val !== '' && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'" . $val;
            }
            return $val;
        };

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="Laporan_Transaksi_IndoFX_' . date('Y-m-d') . '.csv"');
        header('X-Content-Type-Options: nosniff');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [
            'Order ID', 'Waktu', 'Aset', 'Penjual', 'Pembeli', 'Email Pembeli',
            'Metode', 'Total Bayar', "Keuntungan Platform ({$commPercent}%)",
            'Hak Bersih Penjual', 'Status Midtrans', 'Ref ID'
        ]);

        foreach ($result['items'] as $row) {
            $gross = (float) ($row['amount'] ?? 0);
            $fee   = round($gross * ($commPercent / 100));
            $nett  = max(0, $gross - $fee);
            $ts    = strtotime((string) ($row['paid_at'] ?: $row['created_at'] ?: 'now'));

            fputcsv($out, [
                $sanitizeCsv((string) ($row['invoice_number'] ?? '')),
                date('d M Y, H:i', $ts) . ' WIB',
                $sanitizeCsv((string) ($row['asset_titles'] ?? '')),
                $sanitizeCsv((string) ($row['seller_names'] ?? '')),
                $sanitizeCsv((string) ($row['buyer_name'] ?? '')),
                $sanitizeCsv((string) ($row['buyer_email'] ?? '')),
                $this->formatPaymentMethodLabel((string) ($row['payment_type'] ?? '')),
                $gross,
                $fee,
                $nett,
                strtoupper((string) ($row['status'] ?? '')),
                $sanitizeCsv((string) ($row['midtrans_transaction_id'] ?? '')),
            ]);
        }
        fclose($out);
        exit;
    }

    // 19. GET /admin/payouts
    public function payouts(): void
    {
        $common  = $this->requireAdmin();
        $perPage = 5;
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $offset  = ($page - 1) * $perPage;

        $filters = [
            'q'      => trim((string) ($_GET['q'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? 'all')),
            'sort'   => trim((string) ($_GET['sort'] ?? 'newest')),
        ];

        $result     = $this->model->getPaginatedPayoutRequests($filters, $perPage, $offset);
        $totalItems = $result['total'];
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        if ($page > $totalPages) {
            $page   = $totalPages;
            $offset = ($page - 1) * $perPage;
            $result = $this->model->getPaginatedPayoutRequests($filters, $perPage, $offset);
        }

        $payouts = [];
        foreach ($result['items'] as $row) {
            $stRaw = strtolower((string) ($row['status'] ?? 'pending'));
            $stLabel = 'Menunggu';
            if (in_array($stRaw, ['approved', 'success', 'berhasil'], true)) {
                $stLabel = 'Berhasil';
            } elseif (in_array($stRaw, ['rejected', 'failed', 'gagal'], true)) {
                $stLabel = 'Gagal';
            }

            $createdTs   = strtotime((string) ($row['created_at'] ?? 'now'));
            $reviewedRaw = $row['reviewed_at'] ?? $row['processed_at'] ?? null;
            $reviewedTs  = !empty($reviewedRaw) ? strtotime((string) $reviewedRaw) : $createdTs;
            $nominal     = (float) ($row['amount'] ?? 0);

            $payoutCode = trim((string) ($row['withdrawal_code'] ?? $row['payout_code'] ?? ''));
            if ($payoutCode === '') {
                $payoutCode = 'WD-' . $row['id'];
            }

            $method = trim((string) ($row['bank_name'] ?? $row['destination_method'] ?? ''));
            if ($method === '') {
                $method = '-';
            }

            $refNumber = trim((string) ($row['reference_number'] ?? $row['ref_number'] ?? ''));
            $hasProof  = !empty($row['proof_file_path']) || !empty($row['proof_image_url']);

            $payouts[] = [
                'id'              => (int) $row['id'],
                'payout_code'     => $payoutCode,
                'seller_name'     => (string) ($row['seller_name'] ?? 'Penjual'),
                'created_short'   => date('d M Y, H:i', $createdTs),
                'created_full'    => date('d M Y, H:i', $createdTs) . ' WIB',
                'method'          => $method,
                'account_display' => trim((string) ($row['account_number'] ?? '')) . ' (' . trim((string) ($row['account_holder'] ?? '')) . ')',
                'nominal'         => $nominal,
                'nominal_text'    => 'Rp ' . number_format($nominal, 0, ',', '.'),
                'status'          => $stLabel,
                'ref_number'      => $refNumber,
                'has_proof'       => $hasProof,
                'proof_name'      => (string) ($row['proof_file_name'] ?? 'Bukti_Transfer.png'),
                'reject_reason'   => (string) ($row['reject_reason'] ?? ''),
                'verified_at'     => date('d M Y', $reviewedTs),
            ];
        }

        $this->view('admin/payouts', array_merge($common, [
            'payouts'     => $payouts,
            'filters'     => $filters,
            'currentPage' => $page,
            'totalPages'  => $totalPages,
            'totalItems'  => $totalItems,
            'startIndex'  => $totalItems > 0 ? $offset + 1 : 0,
            'endIndex'    => min($offset + $perPage, $totalItems),
        ]));
    }

    // 20. POST /admin/payouts/approve
    public function approvePayout()
    {
        $this->requireAdmin();

        $csrfToken = (string) ($_POST['csrf_token'] ?? '');
        if ($csrfToken === '' || !hash_equals((string) ($_SESSION['csrf_token'] ?? ''), $csrfToken)) {
            $_SESSION['error_msg'] = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
            $this->redirect('/admin/payouts');
        }

        $payoutId  = (int) ($_POST['payout_id'] ?? 0);
        $refNumber = trim((string) ($_POST['ref_number'] ?? ''));
        $adminId   = (int) $_SESSION['user_id'];

        if ($payoutId <= 0 || $refNumber === '') {
            $_SESSION['error_msg'] = 'ID penarikan dan nomor referensi mutasi wajib diisi.';
            $this->redirect('/admin/payouts');
        }

        // 1. Ambil data pengajuan penarikan dari database terlebih dahulu
        $db   = \IndoFX\Core\Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT * FROM payout_requests WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $payoutId]);
        $payout = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$payout) {
            $_SESSION['error_msg'] = 'Data pengajuan penarikan tidak ditemukan.';
            $this->redirect('/admin/payouts');
        }

        $currentStatus = strtolower(trim((string) ($payout['status'] ?? '')));
        if (!in_array($currentStatus, ['pending', 'menunggu'], true)) {
            $_SESSION['error_msg'] = 'Pengajuan penarikan ini sudah diproses sebelumnya.';
            $this->redirect('/admin/payouts');
        }

        // 2. Validasi file bukti transfer
        if (!isset($_FILES['proof_file']) || $_FILES['proof_file']['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['error_msg'] = 'File bukti transfer wajib diunggah.';
            $this->redirect('/admin/payouts');
        }

        if ($_FILES['proof_file']['size'] > 5 * 1024 * 1024) {
            $_SESSION['error_msg'] = 'Ukuran file bukti transfer maksimal 5MB.';
            $this->redirect('/admin/payouts');
        }

        $allowedMimes = [
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
            'application/pdf' => 'pdf',
        ];

        $finfo    = new \finfo(FILEINFO_MIME_TYPE);
        $realMime = (string) $finfo->file($_FILES['proof_file']['tmp_name']);

        if (!isset($allowedMimes[$realMime])) {
            $_SESSION['error_msg'] = 'Format bukti transfer harus JPG, PNG, WebP, atau PDF.';
            $this->redirect('/admin/payouts');
        }

        $ext            = $allowedMimes[$realMime];
        $sellerId       = (int) ($payout['seller_id'] ?? 0);
        $rawCode        = (string) ($payout['withdrawal_code'] ?? $payout['payout_code'] ?? ('WD-' . $payoutId));
        $withdrawalCode = preg_replace('/[^A-Za-z0-9\-_]/', '', $rawCode);
        $origName       = basename((string) $_FILES['proof_file']['name']);
        $storagePath    = "payout-proofs/{$sellerId}/{$withdrawalCode}_proof_" . bin2hex(random_bytes(8)) . ".{$ext}";

        // 3. Unggah bukti transfer ke bucket game-assets
        $storage = null;
        try {
            $storage = new AssetStorage();
            $storage->upload('game-assets', $storagePath, $_FILES['proof_file']['tmp_name'], $realMime);
        } catch (\Throwable $e) {
            error_log('Payout Proof Upload Error: ' . $e->getMessage());
            $_SESSION['error_msg'] = 'Gagal mengunggah bukti transfer ke penyimpanan cloud.';
            $this->redirect('/admin/payouts');
        }

        // 4. Simpan perubahan status & path bukti ke database
        try {
            $adminModel = new \IndoFX\Models\Admin();
            $savedPath = $storage->storedPath('game-assets', $storagePath);
            if (!$adminModel->approvePayoutRequest($payoutId, $refNumber, $savedPath, $origName, $adminId)) {
                $storage->delete('game-assets', $storagePath);
                $_SESSION['error_msg'] = 'Pengajuan payout sudah diproses sebelumnya.';
                $this->redirect('/admin/payouts');
            }

            $_SESSION['success_msg'] = "Penarikan {$rawCode} berhasil diverifikasi dan bukti transfer tersimpan.";
            $this->redirect('/admin/payouts');
        } catch (\Throwable $e) {
            if ($storage) {
                $storage->delete('game-assets', $storagePath);
            }
            error_log('Approve Payout DB Error: ' . $e->getMessage());
            $_SESSION['error_msg'] = 'Gagal memperbarui status penarikan di database.';
            $this->redirect('/admin/payouts');
        }
    }

    // 21. POST /admin/payouts/reject
    public function rejectPayout(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf('/admin/payouts');

        $id      = (int) ($_POST['payout_id'] ?? 0);
        $reason  = trim((string) ($_POST['reject_reason'] ?? ''));
        $adminId = (int) ($_SESSION['user_id'] ?? 0);

        if ($id <= 0 || $reason === '') {
            $_SESSION['error_msg'] = 'Alasan penolakan wajib diisi.';
            $this->redirect('/admin/payouts');
        }

        if (!$this->model->rejectPayoutRequest($id, $reason, $adminId)) {
            $_SESSION['error_msg'] = 'Pengajuan payout tidak ditemukan atau sudah diproses sebelumnya.';
            $this->redirect('/admin/payouts');
        }

        $_SESSION['success_msg'] = 'Pengajuan penarikan dana ditolak dan saldo telah dikembalikan ke penjual.';
        $this->redirect('/admin/payouts');
    }

    // 22. GET /admin/payouts/proof?id=...
    public function downloadPayoutProof(): void
    {
        $seller = ($_SESSION['role'] ?? '') === 'seller' && isset($_SESSION['user_id']);
        if (!$seller) {
            $this->requireAdmin();
        }
        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            die('ID payout tidak valid.');
        }

        $payout = $this->model->getPayoutById($id);
        if (!$payout || ($seller && (int) $payout['seller_id'] !== (int) $_SESSION['user_id']) || empty($payout['proof_file_path'])) {
            http_response_code(404);
            die('Berkas bukti transfer tidak ditemukan.');
        }

        $proofPath = (string) $payout['proof_file_path'];
        if (preg_match('~^storage/uploads/payout-proofs/((?:proof_[0-9]+|[A-Za-z0-9_-]+_proof)_[a-f0-9]{16}\.(?:jpg|png|webp|pdf))$~D', $proofPath, $match)) {
            $file = BASE_PATH . '/storage/uploads/payout-proofs/' . $match[1];
            if (!is_file($file) || is_link($file)) {
                http_response_code(404);
                exit('Bukti transfer tidak ditemukan.');
            }
            header('Content-Type: application/octet-stream');
            header('X-Content-Type-Options: nosniff');
            header('Cache-Control: no-store');
            header('Content-Disposition: attachment; filename="' . $match[1] . '"');
            readfile($file);
            return;
        }

        try {
            $storage   = new AssetStorage();
            $signedUrl = $storage->createSignedUrl('game-assets', ltrim((string) $payout['proof_file_path'], '/'), 300);
        } catch (\Throwable $e) {
            error_log('Payout Proof Signed URL Error: ' . $e->getMessage());
            $signedUrl = null;
        }

        if (!$signedUrl) {
            http_response_code(500);
            die('Gagal membuat tautan unduhan aman dari Supabase Storage.');
        }

        header('Location: ' . $signedUrl);
        exit;
    }

    // 23. GET /admin/service-fees
    public function serviceFees(): void
    {
        $common            = $this->requireAdmin();
        $commissionPercent = $this->model->getCommissionPercent();
        $logs              = $this->model->getPlatformFeeLogs(15);

        $this->view('admin/service_fees', array_merge($common, [
            'commissionPercent' => $commissionPercent,
            'logs'              => $logs,
        ]));
    }

    // 24. POST /admin/service-fees/update
    public function updateServiceFees(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf('/admin/service-fees');

        $adminId = (int) ($_SESSION['user_id'] ?? 0);
        if ($adminId <= 0) {
            $this->redirect('/login');
        }

        $rawComm = $_POST['commission_percent'] ?? '';
        if (!is_numeric($rawComm) || (float) $rawComm < 0 || (float) $rawComm > 100) {
            $_SESSION['error_msg'] = 'Persentase komisi harus berada di antara 0% hingga 100%.';
            $this->redirect('/admin/service-fees');
        }

        $commPercent = (float) $rawComm;
        $note        = trim((string) ($_POST['note'] ?? ''));

        try {
            $this->model->updatePlatformCommission($commPercent, $note, $adminId);
            $_SESSION['success_msg'] = "Pengaturan berhasil disimpan: Komisi Platform {$commPercent}% langsung berlaku pada perhitungan pendapatan penjual dan admin.";
        } catch (\Throwable $e) {
            error_log('Update Service Fees Error: ' . $e->getMessage());
            $_SESSION['error_msg'] = 'Gagal menyimpan pengaturan biaya layanan.';
        }

        $this->redirect('/admin/service-fees');
    }

    private function serveLocalPackage(string $path): void
    {
        $relative = str_starts_with($path, 'uploads/') ? 'public/' . $path : $path;
        $root = realpath(BASE_PATH . '/' . dirname($relative));
        $file = realpath(BASE_PATH . '/' . $relative);
        $allowed = array_filter(array_map(
            static fn ($folder) => realpath(BASE_PATH . '/' . $folder),
            ['public/uploads/asset_files', 'public/uploads/seller_samples', 'storage/uploads/assets']
        ));
        if (!$root || !in_array($root, $allowed, true) || !$file || dirname($file) !== $root || !is_file($file)) {
            http_response_code(404);
            exit('Berkas tidak ditemukan.');
        }
        header('Content-Type: application/octet-stream');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        header('Content-Disposition: attachment; filename="' . rawurlencode(basename($file)) . '"');
        readfile($file);
    }
}
