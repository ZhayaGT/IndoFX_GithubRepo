<?php

namespace IndoFX\Models;

use IndoFX\Core\Model;
use PDO;

class Transaction extends Model {
    // 1. Mengambil Induk Transaksi (Nota)
    public function getUserTransactions($buyerId) {
        $sql = "SELECT id, invoice_number, amount, payment_type, status, created_at
                FROM transactions 
                WHERE buyer_id = :buyer_id
                ORDER BY created_at DESC";
                
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':buyer_id', $buyerId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 2. Mengambil Detail Item di Dalam Transaksi Tersebut
    public function getTransactionDetails($transactionId) {
        $sql = "SELECT td.price, a.title 
                FROM transaction_details td
                LEFT JOIN assets a ON td.asset_id = a.id
                WHERE td.transaction_id = :transaction_id";
                
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':transaction_id', $transactionId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findByInvoice(string $invoiceNumber) {
        $stmt = $this->db->prepare("SELECT * FROM transactions WHERE invoice_number = :invoice LIMIT 1");
        $stmt->execute([':invoice' => $invoiceNumber]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // 3. Menyimpan Transaksi Baru (Status Pending) & Detail Itemnya
    public function createPendingTransaction(int $buyerId, string $orderId, int $grossAmount, array $itemDetails): bool {
        try {
            $this->db->beginTransaction();

            $sqlInduk = "INSERT INTO transactions (public_id, buyer_id, invoice_number, amount, status, created_at, updated_at)
                         VALUES (gen_random_uuid(), :buyer_id, :invoice_number, :amount, 'pending', NOW(), NOW())
                         RETURNING id";
            $stmtInduk = $this->db->prepare($sqlInduk);
            $stmtInduk->execute([
                ':buyer_id'       => $buyerId,
                ':invoice_number' => $orderId,
                ':amount'         => $grossAmount
            ]);

            $newTransactionId = (int) $stmtInduk->fetchColumn();

            $sqlDetail = "INSERT INTO transaction_details (transaction_id, asset_id, price, created_at, updated_at)
                          VALUES (:transaction_id, :asset_id, :price, NOW(), NOW())";
            $stmtDetail = $this->db->prepare($sqlDetail);

            foreach ($itemDetails as $item) {
                if ((string) $item['id'] !== 'FEE-ADMIN') {
                    $stmtDetail->execute([
                        ':transaction_id' => $newTransactionId,
                        ':asset_id'       => (int) $item['id'],
                        ':price'          => (int) $item['price']
                    ]);
                }
            }

            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    // 4. Memperbarui Status Transaksi dari Webhook / Cek Status Midtrans
    public function updateStatusByInvoice(string $invoiceNumber, string $status, string $paymentType, ?string $midtransTxId = null): bool {
        $isPaid = in_array(strtolower($status), ['settlement', 'capture'], true);

        if ($isPaid) {
            $sql = "UPDATE transactions
                    SET status                  = :status,
                        payment_type            = :payment_type,
                        midtrans_transaction_id = COALESCE(:midtrans_tx_id, midtrans_transaction_id),
                        paid_at                 = COALESCE(paid_at, NOW()),
                        updated_at              = NOW()
                    WHERE invoice_number = :invoice_number";
        } else {
            // Jangan menimpa transaksi yang sudah lunas dengan status pending/expire
            $sql = "UPDATE transactions
                    SET status                  = :status,
                        payment_type            = :payment_type,
                        midtrans_transaction_id = COALESCE(:midtrans_tx_id, midtrans_transaction_id),
                        updated_at              = NOW()
                    WHERE invoice_number = :invoice_number
                      AND LOWER(status) NOT IN ('settlement', 'capture')";
        }

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':status'         => $status,
            ':payment_type'   => $paymentType,
            ':midtrans_tx_id' => $midtransTxId,
            ':invoice_number' => $invoiceNumber
        ]);
    }
}