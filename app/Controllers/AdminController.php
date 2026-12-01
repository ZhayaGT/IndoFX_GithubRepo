    public function downloadSellerSample() {
        if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
            http_response_code(403);
            die('Akses ditolak.');
        }

        $targetUserId = (int) ($_GET['user_id'] ?? 0);
        if ($targetUserId <= 0) {
            http_response_code(400);
            die('ID pengguna tidak valid.');
        }

        $db = \IndoFX\Core\Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT sample_asset_path FROM seller_profiles WHERE user_id = :id LIMIT 1");
        $stmt->execute([':id' => $targetUserId]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$row || empty($row['sample_asset_path'])) {
            http_response_code(404);
            die('File contoh aset tidak ditemukan.');
        }

        $path = (string) $row['sample_asset_path'];

        // Kompatibilitas untuk file lokal lama (/uploads/...)
        if (str_starts_with($path, '/uploads/') || str_starts_with($path, 'http')) {
            header('Location: ' . $path);
            exit;
        }

        $path = ltrim($path, '/');
        if (!str_starts_with($path, 'Files/')) {
            $path = 'Files/' . $path;
        }

        try {
            $storage   = new SupabaseStorage();
            $signedUrl = $storage->createSignedUrl('game-assets', $path, 120);
        } catch (\Exception $e) {
            error_log('Admin Sample Download Error: ' . $e->getMessage());
            $signedUrl = null;
        }

        if (!$signedUrl) {
            http_response_code(500);
            die('Gagal membuat tautan unduhan dari Supabase Storage.');
        }

        header('Location: ' . $signedUrl);
        exit;
    }