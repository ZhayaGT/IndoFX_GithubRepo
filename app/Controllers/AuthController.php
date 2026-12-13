<?php

namespace IndoFX\Controllers;

use IndoFX\Core\Controller;
use IndoFX\Models\User;
use IndoFX\Services\AssetStorage;

class AuthController extends Controller
{
    // 1. Menampilkan halaman Login
    public function login()
    {
        // Pengguna yang sudah login tidak perlu melihat form login
        if (isset($_SESSION['user_id'])) {
            if (($_SESSION['role'] ?? '') === 'admin') {
                $this->redirect('/admin/dashboard');
            }
            $this->redirect('/');
        }

        $this->view('auth/login', [
            'error'   => $_SESSION['login_error'] ?? null,
            'success' => $_SESSION['login_success'] ?? null,
            'old'     => $_SESSION['login_old'] ?? [],
        ]);

        unset($_SESSION['login_error'], $_SESSION['login_success'], $_SESSION['login_old']);
    }

    // 2. Memproses data Login (POST)
    public function processLogin()
    {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        $userModel = new User();
        $user = $userModel->findByEmail($email);

        // Verifikasi keberadaan user dan kecocokan password hash
        if ($user && password_verify($password, $user['password'])) {
            if (isset($user['is_active']) && !filter_var($user['is_active'], FILTER_VALIDATE_BOOLEAN)) {
                $_SESSION['login_error'] = 'Akun Anda sedang dinonaktifkan oleh Administrator.';
                $_SESSION['login_old']   = ['email' => $email];
                $this->redirect('/login');
            }

            session_regenerate_id(true);

            $defaultBio = 'Halo saya adalah pengguna baru';
            $userBio    = trim((string) ($user['bio'] ?? ''));

            $_SESSION['user_id']    = $user['id'];
            $_SESSION['public_id']  = $user['public_id'];
            $_SESSION['role']       = $user['role'];
            $_SESSION['name']       = $user['name'];
            $_SESSION['email']      = $user['email'];
            $_SESSION['store_name'] = $user['store_name'] ?? $user['name'];
            $_SESSION['bio']        = $userBio !== '' ? $userBio : $defaultBio;

            // Fitur "Ingat Saya" dijalankan untuk semua role (termasuk admin)
            if (isset($_POST['remember_me'])) {
                $token = bin2hex(random_bytes(32));
                $userModel->updateRememberToken($user['id'], hash('sha256', $token));
                setcookie('remember_token', $token, [
                    'expires'  => time() + (86400 * 30),
                    'path'     => '/',
                    'secure'   => \IndoFX\Core\Env::get('APP_ENV') === 'production' || !empty($_SERVER['HTTPS']),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }

            if (strtolower((string) $user['role']) === 'admin') {
                $this->redirect('/admin/dashboard');
            }

            $this->redirect('/');
        }

        // Login gagal: simpan pesan lalu kembali ke form
        $_SESSION['login_error'] = 'Email atau password salah!';
        $_SESSION['login_old']   = ['email' => $email];

        $this->redirect('/login');
    }

    // 3. Menampilkan halaman Register
    public function register()
    {
        if (isset($_SESSION['user_id'])) {
            if (($_SESSION['role'] ?? '') === 'admin') {
                $this->redirect('/admin/dashboard');
            }
            $this->redirect('/');
        }

        $this->view('auth/register', [
            'error' => $_SESSION['register_error'] ?? null,
            'old'   => $_SESSION['register_old'] ?? [],
        ]);

        unset($_SESSION['register_error'], $_SESSION['register_old']);
    }

    // 4. Memproses data Register (POST)
    public function processRegister()
    {
        $name                 = trim($_POST['name'] ?? '');
        $email                = strtolower(trim($_POST['email'] ?? ''));
        $password             = $_POST['password'] ?? '';
        $passwordConfirmation = $_POST['password_confirmation'] ?? '';
        $agreeTerms           = ($_POST['agree_terms'] ?? null) === '1';

        $oldInput = ['name' => $name, 'email' => $email];

        if (!$agreeTerms) {
            $_SESSION['register_error'] = 'Harap setujui Syarat dan Ketentuan terlebih dahulu.';
            $_SESSION['register_old']   = $oldInput;
            $this->redirect('/register');
        }

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['register_error'] = 'Nama lengkap dan alamat email yang valid wajib diisi.';
            $_SESSION['register_old']   = $oldInput;
            $this->redirect('/register');
        }

        if (strlen($password) < 8) {
            $_SESSION['register_error'] = 'Kata sandi minimal 8 karakter.';
            $_SESSION['register_old']   = $oldInput;
            $this->redirect('/register');
        }

        if ($password !== $passwordConfirmation) {
            $_SESSION['register_error'] = 'Ulangi Kata Sandi tidak cocok dengan Buat Kata Sandi.';
            $_SESSION['register_old']   = $oldInput;
            $this->redirect('/register');
        }

        $userModel = new User();

        if ($userModel->findByEmail($email)) {
            $_SESSION['register_error'] = 'Email sudah terdaftar!';
            $_SESSION['register_old']   = $oldInput;
            $this->redirect('/register');
        }

        try {
            $passwordHash = password_hash($password, PASSWORD_BCRYPT);
            $userModel->create($name, $email, $passwordHash, 'buyer');
        } catch (\Exception $e) {
            error_log('Register Error: ' . $e->getMessage());
            $_SESSION['register_error'] = 'Terjadi kesalahan saat mendaftar. Silakan coba lagi.';
            $_SESSION['register_old']   = $oldInput;
            $this->redirect('/register');
        }

        $_SESSION['login_success'] = 'Registrasi berhasil! Silakan masuk.';
        $_SESSION['login_old']     = ['email' => $email];

        $this->redirect('/login');
    }

    // 5. Menghapus sesi pengguna
    public function logout()
    {
        if (isset($_SESSION['user_id'])) {
            $userModel = new \IndoFX\Models\User();
            $userModel->updateRememberToken($_SESSION['user_id'], null);
        }

        session_unset();
        session_destroy();

        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', [
                'expires'  => time() - 3600,
                'path'     => '/',
                'secure'   => \IndoFX\Core\Env::get('APP_ENV') === 'production' || !empty($_SERVER['HTTPS']),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        $this->redirect('/login');
    }

    // 6. Menampilkan halaman Pendaftaran Penjual
    public function sellerRegister()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }

        $role = $_SESSION['role'] ?? '';
        if ($role === 'seller') {
            $this->redirect('/dashboard');
        }
        if ($role === 'admin') {
            $this->redirect('/admin/dashboard');
        }

        $db = \IndoFX\Core\Database::getInstance()->getConnection();
        $stmt = $db->prepare(
            "SELECT store_name, address, reason, portfolio_url, sample_asset_path, sample_asset_desc, status, reject_reason
             FROM seller_profiles
             WHERE user_id = :id
             LIMIT 1"
        );
        $stmt->execute([':id' => (int) $_SESSION['user_id']]);
        $existingRequest = $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;

        $this->view('auth/seller_register', [
            'existingRequest' => $existingRequest,
        ]);
    }

    // 7. Memproses Pendaftaran Penjual (POST)
    public function processSellerRegister()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }

        $userId = (int) $_SESSION['user_id'];
        $role   = $_SESSION['role'] ?? '';

        if ($role === 'seller') {
            $this->redirect('/dashboard');
        }
        if ($role === 'admin') {
            $this->redirect('/admin/dashboard');
        }

        // Cegah pengajuan ganda jika status masih pending / pending review
        $db = \IndoFX\Core\Database::getInstance()->getConnection();
        $stmtCheck = $db->prepare("SELECT status, sample_asset_path FROM seller_profiles WHERE user_id = :id LIMIT 1");
        $stmtCheck->execute([':id' => $userId]);
        $prevProfile   = $stmtCheck->fetch(\PDO::FETCH_ASSOC) ?: null;
        $currentStatus = strtolower(trim((string) ($prevProfile['status'] ?? '')));
        $oldSamplePath = trim((string) ($prevProfile['sample_asset_path'] ?? ''));

        if (in_array($currentStatus, ['pending', 'pending review'], true)) {
            $_SESSION['error_msg'] = 'Pengajuan Anda sebelumnya masih dalam proses peninjauan Admin.';
            $this->redirect('/seller/register');
        }

        $userModel    = new User();
        $storeName    = trim($_POST['store_name'] ?? '');
        $address      = trim($_POST['address'] ?? '');
        $reason       = trim($_POST['reason'] ?? '');
        $assetDesc    = trim($_POST['sample_asset_desc'] ?? '');
        $portfolioUrl = trim($_POST['portfolio_url'] ?? '');
        $agreeTerms   = ($_POST['agree_terms'] ?? null) === '1';

        // 1. Validasi Input Dasar
        if (!$agreeTerms) {
            $_SESSION['error_msg'] = 'Harap setujui Syarat dan Ketentuan terlebih dahulu.';
            $this->redirect('/seller/register');
        }

        if ($storeName === '' || $address === '' || $reason === '' || $assetDesc === '') {
            $_SESSION['error_msg'] = 'Semua kolom wajib harus diisi.';
            $this->redirect('/seller/register');
        }

        if ($portfolioUrl !== '') {
            if (!preg_match('#^https?://#i', $portfolioUrl) || !filter_var($portfolioUrl, FILTER_VALIDATE_URL)) {
                $_SESSION['error_msg'] = 'URL Portofolio harus diawali http:// atau https:// yang valid.';
                $this->redirect('/seller/register');
            }
        }

        // 2. Upload File Contoh Aset ke Bucket Supabase: game-assets/seller-samples/{user_id}/sample_{random}.zip
        $sampleAssetPath = null;
        $maxFileSize     = 50 * 1024 * 1024; // 50MB
        $storage         = null;

        if (!isset($_FILES['sample_asset']) || $_FILES['sample_asset']['error'] === UPLOAD_ERR_NO_FILE) {
            $_SESSION['error_msg'] = 'File contoh aset (.zip) wajib diunggah.';
            $this->redirect('/seller/register');
        }

        if ($_FILES['sample_asset']['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['error_msg'] = 'Gagal mengunggah file contoh aset. Pastikan ukuran file maksimal 50MB.';
            $this->redirect('/seller/register');
        }

        if ($_FILES['sample_asset']['size'] > $maxFileSize) {
            $_SESSION['error_msg'] = 'Ukuran file contoh aset maksimal 50MB.';
            $this->redirect('/seller/register');
        }

        $ext = strtolower(pathinfo((string) $_FILES['sample_asset']['name'], PATHINFO_EXTENSION));
        if ($ext !== 'zip') {
            $_SESSION['error_msg'] = 'Format file contoh aset harus berupa arsip .zip.';
            $this->redirect('/seller/register');
        }

        // Validasi MIME asli file menggunakan finfo
        if (class_exists(\finfo::class)) {
            $finfo    = new \finfo(FILEINFO_MIME_TYPE);
            $realMime = (string) $finfo->file($_FILES['sample_asset']['tmp_name']);
            $allowedMimes = ['application/zip', 'application/x-zip-compressed', 'application/x-zip', 'multipart/x-zip'];
            if ($realMime !== '' && !in_array($realMime, $allowedMimes, true)) {
                $_SESSION['error_msg'] = 'File yang diunggah bukan arsip ZIP yang valid.';
                $this->redirect('/seller/register');
            }
        }

        $fileName        = 'sample_' . bin2hex(random_bytes(4)) . '.zip';
        $sampleAssetPath = "seller-samples/{$userId}/{$fileName}";

        try {
            $storage = new AssetStorage();
            $storage->upload('game-assets', $sampleAssetPath, $_FILES['sample_asset']['tmp_name'], 'application/zip');
        } catch (\Exception $e) {
            error_log('Supabase Upload Error: ' . $e->getMessage());
            $_SESSION['error_msg'] = 'Gagal mengunggah file contoh aset ke penyimpanan cloud.';
            $this->redirect('/seller/register');
        }

        // 3. Simpan ke Database Supabase
        try {
            $userModel->createSellerApplication($userId, [
                'store_name'        => $storeName,
                'address'           => $address,
                'reason'            => $reason,
                'portfolio_url'     => $portfolioUrl !== '' ? $portfolioUrl : null,
                'sample_asset_path' => $sampleAssetPath,
                'sample_asset_desc' => $assetDesc
            ]);

            // Hapus file sampel lama jika pengguna mengajukan ulang setelah ditolak
            if ($storage && $oldSamplePath !== '' && $oldSamplePath !== $sampleAssetPath) {
                $storage->delete('game-assets', $oldSamplePath);
            }

            $_SESSION['success_msg'] = 'Pengajuan menjadi Penjual berhasil dikirim! Menunggu verifikasi Admin IndoFX.';
            $this->redirect('/seller/register');
        } catch (\Exception $e) {
            if ($storage && $sampleAssetPath) {
                $storage->delete('game-assets', $sampleAssetPath);
            }
            error_log('Seller Register Error: ' . $e->getMessage());
            $_SESSION['error_msg'] = 'Terjadi kesalahan saat menyimpan pendaftaran. Silakan coba lagi.';
            $this->redirect('/seller/register');
        }
    }
}
