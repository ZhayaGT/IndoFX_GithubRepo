<?php

namespace IndoFX\Services;

class SupabaseStorage
{
    private string $baseUrl;
    private string $serviceKey;

    public function __construct()
    {
        $this->baseUrl    = rtrim((string) ($_ENV['SUPABASE_URL'] ?? $_SERVER['SUPABASE_URL'] ?? getenv('SUPABASE_URL') ?: ''), '/');
        $this->serviceKey = (string) ($_ENV['SUPABASE_SERVICE_ROLE_KEY'] ?? $_SERVER['SUPABASE_SERVICE_ROLE_KEY'] ?? getenv('SUPABASE_SERVICE_ROLE_KEY') ?: '');


    }

    private function usesLocalStorage(): bool
    {
        return $this->baseUrl === '' || $this->serviceKey === '';
    }

    public function storedPath(string $bucket, string $objectPath): string
    {
        if (!$this->usesLocalStorage()) {
            return $bucket === 'asset-previews'
                ? $this->baseUrl . '/storage/v1/object/public/' . $bucket . '/' . ltrim($objectPath, '/')
                : $objectPath;
        }
        if ($bucket === 'game-assets' && str_starts_with($objectPath, 'payout-proofs/')) {
            return 'storage/uploads/payout-proofs/' . basename($objectPath);
        }
        $folder = $bucket === 'asset-previews' ? 'asset_previews'
            : (str_starts_with($objectPath, 'Files/seller_samples/') ? 'seller_samples' : 'asset_files');
        return '/uploads/' . $folder . '/' . basename($objectPath);
    }

    private function localFile(string $bucket, string $objectPath): string
    {
        $path = $this->storedPath($bucket, $objectPath);
        return BASE_PATH . (str_starts_with($path, 'storage/') ? '/' : '/public') . $path;
    }

    /**
     * Unggah file ke bucket Supabase Storage
     */
    public function upload(string $bucket, string $objectPath, string $tmpFilePath, string $mimeType = 'application/octet-stream'): bool
    {
        if ($this->usesLocalStorage()) {
            $destination = $this->localFile($bucket, $objectPath);
            if (!is_dir(dirname($destination)) && !mkdir(dirname($destination), 0775, true)) {
                throw new \RuntimeException('Direktori unggahan tidak dapat dibuat.');
            }
            if (!move_uploaded_file($tmpFilePath, $destination)) {
                throw new \RuntimeException('Berkas unggahan gagal disimpan.');
            }
            return true;
        }
        $objectPath  = ltrim($objectPath, '/');
        $endpoint    = "{$this->baseUrl}/storage/v1/object/{$bucket}/{$objectPath}";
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
            CURLOPT_SSL_VERIFYPEER => true,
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
     * Hapus file dari bucket (untuk rollback jika query DB gagal)
     */
    public function delete(string $bucket, string $objectPath): bool
    {
        if ($this->usesLocalStorage()) {
            $file = $this->localFile($bucket, $objectPath);
            return !is_file($file) || unlink($file);
        }
        $objectPath = ltrim($objectPath, '/');
        $endpoint   = "{$this->baseUrl}/storage/v1/object/{$bucket}/{$objectPath}";

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => 'DELETE',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $this->serviceKey,
                'apikey: ' . $this->serviceKey,
            ],
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return $httpCode >= 200 && $httpCode < 300;
    }

    /**
     * Buat URL sementara (Signed URL) untuk mengunduh file dari bucket Private
     */
    public function createSignedUrl(string $bucket, string $objectPath, int $expiresInSeconds = 120): ?string
    {
        if ($this->usesLocalStorage()) {
            return null;
        }
        $objectPath = ltrim($objectPath, '/');
        $endpoint   = "{$this->baseUrl}/storage/v1/object/sign/{$bucket}/{$objectPath}";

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
            CURLOPT_SSL_VERIFYPEER => true,
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode < 200 || $httpCode >= 300) {
            return null;
        }

        $data = json_decode((string) $response, true);
        if (empty($data['signedURL'])) {
            return null;
        }

        $signedPath = $data['signedURL'];
        return str_starts_with($signedPath, '/storage/v1')
            ? $this->baseUrl . $signedPath
            : $this->baseUrl . '/storage/v1' . $signedPath;
    }
}
