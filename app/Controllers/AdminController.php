<?php

namespace IndoFX\Controllers;

use IndoFX\Core\Controller;
use IndoFX\Core\Database;
use IndoFX\Models\Admin;
use IndoFX\Models\User;
use DomainException;
use PDOException;
use IndoFX\Services\SupabaseStorage;

class AdminController extends Controller
{
    private function requireAdmin(bool $api = false): void
    {
        $user = isset($_SESSION['user_id']) ? (new User())->getUserById($_SESSION['user_id']) : null;
        if (!$user || !$user['is_active'] || $user['role'] !== 'admin') {
            if ($api) {
                $this->json(['message' => 'Akses hanya untuk admin aktif.'], 403);
            }
            $this->redirect($user ? '/' : '/login');
        }
        $_SESSION['admin_csrf'] ??= bin2hex(random_bytes(32));
    }

    public function page(): void
    {
        $this->requireAdmin();
        $pages = ['/admin' => 'dashboard', '/admin/dashboard' => 'dashboard',
            '/admin/assets' => 'assets', '/admin/assets/review' => 'asset_review',
            '/admin/categories' => 'categories', '/admin/users' => 'users',
            '/admin/seller-requests' => 'seller_requests', '/admin/transactions' => 'transactions'];
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $this->view('admin/' . $pages[$path]);
    }

    public function data(): void
    {
        $this->requireAdmin(true);
        try {
            $model = new Admin();
            $users = array_map(function ($u) {
                return ['id' => (int) $u['id'], 'name' => $u['store_name'] ?: $u['name'], 'email' => $u['email'],
                    'role' => ['admin' => 'Admin', 'seller' => 'Penjual', 'buyer' => 'Pembeli'][$u['role']],
                    'status' => $u['is_active'] ? 'Aktif' : 'Diblokir', 'join_date' => $this->date($u['created_at']),
                    'stats' => $u['asset_count'] . ' Aset', 'verified' => $u['role'] === 'seller',
                    'inits' => mb_strtoupper(mb_substr($u['name'], 0, 2)), 'badge_bg' => '#FCE8DC', 'badge_color' => '#B34E0B'];
            }, $model->users());
            $assets = array_map(function ($a) {
                return ['id' => (int) $a['id'], 'public_id' => $a['public_id'], 'title' => $a['title'],
                    'category' => $a['category'] ?? '-', 'studio' => $a['studio'], 'pipeline' => $a['render_pipeline'] ?? '',
                    'unity_ver' => $a['unity_version'] ?? '-', 'price_num' => (int) $a['price'],
                    'price' => $a['price'] ? 'Rp' . number_format($a['price'], 0, ',', '.') : 'Gratis',
                    'date' => $this->date($a['created_at']), 'time' => date('H:i', strtotime($a['created_at'])),
                    'status' => ['pending' => 'Menunggu', 'published' => 'Published', 'approved' => 'Published',
                        'rejected' => 'Ditolak'][$a['status']] ?? $a['status'],
                    'description' => $a['description'] ?? '', 'how_to_use' => $a['how_to_use'] ?? '',
                    'video_url' => $this->url($a['preview_video_url'] ?? ''), 'image' => $this->url($a['image'] ?? ''),
                    'images' => array_values(array_filter(array_map(fn ($url) => $this->url($url), json_decode($a['images'] ?? '[]', true)))),
                    'file_info' => $a['original_name'] ?? 'Belum ada berkas',
                    'file_size' => $a['file_size'] ? round($a['file_size'] / 1048576, 2) . ' MB' : '-',
                    'file_id' => $a['file_id'], 'reject_reason' => $a['reject_reason'] ?? ''];
            }, $model->assets());
            $sellers = array_map(function ($s) {
                return ['id' => (int) $s['user_id'], 'name' => $s['store_name'], 'full_name' => $s['full_name'],
                    'email' => $s['email'], 'address' => $s['address'], 'reason' => $s['reason'],
                    'portfolio' => $s['portfolio_url'], 'attachment' => basename($s['sample_asset_path'] ?? ''),
                    'attachment_size' => '-', 'asset_desc' => $s['sample_asset_desc'],
                    'submission_date' => $this->date($s['created_at']),
                    'status' => ['pending' => 'Menunggu', 'approved' => 'Diterima', 'rejected' => 'Ditolak'][$s['status']] ?? $s['status'],
                    'reject_reason' => $s['reject_reason'] ?? '', 'inits' => mb_strtoupper(mb_substr($s['store_name'], 0, 2)),
                    'bg' => '#FCE8DC', 'color' => '#B34E0B'];
            }, $model->sellers());
            $categories = array_map(function ($c) {
                $c['count'] = $c['asset_count'] . ' Aset';
                return $c;
            }, $model->categories());
            $transactions = array_map(function ($t) {
                $paid = in_array(strtolower($t['status']), ['settlement', 'capture', 'success'], true);
                return ['id' => (int) $t['id'], 'order_id' => $t['invoice_number'],
                    'time' => $this->date($t['created_at']) . ' ' . date('H:i', strtotime($t['created_at'])),
                    'asset_title' => $t['asset_title'], 'seller' => $t['seller'], 'buyer' => $t['buyer'],
                    'buyer_email' => $t['buyer_email'], 'method' => $t['payment_type'] ?: '-',
                    'total_bayar' => (int) $t['amount'], 'fee' => $t['subtotal'] === null ? null : max(0, (int) $t['amount'] - (int) $t['subtotal']),
                    'status' => $paid ? 'Settlement' : (strtolower($t['status']) === 'pending' ? 'Pending' : ucfirst($t['status'])),
                    'database_status' => $t['status'], 'ref_id' => $t['midtrans_transaction_id'] ?: '-',
                    'record' => ['invoice_number' => $t['invoice_number'], 'status' => $t['status'],
                        'amount' => (int) $t['amount'], 'payment_type' => $t['payment_type'],
                        'midtrans_transaction_id' => $t['midtrans_transaction_id'], 'paid_at' => $t['paid_at']]];
            }, $model->transactions());
            $this->json(compact('users', 'assets', 'sellers', 'categories', 'transactions'));
        } catch (\Throwable $e) {
            error_log((string) $e);
            $this->json(['message' => 'Data admin gagal dimuat. Periksa koneksi database dan migrasi admin.'], 500);
        }
    }

    public function save(): void
    {
        $this->requireAdmin(true);
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($token) || !hash_equals($_SESSION['admin_csrf'], $token)) {
            $this->json(['message' => 'Sesi form kedaluwarsa. Muat ulang halaman.'], 419);
        }
        $data = json_decode(file_get_contents('php://input'), true);
        if (!is_array($data)) {
            $this->json(['message' => 'Data permintaan tidak valid.'], 422);
        }
        $model = new Admin();
        try {
            switch ($data['action'] ?? '') {
                case 'category.save': $model->saveCategory($data);
                    break;
                case 'category.delete': $model->deleteCategory($data['id'] ?? null);
                    break;
                case 'user.update': $model->updateUser($data);
                    break;
                case 'asset.review': $model->review('asset', $data, (int) $_SESSION['user_id']);
                    break;
                case 'seller.review': $model->review('seller', $data, (int) $_SESSION['user_id']);
                    break;
                default: throw new DomainException('Aksi admin tidak dikenal.');
            }
            $this->json(['message' => 'Perubahan berhasil disimpan.']);
        } catch (DomainException $e) {
            $this->json(['message' => $e->getMessage()], 422);
        } catch (PDOException $e) {
            error_log((string) $e);
            $message = $e->getCode() === '23505' ? 'Nama atau slug tersebut sudah digunakan.' : 'Perubahan gagal disimpan.';
            $this->json(['message' => $message], 409);
        }
    }

    public function download(): void
    {
        $this->requireAdmin();
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            http_response_code(404);
            exit('Berkas tidak ditemukan.');
        }
        $isSample = ($_GET['type'] ?? '') === 'sample';
        $sql = $isSample
            ? 'SELECT sample_asset_path AS file_path FROM seller_profiles WHERE user_id=:id'
            : 'SELECT file_path FROM asset_files WHERE id=:id';
        $stmt = Database::getInstance()->getConnection()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $path = $stmt->fetchColumn();
        if (!$path) {
            http_response_code(404);
            exit('Berkas tidak ditemukan.');
        }
        if ($isSample && preg_match('~^Files/seller_samples/([a-zA-Z0-9_.-]+)$~D', $path, $matches)) {
            $localSample = BASE_PATH . '/public/uploads/seller_samples/' . $matches[1];
            if (is_file($localSample) && !is_link($localSample)) {
                $path = '/uploads/seller_samples/' . $matches[1];
            }
        }
        if (str_starts_with($path, 'Files/')) {
            $url = (new \IndoFX\Services\SupabaseStorage())->createSignedUrl('game-assets', $path, 120);
            if (!$url) {
                http_response_code(503);
                exit('Penyimpanan cloud belum tersedia.');
            }
            header('Location: ' . $url);
            exit;
        }
        $relative = ltrim($path, '/');
        if (str_starts_with($relative, 'uploads/')) {
            $relative = 'public/' . $relative;
        }
        $absolute = realpath(BASE_PATH . '/' . $relative);
        $allowed = false;
        foreach (['public/uploads', 'storage/uploads'] as $folder) {
            $root = realpath(BASE_PATH . '/' . $folder);
            if ($root && $absolute && str_starts_with($absolute, $root . DIRECTORY_SEPARATOR)) {
                $allowed = true;
            }
        }
        if (!$allowed || !is_file($absolute)) {
            http_response_code(404);
            exit('Berkas lokal tidak tersedia pada server ini.');
        }
        header('Content-Type: application/octet-stream');
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: attachment; filename="' . rawurlencode(basename($absolute)) . '"');
        header('Content-Length: ' . filesize($absolute));
        readfile($absolute);
    }

    private function date(string $value): string
    {
        return date('d M Y', strtotime($value));
    }

    private function url(string $value): string
    {
        if (str_starts_with($value, 'uploads/') || str_starts_with($value, 'assets/')) {
            $value = '/' . $value;
        }
        return str_starts_with($value, '/') && !str_starts_with($value, '//')
            || preg_match('~^https?://~i', $value) ? $value : '';
    }

    private function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    private function financeViewData(): array
    {
        $this->requireAdmin();
        $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
        return [
            'adminName' => $_SESSION['name'] ?? 'Admin IndoFX',
            'adminInitials' => 'AP',
            'csrfToken' => $_SESSION['csrf_token'],
            'badges' => (new Admin())->getSidebarBadges(),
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

    public function payouts(): void
    {
        $common  = $this->financeViewData();
        $perPage = 10;
        $page    = max(1, (int) ($_GET['page'] ?? 1));
        $offset  = ($page - 1) * $perPage;

        $filters = [
            'q'      => trim((string) ($_GET['q'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? 'all')),
            'sort'   => trim((string) ($_GET['sort'] ?? 'newest')),
        ];

        $result     = (new Admin())->getPaginatedPayoutRequests($filters, $perPage, $offset);
        $totalItems = $result['total'];
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        if ($page > $totalPages) {
            $page   = $totalPages;
            $offset = ($page - 1) * $perPage;
            $result = (new Admin())->getPaginatedPayoutRequests($filters, $perPage, $offset);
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

            $createdTs  = strtotime((string) ($row['created_at'] ?? 'now'));
            $reviewedTs = !empty($row['reviewed_at']) ? strtotime((string) $row['reviewed_at']) : $createdTs;
            $nominal    = (float) ($row['amount'] ?? 0);

            $payouts[] = [
                'id'              => (int) $row['id'],
                'payout_code'     => (string) ($row['withdrawal_code'] ?? ('WD-' . $row['id'])),
                'seller_name'     => (string) ($row['seller_name'] ?? 'Penjual'),
                'created_short'   => date('d M Y, H:i', $createdTs),
                'created_full'    => date('d M Y, H:i', $createdTs) . ' WIB',
                'method'          => (string) ($row['bank_name'] ?? '-'),
                'account_display' => trim((string) ($row['account_number'] ?? '')) . ' (' . trim((string) ($row['account_holder'] ?? '')) . ')',
                'nominal'         => $nominal,
                'nominal_text'    => 'Rp ' . number_format($nominal, 0, ',', '.'),
                'status'          => $stLabel,
                'ref_number'      => (string) ($row['ref_number'] ?? ''),
                'has_proof'       => !empty($row['proof_file_path']),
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
    public function approvePayout(): void
    {
        $this->requireAdmin();
        $this->verifyCsrf('/admin/payouts');

        $id        = (int) ($_POST['payout_id'] ?? 0);
        $refNumber = trim((string) ($_POST['ref_number'] ?? ''));
        $adminId   = (int) ($_SESSION['user_id'] ?? 0);

        if ($id <= 0 || $refNumber === '') {
            $_SESSION['error_msg'] = 'Nomor Referensi Mutasi Transfer wajib diisi.';
            $this->redirect('/admin/payouts');
        }

        if (empty($_FILES['proof_file']) || ($_FILES['proof_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $_SESSION['error_msg'] = 'Bukti transfer wajib diunggah sebelum konfirmasi.';
            $this->redirect('/admin/payouts');
        }

        $file = $_FILES['proof_file'];
        if ($file['size'] > 5 * 1024 * 1024) {
            $_SESSION['error_msg'] = 'Ukuran berkas bukti transfer maksimal 5 MB.';
            $this->redirect('/admin/payouts');
        }

        // Validasi MIME asli berdasarkan konten file (bukan hanya ekstensi)
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime  = (string) $finfo->file($file['tmp_name']);
        $allowedMimes = [
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
            'application/pdf' => 'pdf',
        ];
        if (!isset($allowedMimes[$mime])) {
            $_SESSION['error_msg'] = 'Format bukti transfer harus berupa JPG, PNG, WEBP, atau PDF.';
            $this->redirect('/admin/payouts');
        }

        $ext         = $allowedMimes[$mime];
        $storagePath = 'payout-proofs/' . date('Y/m/') . 'proof_' . $id . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $origName    = preg_replace('/[^a-zA-Z0-9._-]/', '_', basename((string) $file['name']));

        $storage = new SupabaseStorage();
        try {
            $storage->upload('game-assets', $storagePath, $file['tmp_name'], $mime);
            $savedPath = $storage->storedPath('game-assets', $storagePath);
            if (!(new Admin())->approvePayoutRequest($id, $refNumber, $savedPath, $origName, $adminId)) {
                $storage->delete('game-assets', $storagePath);
                $_SESSION['error_msg'] = 'Pengajuan payout tidak ditemukan atau sudah diproses sebelumnya.';
                $this->redirect('/admin/payouts');
            }
        } catch (\Throwable $e) {
            $storage->delete('game-assets', $storagePath);
            error_log('Payout Proof Error: ' . $e->getMessage());
            $_SESSION['error_msg'] = 'Gagal menyimpan bukti transfer.';
            $this->redirect('/admin/payouts');
        }

        $_SESSION['success_msg'] = 'Penarikan dana berhasil diverifikasi dan bukti transfer telah disimpan.';
        $this->redirect('/admin/payouts');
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

        if (!(new Admin())->rejectPayoutRequest($id, $reason, $adminId)) {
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

        $payout = (new Admin())->getPayoutById($id);
        if (!$payout || ($seller && (int) $payout['seller_id'] !== (int) $_SESSION['user_id']) || empty($payout['proof_file_path'])) {
            http_response_code(404);
            die('Berkas bukti transfer tidak ditemukan.');
        }

        $proofPath = (string) $payout['proof_file_path'];
        if (preg_match('~^storage/uploads/payout-proofs/(proof_[0-9]+_[a-f0-9]{16}\.(?:jpg|png|webp|pdf))$~D', $proofPath, $match)) {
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
            $storage   = new SupabaseStorage();
            $signedUrl = $storage->createSignedUrl('game-assets', ltrim((string) $payout['proof_file_path'], '/'), 120);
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
        $common            = $this->financeViewData();
        $commissionPercent = (new Admin())->getCommissionPercent();
        $logs              = (new Admin())->getPlatformFeeLogs(15);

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

        $rawComm = $_POST['commission_percent'] ?? '';
        if (!is_numeric($rawComm) || (float) $rawComm < 0 || (float) $rawComm > 100) {
            $_SESSION['error_msg'] = 'Persentase komisi harus berada di antara 0% hingga 100%.';
            $this->redirect('/admin/service-fees');
        }

        $commPercent = (float) $rawComm;
        $note        = trim((string) ($_POST['note'] ?? ''));
        $adminId     = (int) ($_SESSION['user_id'] ?? 0);

        try {
            (new Admin())->updatePlatformCommission($commPercent, $note, $adminId);
            $_SESSION['success_msg'] = "Pengaturan berhasil disimpan: Komisi Platform {$commPercent}% langsung berlaku pada perhitungan pendapatan penjual dan admin.";
        } catch (\Throwable $e) {
            error_log('Update Service Fees Error: ' . $e->getMessage());
            $_SESSION['error_msg'] = 'Gagal menyimpan pengaturan biaya layanan.';
        }

        $this->redirect('/admin/service-fees');
    }
}
