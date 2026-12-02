<?php

namespace IndoFX\Controllers;

use IndoFX\Core\Controller;
use IndoFX\Models\Cart;
use IndoFX\Models\Library;
use IndoFX\Models\Transaction;

class WebhookController extends Controller
{
    public function midtransCallback()
    {
        if (trim((string) \IndoFX\Core\Env::get('MIDTRANS_SERVER_KEY', '')) === '') {
            http_response_code(503);
            return;
        }
        $json         = (string) file_get_contents('php://input');
        $notification = json_decode($json);

        if (
            !$notification ||
            !isset($notification->order_id, $notification->status_code, $notification->gross_amount, $notification->signature_key, $notification->transaction_status)
        ) {
            http_response_code(400);
            echo 'Invalid Notification Payload';
            return;
        }

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key', 'transaction_status'] as $field) {
            if (!is_scalar($notification->$field)) {
                http_response_code(400);
                return;
            }
        }
        $serverKey    = (string) ($_ENV['MIDTRANS_SERVER_KEY'] ?? $_SERVER['MIDTRANS_SERVER_KEY'] ?? getenv('MIDTRANS_SERVER_KEY') ?: '');
        $orderId      = (string) $notification->order_id;
        $statusCode   = (string) $notification->status_code;
        $grossAmount  = (string) $notification->gross_amount;
        $expectedSig  = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);

        if (!hash_equals($expectedSig, (string) $notification->signature_key)) {
            http_response_code(403);
            echo 'Invalid Signature';
            return;
        }

        $txModel = new Transaction();
        $tx      = $txModel->findByInvoice($orderId);
        if (!$tx) {
            http_response_code(404);
            echo 'Transaction Not Found';
            return;
        }

        // Pastikan nominal yang dibayar cocok dengan tagihan di DB
        if ((int) round((float) $grossAmount) !== (int) $tx['amount']) {
            http_response_code(400);
            echo 'Gross Amount Mismatch';
            return;
        }

        $transactionStatus = strtolower((string) $notification->transaction_status);
        $fraudStatus       = strtolower((string) ($notification->fraud_status ?? ''));
        $paymentType       = (string) ($notification->payment_type ?? 'qris');
        $midtransTxId      = isset($notification->transaction_id) ? (string) $notification->transaction_id : null;

        $isPaid = ($transactionStatus === 'settlement') ||
                  ($transactionStatus === 'capture' && ($fraudStatus === '' || $fraudStatus === 'accept'));

        $finalStatus = ($transactionStatus === 'capture' && $fraudStatus === 'challenge') ? 'challenge' : $transactionStatus;
        $txModel->updateStatusByInvoice($orderId, $finalStatus, $paymentType, $midtransTxId);

        if ($isPaid) {
            $libModel = new Library();
            $libModel->grantFromInvoice($orderId);

            // Hapus otomatis item yang sudah dibeli dari keranjang pembeli
            $cartModel = new Cart();
            $cartModel->clearItemsFromInvoice($orderId);
        }

        http_response_code(200);
        echo 'OK';
    }
}
