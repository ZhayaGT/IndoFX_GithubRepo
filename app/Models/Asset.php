<?php

namespace IndoFX\Models;

use IndoFX\Core\Model;
use PDO;

class Asset extends Model
{
    // Halaman beranda
    // Mengambil 4 aset terbaru untuk section "Aset CG & VFX Terbaru"
    public function getLatestAssets($limit = 4)
    {
        $sql = "SELECT a.*,
                       (SELECT ai.image_path FROM asset_images ai WHERE ai.asset_id = a.id ORDER BY ai.sort_order ASC, ai.id ASC LIMIT 1) AS thumbnail,
                       COALESCE(s.store_name, p.name, 'Kreator IndoFX') AS seller_name,
                       u.public_id AS seller_public_id
                FROM assets a
                LEFT JOIN user_profiles p ON a.seller_id = p.user_id
                LEFT JOIN users u ON a.seller_id = u.id
                LEFT JOIN seller_profiles s ON a.seller_id = s.user_id
                WHERE LOWER(a.status) IN ('published', 'approved')
                  AND a.deleted_at IS NULL
                  AND (u.is_active IS NULL OR u.is_active = TRUE)
                ORDER BY a.created_at DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Mengambil 4 aset gratis untuk section "Aset Gratis Unggulan"
    public function getFreeAssets($limit = 4)
    {
        $sql = "SELECT a.*,
                       (SELECT ai.image_path
                        FROM asset_images ai
                        WHERE ai.asset_id = a.id
                        ORDER BY ai.sort_order ASC, ai.id ASC
                        LIMIT 1) AS thumbnail,
                       COALESCE(s.store_name, p.name, 'Kreator IndoFX') AS seller_name,
                       u.public_id AS seller_public_id
                FROM assets a
                LEFT JOIN user_profiles p ON a.seller_id = p.user_id
                LEFT JOIN users u ON a.seller_id = u.id
                LEFT JOIN seller_profiles s ON a.seller_id = s.user_id
                WHERE a.price = 0
                  AND LOWER(a.status) IN ('published', 'approved')
                  AND a.deleted_at IS NULL
                  AND (u.is_active IS NULL OR u.is_active = TRUE)
                ORDER BY a.created_at DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Halaman Explore
    // Mengambil daftar seluruh kategori langsung dari tabel categories
    public function getAvailableCategories(): array
    {
        $sql = "SELECT id, name, slug
                FROM categories
                WHERE slug IS NOT NULL AND TRIM(slug) <> ''
                ORDER BY name ASC";
        $stmt = $this->db->query($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    // Mengambil daftar versi Unity unik dari aset yang terpublikasi
    public function getAvailableUnityVersions(): array
    {
        $sql = "SELECT DISTINCT TRIM(a.unity_version) AS unity_version
                FROM assets a
                LEFT JOIN users u ON a.seller_id = u.id
                WHERE LOWER(a.status) IN ('published', 'approved')
                  AND a.deleted_at IS NULL
                  AND (u.is_active IS NULL OR u.is_active = TRUE)
                  AND a.unity_version IS NOT NULL
                  AND TRIM(a.unity_version) <> ''
                ORDER BY unity_version DESC";
        $stmt = $this->db->query($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
    }

    // Helper pembangun klausa WHERE agar getFilteredAssets & getTotalFilteredAssetsCount selalu sinkron
    private function buildFilterWhere(array $filters, array &$params): string
    {
        $where = " WHERE LOWER(a.status) IN ('published', 'approved')
                     AND a.deleted_at IS NULL
                     AND (u.is_active IS NULL OR u.is_active = TRUE)";

        // 1. Pencarian Kata Kunci (Berdasarkan title)
        if (!empty($filters['q'])) {
            $where .= " AND a.title ILIKE :q";
            $params[':q'] = '%' . $filters['q'] . '%';
        }

        // 2. Filter Kategori (Case-insensitive mencocokkan slug kategori, mis. VFX, Materials, shader, dll.)
        if (!empty($filters['category']) && is_array($filters['category'])) {
            $placeholders = [];
            foreach ($filters['category'] as $i => $cat) {
                $cleanCat = mb_strtolower(trim((string) $cat));
                if ($cleanCat === '') {
                    continue;
                }
                $key = ":cat_$i";
                $placeholders[] = $key;
                $params[$key] = $cleanCat;
            }
            if (!empty($placeholders)) {
                $where .= " AND LOWER(TRIM(c.slug)) IN (" . implode(',', $placeholders) . ")";
            }
        }

        // 3. Filter Harga
        if (isset($filters['is_free']) && $filters['is_free'] === '1') {
            $where .= " AND a.price = 0";
        } else {
            if (isset($filters['min_price']) && $filters['min_price'] !== '') {
                $where .= " AND a.price >= :min_price";
                $params[':min_price'] = (int) $filters['min_price'];
            }
            if (isset($filters['max_price']) && $filters['max_price'] !== '') {
                $where .= " AND a.price <= :max_price";
                $params[':max_price'] = (int) $filters['max_price'];
            }
        }

        // 4. Filter Render Pipeline
        if (!empty($filters['pipeline']) && is_array($filters['pipeline'])) {
            $pipelineConditions = [];
            foreach ($filters['pipeline'] as $i => $pipe) {
                $cleanPipe = trim((string) $pipe);
                if ($cleanPipe === '') {
                    continue;
                }
                $key = ":pipe_$i";
                $pipelineConditions[] = "a.render_pipeline ILIKE " . $key;
                $params[$key] = '%' . $cleanPipe . '%';
            }
            if (!empty($pipelineConditions)) {
                $pipelineConditions[] = "a.render_pipeline ILIKE '%Any%'";
                $where .= " AND (" . implode(' OR ', $pipelineConditions) . ")";
            }
        }

        // 5. Filter Unity Version (Mendukung nilai penuh dari DB seperti 'Unity 6', '2023.2', '2022.3 LTS')
        if (!empty($filters['unity_version']) && $filters['unity_version'] !== 'Semua Versi') {
            $where .= " AND TRIM(a.unity_version) ILIKE :unity_version";
            $params[':unity_version'] = '%' . trim((string) $filters['unity_version']) . '%';
        }

        return $where;
    }

    // Mengambil semua data aset, diurutkan dari yang terbaru untuk ditampilkan pada halaman explore
    public function getAllAssets()
    {
        $sql = "SELECT a.*,
                       (SELECT ai.image_path
                        FROM asset_images ai
                        WHERE ai.asset_id = a.id
                        ORDER BY ai.sort_order ASC, ai.id ASC
                        LIMIT 1) AS thumbnail,
                       COALESCE(s.store_name, p.name, 'Kreator IndoFX') AS seller_name,
                       u.public_id AS seller_public_id
                FROM assets a
                LEFT JOIN user_profiles p ON a.seller_id = p.user_id
                LEFT JOIN users u ON a.seller_id = u.id
                LEFT JOIN seller_profiles s ON a.seller_id = s.user_id
                WHERE LOWER(a.status) IN ('published', 'approved')
                  AND a.deleted_at IS NULL
                  AND (u.is_active IS NULL OR u.is_active = TRUE)
                ORDER BY a.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getFilteredAssets($filters = [])
    {
        $sql = "SELECT a.*,
                       c.name AS category_name,
                       c.slug AS category_slug,
                       (SELECT ai.image_path
                        FROM asset_images ai
                        WHERE ai.asset_id = a.id
                        ORDER BY ai.sort_order ASC, ai.id ASC
                        LIMIT 1) AS thumbnail,
                       COALESCE(s.store_name, p.name, 'Kreator IndoFX') AS seller_name,
                       u.public_id AS seller_public_id
                FROM assets a
                LEFT JOIN categories c ON a.category_id = c.id
                LEFT JOIN user_profiles p ON a.seller_id = p.user_id
                LEFT JOIN users u ON a.seller_id = u.id
                LEFT JOIN seller_profiles s ON a.seller_id = s.user_id";

        $params = [];
        $sql   .= $this->buildFilterWhere($filters, $params);

        // Urutkan (Sorting)
        $sort = $filters['sort'] ?? 'terbaru';
        if ($sort === 'harga_rendah') {
            $sql .= " ORDER BY a.price ASC, a.created_at DESC";
        } elseif ($sort === 'harga_tinggi') {
            $sql .= " ORDER BY a.price DESC, a.created_at DESC";
        } elseif ($sort === 'populer') {
            $sql .= " ORDER BY a.download_count DESC, a.created_at DESC";
        } else {
            $sql .= " ORDER BY a.created_at DESC";
        }

        if (isset($filters['limit']) && isset($filters['offset'])) {
            $sql .= " LIMIT :limit OFFSET :offset";
            $params[':limit']  = (int) $filters['limit'];
            $params[':offset'] = (int) $filters['offset'];
        }

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue($key, $value, $type);
        }

        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Menghitung total keseluruhan aset yang lolos filter
    public function getTotalFilteredAssetsCount($filters = [])
    {
        $sql = "SELECT COUNT(a.id) as total
                FROM assets a
                LEFT JOIN categories c ON a.category_id = c.id
                LEFT JOIN users u ON a.seller_id = u.id";

        $params = [];
        $sql   .= $this->buildFilterWhere($filters, $params);

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue($key, $value, $type);
        }

        $stmt->execute();
        $result = $stmt->fetch();
        return $result ? (int) $result['total'] : 0;
    }

    // Halaman Detail Aset
    // Mengambil satu aset beserta nama toko penjual dan kategori berdasarkan public_id (UUID)
    public function getAssetById($publicId, ?int $viewerUserId = null, string $viewerRole = '')
    {
        if (!is_string($publicId) || !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $publicId)) {
            return false;
        }

        $sql = "SELECT a.*,
                       COALESCE(s.store_name, p.name, 'Kreator IndoFX') AS seller_name,
                       u.public_id AS seller_public_id,
                       u.is_active AS seller_is_active,
                       c.name AS category_name,
                       c.slug AS category_slug
                FROM assets a
                LEFT JOIN users u ON a.seller_id = u.id
                LEFT JOIN user_profiles p ON a.seller_id = p.user_id
                LEFT JOIN seller_profiles s ON a.seller_id = s.user_id
                LEFT JOIN categories c ON a.category_id = c.id
                WHERE a.public_id = CAST(:public_id AS uuid)
                  AND a.deleted_at IS NULL
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':public_id', $publicId, PDO::PARAM_STR);
        $stmt->execute();
        $asset = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$asset) {
            return false;
        }

        $isPublished     = in_array(strtolower((string) $asset['status']), ['published', 'approved'], true);
        $isSellerActive  = !isset($asset['seller_is_active']) || filter_var($asset['seller_is_active'], FILTER_VALIDATE_BOOLEAN);
        $canPreviewDraft = ($viewerRole === 'admin') || ($viewerUserId !== null && (int) $asset['seller_id'] === $viewerUserId);

        if ((!$isPublished || !$isSellerActive) && !$canPreviewDraft) {
            return false;
        }

        return $asset;
    }

    // Mengambil semua path gambar untuk galeri berdasarkan ID aset
    public function getAssetGallery($assetId)
    {
        $sql = "SELECT image_path
                FROM asset_images
                WHERE asset_id = :asset_id
                ORDER BY sort_order ASC, id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':asset_id', $assetId, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    // Mengambil semua format/ekstensi file unik dari tabel asset_files
    public function getAssetFileFormats($assetId)
    {
        $sql = "SELECT DISTINCT extension
                FROM asset_files
                WHERE asset_id = :asset_id
                AND extension IS NOT NULL";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':asset_id', $assetId, PDO::PARAM_INT);
        $stmt->execute();

        $formats = [];
        while ($row = $stmt->fetch()) {
            $ext = trim($row['extension']);

            if (!empty($ext) && strpos($ext, '.') !== 0) {
                $ext = '.' . $ext;
            }

            if (!empty($ext)) {
                $formats[] = strtolower($ext);
            }
        }
        return $formats;
    }

    // Mengambil semua aset milik penjual tertentu untuk halaman Profil Publik
    public function getAssetsBySellerId($sellerId)
    {
        $sql = "SELECT
                    a.id,
                    a.public_id,
                    a.title,
                    a.price,
                    a.render_pipeline,
                    COALESCE(sp.store_name, up.name, 'Kreator IndoFX') AS seller_name,
                    (
                        SELECT ai.image_path
                        FROM asset_images ai
                        WHERE ai.asset_id = a.id
                        ORDER BY ai.sort_order ASC, ai.id ASC
                        LIMIT 1
                    ) AS thumbnail
                FROM assets a
                LEFT JOIN seller_profiles sp ON a.seller_id = sp.user_id
                LEFT JOIN user_profiles up ON a.seller_id = up.user_id
                WHERE a.seller_id = :seller_id
                  AND LOWER(a.status) IN ('published', 'approved')
                  AND a.deleted_at IS NULL
                ORDER BY a.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':seller_id', $sellerId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Mengambil data aset berdasarkan ID internal (angka / INT8)
    public function getAssetByInternalId($id)
    {
        $sql = "SELECT a.*,
                       u.public_id AS seller_public_id,
                       u.email AS seller_email,
                       u.is_active AS seller_is_active,
                       COALESCE(s.store_name, p.name, 'Kreator IndoFX') AS seller_name,
                       s.store_name,
                       s.payout_number AS seller_phone,
                       c.name AS category_name,
                       c.slug AS category_slug
                FROM assets a
                LEFT JOIN users u ON a.seller_id = u.id
                LEFT JOIN user_profiles p ON u.id = p.user_id
                LEFT JOIN seller_profiles s ON u.id = s.user_id
                LEFT JOIN categories c ON a.category_id = c.id
                WHERE a.id = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', (int) $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
