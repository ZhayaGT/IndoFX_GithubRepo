<?php

namespace IndoFX\Models;

use IndoFX\Core\Database;
use PDO;

class Admin
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getSidebarBadges(): array
    {
        $pendingAssets = (int) $this->db->query("
            SELECT COUNT(*) FROM assets
            WHERE deleted_at IS NULL AND LOWER(status::text) IN ('pending', 'pending review')
        ")->fetchColumn();

        $pendingSellers = 0;
        try {
            $pendingSellers = (int) $this->db->query("
                SELECT COUNT(*) FROM seller_profiles
                WHERE LOWER(COALESCE(status, 'pending')) = 'pending'
            ")->fetchColumn();
        } catch (\Throwable $e) {
            $pendingSellers = 0;
        }

        $pendingPayouts = 0;
        try {
            $pendingPayouts = (int) $this->db->query("
                SELECT COUNT(*) FROM payout_requests
                WHERE LOWER(status::text) IN ('pending', 'menunggu')
            ")->fetchColumn();
        } catch (\Throwable $e) {
            $pendingPayouts = 0;
        }

        return [
            'pending_assets'  => $pendingAssets,
            'pending_sellers' => $pendingSellers,
            'pending_payouts' => $pendingPayouts,
        ];
    }

    public function getCommissionPercent(): float
    {
        $fallback = (float) ($_ENV['PLATFORM_COMMISSION_PERCENT'] ?? getenv('PLATFORM_COMMISSION_PERCENT') ?: 15);
        try {
            $stmt = $this->db->query("SELECT setting_value FROM platform_settings WHERE setting_key = 'commission_percent' LIMIT 1");
            $val  = $stmt ? $stmt->fetchColumn() : false;
            if ($val !== false && is_numeric($val)) {
                return max(0.0, min(100.0, (float) $val));
            }
        } catch (\Throwable $e) {
        }
        return max(0.0, min(100.0, $fallback));
    }

    public function getDashboardStats(): array
    {
        $totalUsers  = (int) $this->db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $sellerCount = (int) $this->db->query("SELECT COUNT(*) FROM users WHERE LOWER(role::text) = 'seller'")->fetchColumn();
        $buyerCount  = (int) $this->db->query("SELECT COUNT(*) FROM users WHERE LOWER(role::text) = 'buyer'")->fetchColumn();

        $pendingModeration = (int) $this->db->query("
            SELECT COUNT(*) FROM assets
            WHERE deleted_at IS NULL AND LOWER(status::text) IN ('pending', 'pending review')
        ")->fetchColumn();

        $publishedAssets = (int) $this->db->query("
            SELECT COUNT(*) FROM assets
            WHERE deleted_at IS NULL AND LOWER(status::text) IN ('published', 'approved', 'disetujui')
        ")->fetchColumn();

        $totalRevenue = 0.0;
        try {
            $totalRevenue = (float) $this->db->query("
                SELECT COALESCE(SUM(amount), 0)
                FROM transactions
                WHERE LOWER(status::text) IN ('settlement', 'capture', 'success')
            ")->fetchColumn();
        } catch (\Throwable $e) {
            error_log('Dashboard Stats Revenue Error: ' . $e->getMessage());
        }

        return [
            'total_users'        => $totalUsers,
            'seller_count'       => $sellerCount,
            'buyer_count'        => $buyerCount,
            'pending_moderation' => $pendingModeration,
            'published_assets'   => $publishedAssets,
            'total_revenue'      => $totalRevenue,
        ];
    }

    public function getModerationQueue(array $filters = [], int $limit = 5, int $offset = 0): array
    {
        $where  = ["a.deleted_at IS NULL"];
        $params = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $where[]      = "(a.title ILIKE :q OR COALESCE(sp.store_name, up.name, '') ILIKE :q)";
            $params[':q'] = '%' . $search . '%';
        }

        $status = trim((string) ($filters['status'] ?? 'all'));
        if ($status !== '' && $status !== 'all') {
            if ($status === 'Pending Review') {
                $where[] = "LOWER(a.status::text) IN ('pending', 'pending review')";
            } elseif ($status === 'Published') {
                $where[] = "LOWER(a.status::text) IN ('published', 'approved', 'disetujui')";
            } elseif ($status === 'Ditolak') {
                $where[] = "LOWER(a.status::text) IN ('rejected', 'ditolak')";
            }
        }

        $categoryId = (int) ($filters['category_id'] ?? 0);
        if ($categoryId > 0) {
            $where[]           = "a.category_id = :cat_id";
            $params[':cat_id'] = $categoryId;
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM assets a
            LEFT JOIN seller_profiles sp ON a.seller_id = sp.user_id
            LEFT JOIN user_profiles up ON a.seller_id = up.user_id
            WHERE {$whereSql}
        ");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "
            SELECT
                a.id,
                a.public_id,
                a.slug,
                a.title,
                a.price,
                a.render_pipeline,
                a.unity_version,
                a.status::text AS status,
                a.created_at,
                COALESCE(c.name, 'Umum') AS category_name,
                COALESCE(sp.store_name, up.name, 'Studio Kreator') AS studio_name,
                af.original_name AS file_original_name,
                af.file_size AS file_size_bytes
            FROM assets a
            LEFT JOIN categories c ON a.category_id = c.id
            LEFT JOIN seller_profiles sp ON a.seller_id = sp.user_id
            LEFT JOIN user_profiles up ON a.seller_id = up.user_id
            LEFT JOIN LATERAL (
                SELECT original_name, file_size
                FROM asset_files
                WHERE asset_id = a.id
                ORDER BY created_at DESC, id DESC
                LIMIT 1
            ) af ON TRUE
            WHERE {$whereSql}
            ORDER BY
                CASE WHEN LOWER(a.status::text) IN ('pending', 'pending review') THEN 0 ELSE 1 END ASC,
                a.created_at DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
        ];
    }

    public function getAssetForReview(int $assetId): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                a.*,
                a.status::text AS status,
                COALESCE(c.name, 'Umum') AS category_name,
                COALESCE(sp.store_name, up.name, 'Studio Kreator') AS studio_name,
                u.email AS seller_email
            FROM assets a
            LEFT JOIN categories c ON a.category_id = c.id
            LEFT JOIN users u ON a.seller_id = u.id
            LEFT JOIN seller_profiles sp ON a.seller_id = sp.user_id
            LEFT JOIN user_profiles up ON a.seller_id = up.user_id
            WHERE a.id = :id AND a.deleted_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([':id' => $assetId]);
        $asset = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$asset) {
            return null;
        }

        $stmtImgs = $this->db->prepare("
            SELECT id, image_path, sort_order
            FROM asset_images
            WHERE asset_id = :id
            ORDER BY sort_order ASC, id ASC
        ");
        $stmtImgs->execute([':id' => $assetId]);
        $asset['images'] = $stmtImgs->fetchAll(PDO::FETCH_ASSOC);

        $stmtFile = $this->db->prepare("
            SELECT *
            FROM asset_files
            WHERE asset_id = :id
            ORDER BY created_at DESC, id DESC
            LIMIT 1
        ");
        $stmtFile->execute([':id' => $assetId]);
        $asset['latest_file'] = $stmtFile->fetch(PDO::FETCH_ASSOC) ?: null;

        return $asset;
    }

    public function approveAsset(int $assetId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE assets
            SET status = 'published',
                reject_reason = NULL,
                updated_at = NOW()
            WHERE id = :id AND deleted_at IS NULL AND LOWER(status::text) IN ('pending', 'pending review')
        ");
        $stmt->execute([':id' => $assetId]);
        return $stmt->rowCount() > 0;
    }

    public function rejectAsset(int $assetId, string $reason): bool
    {
        $stmt = $this->db->prepare("
            UPDATE assets
            SET status = 'rejected',
                reject_reason = :reason,
                updated_at = NOW()
            WHERE id = :id AND deleted_at IS NULL AND LOWER(status::text) IN ('pending', 'pending review')
        ");
        $stmt->execute([
            ':id'     => $assetId,
            ':reason' => $reason,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function softDeleteAsset(int $assetId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE assets
            SET deleted_at = NOW(),
                updated_at = NOW()
            WHERE id = :id AND deleted_at IS NULL
        ");
        $stmt->execute([':id' => $assetId]);
        return $stmt->rowCount() > 0;
    }

    public function getAllCategoriesWithCounts(): array
    {
        $sql = "
            SELECT
                c.id,
                c.name,
                c.slug,
                COALESCE(c.icon, 'bi-tags') AS icon,
                COALESCE(c.description, '') AS description,
                COUNT(a.id) FILTER (
                    WHERE a.deleted_at IS NULL
                      AND LOWER(a.status::text) IN ('published', 'approved', 'disetujui')
                ) AS published_asset_count,
                COUNT(a.id) FILTER (WHERE a.deleted_at IS NULL) AS total_asset_count
            FROM categories c
            LEFT JOIN assets a ON a.category_id = c.id
            GROUP BY c.id, c.name, c.slug, c.icon, c.description
            ORDER BY c.id ASC
        ";
        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function categoryExists(string $name, string $slug, int $excludeId = 0): bool
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM categories
            WHERE (LOWER(name) = LOWER(:name) OR LOWER(slug) = LOWER(:slug))
              AND id != :exclude_id
        ");
        $stmt->execute([
            ':name'       => $name,
            ':slug'       => $slug,
            ':exclude_id' => $excludeId,
        ]);
        return ((int) $stmt->fetchColumn()) > 0;
    }

    public function createCategory(string $name, string $slug, string $icon, string $description): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO categories (name, slug, icon, description, created_at, updated_at)
            VALUES (:name, :slug, :icon, :description, NOW(), NOW())
        ");
        $stmt->execute([
            ':name'        => $name,
            ':slug'        => $slug,
            ':icon'        => $icon,
            ':description' => $description,
        ]);
    }

    public function updateCategory(int $id, string $name, string $slug, string $icon, string $description): void
    {
        $stmt = $this->db->prepare("
            UPDATE categories
            SET name = :name,
                slug = :slug,
                icon = :icon,
                description = :description,
                updated_at = NOW()
            WHERE id = :id
        ");
        $stmt->execute([
            ':id'          => $id,
            ':name'        => $name,
            ':slug'        => $slug,
            ':icon'        => $icon,
            ':description' => $description,
        ]);
    }

    public function deleteCategory(int $id): void
    {
        $stmtCount = $this->db->prepare("SELECT COUNT(*) FROM assets WHERE category_id = :id AND deleted_at IS NULL");
        $stmtCount->execute([':id' => $id]);
        if ((int) $stmtCount->fetchColumn() > 0) {
            throw new \RuntimeException('Kategori ini masih digunakan oleh aset yang terdaftar. Pindahkan aset ke kategori lain terlebih dahulu.');
        }

        $stmt = $this->db->prepare("DELETE FROM categories WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }

    // =========================================================================
    // PENGELOLAAN PENGGUNA PLATFORM (/admin/users)
    // =========================================================================

    public function getUserManagementStats(): array
    {
        $totalUsers = (int) $this->db->query("SELECT COUNT(*) FROM users")->fetchColumn();
        $sellers    = (int) $this->db->query("SELECT COUNT(*) FROM users WHERE LOWER(role::text) = 'seller'")->fetchColumn();
        $buyers     = (int) $this->db->query("SELECT COUNT(*) FROM users WHERE LOWER(role::text) = 'buyer'")->fetchColumn();
        $blocked    = (int) $this->db->query("SELECT COUNT(*) FROM users WHERE is_active IS FALSE")->fetchColumn();

        return [
            'total_users' => $totalUsers,
            'sellers'     => $sellers,
            'buyers'      => $buyers,
            'blocked'     => $blocked,
        ];
    }

    public function getPaginatedUsers(array $filters = [], int $limit = 5, int $offset = 0): array
    {
        $where  = ["1=1"];
        $params = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $where[]      = "(COALESCE(sp.store_name, up.name, u.email) ILIKE :q OR u.email ILIKE :q)";
            $params[':q'] = '%' . $search . '%';
        }

        $role = trim((string) ($filters['role'] ?? 'all'));
        if ($role !== '' && $role !== 'all') {
            if ($role === 'Penjual') {
                $where[] = "LOWER(u.role::text) = 'seller'";
            } elseif ($role === 'Pembeli') {
                $where[] = "LOWER(u.role::text) = 'buyer'";
            } elseif ($role === 'Admin') {
                $where[] = "LOWER(u.role::text) = 'admin'";
            }
        }

        $status = trim((string) ($filters['status'] ?? 'all'));
        if ($status !== '' && $status !== 'all') {
            if ($status === 'Aktif') {
                $where[] = "u.is_active IS NOT FALSE AND LOWER(COALESCE(sp.status, 'approved')) != 'pending'";
            } elseif ($status === 'Pending') {
                $where[] = "LOWER(COALESCE(sp.status, '')) = 'pending'";
            } elseif ($status === 'Diblokir') {
                $where[] = "u.is_active IS FALSE";
            }
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM users u
            LEFT JOIN user_profiles up ON u.id = up.user_id
            LEFT JOIN seller_profiles sp ON u.id = sp.user_id
            WHERE {$whereSql}
        ");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "
            SELECT
                u.id,
                u.email,
                u.role::text AS role,
                CASE
                    WHEN u.is_active IS FALSE THEN 'blocked'
                    WHEN LOWER(COALESCE(sp.status, '')) = 'pending' THEN 'pending'
                    ELSE 'active'
                END AS account_status,
                u.created_at,
                COALESCE(NULLIF(sp.store_name, ''), NULLIF(up.name, ''), split_part(u.email, '@', 1)) AS display_name,
                COALESCE(sp.status, '') AS seller_verification_status,
                COALESCE(ac.asset_count, 0) AS asset_count,
                COALESCE(sl.total_sales, 0) AS total_sales,
                COALESCE(tx.trx_count, 0) AS trx_count,
                COALESCE(tx.total_spent, 0) AS total_spent
            FROM users u
            LEFT JOIN user_profiles up ON u.id = up.user_id
            LEFT JOIN seller_profiles sp ON u.id = sp.user_id
            LEFT JOIN LATERAL (
                SELECT COUNT(*) AS asset_count
                FROM assets a
                WHERE a.seller_id = u.id AND a.deleted_at IS NULL
            ) ac ON TRUE
            LEFT JOIN LATERAL (
                SELECT COALESCE(SUM(td.price), 0) AS total_sales
                FROM transaction_details td
                INNER JOIN assets a2 ON td.asset_id = a2.id
                INNER JOIN transactions t2 ON td.transaction_id = t2.id
                WHERE a2.seller_id = u.id
                  AND LOWER(t2.status::text) IN ('settlement', 'capture', 'success')
            ) sl ON TRUE
            LEFT JOIN LATERAL (
                SELECT
                    COUNT(*) AS trx_count,
                    COALESCE(SUM(t.amount), 0) AS total_spent
                FROM transactions t
                WHERE t.buyer_id = u.id
                  AND LOWER(t.status::text) IN ('settlement', 'capture', 'success')
            ) tx ON TRUE
            WHERE {$whereSql}
            ORDER BY u.created_at DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
        ];
    }

    public function updateUserRoleAndStatus(int $userId, string $roleLabel, string $statusLabel): bool
    {
        $stmtCheck = $this->db->prepare("SELECT role::text AS role FROM users WHERE id = :id LIMIT 1");
        $stmtCheck->execute([':id' => $userId]);
        $currentRole = strtolower((string) $stmtCheck->fetchColumn());

        if ($currentRole === '' || $currentRole === 'admin') {
            throw new \RuntimeException('Akun Administrator root tidak dapat diubah peran atau statusnya.');
        }

        $dbRole   = ($roleLabel === 'Penjual') ? 'seller' : 'buyer';
        $isActive = ($statusLabel === 'Diblokir') ? false : true;

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare("
                UPDATE users
                SET role = :role,
                    is_active = :is_active,
                    remember_token = NULL,
                    updated_at = NOW()
                WHERE id = :id AND role <> 'admin'
                  AND (role = 'seller' OR :requested_role <> 'seller' OR EXISTS (
                      SELECT 1 FROM seller_profiles WHERE user_id = users.id AND status = 'approved'
                  ))
            ");
            $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':role', $dbRole);
            $stmt->bindValue(':requested_role', $dbRole);
            $stmt->bindValue(':is_active', $isActive, PDO::PARAM_BOOL);
            $stmt->execute();
            if ($stmt->rowCount() === 0) {
                throw new \RuntimeException('Akun tidak ditemukan atau pengajuan penjual belum disetujui.');
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    // =========================================================================
    // PENGAJUAN & VERIFIKASI PENJUAL (/admin/seller-requests)
    // =========================================================================

    public function getSellerRequestStats(): array
    {
        $sql = "
            SELECT
                COUNT(*) AS total_requests,
                COUNT(*) FILTER (WHERE LOWER(COALESCE(status, 'pending')) = 'pending') AS pending_count,
                COUNT(*) FILTER (WHERE LOWER(COALESCE(status, 'pending')) IN ('approved', 'active', 'diterima')) AS approved_count,
                COUNT(*) FILTER (WHERE LOWER(COALESCE(status, 'pending')) IN ('rejected', 'ditolak')) AS rejected_count
            FROM seller_profiles
        ";
        $row = $this->db->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total_requests' => (int) ($row['total_requests'] ?? 0),
            'pending_count'  => (int) ($row['pending_count'] ?? 0),
            'approved_count' => (int) ($row['approved_count'] ?? 0),
            'rejected_count' => (int) ($row['rejected_count'] ?? 0),
        ];
    }

    public function getPaginatedSellerRequests(array $filters = [], int $limit = 5, int $offset = 0): array
    {
        $where  = ["1=1"];
        $params = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $where[]      = "(COALESCE(sp.store_name, '') ILIKE :q OR COALESCE(up.name, '') ILIKE :q OR COALESCE(sp.contact_email, u.email) ILIKE :q)";
            $params[':q'] = '%' . $search . '%';
        }

        $status = trim((string) ($filters['status'] ?? 'all'));
        if ($status !== '' && $status !== 'all') {
            if ($status === 'Menunggu') {
                $where[] = "LOWER(COALESCE(sp.status, 'pending')) = 'pending'";
            } elseif ($status === 'Diterima' || $status === 'Aktif') {
                $where[] = "LOWER(COALESCE(sp.status, 'pending')) IN ('approved', 'active', 'diterima')";
            } elseif ($status === 'Ditolak') {
                $where[] = "LOWER(COALESCE(sp.status, 'pending')) IN ('rejected', 'ditolak')";
            }
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM seller_profiles sp
            INNER JOIN users u ON sp.user_id = u.id
            LEFT JOIN user_profiles up ON u.id = up.user_id
            WHERE {$whereSql}
        ");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "
            SELECT
                sp.*,
                COALESCE(sp.status, 'pending') AS verification_status,
                COALESCE(NULLIF(sp.contact_email, ''), u.email) AS email,
                u.created_at AS user_created_at,
                COALESCE(NULLIF(up.name, ''), NULLIF(sp.store_name, ''), split_part(u.email, '@', 1)) AS full_name,
                sp.address AS domicile_address
            FROM seller_profiles sp
            INNER JOIN users u ON sp.user_id = u.id
            LEFT JOIN user_profiles up ON u.id = up.user_id
            WHERE {$whereSql}
            ORDER BY
                CASE WHEN LOWER(COALESCE(sp.status, 'pending')) = 'pending' THEN 0 ELSE 1 END ASC,
                COALESCE(sp.created_at, u.created_at) DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
        ];
    }

    public function approveSellerRequest(int $userId, int $adminId): bool
    {
        $this->db->beginTransaction();
        try {
            $stmtSp = $this->db->prepare("
                UPDATE seller_profiles
                SET status = 'approved',
                    reject_reason = NULL,
                    reviewed_by = :admin_id,
                    reviewed_at = NOW(),
                    updated_at = NOW()
                WHERE user_id = :id
            ");
            $stmtSp->execute([
                ':id'       => $userId,
                ':admin_id' => $adminId,
            ]);

            if ($stmtSp->rowCount() === 0) {
                $this->db->rollBack();
                return false;
            }

            $stmtUser = $this->db->prepare("
                UPDATE users
                SET role = 'seller',
                    is_active = TRUE,
                    updated_at = NOW()
                WHERE id = :id AND LOWER(role::text) != 'admin'
            ");
            $stmtUser->execute([':id' => $userId]);

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function rejectSellerRequest(int $userId, string $reason, int $adminId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE seller_profiles
            SET status = 'rejected',
                reject_reason = :reason,
                reviewed_by = :admin_id,
                reviewed_at = NOW(),
                updated_at = NOW()
            WHERE user_id = :id
        ");
        $stmt->execute([
            ':id'       => $userId,
            ':reason'   => $reason,
            ':admin_id' => $adminId,
        ]);
        return $stmt->rowCount() > 0;
    }

    // =========================================================================
    // MONITORING TRANSAKSI & MIDTRANS GATEWAY (/admin/transactions)
    // =========================================================================

    public function getTransactionStats(float $commissionPercent): array
    {
        $rate = max(0.0, min(100.0, $commissionPercent)) / 100.0;

        $sql = "
            SELECT
                COALESCE(SUM(amount) FILTER (WHERE LOWER(status::text) IN ('settlement', 'capture', 'success')), 0) AS total_gross_settled,
                COUNT(*) FILTER (WHERE LOWER(status::text) IN ('settlement', 'capture', 'success')) AS success_count,
                COUNT(*) FILTER (WHERE LOWER(status::text) IN ('pending', 'menunggu')) AS pending_count,
                COUNT(*) FILTER (WHERE LOWER(status::text) IN ('expire', 'expired', 'cancel', 'cancelled', 'deny', 'failure', 'gagal')) AS failed_count
            FROM transactions
        ";
        $row = $this->db->query($sql)->fetch(PDO::FETCH_ASSOC) ?: [];
        $grossSettled = (float) ($row['total_gross_settled'] ?? 0);

        return [
            'platform_profit' => round($grossSettled * $rate),
            'success_count'   => (int) ($row['success_count'] ?? 0),
            'pending_count'   => (int) ($row['pending_count'] ?? 0),
            'failed_count'    => (int) ($row['failed_count'] ?? 0),
        ];
    }

    public function getPaginatedTransactions(array $filters = [], int $limit = 5, int $offset = 0): array
    {
        $where  = ["1=1"];
        $params = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $where[] = "(
                t.invoice_number ILIKE :q
                OR COALESCE(t.midtrans_transaction_id, '') ILIKE :q
                OR COALESCE(up_b.name, u_b.email, '') ILIKE :q
                OR COALESCE(u_b.email, '') ILIKE :q
                OR COALESCE(item_agg.asset_titles, '') ILIKE :q
                OR COALESCE(item_agg.seller_names, '') ILIKE :q
            )";
            $params[':q'] = '%' . $search . '%';
        }

        $status = trim((string) ($filters['status'] ?? 'all'));
        if ($status !== '' && $status !== 'all') {
            if ($status === 'Settlement') {
                $where[] = "LOWER(t.status::text) IN ('settlement', 'capture', 'success')";
            } elseif ($status === 'Pending') {
                $where[] = "LOWER(t.status::text) IN ('pending', 'menunggu')";
            } elseif ($status === 'Expire') {
                $where[] = "LOWER(t.status::text) IN ('expire', 'expired', 'cancel', 'cancelled', 'deny', 'failure', 'gagal')";
            }
        }

        $method = trim((string) ($filters['method'] ?? 'all'));
        if ($method !== '' && $method !== 'all') {
            if ($method === 'E-Wallet') {
                $where[] = "LOWER(COALESCE(t.payment_type, '')) ~ '(qris|gopay|shopeepay|dana|ovo|ewallet)'";
            } elseif ($method === 'Kartu Kredit') {
                $where[] = "LOWER(COALESCE(t.payment_type, '')) ~ '(credit_card|card|kartu)'";
            } elseif ($method === 'Transfer Bank') {
                $where[] = "LOWER(COALESCE(t.payment_type, '')) ~ '(bank_transfer|va|virtual|echannel|permata|bca|bni|bri|mandiri)'";
            }
        }

        $whereSql = implode(' AND ', $where);

        $baseFrom = "
            FROM transactions t
            LEFT JOIN users u_b ON t.buyer_id = u_b.id
            LEFT JOIN user_profiles up_b ON t.buyer_id = up_b.user_id
            LEFT JOIN LATERAL (
                SELECT
                    STRING_AGG(DISTINCT a.title, ', ') AS asset_titles,
                    STRING_AGG(DISTINCT COALESCE(NULLIF(sp.store_name, ''), NULLIF(up_s.name, ''), 'Studio Kreator'), ', ') AS seller_names,
                    COUNT(td.id) AS item_count
                FROM transaction_details td
                INNER JOIN assets a ON td.asset_id = a.id
                LEFT JOIN seller_profiles sp ON a.seller_id = sp.user_id
                LEFT JOIN user_profiles up_s ON a.seller_id = up_s.user_id
                WHERE td.transaction_id = t.id
            ) item_agg ON TRUE
        ";

        $countStmt = $this->db->prepare("SELECT COUNT(*) {$baseFrom} WHERE {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "
            SELECT
                t.id,
                t.public_id,
                t.invoice_number,
                t.amount,
                COALESCE(t.payment_type, 'qris') AS payment_type,
                t.status::text AS status,
                COALESCE(t.midtrans_transaction_id, '') AS midtrans_transaction_id,
                t.paid_at,
                t.created_at,
                COALESCE(NULLIF(up_b.name, ''), split_part(u_b.email, '@', 1), 'Pembeli') AS buyer_name,
                COALESCE(u_b.email, '-') AS buyer_email,
                COALESCE(item_agg.asset_titles, 'Paket Aset Digital') AS asset_titles,
                COALESCE(item_agg.seller_names, 'Studio Kreator') AS seller_names,
                COALESCE(item_agg.item_count, 1) AS item_count
            {$baseFrom}
            WHERE {$whereSql}
            ORDER BY t.created_at DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
        ];
    }

    // =========================================================================
    // VERIFIKASI PENARIKAN DANA / PAYOUT (/admin/payouts)
    // =========================================================================

    public function getPaginatedPayoutRequests(array $filters = [], int $limit = 10, int $offset = 0): array
    {
        $where  = ["1=1"];
        $params = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $where[]      = "(pr.withdrawal_code ILIKE :q OR COALESCE(sp.store_name, up.name, u.email) ILIKE :seller_query)";
            $params[':q'] = $params[':seller_query'] = '%' . $search . '%';
        }

        $status = trim((string) ($filters['status'] ?? 'all'));
        if ($status !== '' && $status !== 'all') {
            if ($status === 'Menunggu') {
                $where[] = "LOWER(pr.status) IN ('pending', 'menunggu')";
            } elseif ($status === 'Berhasil') {
                $where[] = "LOWER(pr.status) IN ('approved', 'success', 'berhasil')";
            } elseif ($status === 'Gagal') {
                $where[] = "LOWER(pr.status) IN ('rejected', 'failed', 'gagal')";
            }
        }

        $sortSql = ($filters['sort'] ?? 'newest') === 'oldest'
            ? "pr.created_at ASC"
            : "CASE WHEN LOWER(pr.status) IN ('pending', 'menunggu') THEN 0 ELSE 1 END ASC, pr.created_at DESC";

        $whereSql = implode(' AND ', $where);

        $countStmt = $this->db->prepare("
            SELECT COUNT(*)
            FROM payout_requests pr
            INNER JOIN users u ON pr.seller_id = u.id
            LEFT JOIN seller_profiles sp ON pr.seller_id = sp.user_id
            LEFT JOIN user_profiles up ON pr.seller_id = up.user_id
            WHERE {$whereSql}
        ");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $sql = "
            SELECT
                pr.*,
                COALESCE(NULLIF(sp.store_name, ''), NULLIF(up.name, ''), split_part(u.email, '@', 1)) AS seller_name
            FROM payout_requests pr
            INNER JOIN users u ON pr.seller_id = u.id
            LEFT JOIN seller_profiles sp ON pr.seller_id = sp.user_id
            LEFT JOIN user_profiles up ON pr.seller_id = up.user_id
            WHERE {$whereSql}
            ORDER BY {$sortSql}
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
        ];
    }

    public function getPayoutById(int $id): ?array
    {
        $stmt = $this->db->prepare("
            SELECT
                pr.*,
                COALESCE(NULLIF(sp.store_name, ''), NULLIF(up.name, ''), split_part(u.email, '@', 1)) AS seller_name
            FROM payout_requests pr
            INNER JOIN users u ON pr.seller_id = u.id
            LEFT JOIN seller_profiles sp ON pr.seller_id = sp.user_id
            LEFT JOIN user_profiles up ON pr.seller_id = up.user_id
            WHERE pr.id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function approvePayoutRequest(int $id, string $refNumber, string $proofPath, string $proofName, int $adminId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE payout_requests
            SET status = 'approved',
                ref_number = :ref,
                proof_file_path = :path,
                proof_file_name = :fname,
                reject_reason = NULL,
                reviewed_by = :admin_id,
                reviewed_at = NOW(),
                updated_at = NOW()
            WHERE id = :id AND LOWER(status) IN ('pending', 'menunggu')
        ");
        $stmt->execute([
            ':id'       => $id,
            ':ref'      => $refNumber,
            ':path'     => $proofPath,
            ':fname'    => $proofName,
            ':admin_id' => $adminId,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function rejectPayoutRequest(int $id, string $reason, int $adminId): bool
    {
        $stmt = $this->db->prepare("
            UPDATE payout_requests
            SET status = 'rejected',
                reject_reason = :reason,
                reviewed_by = :admin_id,
                reviewed_at = NOW(),
                updated_at = NOW()
            WHERE id = :id AND LOWER(status) IN ('pending', 'menunggu')
        ");
        $stmt->execute([
            ':id'       => $id,
            ':reason'   => $reason,
            ':admin_id' => $adminId,
        ]);
        return $stmt->rowCount() > 0;
    }

    // =========================================================================
    // PENGATURAN BIAYA LAYANAN & KOMISI (/admin/service-fees)
    // =========================================================================

    public function getPlatformFeeLogs(int $limit = 15): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT id, commission_percent, note, created_at
                FROM platform_fee_logs
                ORDER BY created_at DESC, id DESC
                LIMIT :limit
            ");
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function updatePlatformCommission(float $commissionPercent, string $note, int $adminId): void
    {
        $cleanPercent = round(max(0.0, min(100.0, $commissionPercent)), 2);
        $cleanNote    = trim($note) !== ''
            ? trim($note)
            : 'Pembaruan persentase komisi platform menjadi ' . $cleanPercent . '%.';

        $this->db->beginTransaction();
        try {
            $stmtSet = $this->db->prepare("
                INSERT INTO platform_settings (setting_key, setting_value, updated_by, updated_at)
                VALUES ('commission_percent', :val, :admin_id, NOW())
                ON CONFLICT (setting_key)
                DO UPDATE SET setting_value = EXCLUDED.setting_value,
                              updated_by = EXCLUDED.updated_by,
                              updated_at = NOW()
            ");
            $stmtSet->execute([
                ':val'      => (string) $cleanPercent,
                ':admin_id' => $adminId,
            ]);

            $stmtLog = $this->db->prepare("
                INSERT INTO platform_fee_logs (commission_percent, note, changed_by, created_at)
                VALUES (:comm, :note, :admin_id, NOW())
            ");
            $stmtLog->execute([
                ':comm'     => $cleanPercent,
                ':note'     => $cleanNote,
                ':admin_id' => $adminId,
            ]);

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
