<?php

declare(strict_types=1);

// Kumpulan fungsi helper untuk format data

if (!function_exists('format_rupiah')) {
    // Format harga aset menjadi teks rupiah.
    // Harga 0 tampil sebagai "Gratis".
    function format_rupiah(int|float $price): string
    {
        return $price === 0 || $price === 0.0 ? 'Gratis' : 'Rp' . number_format($price, 0, ',', '.');
    }
}

if (!function_exists('formatRupiah')) {
    // Alias camelCase untuk format Rupiah
    function formatRupiah(int|float $amount): string
    {
        return format_rupiah($amount);
    }
}

if (!function_exists('pipeline_badge_class')) {
    // Kelas warna tag untuk render pipeline.
    function pipeline_badge_class(string $pipeline): string
    {
        $classes = [
            'URP'      => 'badge-pipeline badge-urp',
            'HDRP'     => 'badge-pipeline badge-hdrp',
            'Built-in' => 'badge-pipeline badge-builtin',
            'Built-In' => 'badge-pipeline badge-builtin',
        ];

        return $classes[$pipeline] ?? 'badge-pipeline';
    }
}

if (!function_exists('asset_image_url')) {
    function asset_image_url(?string $path, bool $transform = false, int $width = 480, int $quality = 75): array
    {
        $cleanPath = trim((string) $path);
        if ($cleanPath === '') {
            $placeholder = 'https://via.placeholder.com/480x300/2C3A47/FFFFFF?text=Gambar+Kosong';
            return ['src' => $placeholder, 'fallback' => $placeholder];
        }

        if (str_starts_with($cleanPath, 'http://') || str_starts_with($cleanPath, 'https://') || str_starts_with($cleanPath, '/')) {
            return ['src' => $cleanPath, 'fallback' => $cleanPath];
        }

        if (str_starts_with($cleanPath, 'asset-previews/')) {
            $cleanPath = substr($cleanPath, strlen('asset-previews/'));
        }

        // Pratinjau lama menyimpan nama file saja, sementara objeknya ada di catalog/.
        if (!str_contains($cleanPath, '/')) {
            $cleanPath = 'catalog/' . $cleanPath;
        }
        $cleanPath = implode('/', array_map('rawurlencode', explode('/', $cleanPath)));

        $envUrl      = $_ENV['SUPABASE_URL'] ?? $_SERVER['SUPABASE_URL'] ?? (getenv('SUPABASE_URL') ?: '');
        $supabaseUrl = rtrim((string) $envUrl, '/');
        $originalUrl = "{$supabaseUrl}/storage/v1/object/public/asset-previews/{$cleanPath}";

        if (!$transform) {
            return ['src' => $originalUrl, 'fallback' => $originalUrl];
        }

        $renderUrl = "{$supabaseUrl}/storage/v1/render/image/public/asset-previews/{$cleanPath}?width={$width}&quality={$quality}&resize=cover";

        return [
            'src'      => $renderUrl,
            'fallback' => $originalUrl,
        ];
    }
}
