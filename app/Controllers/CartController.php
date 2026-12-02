<?php

namespace IndoFX\Controllers;

use IndoFX\Core\Controller;
use IndoFX\Models\Asset;
use IndoFX\Models\Cart;
use IndoFX\Models\Library;

class CartController extends Controller
{
    // 1. Menampilkan Halaman Keranjang
    public function index()
    {
        // Wajib login untuk melihat keranjang
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }

        $cartModel = new Cart();

        // Menarik data keranjang milik user yang sedang login
        $cartItems = $cartModel->getUserCart((int) $_SESSION['user_id']);

        // Mengirim data ke View (Sesuaikan string 'keranjang' atau 'cart/keranjang' dengan lokasi file Anda di folder views)
        $this->view('cart/keranjang', [
            'cartItems' => $cartItems
        ]);
    }

    // 2. Memproses Penambahan ke Keranjang (Dari Halaman Detail)
    public function add()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }

        $userId  = (int) $_SESSION['user_id'];
        $assetId = (int) ($_POST['asset_id'] ?? 0);

        if ($assetId <= 0) {
            $this->redirect('/cart');
        }

        $assetModel = new Asset();
        $asset      = $assetModel->getAssetByInternalId($assetId);

        $isPublished    = $asset && in_array(strtolower((string) ($asset['status'] ?? '')), ['published', 'approved'], true);
        $isNotDeleted   = $asset && empty($asset['deleted_at']);
        $isSellerActive = $asset && (!isset($asset['seller_is_active']) || filter_var($asset['seller_is_active'], FILTER_VALIDATE_BOOLEAN));

        // Tolak jika aset tidak valid/nonaktif, gratis, atau milik sendiri
        if (!$asset || !$isPublished || !$isNotDeleted || !$isSellerActive || (int) $asset['price'] <= 0) {
            $_SESSION['error_msg'] = 'Aset tidak tersedia untuk ditambahkan ke keranjang.';
            $this->redirect('/cart');
        }

        if ((int) $asset['seller_id'] === $userId) {
            $_SESSION['error_msg'] = 'Anda tidak dapat membeli aset milik Anda sendiri.';
            $this->redirect('/cart');
        }

        // Tolak jika sudah dimiliki di Library
        $libModel = new Library();
        if ($libModel->getOwnedAssetDetail($userId, $assetId)) {
            $_SESSION['error_msg'] = 'Aset ini sudah ada di Library Anda.';
            $this->redirect('/library');
        }

        $cartModel = new Cart();
        $cartModel->addToCart($userId, $assetId);

        $this->redirect('/cart');
    }

    // 3. Memproses Penghapusan dari Keranjang (Dari Modal Hapus)
    public function remove()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }

        $assetId = (int) ($_POST['asset_id'] ?? 0);

        if ($assetId > 0) {
            $cartModel = new Cart();
            $cartModel->removeCartItem((int) $_SESSION['user_id'], $assetId);
        }

        $this->redirect('/cart');
    }
}
