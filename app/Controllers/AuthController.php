<?php

namespace IndoFX\Controllers;

use IndoFX\Core\Controller;
use IndoFX\Models\User;
use IndoFX\Services\SupabaseStorage;

class AuthController extends Controller {
    // 1. Menampilkan halaman Login
    public function login() {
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
    public function processLogin() {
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

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['public_id'] = $user['public_id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['store_name'] = $user['store_name'] ?? $user['name'];
            $_SESSION['bio'] = $user['bio'] ?? 'Halo saya adalah pengguna baru';

            if ($user['role'] === 'admin') {
                $this->redirect('/admin/dashboard');
            }

            // Fitur "Ingat Saya"
            if (isset($_POST['remember_me'])) {
                // Buat token acak sepanjang 64 karakter
                $token = bin2hex(random_bytes(32)); 
                // Simpan token ke PostgreSQL
                $userModel->updateRememberToken($user['id'], hash('sha256', $token));    
                // Tanam cookie di browser pengguna selama 30 hari
                setcookie('remember_token', $token, [
                    'expires'  => time() + (86400 * 30),
                    'path'     => '/',
                    'secure'   => \IndoFX\Core\Env::get('APP_ENV') === 'production' || !empty($_SERVER['HTTPS']),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }

            $this->redirect('/');
        }

        // Login gagal: simpan pesan lalu kembali ke form
        $_SESSION['login_error'] = 'Email atau password salah!';
        $_SESSION['login_old']   = ['email' => $email];

        $this->redirect('/login');
    }

    // 3. Menampilkan halaman Register
    public function register() {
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
    public function processRegister() {
        $name                 = trim($_POST['name'] ?? '');
        $email                = strtolower(trim($_POST['email'] ?? ''));
        $password             = $_POST['password'] ?? '';
        $passwordConfirmation = $_POST['password_confirmation'] ?? '';
        $agreeTerms           = isset($_POST['agree_terms']);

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
    public function logout() {
        // Hapus token dari database jika user masih memiliki sesi aktif
        if (isset($_SESSION['user_id'])) {
            $userModel = new \IndoFX\Models\User();
            // Mengosongkan kolom remember_token dengan mengirimkan nilai null
            $userModel->updateRememberToken($_SESSION['user_id'], null);
        }

        session_unset();
        session_destroy();

        // Hapus cookie remember_token di browser pengguna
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

    public function sellerRegister() {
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
        $stmt = $db->prepare("SELECT store_name, status, reject_reason FROM seller_profiles WHERE user_id = :id LIMIT 1");
        $stmt->execute([':id' => (int) $_SESSION['user_id']]);
        $existingRequest = $stmt->fetch(\PDO::FETCH_ASSOC) ?: null;

        $this->view('auth/seller_register', [
            'existingRequest' => $existingRequest,
        ]);
    }

    public function processSellerRegister() {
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

        // Cegah pengajuan ganda jika status masih pending
        $db = \IndoFX\Core\Database::getInstance()->getConnection();
        $stmtCheck = $db->prepare("SELECT status FROM seller_profiles WHERE user_id = :id LIMIT 1");
        $stmtCheck->execute([':id' => $userId]);
        if (in_array(strtolower(trim((string) $stmtCheck->fetchColumn())), ['pending', 'pending review'], true)) {
            $_SESSION['error_msg'] = 'Pengajuan Anda sebelumnya masih dalam proses peninjauan Admin.';
            $this->redirect('/seller/register');
        }

        $userModel    = new User();
        $storeName    = trim($_POST['store_name'] ?? '');
        $address      = trim($_POST['address'] ?? '');
        $reason       = trim($_POST['reason'] ?? '');
        $assetDesc    = trim($_POST['sample_asset_desc'] ?? '');
        $portfolioUrl = trim($_POST['portfolio_url'] ?? '');
        $agreeTerms   = isset($_POST['agree_terms']);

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

        // 2. Upload File Contoh Aset ke Bucket Supabase (game-assets/Files/seller_samples/)
        $sampleAssetPath = null;
        $maxFileSize     = 50 * 1024 * 1024; // 50MB
        $storage         = null;

        if (isset($_FILES['sample_asset']) && $_FILES['sample_asset']['error'] === UPLOAD_ERR_OK) {
            if ($_FILES['sample_asset']['size'] > $maxFileSize) {
                $_SESSION['error_msg'] = 'Ukuran file contoh aset maksimal 50MB.';
                $this->redirect('/seller/register');
            }

            $ext = strtolower(pathinfo($_FILES['sample_asset']['name'], PATHINFO_EXTENSION));
            $allowedExt = ['unitypackage', 'zip', 'rar', 'fbx'];

            if (!in_array($ext, $allowedExt, true)) {
                $_SESSION['error_msg'] = 'Format file harus .unitypackage, .zip, .rar, atau .fbx.';
                $this->redirect('/seller/register');
            }

            $fileName        = 'sample_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $sampleAssetPath = 'Files/seller_samples/' . $fileName;
            $mimeType        = $_FILES['sample_asset']['type'] ?: 'application/octet-stream';

            try {
                $storage = new SupabaseStorage();
                $storage->upload('game-assets', $sampleAssetPath, $_FILES['sample_asset']['tmp_name'], $mimeType);
            } catch (\Exception $e) {
                error_log('Supabase Upload Error: ' . $e->getMessage());
                $_SESSION['error_msg'] = 'Gagal mengunggah file contoh aset ke penyimpanan cloud.';
                $this->redirect('/seller/register');
            }
        } else {
            $_SESSION['error_msg'] = 'File contoh aset wajib diunggah.';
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