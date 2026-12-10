<?php

namespace IndoFX\Services;

class SupabaseStorage {
    private string $baseUrl;
    private string $serviceKey;

    public function __construct() {
        $this->baseUrl    = rtrim((string) ($_ENV['SUPABASE_URL'] ?? $_SERVER['SUPABASE_URL'] ?? getenv('SUPABASE_URL') ?: ''), '/');
        $this->serviceKey = (string) ($_ENV['SUPABASE_SERVICE_ROLE_KEY'] ?? $_SERVER['SUPABASE_SERVICE_ROLE_KEY'] ?? getenv('SUPABASE_SERVICE_ROLE_KEY') ?: '');

        if ($this->baseUrl === '' || $this->serviceKey === '') {
            throw new \RuntimeException('Konfigurasi SUPABASE_URL atau SUPABASE_SERVICE_ROLE_KEY belum diisi di .env');
        }
    }

    /**
     * Bersihkan leading slash serta prefix nama bucket jika tersimpan ganda
     */
    private function normalizeObjectPath(string $bucket, string $objectPath): string {
        $clean = ltrim(trim($objectPath), '/');
        return preg_replace('#^' . preg_quote($bucket, '#') . '/#', '', $clean) ?? $clean;
    }

    private function encodeObjectPath(string $objectPath): string {
        return implode('/', array_map('rawurlencode', explode('/', $objectPath)));
    }

    /**
     * Bangun URL publik untuk bucket Public (misal: asset-previews/{seller_id}/{asset_id}/img_xxx.webp)
     */
    public function getPublicUrl(string $bucket, string $objectPath): string {
        $cleanPath   = $this->normalizeObjectPath($bucket, $objectPath);
        $encodedPath = $this->encodeObjectPath($cleanPath);
        return "{$this->baseUrl}/storage/v1/object/public/{$bucket}/{$encodedPath}";
    }

    /**
     * Unggah file ke bucket Supabase Storage
     */
    public function upload(string $bucket, string $objectPath, string $tmpFilePath, string $mimeType = 'application/octet-stream'): bool {
        if (!is_file($tmpFilePath)) {
            throw new \RuntimeException('File sementara tidak ditemukan.');
        }

        $cleanPath   = $this->normalizeObjectPath($bucket, $objectPath);
        $encodedPath = $this->encodeObjectPath($cleanPath);
        $endpoint    = "{$this->baseUrl}/storage/v1/object/{$bucket}/{$encodedPath}";
        $fileContent = file_get_contents($tmpFilePath);

        if ($fileContent === false) {
            throw new \RuntimeException('Gagal membaca file sementara.');
        }

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $fileContent,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $this->serviceKey,
                'apikey: ' . $this->serviceKey,
                'Content-Type: ' . $mimeType,
                'x-upsert: true',
            ],
            CURLOPT_SSL_VERIFYPEER => ($_ENV['APP_ENV'] ?? 'local') === 'production',
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr !== '') {
            throw new \RuntimeException('cURL Error: ' . $curlErr);
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            throw new \RuntimeException("Supabase Storage upload gagal (HTTP {$httpCode}): {$response}");
        }

        return true;
    }

    /**
     * Alias kompatibilitas untuk pemanggilan uploadFile()
     */
    public function uploadFile(string $bucket, string $objectPath, string $tmpFilePath, string $mimeType = 'application/octet-stream'): bool {
        return $this->upload($bucket, $objectPath, $tmpFilePath, $mimeType);
    }

    /**
     * Hapus file dari bucket (untuk rollback jika query DB gagal)
     */
    public function delete(string $bucket, string $objectPath): bool {
        $cleanPath   = $this->normalizeObjectPath($bucket, $objectPath);
        $encodedPath = $this->encodeObjectPath($cleanPath);
        $endpoint    = "{$this->baseUrl}/storage/v1/object/{$bucket}/{$encodedPath}";

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => 'DELETE',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $this->serviceKey,
                'apikey: ' . $this->serviceKey,
            ],
            CURLOPT_SSL_VERIFYPEER => ($_ENV['APP_ENV'] ?? 'local') === 'production',
        ]);

        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $httpCode >= 200 && $httpCode < 300;
    }

    /**
     * Alias kompatibilitas untuk pemanggilan deleteFile()
     */
    public function deleteFile(string $bucket, string $objectPath): bool {
        return $this->delete($bucket, $objectPath);
    }

    /**
     * Buat URL sementara (Signed URL) untuk mengunduh file dari bucket Private
     */
    public function createSignedUrl(string $bucket, string $objectPath, int $expiresInSeconds = 120): ?string {
        $cleanPath   = $this->normalizeObjectPath($bucket, $objectPath);
        $encodedPath = $this->encodeObjectPath($cleanPath);
        $endpoint    = "{$this->baseUrl}/storage/v1/object/sign/{$bucket}/{$encodedPath}";

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode(['expiresIn' => $expiresInSeconds]),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $this->serviceKey,
                'apikey: ' . $this->serviceKey,
                'Content-Type: application/json',
            ],
            CURLOPT_SSL_VERIFYPEER => ($_ENV['APP_ENV'] ?? 'local') === 'production',
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($curlErr !== '') {
            error_log("[SupabaseStorage::createSignedUrl] cURL Error: {$curlErr}");
            return null;
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            error_log("[SupabaseStorage::createSignedUrl] HTTP {$httpCode} ({$bucket}/{$cleanPath}): {$response}");
            return null;
        }

        $data = json_decode((string) $response, true);
        if (empty($data['signedURL'])) {
            error_log("[SupabaseStorage::createSignedUrl] Respons tanpa signedURL: {$response}");
            return null;
        }

        $signedPath = $data['signedURL'];
        return str_starts_with($signedPath, '/storage/v1')
            ? $this->baseUrl . $signedPath
            : $this->baseUrl . '/storage/v1' . $signedPath;
    }
}