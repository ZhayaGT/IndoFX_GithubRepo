<?php

namespace IndoFX\Controllers;

use IndoFX\Core\Controller;
use IndoFX\Models\Cart;
use IndoFX\Models\Library;
use IndoFX\Models\Transaction;

class UserController extends Controller
{
    public function invoiceHistory()
    {
        if (!isset($_SESSION['user_id'])) {
            $this->redirect('/login');
        }

        $txModel = new Transaction();

        // Menarik semua induk transaksi
        $rawTransactions = $txModel->getUserTransactions($_SESSION['user_id']);

        // Konfigurasi Midtrans untuk cek status transaksi pending di localhost
        \Midtrans\Config::$serverKey    = (string) ($_ENV['MIDTRANS_SERVER_KEY'] ?? $_SERVER['MIDTRANS_SERVER_KEY'] ?? getenv('MIDTRANS_SERVER_KEY') ?: '');
        \Midtrans\Config::$isProduction = strtolower((string) ($_ENV['MIDTRANS_IS_PRODUCTION'] ?? $_SERVER['MIDTRANS_IS_PRODUCTION'] ?? getenv('MIDTRANS_IS_PRODUCTION') ?: 'false')) === 'true';
        \Midtrans\Config::$curlOptions  = [
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_HTTPHEADER     => []
        ];

        $formattedTransactions = [];

        foreach ($rawTransactions as $tx) {
            // Jika di database masih pending, cek status terbaru langsung ke Midtrans
            if (strtolower($tx['status']) === 'pending') {
                try {
                    $statusMidtrans = \Midtrans\Transaction::status($tx['invoice_number']);
                    $rawStatus      = strtolower((string) ($statusMidtrans->transaction_status ?? 'pending'));
                    $fraudStatus    = strtolower((string) ($statusMidtrans->fraud_status ?? ''));
                    $paymentType    = (string) ($statusMidtrans->payment_type ?? ($tx['payment_type'] ?? 'qris'));
                    $midtransTxId   = isset($statusMidtrans->transaction_id) ? trim((string) $statusMidtrans->transaction_id) : null;

                    $isPaid = ($rawStatus === 'settlement') ||
                              ($rawStatus === 'capture' && ($fraudStatus === '' || $fraudStatus === 'accept'));

                    // Jika challenge, pertahankan status pending sampai di-accept
                    $finalStatus = ($rawStatus === 'capture' && $fraudStatus === 'challenge') ? 'pending' : $rawStatus;

                    if ($finalStatus !== 'pending' || ($midtransTxId !== null && $midtransTxId !== '')) {
                        $txModel->updateStatusByInvoice($tx['invoice_number'], $finalStatus, $paymentType, $midtransTxId);
                        $tx['status']       = $finalStatus;
                        $tx['payment_type'] = $paymentType;

                        if ($isPaid) {
                            (new \IndoFX\Models\Library())->grantFromInvoice($tx['invoice_number']);
                            (new \IndoFX\Models\Cart())->clearItemsFromInvoice($tx['invoice_number']);
                        }
                    }
                } catch (\Exception $e) {
                    // Jika pop-up Snap ditutup sebelum pilih metode (> 24 jam), tandai expire otomatis
                    $createdTs = strtotime((string) ($tx['created_at'] ?? 'now'));
                    if ($createdTs && (time() - $createdTs) > 86400) {
                        $txModel->updateStatusByInvoice($tx['invoice_number'], 'expire', $tx['payment_type'] ?? 'qris', null);
                        $tx['status'] = 'expire';
                    }
                }
            }

            // Menarik detail barang untuk setiap transaksi berdasarkan ID
            $rawItems = $txModel->getTransactionDetails($tx['id']);
            $items = [];

            foreach ($rawItems as $item) {
                $items[] = [
                    'title' => $item['title'] ?? 'Aset Terhapus',
                    'price' => (float) $item['price']
                ];
            }

            // Format status Midtrans
            $statusDb = strtolower($tx['status']);
            $status = 'Tertunda';
            if (in_array($statusDb, ['settlement', 'capture', 'success'])) {
                $status = 'Berhasil';
            } elseif (in_array($statusDb, ['cancel', 'expire', 'deny', 'failed'])) {
                $status = 'Gagal';
            }

            // Masukkan ke array
            $formattedTransactions[] = [
                'invoice_no'     => $tx['invoice_number'],
                'short_date'     => date('d M Y', strtotime($tx['created_at'])),
                'full_date'      => date('d F Y, H:i T', strtotime($tx['created_at'])),
                'total'          => (float) $tx['amount'],
                'status'         => $status,
                'buyer_name'     => $_SESSION['name'] ?? 'Pengguna',
                'buyer_email'    => $_SESSION['email'] ?? 'guest@indofx.com',
                'payment_method' => strtoupper($tx['payment_type'] ?? 'QRIS'),
                'items'          => $items
            ];
        }

        $this->view('dashboard/invoice', [
            'transactions'      => $formattedTransactions,
            'selected_order_id' => $_GET['order_id'] ?? null
        ]);
    }
}
