<?php

namespace IndoFX\Controllers;

use IndoFX\Core\Controller;
use IndoFX\Core\Database;
use IndoFX\Models\User;
use IndoFX\Models\Asset;
use IndoFX\Models\Library;
use Throwable;

class ProfileController extends Controller
{
    /**
     * Validasi CSRF token secara timing-safe.
     */
    private function verifyCsrfToken(): bool
    {
        $sessionToken = (string) ($_SESSION['csrf_token'] ?? '');
        $postToken    = (string) ($_POST['csrf_token'] ?? '');

        return $sessionToken !== '' && $postToken !== '' && hash_equals($sessionToken, $postToken);
    }

    /**
     * Bersihkan teks dari karakter kontrol berbahaya (null-byte, dll).
     */
    private function cleanText(string $value): string
    {
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
        return trim((string) $cleaned);
    }

    /**
     * Validasi URL eksternal: wajib http:// atau https:// (anti javascript: XSS).
     */
    private function validateHttpUrl(string $rawUrl, string $fieldLabel, array &$errors): ?string
    {
        $url = trim($rawUrl);
        if ($url === '') {
            return null;
        }

        if (mb_strlen($url) > 255) {
            $errors[] = "{$fieldLabel} maksimal 255 karakter.";
            return null;
        }

        if (!preg_match('#^https?://#i', $url)) {
            $errors[] = "{$fieldLabel} harus diawali dengan http:// atau https://.";
            return null;
        }

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            $errors[] = "Format {$fieldLabel} tidak valid.";
            return null;
        }

        return $url;
    }

    // 1. Profil Publik & Profil Pribadi Pembeli
    public function publicProfile()
    {
        $userModel  = new User();
        $assetModel = new Asset();

        $publicId     = trim((string) ($_GET['id'] ?? ''));
        $isOwnProfile = false;
        $user         = null;

        if ($publicId !== '') {
            if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $publicId)) {
                http_response_code(404);
                echo "<h2 style='text-align:center; padding:50px;'>Profil tidak ditemukan!</h2>";
                return;
            }
            $user = $userModel->getUserByPublicId($publicId);
            if (isset($_SESSION['public_id']) && $_SESSION['public_id'] === $publicId) {
                $isOwnProfile = true;
            }
        } elseif (!empty($_SESSION['public_id'])) {
            $user         = $userModel->getUserByPublicId((string) $_SESSION['public_id']);
            $isOwnProfile = true;
        }

        if (!$user) {
            http_response_code(404);
            echo "<h2 style='text-align:center; padding:50px;'>Profil tidak ditemukan!</h2>";
            return;
        }

        $assetsList = [];

        if (($user['role'] ?? '') === 'seller') {
            $assetsList = $assetModel->getAssetsBySellerId($user['id']);
        } elseif ($isOwnProfile) {
            $libModel   = new Library();
            $rawLibrary = $libModel->getUserLibrary($user['id']);

            foreach ($rawLibrary as $item) {
                $assetsList[] = [
                    'id'              => $item['asset_id'],
                    'public_id'       => $item['asset_public_id'],
                    'title'           => $item['title'],
                    'seller_name'     => $item['creator_name'],
                    'thumbnail'       => $item['thumbnail'],
                    'render_pipeline' => $item['render_pipeline'] ?? 'Built-In'
                ];
            }
        }

        $this->view('creator/profile', [
            'user'         => $user,
            'assetsList'   => $assetsList,
            'isOwnProfile' => $isOwnProfile
        ]);
    }

    // 2. Memproses Form Edit Profil Pembeli
    public function updateBuyer()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }

        if (!$this->verifyCsrfToken()) {
            $_SESSION['error_msg'] = 'Sesi keamanan (CSRF) tidak valid. Silakan muat ulang halaman.';
            $this->redirect('/dashboard/ubah-profil');
        }

        $userId = (int) $_SESSION['user_id'];
        $name   = $this->cleanText((string) ($_POST['name'] ?? ''));
        $bio    = $this->cleanText((string) ($_POST['bio'] ?? ''));

        if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $_SESSION['error_msg'] = 'Nama pengguna wajib diisi (2 - 100 karakter).';
            $this->redirect('/dashboard/ubah-profil');
        }

        if (mb_strlen($bio) > 1000) {
            $_SESSION['error_msg'] = 'Bio maksimal 1.000 karakter.';
            $this->redirect('/dashboard/ubah-profil');
        }

        $userModel = new User();
        $userModel->updateBuyerProfile($userId, $name, $bio);

        $_SESSION['name']        = $name;
        $_SESSION['bio']         = $bio;
        $_SESSION['success_msg'] = 'Profil pembeli berhasil diperbarui!';

        $this->redirect('/dashboard/ubah-profil');
    }

    // 3. Menampilkan Halaman Edit Profil (ubahprofile.php)
    public function edit()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }

        $userModel = new User();
        $user      = $userModel->getUserById((int) $_SESSION['user_id']);

        $sellerProfile = [
            'store_name'        => $user['store_name'] ?? $user['name'] ?? '',
            'contact_email'     => $user['contact_email'] ?? '',
            'bio'               => $user['bio'] ?? '',
            'portfolio_url'     => $user['portfolio_url'] ?? '',
            'website_url'       => $user['website_url'] ?? '',
            'dana_number'       => $user['payout_number'] ?? '',
            'dana_account_name' => $user['payout_account_name'] ?? ''
        ];

        $this->view('dashboard/ubahprofile', [
            'user'          => $user,
            'sellerProfile' => $sellerProfile
        ]);
    }

    // 4. Menampilkan Halaman Edit Profil Penjual dengan Sidebar (dashboard/profile.php)
    public function dashboardProfile()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }
        if (($_SESSION['role'] ?? '') !== 'seller') {
            $this->redirect('/dashboard/ubah-profil');
        }

        $userModel = new User();
        $user      = $userModel->getUserById((int) $_SESSION['user_id']);

        $sellerProfile = [
            'store_name'          => $user['store_name'] ?? '',
            'contact_email'       => $user['contact_email'] ?? '',
            'bio'                 => $user['bio'] ?? '',
            'portfolio_url'       => $user['portfolio_url'] ?? '',
            'website_url'         => $user['website_url'] ?? '',
            'payout_number'       => $user['payout_number'] ?? '',
            'payout_account_name' => $user['payout_account_name'] ?? ''
        ];

        $this->view('dashboard/profile', [
            'user'          => $user,
            'sellerProfile' => $sellerProfile
        ]);
    }

    // 5. Memproses Form Edit Profil Penjual (/dashboard/ubah-profil-toko)
    public function updateSeller()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }

        if (($_SESSION['role'] ?? '') !== 'seller') {
            $_SESSION['error_msg'] = 'Akses ditolak. Hanya akun penjual yang dapat mengubah profil toko.';
            $this->redirect('/dashboard/ubah-profil');
        }

        if (!$this->verifyCsrfToken()) {
            $_SESSION['error_msg'] = 'Sesi keamanan (CSRF) tidak valid. Silakan muat ulang halaman.';
            $this->redirect('/dashboard/profile');
        }

        $userId       = (int) $_SESSION['user_id'];
        $storeName    = $this->cleanText((string) ($_POST['store_name'] ?? ''));
        $contactEmail = trim((string) ($_POST['contact_email'] ?? ''));
        $bio          = $this->cleanText((string) ($_POST['bio'] ?? ''));
        $danaNumber   = preg_replace('/\D+/', '', (string) ($_POST['dana_number'] ?? ''));
        $danaName     = $this->cleanText((string) ($_POST['dana_account_name'] ?? ''));

        $errors    = [];
        $portfolio = $this->validateHttpUrl((string) ($_POST['portfolio_url'] ?? ''), 'Tautan Portofolio', $errors);
        $website   = $this->validateHttpUrl((string) ($_POST['website_url'] ?? ''), 'Tautan Github/Website', $errors);

        if ($storeName === '' || mb_strlen($storeName) < 2 || mb_strlen($storeName) > 100) {
            $errors[] = 'Nama Penjual wajib diisi (2 - 100 karakter).';
        }

        if ($contactEmail !== '' && (filter_var($contactEmail, FILTER_VALIDATE_EMAIL) === false || mb_strlen($contactEmail) > 120)) {
            $errors[] = 'Format Email Kontak tidak valid.';
        }

        if (mb_strlen($bio) > 1000) {
            $errors[] = 'Bio maksimal 1.000 karakter.';
        }

        if ($danaNumber !== '' && (strlen($danaNumber) < 6 || strlen($danaNumber) > 25)) {
            $errors[] = 'Nomor rekening/e-wallet harus berupa 6 - 25 digit angka.';
        }

        if (!empty($errors)) {
            $_SESSION['error_msg'] = implode(' ', $errors);
            $this->redirect('/dashboard/profile');
        }

        $db = Database::getInstance()->getConnection();

        try {
            $db->beginTransaction();

            // 1. Update bio di user_profiles
            $stmtBio = $db->prepare("UPDATE user_profiles SET bio = :bio, updated_at = NOW() WHERE user_id = :id");
            $stmtBio->execute([':bio' => $bio, ':id' => $userId]);

            // 2. Update data toko, contact_email & pencairan dana di seller_profiles
            $stmtSeller = $db->prepare("
                UPDATE seller_profiles SET
                    store_name          = :store_name,
                    contact_email       = :contact_email,
                    portfolio_url       = :portfolio_url,
                    website_url         = :website_url,
                    payout_number       = :payout_number,
                    payout_account_name = :payout_account_name,
                    updated_at          = NOW()
                WHERE user_id = :id
            ");
            $stmtSeller->execute([
                ':store_name'          => $storeName,
                ':contact_email'       => $contactEmail !== '' ? $contactEmail : null,
                ':portfolio_url'       => $portfolio,
                ':website_url'         => $website,
                ':payout_number'       => $danaNumber !== '' ? $danaNumber : null,
                ':payout_account_name' => $danaName !== '' ? $danaName : null,
                ':id'                  => $userId
            ]);

            $db->commit();

            $_SESSION['store_name']  = $storeName;
            $_SESSION['bio']         = $bio;
            $_SESSION['success_msg'] = 'Profil toko penjual berhasil diperbarui!';
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log('ProfileController::updateSeller Error: ' . $e->getMessage());
            $_SESSION['error_msg'] = 'Terjadi kesalahan saat menyimpan profil toko. Silakan coba lagi.';
        }

        $this->redirect('/dashboard/profile');
    }
}
