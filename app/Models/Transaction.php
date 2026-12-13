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

    // 2. Mengambil Detail Item Transaksi dari View v_transaction_items
    public function getTransactionDetails($transactionId) {
        $sql = "SELECT price, title 
                FROM v_transaction_items
                WHERE transaction_id = :transaction_id";
                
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

    // 4. Memperbarui Status Transaksi dari Webhook / Cek Status Midtrans (Memakai Stored Procedure saat Lunas)
    public function updateStatusByInvoice(string $invoiceNumber, string $status, string $paymentType, ?string $midtransTxId = null): bool {
        $normalizedStatus = strtolower(trim($status));
        $isPaid           = in_array($normalizedStatus, ['settlement', 'capture'], true);
        $cleanTxId        = trim((string) $midtransTxId);
        $cleanMethod      = trim($paymentType);

        if ($isPaid) {
            $stmt = $this->db->prepare("CALL sp_settle_transaction_and_grant(:invoice_number, :status, :payment_type, :midtrans_tx_id)");
            return $stmt->execute([
                ':invoice_number' => $invoiceNumber,
                ':status'         => $normalizedStatus,
                ':payment_type'   => $cleanMethod,
                ':midtrans_tx_id' => $cleanTxId,
            ]);
        }

        if ($normalizedStatus === 'pending') {
            $sql = "UPDATE transactions
                    SET status                  = :status,
                        payment_type            = COALESCE(NULLIF(:payment_type, ''), payment_type),
                        midtrans_transaction_id = COALESCE(NULLIF(:midtrans_tx_id, ''), midtrans_transaction_id),
                        updated_at              = NOW()
                    WHERE invoice_number = :invoice_number
                      AND LOWER(status) NOT IN ('settlement', 'capture', 'expire', 'expired', 'cancel', 'deny')";
        } else {
            $sql = "UPDATE transactions
                    SET status                  = :status,
                        payment_type            = COALESCE(NULLIF(:payment_type, ''), payment_type),
                        midtrans_transaction_id = COALESCE(NULLIF(:midtrans_tx_id, ''), midtrans_transaction_id),
                        updated_at              = NOW()
                    WHERE invoice_number = :invoice_number
                      AND LOWER(status) NOT IN ('settlement', 'capture')";
        }

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':status'         => $normalizedStatus,
            ':payment_type'   => $cleanMethod,
            ':midtrans_tx_id' => $cleanTxId,
            ':invoice_number' => $invoiceNumber
        ]);
    }
}