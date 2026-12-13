<?php

namespace IndoFX\Models;

use IndoFX\Core\Model;
use PDO;

class Asset extends Model
{
    // Halaman beranda - Menggunakan Database View v_catalog_assets
    public function getLatestAssets($limit = 4)
    {
        $sql = "SELECT *
                FROM v_catalog_assets
                ORDER BY created_at DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Mengambil 4 aset gratis dari View v_catalog_assets
    public function getFreeAssets($limit = 4)
    {
        $sql = "SELECT *
                FROM v_catalog_assets
                WHERE price = 0
                ORDER BY created_at DESC
                LIMIT :limit";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    // Halaman Explore
    public function getAvailableCategories(): array
    {
        $sql = "SELECT id, name, slug
                FROM categories
                WHERE slug IS NOT NULL AND TRIM(slug) <> ''
                ORDER BY name ASC";
        $stmt = $this->db->query($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    }

    public function getAvailableUnityVersions(): array
    {
        $sql = "SELECT DISTINCT TRIM(unity_version) AS unity_version
                FROM v_catalog_assets
                WHERE unity_version IS NOT NULL
                  AND TRIM(unity_version) <> ''
                ORDER BY unity_version DESC";
        $stmt = $this->db->query($sql);
        return $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];
    }

    // Helper pembangun klausa WHERE pada View v_catalog_assets + Full-Text Search (FTS)
    private function buildFilterWhere(array $filters, array &$params): string
    {
        $where = " WHERE 1=1";

        // 1. Pencarian Kata Kunci menggunakan PostgreSQL Full-Text Search (FTS) + ILIKE parsial
        if (!empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $where .= " AND (
                to_tsvector('simple', COALESCE(title, '') || ' ' || COALESCE(description, '')) @@ plainto_tsquery('simple', :q_fts)
                OR title ILIKE :q_like
            )";
            $params[':q_fts']  = $q;
            $params[':q_like'] = '%' . $q . '%';
        }

        // 2. Filter Kategori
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
                $where .= " AND LOWER(TRIM(category_slug)) IN (" . implode(',', $placeholders) . ")";
            }
        }

        // 3. Filter Harga
        if (isset($filters['is_free']) && $filters['is_free'] === '1') {
            $where .= " AND price = 0";
        } else {
            if (isset($filters['min_price']) && $filters['min_price'] !== '') {
                $where .= " AND price >= :min_price";
                $params[':min_price'] = (int) $filters['min_price'];
            }
            if (isset($filters['max_price']) && $filters['max_price'] !== '') {
                $where .= " AND price <= :max_price";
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
                $pipelineConditions[] = "render_pipeline ILIKE " . $key;
                $params[$key] = '%' . $cleanPipe . '%';
            }
            if (!empty($pipelineConditions)) {
                $pipelineConditions[] = "render_pipeline ILIKE '%Any%'";
                $where .= " AND (" . implode(' OR ', $pipelineConditions) . ")";
            }
        }

        // 5. Filter Unity Version
        if (!empty($filters['unity_version']) && $filters['unity_version'] !== 'Semua Versi') {
            $where .= " AND TRIM(unity_version) ILIKE :unity_version";
            $params[':unity_version'] = '%' . trim((string) $filters['unity_version']) . '%';
        }

        return $where;
    }

    public function getAllAssets()
    {
        $sql = "SELECT * FROM v_catalog_assets ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function getFilteredAssets($filters = [])
    {
        $params   = [];
        $whereSql = $this->buildFilterWhere($filters, $params);

        $rankSelect = !empty($filters['q'])
            ? ", ts_rank(to_tsvector('simple', COALESCE(title, '') || ' ' || COALESCE(description, '')), plainto_tsquery('simple', :q_fts)) AS search_rank"
            : ", 0 AS search_rank";

        $sql = "SELECT * {$rankSelect} FROM v_catalog_assets" . $whereSql;

        $sort = $filters['sort'] ?? 'terbaru';
        if (!empty($filters['q']) && $sort === 'terbaru') {
            $sql .= " ORDER BY search_rank DESC, created_at DESC";
        } elseif ($sort === 'harga_rendah') {
            $sql .= " ORDER BY price ASC, created_at DESC";
        } elseif ($sort === 'harga_tinggi') {
            $sql .= " ORDER BY price DESC, created_at DESC";
        } elseif ($sort === 'populer') {
            $sql .= " ORDER BY download_count DESC, created_at DESC";
        } else {
            $sql .= " ORDER BY created_at DESC";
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

    public function getTotalFilteredAssetsCount($filters = [])
    {
        $params = [];
        $sql    = "SELECT COUNT(id) as total FROM v_catalog_assets" . $this->buildFilterWhere($filters, $params);

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $type = is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue($key, $value, $type);
        }

        $stmt->execute();
        $result = $stmt->fetch();
        return $result ? (int) $result['total'] : 0;
    }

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

    // Mengambil semua aset milik penjual dari View v_catalog_assets
    public function getAssetsBySellerId($sellerId)
    {
        $sql = "SELECT id, public_id, title, price, render_pipeline, seller_name, thumbnail
                FROM v_catalog_assets
                WHERE seller_id = :seller_id
                ORDER BY created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':seller_id', $sellerId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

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
