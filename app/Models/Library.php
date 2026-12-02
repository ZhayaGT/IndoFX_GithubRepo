<?php

namespace IndoFX\Models;

use IndoFX\Core\Model;
use PDO;

class Library extends Model
{
    // 1. Ambil semua aset di Library milik user (pakai EXISTS agar tidak pernah duplikat baris)
    public function getUserLibrary(int $userId): array
    {
        $sql = "SELECT
                    e.id AS entitlement_id,
                    e.asset_id,
                    e.source,
                    e.granted_at,
                    a.public_id AS asset_public_id,
                    a.title,
                    a.price,
                    a.render_pipeline,
                    a.unity_version,
                    c.name AS category_name,
                    COALESCE(sp.store_name, up.name, 'Kreator IndoFX') AS creator_name,
                    (
                        SELECT ai.image_path
                        FROM asset_images ai
                        WHERE ai.asset_id = a.id
                        ORDER BY ai.sort_order ASC, ai.id ASC
                        LIMIT 1
                    ) AS thumbnail,
                    EXISTS (
                        SELECT 1 FROM reviews r
                        WHERE r.asset_id = a.id AND r.user_id = e.user_id
                    ) AS is_reviewed
                FROM entitlements e
                INNER JOIN assets a ON e.asset_id = a.id
                LEFT JOIN categories c ON a.category_id = c.id
                LEFT JOIN seller_profiles sp ON a.seller_id = sp.user_id
                LEFT JOIN user_profiles up ON a.seller_id = up.user_id
                WHERE e.user_id = :user_id
                ORDER BY e.granted_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 2. Cek kepemilikan & ambil detail lengkap aset untuk halaman detail-library.php
    public function getOwnedAssetDetail(int $userId, int $assetId)
    {
        $sql = "SELECT
                    e.id AS entitlement_id,
                    e.transaction_id,
                    e.source,
                    e.granted_at,
                    a.id,
                    a.public_id,
                    a.title,
                    a.description,
                    a.how_to_use,
                    a.price,
                    a.render_pipeline,
                    a.unity_version,
                    a.lisensi,
                    c.name AS category_name,
                    u.public_id AS seller_public_id,
                    COALESCE(sp.store_name, up.name, 'Kreator IndoFX') AS creator_name
                FROM entitlements e
                INNER JOIN assets a ON e.asset_id = a.id
                LEFT JOIN categories c ON a.category_id = c.id
                LEFT JOIN users u ON a.seller_id = u.id
                LEFT JOIN seller_profiles sp ON a.seller_id = sp.user_id
                LEFT JOIN user_profiles up ON a.seller_id = up.user_id
                WHERE e.user_id = :user_id AND a.id = :asset_id
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':asset_id', $assetId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // 3. Ambil galeri gambar aset
    public function getAssetImages(int $assetId): array
    {
        $sql = "SELECT image_path FROM asset_images WHERE asset_id = :asset_id ORDER BY sort_order ASC, id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':asset_id', $assetId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    // 4. Ambil daftar versi file aset (paling baru di urutan pertama)
    public function getAssetFiles(int $assetId): array
    {
        $sql = "SELECT id, file_path, original_name, extension, file_size, version, changelog, created_at
                FROM asset_files
                WHERE asset_id = :asset_id
                ORDER BY created_at DESC, id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':asset_id', $assetId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 5. Ambil semua ulasan publik khusus dari role buyer
    public function getAssetReviews(int $assetId): array
    {
        $sql = "SELECT r.*, COALESCE(p.name, 'Pengguna IndoFX') AS user_name
                FROM reviews r
                INNER JOIN users u ON r.user_id = u.id
                LEFT JOIN user_profiles p ON r.user_id = p.user_id
                WHERE r.asset_id = :asset_id
                  AND u.role = 'buyer'
                ORDER BY r.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':asset_id', $assetId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // 6. Cek apakah user sudah pernah mengulas aset ini
    public function hasUserReviewed(int $userId, int $assetId): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM reviews WHERE user_id = :user_id AND asset_id = :asset_id LIMIT 1");
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':asset_id', $assetId, PDO::PARAM_INT);
        $stmt->execute();
        return (bool) $stmt->fetchColumn();
    }

    // 7. Berikan hak akses aset (klaim gratis atau pembelian)
    public function grantEntitlement(int $userId, int $assetId, string $source = 'free', ?int $transactionId = null): bool
    {
        $sql = "INSERT INTO entitlements (public_id, user_id, asset_id, transaction_id, source, granted_at, created_at, updated_at)
                VALUES (gen_random_uuid(), :user_id, :asset_id, :transaction_id, :source, NOW(), NOW(), NOW())
                ON CONFLICT (user_id, asset_id) DO NOTHING";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':user_id'        => $userId,
            ':asset_id'       => $assetId,
            ':transaction_id' => $transactionId,
            ':source'         => $source
        ]);
    }

    // 8. Otomatis masukkan item transaksi yang BENAR-BENAR LUNAS ke entitlements
    public function grantFromInvoice(string $invoiceNumber): bool
    {
        $sql = "INSERT INTO entitlements (public_id, user_id, asset_id, transaction_id, source, granted_at, created_at, updated_at)
                SELECT gen_random_uuid(), t.buyer_id, td.asset_id, t.id, 'purchase', NOW(), NOW(), NOW()
                FROM transactions t
                INNER JOIN transaction_details td ON td.transaction_id = t.id
                WHERE t.invoice_number = :invoice_number
                  AND LOWER(t.status) IN ('settlement', 'capture')
                ON CONFLICT (user_id, asset_id) DO NOTHING";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([':invoice_number' => $invoiceNumber]);
    }

    // 9. Simpan ulasan pembeli ke tabel reviews
    public function createReview(int $userId, int $assetId, int $rating, string $title, string $comment): bool
    {
        $sql = "INSERT INTO reviews (public_id, user_id, asset_id, rating, title, comment, created_at, updated_at)
                VALUES (gen_random_uuid(), :user_id, :asset_id, :rating, :title, :comment, NOW(), NOW())";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':user_id'  => $userId,
            ':asset_id' => $assetId,
            ':rating'   => max(1, min(5, $rating)),
            ':title'    => $title !== '' ? $title : null,
            ':comment'  => $comment
        ]);
    }

    // 10. Catat unduhan ke download_logs dan tambah download_count di assets
    public function recordDownload(int $entitlementId, int $assetId, string $ipAddress): void
    {
        $sqlLog = "INSERT INTO download_logs (public_id, entitlement_id, ip_address, downloaded_at)
                   VALUES (gen_random_uuid(), :entitlement_id, :ip_address, NOW())";
        $this->db->prepare($sqlLog)->execute([
            ':entitlement_id' => $entitlementId,
            ':ip_address'     => $ipAddress
        ]);

        $sqlCount = "UPDATE assets SET download_count = COALESCE(download_count, 0) + 1 WHERE id = :asset_id";
        $this->db->prepare($sqlCount)->execute([':asset_id' => $assetId]);
    }
}
