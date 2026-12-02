<?php

namespace IndoFX\Controllers;

use IndoFX\Core\Controller;
use IndoFX\Models\Asset;
use IndoFX\Models\Cart;
use IndoFX\Models\Library;
use IndoFX\Models\Transaction;
use Midtrans\Config;
use Midtrans\Snap;

class CheckoutController extends Controller
{
    public function index()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }

        $userId        = (int) $_SESSION['user_id'];
        $cartModel     = new Cart();
        $libModel      = new Library();
        $cartCount     = $cartModel->getCartCount($userId);
        $checkoutItems = [];

        // KONDISI 1: Dari Keranjang Belanja (POST)
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['selected_items']) && is_array($_POST['selected_items'])) {
            $allCart     = $cartModel->getUserCart($userId);
            $selectedIds = array_map('intval', $_POST['selected_items']);

            foreach ($allCart as $item) {
                if (in_array((int) $item['id'], $selectedIds, true)) {
                    $checkoutItems[] = $item;
                }
            }
        }
        // KONDISI 2: Beli Langsung dari Halaman Detail (GET ?asset_id=<public_id>)
        elseif (!empty($_GET['asset_id']) && is_string($_GET['asset_id'])) {
            $assetModel = new Asset();
            $item       = $assetModel->getAssetById(trim($_GET['asset_id']));

            if ($item && (int) $item['price'] > 0 && (int) $item['seller_id'] !== $userId) {
                if ($libModel->getOwnedAssetDetail($userId, (int) $item['id'])) {
                    $_SESSION['error_msg'] = 'Aset ini sudah ada di Library Anda.';
                    $this->redirect('/library');
                }

                $gallery   = $assetModel->getAssetGallery((int) $item['id']);
                $thumbnail = $gallery[0] ?? '';

                $checkoutItems[] = [
                    'id'              => (int) $item['id'],
                    'public_id'       => $item['public_id'],
                    'title'           => $item['title'],
                    'price'           => (int) $item['price'],
                    'render_pipeline' => $item['render_pipeline'] ?? 'Built-in',
                    'thumbnail'       => $thumbnail,
                    'seller_name'     => $item['seller_name'] ?? 'Kreator IndoFX',
                ];
            }
        }

        $this->view('checkout/pembayaran', [
            'checkoutItems'     => $checkoutItems,
            'cartCount'         => $cartCount,
            'midtransClientKey' => $_ENV['MIDTRANS_CLIENT_KEY'] ?? $_SERVER['MIDTRANS_CLIENT_KEY'] ?? getenv('MIDTRANS_CLIENT_KEY') ?? '',
        ]);
    }

    public function process()
    {
        header('Content-Type: application/json');

        if (!isset($_SESSION['user_id'])) {
            http_response_code(401);
            echo json_encode(['error' => 'Harap login terlebih dahulu.']);
            return;
        }

        if (!\IndoFX\Core\Env::get('MIDTRANS_SERVER_KEY') || !\IndoFX\Core\Env::get('MIDTRANS_CLIENT_KEY')) {
            http_response_code(503);
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Pembayaran belum diaktifkan. Silakan hubungi admin.']);
            return;
        }

        $userId      = (int) $_SESSION['user_id'];
        $rawAssetIds = $_POST['asset_ids'] ?? [];
        if (!is_array($rawAssetIds) || empty($rawAssetIds)) {
            http_response_code(400);
            echo json_encode(['error' => 'Tidak ada aset yang dipilih untuk dibayar.']);
            return;
        }

        // Bersihkan & deduplikasi ID aset
        $assetIds = array_values(array_unique(array_filter(array_map('intval', $rawAssetIds), fn ($id) => $id > 0)));
        if (empty($assetIds)) {
            http_response_code(400);
            echo json_encode(['error' => 'ID aset tidak valid.']);
            return;
        }

        $assetModel  = new Asset();
        $libModel    = new Library();
        $itemDetails = [];
        $validAssets = [];
        $grossAmount = 0;

        foreach ($assetIds as $id) {
            $item = $assetModel->getAssetByInternalId($id);

            $isPublished    = $item && in_array(strtolower((string) ($item['status'] ?? '')), ['published', 'approved'], true);
            $isNotDeleted   = $item && empty($item['deleted_at']);
            $isSellerActive = $item && (!isset($item['seller_is_active']) || filter_var($item['seller_is_active'], FILTER_VALIDATE_BOOLEAN));

            if (!$item || !$isPublished || !$isNotDeleted || !$isSellerActive) {
                continue;
            }

            $price = (int) $item['price'];
            if ($price <= 0 || (int) $item['seller_id'] === $userId) {
                continue;
            }

            // Skip jika pembeli sudah memiliki aset ini
            if ($libModel->getOwnedAssetDetail($userId, $id)) {
                continue;
            }

            $validAssets[] = $item;
            $itemDetails[] = [
                'id'       => (string) $item['id'],
                'price'    => $price,
                'quantity' => 1,
                'name'     => mb_strimwidth((string) $item['title'], 0, 47, '...'),
            ];
            $grossAmount += $price;
        }

        if (empty($itemDetails)) {
            http_response_code(400);
            echo json_encode(['error' => 'Tidak ada aset valid yang dapat dibeli (mungkin sudah dimiliki atau tidak tersedia).']);
            return;
        }

        // Tambahkan Biaya Layanan (sinkron dengan tampilan Detail Pembayaran)
        // $feeAdmin = 2500;
        // $itemDetails[] = [
        //     'id'       => 'FEE-ADMIN',
        //     'price'    => $feeAdmin,
        //     'quantity' => 1,
        //     'name'     => 'Biaya Layanan IndoFX',
        // ];
        // $grossAmount += $feeAdmin;

        // Konfigurasi Midtrans
        Config::$serverKey    = (string) ($_ENV['MIDTRANS_SERVER_KEY'] ?? $_SERVER['MIDTRANS_SERVER_KEY'] ?? getenv('MIDTRANS_SERVER_KEY') ?: '');
        Config::$isProduction = strtolower((string) ($_ENV['MIDTRANS_IS_PRODUCTION'] ?? getenv('MIDTRANS_IS_PRODUCTION') ?: 'false')) === 'true';
        Config::$isSanitized  = true;
        Config::$is3ds        = true;


        $orderId       = 'IFX-' . time() . '-' . strtoupper(bin2hex(random_bytes(3)));
        $customerName  = (string) ($_SESSION['name'] ?? 'Pengguna IndoFX');
        $customerEmail = (string) ($_SESSION['email'] ?? 'guest@indofx.com');

        $firstAsset  = $validAssets[0];
        $sellerName  = !empty($firstAsset['store_name']) ? $firstAsset['store_name'] : ($firstAsset['seller_name'] ?? 'Kreator IndoFX');
        $sellerEmail = !empty($firstAsset['seller_email']) ? $firstAsset['seller_email'] : 'support@indofx.com';
        $sellerPhone = !empty($firstAsset['seller_phone']) ? $firstAsset['seller_phone'] : '-';

        $transaction = [
            'transaction_details' => [
                'order_id'     => $orderId,
                'gross_amount' => $grossAmount,
            ],
            'item_details'     => $itemDetails,
            'customer_details' => [
                'first_name' => $customerName,
                'email'      => $customerEmail,
            ],
            'enabled_payments' => ['other_qris', 'gopay'],
            'custom_field1'    => 'TOKO PENJUAL: ' . $sellerName,
            'custom_field2'    => 'EMAIL PENJUAL: ' . $sellerEmail,
            'custom_field3'    => 'NO. HP PENJUAL: ' . $sellerPhone,
        ];

        try {
            $txModel = new Transaction();
            $txModel->createPendingTransaction($userId, $orderId, $grossAmount, $itemDetails);
        } catch (\Exception $e) {
            error_log('Checkout DB Error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Gagal membuat tagihan transaksi. Silakan coba lagi.']);
            return;
        }

        try {
            $snapToken = Snap::getSnapToken($transaction);
            $_SESSION['pending_order_id'] = $orderId;
            echo json_encode(['token' => $snapToken, 'order_id' => $orderId]);
        } catch (\Exception $e) {
            error_log('Midtrans Snap Error: ' . $e->getMessage());
            http_response_code(502);
            echo json_encode(['error' => 'Gagal terhubung ke gerbang pembayaran Midtrans.']);
        }
    }
}
