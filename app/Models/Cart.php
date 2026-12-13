<?php

namespace IndoFX\Models;

use IndoFX\Core\Model;
use PDO;

class Cart extends Model
{
    // 1. Mengambil isi keranjang yang valid dari View v_catalog_assets
    public function getUserCart(int $userId): array
    {
        $sql = "SELECT vca.id, vca.public_id, vca.title, vca.price, vca.render_pipeline,
                       ci.added_at, vca.thumbnail, vca.seller_name
                FROM cart_items ci
                INNER JOIN v_catalog_assets vca ON ci.asset_id = vca.id
                WHERE ci.user_id = :user_id
                  AND vca.price > 0
                  AND NOT EXISTS (
                      SELECT 1 FROM entitlements e
                      WHERE e.user_id = ci.user_id AND e.asset_id = vca.id
                  )
                ORDER BY ci.added_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 2. Hitung jumlah item aktif di keranjang menggunakan View v_catalog_assets
    public function getCartCount(int $userId): int
    {
        $sql = "SELECT COUNT(ci.id)
                FROM cart_items ci
                INNER JOIN v_catalog_assets vca ON ci.asset_id = vca.id
                WHERE ci.user_id = :user_id
                  AND vca.price > 0
                  AND NOT EXISTS (
                      SELECT 1 FROM entitlements e
                      WHERE e.user_id = ci.user_id AND e.asset_id = vca.id
                  )";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    // 3. Menghapus 1 item dari keranjang menggunakan Stored Procedure sp_toggle_cart_item
    public function removeCartItem(int $userId, int $assetId): bool
    {
        $stmt = $this->db->prepare("CALL sp_toggle_cart_item(:user_id, :asset_id, 'remove')");
        return $stmt->execute([
            ':user_id'  => $userId,
            ':asset_id' => $assetId
        ]);
    }

    // 4. Menambahkan item ke keranjang menggunakan Stored Procedure sp_toggle_cart_item
    public function addToCart(int $userId, int $assetId): bool
    {
        $stmt = $this->db->prepare("CALL sp_toggle_cart_item(:user_id, :asset_id, 'add')");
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
