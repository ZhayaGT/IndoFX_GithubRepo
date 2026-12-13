<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

// Muat file .env jika tersedia
if (file_exists(__DIR__ . '/.env')) {
    $lines = file(__DIR__ . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $line, 2);
        $key = trim($key);
        $val = trim($val, " \t\n\r\0\x0B\"'");
        $_ENV[$key] = $val;
        putenv("{$key}={$val}");
    }
}

$serverKey = (string) ($_ENV['MIDTRANS_SERVER_KEY'] ?? getenv('MIDTRANS_SERVER_KEY') ?: '');
if ($serverKey === '') {
    fwrite(STDERR, "[ERROR] MIDTRANS_SERVER_KEY tidak ditemukan di .env\n");
    exit(1);
}

\Midtrans\Config::$serverKey    = $serverKey;
\Midtrans\Config::$isProduction = strtolower((string) ($_ENV['MIDTRANS_IS_PRODUCTION'] ?? getenv('MIDTRANS_IS_PRODUCTION') ?: 'false')) === 'true';

if (!\Midtrans\Config::$isProduction) {
    \Midtrans\Config::$curlOptions = [
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_HTTPHEADER     => [],
    ];
}

$db = \IndoFX\Core\Database::getInstance()->getConnection();

$stmtSelect = $db->query("
    SELECT id, invoice_number, status
    FROM transactions
    WHERE midtrans_transaction_id IS NULL
       OR TRIM(midtrans_transaction_id) = ''
    ORDER BY id ASC
");
$rows = $stmtSelect->fetchAll(PDO::FETCH_ASSOC);

if (empty($rows)) {
    echo "Tidak ada baris transaksi dengan midtrans_transaction_id NULL.\n";
    exit(0);
}

echo "Ditemukan " . count($rows) . " transaksi tanpa midtrans_transaction_id...\n\n";

$stmtUpdate = $db->prepare("
    UPDATE transactions
    SET midtrans_transaction_id = :tx_id,
        updated_at = NOW()
    WHERE id = :id
");

$updatedCount = 0;
$failedCount  = 0;

foreach ($rows as $row) {
    $id        = (int) $row['id'];
    $invoiceNo = (string) $row['invoice_number'];

    try {
        $resp = \Midtrans\Transaction::status($invoiceNo);
        $txId = isset($resp->transaction_id) ? trim((string) $resp->transaction_id) : '';

        if ($txId !== '') {
            $stmtUpdate->execute([
                ':tx_id' => $txId,
                ':id'    => $id,
            ]);
            $updatedCount++;
            echo "[OK] ID {$id} ({$invoiceNo}) -> {$txId}\n";
        } else {
            $failedCount++;
            echo "[SKIP] ID {$id} ({$invoiceNo}) -> transaction_id kosong dari Midtrans\n";
        }
    } catch (\Throwable $e) {
        $failedCount++;
        echo "[FAIL] ID {$id} ({$invoiceNo}) -> " . $e->getMessage() . "\n";
    }
}

echo "\nSelesai! Berhasil diperbarui: {$updatedCount}, Dilewati/Gagal: {$failedCount}\n";