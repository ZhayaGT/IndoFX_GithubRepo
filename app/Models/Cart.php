<?php

namespace IndoFX\Models;

use IndoFX\Core\Model;
use PDO;

class Cart extends Model
{
    // 1. Mengambil isi keranjang yang valid & belum dimiliki user
    public function getUserCart(int $userId): array
    {
        $sql = "SELECT a.id, a.public_id, a.title, a.price, a.render_pipeline,
                       ci.added_at,
                       (SELECT ai.image_path
                        FROM asset_images ai
                        WHERE ai.asset_id = a.id
                        ORDER BY ai.sort_order ASC, ai.id ASC
                        LIMIT 1) AS thumbnail,
                       COALESCE(s.store_name, p.name, 'Kreator IndoFX') AS seller_name
                FROM cart_items ci
                JOIN assets a ON ci.asset_id = a.id
                LEFT JOIN users u ON a.seller_id = u.id
                LEFT JOIN user_profiles p ON u.id = p.user_id
                LEFT JOIN seller_profiles s ON u.id = s.user_id
                WHERE ci.user_id = :user_id
                  AND LOWER(a.status) IN ('published', 'approved')
                  AND a.deleted_at IS NULL
                  AND a.price > 0
                  AND (u.is_active IS NULL OR u.is_active = TRUE)
                  AND NOT EXISTS (
                      SELECT 1 FROM entitlements e
                      WHERE e.user_id = ci.user_id AND e.asset_id = a.id
                  )
                ORDER BY ci.added_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 2. Hitung jumlah item aktif di keranjang untuk badge ikon navbar
    public function getCartCount(int $userId): int
    {
        $sql = "SELECT COUNT(ci.id)
                FROM cart_items ci
                JOIN assets a ON ci.asset_id = a.id
                LEFT JOIN users u ON a.seller_id = u.id
                WHERE ci.user_id = :user_id
                  AND LOWER(a.status) IN ('published', 'approved')
                  AND a.deleted_at IS NULL
                  AND a.price > 0
                  AND (u.is_active IS NULL OR u.is_active = TRUE)
                  AND NOT EXISTS (
                      SELECT 1 FROM entitlements e
                      WHERE e.user_id = ci.user_id AND e.asset_id = a.id
                  )";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    // 3. Menghapus 1 item dari keranjang
    public function removeCartItem(int $userId, int $assetId): bool
    {
        $sql = "DELETE FROM cart_items WHERE user_id = :user_id AND asset_id = :asset_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':user_id'  => $userId,
            ':asset_id' => $assetId
        ]);
    }

    // 4. Menambahkan item ke keranjang
    public function addToCart(int $userId, int $assetId): bool
    {
        $sql = "INSERT INTO cart_items (user_id, asset_id)
                VALUES (:user_id, :asset_id)
                ON CONFLICT (user_id, asset_id) DO NOTHING";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':user_id'  => $userId,
            ':asset_id' => $assetId
        ]);
    }

    // 5. Hapus otomatis item keranjang yang baru saja dibayar (dipanggil Webhook)
    public function clearItemsFromInvoice(string $invoiceNumber): bool
    {
        $sql = "DELETE FROM cart_items ci
                USING transactions t, transaction_details td
                WHERE t.invoice_number = :invoice
                  AND td.transaction_id = t.id
                  AND ci.user_id = t.buyer_id
                  AND ci.asset_id = td.asset_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':invoice' => $invoiceNumber]);
    }
}
