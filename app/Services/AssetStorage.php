<?php

namespace IndoFX\Services;

class AssetStorage
{
    private ?SupabaseStorage $supabase;

    public function __construct()
    {
        $url = $_ENV['SUPABASE_URL'] ?? $_SERVER['SUPABASE_URL'] ?? getenv('SUPABASE_URL');
        $key = $_ENV['SUPABASE_SERVICE_ROLE_KEY'] ?? $_SERVER['SUPABASE_SERVICE_ROLE_KEY'] ?? getenv('SUPABASE_SERVICE_ROLE_KEY');
        $this->supabase = $url && $key ? new SupabaseStorage() : null;
    }

    public function storedPath(string $bucket, string $objectPath): string
    {
        if ($this->supabase !== null) {
            return $objectPath;
        }
        if ($bucket === 'game-assets' && str_starts_with($objectPath, 'payout-proofs/')) {
            return 'storage/uploads/payout-proofs/' . basename($objectPath);
        }
        $folder = $bucket === 'asset-previews' ? 'asset_previews'
            : (preg_match('~^/?(?:Files/seller_samples|seller-samples|uploads/seller_samples)/~', $objectPath) ? 'seller_samples' : 'asset_files');
        return '/uploads/' . $folder . '/' . basename($objectPath);
    }

    private function localFile(string $bucket, string $objectPath): string
    {
        $path = $this->storedPath($bucket, $objectPath);
        return BASE_PATH . (str_starts_with($path, 'storage/') ? '/' : '/public') . $path;
    }

    public function upload(string $bucket, string $objectPath, string $tmpFilePath, string $mimeType = 'application/octet-stream'): bool
    {
        if (!is_file($tmpFilePath)) {
            throw new \RuntimeException('File sementara tidak ditemukan.');
        }

        if ($this->supabase === null) {
            $destination = $this->localFile($bucket, $objectPath);
            $directory = dirname($destination);
            if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
                throw new \RuntimeException('Direktori unggahan tidak dapat dibuat.');
            }
            // Konversi WebP menghasilkan file sementara yang bukan unggahan HTTP langsung.
            $saved = $bucket === 'asset-previews'
                ? copy($tmpFilePath, $destination)
                : move_uploaded_file($tmpFilePath, $destination);
            if (!$saved) {
                throw new \RuntimeException('Berkas unggahan gagal disimpan.');
            }
            return true;
        }

        return $this->supabase->upload($bucket, $objectPath, $tmpFilePath, $mimeType);
    }

    public function delete(string $bucket, string $objectPath): bool
    {
        if (str_starts_with($objectPath, '/uploads/')) {
            $file = BASE_PATH . '/public' . $objectPath;
            if (!preg_match('~^/uploads/(?:asset_previews|seller_samples)/[A-Za-z0-9_.-]+$~D', $objectPath)
                || in_array(basename($file), ['.', '..'], true)) {
                return false;
            }
            return !is_file($file) || unlink($file);
        }
        if ($this->supabase === null) {
            $file = $this->localFile($bucket, $objectPath);
            return !is_file($file) || unlink($file);
        }
        return $this->supabase->delete($bucket, $objectPath);
    }

    public function createSignedUrl(string $bucket, string $objectPath, int $expiresInSeconds = 120): ?string
    {
        return $this->supabase?->createSignedUrl($bucket, $objectPath, $expiresInSeconds);
    }
}
