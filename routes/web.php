<?php

/** @var \IndoFX\Core\Router $router */

// ==========================================
// 1. BERANDA & KATALOG
// ==========================================
$router->add('GET', '/', 'HomeController', 'index');
$router->add('GET', '/catalog/explore', 'CatalogController', 'explore');

// Halaman Detail Aset
$router->add('GET', '/asset/detail', 'AssetController', 'detail');
$router->add('GET', '/asset', 'AssetController', 'detail');

// ==========================================
// 2. AUTENTIKASI PENGGUNA
// ==========================================
$router->add('GET', '/login', 'AuthController', 'login');
$router->add('POST', '/login', 'AuthController', 'processLogin');
$router->add('GET', '/register', 'AuthController', 'register');
$router->add('POST', '/register', 'AuthController', 'processRegister');
$router->add('GET', '/logout', 'AuthController', 'logout');

// Registrasi Penjual
$router->add('GET', '/seller/register', 'AuthController', 'sellerRegister');
$router->add('POST', '/seller/register', 'AuthController', 'processSellerRegister');

// ==========================================
// 3. PROFIL & DASHBOARD PENJUAL
// ==========================================

// 1. Profil Publik (Tanpa Sidebar - Untuk dilihat orang lain)
$router->add('GET', '/creator/profile', 'ProfileController', 'publicProfile');

// 2. Dashboard Penjual (Dengan Sidebar)
$router->add('GET', '/dashboard', 'SellerDashboardController', 'index');
$router->add('GET', '/dashboard/assets', 'SellerDashboardController', 'assets');
$router->add('GET', '/dashboard/transactions', 'SellerDashboardController', 'transactions');
$router->add('GET', '/dashboard/profile', 'ProfileController', 'dashboardProfile');
$router->add('GET', '/dashboard/withdrawals', 'SellerDashboardController', 'withdrawals');
$router->add('POST', '/dashboard/withdrawals', 'SellerDashboardController', 'storeWithdrawal');

// Tambah & Edit Aset Penjual
$router->add('GET', '/dashboard/add-asset', 'SellerDashboardController', 'addAssetForm');
$router->add('POST', '/dashboard/add-asset', 'SellerDashboardController', 'storeAsset');
$router->add('POST', '/dashboard/edit-asset', 'SellerDashboardController', 'updateAsset');

// 3. Menampilkan Halaman Edit Profil (Ubah Profil)
$router->add('GET', '/dashboard/ubah-profil', 'ProfileController', 'edit');
$router->add('GET', '/dashboard/ubahprofile', 'ProfileController', 'edit');

// 4. Memproses Form Penyimpanan Profil
$router->add('POST', '/dashboard/ubah-profil', 'ProfileController', 'updateBuyer');
$router->add('POST', '/dashboard/ubah-profil-toko', 'ProfileController', 'updateSeller');

// ==========================================
// 4. KERANJANG, CHECKOUT & INVOICE
// ==========================================

$router->get('/cart', function () {
    (new \IndoFX\Controllers\CartController())->index();
});

$router->post('/cart/add', function () {
    (new \IndoFX\Controllers\CartController())->add();
});

$router->post('/cart/remove', function () {
    (new \IndoFX\Controllers\CartController())->remove();
});

$router->get('/checkout', function () {
    (new \IndoFX\Controllers\CheckoutController())->index();
});

$router->post('/checkout', function () {
    (new \IndoFX\Controllers\CheckoutController())->index();
});

$router->post('/checkout/process', function () {
    (new \IndoFX\Controllers\CheckoutController())->process();
});

$router->post('/webhook/midtrans', function () {
    (new \IndoFX\Controllers\WebhookController())->midtransCallback();
});

$router->get('/invoice', function () {
    (new \IndoFX\Controllers\UserController())->invoiceHistory();
});

// ==========================================
// 5. LIBRARY PENGGUNA & ULASAN (DATABASE)
// ==========================================

$router->get('/library', function () {
    (new \IndoFX\Controllers\LibraryController())->index();
});

$router->get('/library/detail', function () {
    (new \IndoFX\Controllers\LibraryController())->detail();
});

$router->get('/library/download', function () {
    (new \IndoFX\Controllers\LibraryController())->download();
});

$router->post('/api/library/add', function () {
    (new \IndoFX\Controllers\LibraryController())->claimFree();
});

$router->post('/api/reviews/add', function () {
    (new \IndoFX\Controllers\LibraryController())->submitReview();
});

// ==========================================
// 6. DASHBOARD ADMINISTRATOR (PROTEKSI ROLE)
// ==========================================

$checkAdminAccess = function () {
    if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: /login');
        exit;
    }
};

$router->add('GET', '/admin', 'AdminController', 'dashboard');
$router->add('GET', '/admin/dashboard', 'AdminController', 'dashboard');

$router->add('GET', '/admin/assets', 'AdminController', 'assets');
$router->add('GET', '/admin/assets/review', 'AdminController', 'reviewAsset');
$router->add('GET', '/admin/assets/download', 'AdminController', 'downloadAssetPackage');
$router->add('POST', '/admin/assets/approve', 'AdminController', 'approveAsset');
$router->add('POST', '/admin/assets/reject', 'AdminController', 'rejectAsset');
$router->add('POST', '/admin/assets/delete', 'AdminController', 'deleteAsset');
$router->add('POST', '/admin/assets/restore', 'AdminController', 'restoreAsset');

$router->add('GET', '/admin/categories', 'AdminController', 'categories');
$router->add('POST', '/admin/categories/store', 'AdminController', 'storeCategory');
$router->add('POST', '/admin/categories/update', 'AdminController', 'updateCategory');
$router->add('POST', '/admin/categories/delete', 'AdminController', 'deleteCategory');

$router->add('GET', '/admin/users', 'AdminController', 'users');
$router->add('POST', '/admin/users/update', 'AdminController', 'updateUser');

$router->add('GET', '/admin/seller-requests', 'AdminController', 'sellerRequests');
$router->add('POST', '/admin/seller-requests/approve', 'AdminController', 'approveSellerRequest');
$router->add('POST', '/admin/seller-requests/reject', 'AdminController', 'rejectSellerRequest');

// Monitor Transaksi & Midtrans Gateway
$router->add('GET', '/admin/transactions', 'AdminController', 'transactions');
$router->add('GET', '/admin/transactions/export', 'AdminController', 'exportTransactionsCsv');

// Verifikasi Payout / Penarikan Dana
$router->add('GET', '/admin/payouts', 'AdminController', 'payouts');
$router->add('POST', '/admin/payouts/approve', 'AdminController', 'approvePayout');
$router->add('POST', '/admin/payouts/reject', 'AdminController', 'rejectPayout');
$router->add('GET', '/admin/payouts/proof', 'AdminController', 'downloadPayoutProof');

// Biaya Layanan & Komisi Penjualan
$router->add('GET', '/admin/service-fees', 'AdminController', 'serviceFees');
$router->add('POST', '/admin/service-fees/update', 'AdminController', 'updateServiceFees');

$router->add('GET', '/admin/seller-sample/download', 'AdminController', 'downloadSellerSample');
$router->add('GET', '/dashboard/withdrawals/proof', 'AdminController', 'downloadPayoutProof');
