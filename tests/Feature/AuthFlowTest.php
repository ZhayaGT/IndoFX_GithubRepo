<?php

declare(strict_types=1);

namespace IndoFX\Tests\Feature;

use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Uji alur autentikasi (login, register, logout) lewat HTTP.
 *
 * Server dijalankan sekali per kelas dengan `php -S` pada port acak dan
 * memakai database uji yang skemanya dimuat ulang setiap test.
 */
class AuthFlowTest extends TestCase
{
    private static $server = null;
    private static string $baseUrl = '';
    private static string $dbName = '';
    private static ?PDO $pdo = null;

    public static function setUpBeforeClass(): void
    {
        $host = (string) (\IndoFX\Core\Env::get('DB_HOST', '127.0.0.1'));
        $port = (string) (\IndoFX\Core\Env::get('DB_PORT', 5432));
        $user = (string) (\IndoFX\Core\Env::get('DB_USER', 'indofx'));
        $pass = (string) (\IndoFX\Core\Env::get('DB_PASSWORD', ''));

        self::$dbName = 'indofx_test_' . bin2hex(random_bytes(4));

        $admin = new PDO("pgsql:host={$host};port={$port};dbname=postgres", $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $admin->exec('CREATE DATABASE ' . self::$dbName);
        $admin = null;

        self::$pdo = new PDO("pgsql:host={$host};port={$port};dbname=" . self::$dbName, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        self::$pdo->exec((string) file_get_contents(BASE_PATH . '/tests/fixtures/supabase.sql'));
        $schema = (string) file_get_contents(BASE_PATH . '/database/Schema Supabase IndoFx Final.sql');
        $sqlOffset = strpos($schema, 'CREATE TABLE public.payout_requests (');
        if ($sqlOffset === false) {
            throw new \RuntimeException('Bagian view dan prosedur IndoFX tidak ditemukan.');
        }
        self::$pdo->exec(substr($schema, $sqlOffset));

        $appPort = self::freePort();
        self::$baseUrl = "http://127.0.0.1:{$appPort}";

        $env = array_merge(getenv(), [
            'DB_NAME'      => self::$dbName,
            'APP_DEBUG'    => 'true',
            'SESSION_NAME' => 'indofx_test_session',
        ]);

        $nullDevice = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';

        $command = [PHP_BINARY, '-S', "127.0.0.1:{$appPort}", '-t', BASE_PATH . '/public'];
        self::$server = proc_open($command, [
            0 => ['pipe', 'r'],
            1 => ['file', $nullDevice, 'w'],
            2 => ['file', $nullDevice, 'w'],
        ], $pipes, BASE_PATH, $env);

        self::waitForServer();
    }

    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$server)) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }

        if (self::$pdo !== null) {
            $host = (string) (\IndoFX\Core\Env::get('DB_HOST', '127.0.0.1'));
            $port = (string) (\IndoFX\Core\Env::get('DB_PORT', 5432));
            $user = (string) (\IndoFX\Core\Env::get('DB_USER', 'indofx'));
            $pass = (string) (\IndoFX\Core\Env::get('DB_PASSWORD', ''));

            self::$pdo = null;

            $admin = new PDO("pgsql:host={$host};port={$port};dbname=postgres", $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $admin->exec('DROP DATABASE IF EXISTS ' . self::$dbName . ' WITH (FORCE)');
        }
    }

    protected function setUp(): void
    {
        self::$pdo->exec('TRUNCATE users RESTART IDENTITY CASCADE');
    }

    public function testRegisterCreatesBuyerWithHashedPassword(): void
    {
        $jar = [];

        $response = $this->request('POST', '/register', $jar, [
            'name'     => 'Budi Santoso',
            'email'    => 'Budi@Example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'agree_terms' => '1',
        ]);

        self::assertSame(302, $response['status']);
        self::assertSame('/login', $response['headers']['location']);

        $row = self::$pdo->query('SELECT p.name, u.email, u.role, u.password FROM users u JOIN user_profiles p ON p.user_id=u.id')->fetch(PDO::FETCH_ASSOC);

        self::assertSame('Budi Santoso', $row['name']);
        self::assertSame('budi@example.com', $row['email']);
        self::assertSame('buyer', $row['role']);
        self::assertTrue(password_verify('rahasia123', $row['password']));
        self::assertStringNotContainsString('rahasia123', $row['password']);

        // Pesan sukses dan email terisi di halaman login.
        $page = $this->request('GET', '/login', $jar)['body'];
        self::assertStringContainsString('Registrasi berhasil!', $page);
        self::assertStringContainsString('value="budi@example.com"', $page);
    }

    public function testRegistrationRequiresExplicitAgreementForBuyerAndSeller(): void
    {
        $jar = [];
        $buyerData = [
            'name' => 'Pembeli Uji',
            'email' => 'terms@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ];

        foreach ([[], ['agree_terms' => '0']] as $consent) {
            $response = $this->request('POST', '/register', $jar, $buyerData + $consent);
            self::assertSame('/register', $response['headers']['location']);
            $body = $this->request('GET', '/register', $jar)['body'];
            self::assertStringContainsString('id="modalUserTerms"', $body);
            self::assertStringContainsString('Akun dan keamanan', $body);
            self::assertStringContainsString('Harap setujui Syarat dan Ketentuan', $body);
        }
        self::assertSame(0, (int) self::$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn());

        $this->insertUser('terms@example.com', 'rahasia123');
        $this->request('POST', '/login', $jar, ['email' => 'terms@example.com', 'password' => 'rahasia123']);
        foreach ([[], ['agree_terms' => '0']] as $consent) {
            $response = $this->request('POST', '/seller/register', $jar, $consent);
            self::assertSame('/seller/register', $response['headers']['location']);
            $body = $this->request('GET', '/seller/register', $jar)['body'];
            self::assertStringContainsString('id="modalTerms"', $body);
            self::assertStringContainsString('Ketentuan penjual', $body);
            self::assertStringContainsString('Harap setujui Syarat dan Ketentuan', $body);
        }
        self::assertSame(0, (int) self::$pdo->query('SELECT COUNT(*) FROM seller_profiles')->fetchColumn());
    }

    public function testRegisterRejectsDuplicateEmail(): void
    {
        $this->insertUser('ada@example.com', 'rahasia123');

        $jar = [];
        $response = $this->request('POST', '/register', $jar, [
            'name'     => 'Kedua',
            'email'    => 'ada@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'agree_terms' => '1',
        ]);

        self::assertSame('/register', $response['headers']['location']);
        self::assertSame(1, (int) self::$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn());

        $page = $this->request('GET', '/register', $jar)['body'];
        self::assertStringContainsString('Email sudah terdaftar!', $page);
        self::assertStringContainsString('value="ada@example.com"', $page);
    }

    public function testLoginStoresSessionAndShowsBuyerNavbar(): void
    {
        $this->insertUser('pembeli@example.com', 'rahasia123', 'Pembeli Uji');

        $jar = [];
        $response = $this->request('POST', '/login', $jar, [
            'email'    => 'pembeli@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'agree_terms' => '1',
        ]);

        self::assertSame(302, $response['status']);
        self::assertSame('/', $response['headers']['location']);

        $home = $this->request('GET', '/', $jar)['body'];
        self::assertStringContainsString('data-auth-state="pembeli"', $home);
        self::assertStringContainsString('id="nav-guest" class="navbar-auth-group" hidden', $home);
        self::assertStringContainsString('Pembeli Uji', $home);
    }

    public function testLoginRejectsWrongPassword(): void
    {
        $this->insertUser('pembeli@example.com', 'rahasia123');

        $jar = [];
        $response = $this->request('POST', '/login', $jar, [
            'email'    => 'pembeli@example.com',
            'password' => 'salah',
        ]);

        self::assertSame('/login', $response['headers']['location']);

        $page = $this->request('GET', '/login', $jar)['body'];
        self::assertStringContainsString('Email atau password salah!', $page);
        self::assertStringContainsString('value="pembeli@example.com"', $page);
    }

    public function testLogoutClearsSession(): void
    {
        $this->insertUser('pembeli@example.com', 'rahasia123', 'Pembeli Uji');

        $jar = [];
        $this->request('POST', '/login', $jar, [
            'email'    => 'pembeli@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'agree_terms' => '1',
        ]);

        $response = $this->request('GET', '/logout', $jar);

        self::assertSame(302, $response['status']);
        self::assertSame('/login', $response['headers']['location']);

        $home = $this->request('GET', '/', $jar)['body'];
        self::assertStringContainsString('data-auth-state="guest"', $home);
    }

    public function testLoggedInUserIsRedirectedAwayFromAuthPages(): void
    {
        $this->insertUser('pembeli@example.com', 'rahasia123');

        $jar = [];
        $this->request('POST', '/login', $jar, [
            'email'    => 'pembeli@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'agree_terms' => '1',
        ]);

        foreach (['/login', '/register'] as $path) {
            $response = $this->request('GET', $path, $jar);
            self::assertSame(302, $response['status'], $path);
            self::assertSame('/', $response['headers']['location'], $path);
        }
    }

    public function testSessionRefreshIncludesAccountStateAndSellerContact(): void
    {
        $this->insertUser('seller@example.com', 'rahasia123', 'Seller Uji');
        self::$pdo->exec("UPDATE users SET role='seller' WHERE email='seller@example.com'");
        $id = (int) self::$pdo->query("SELECT id FROM users WHERE email='seller@example.com'")->fetchColumn();
        self::$pdo->prepare('INSERT INTO seller_profiles (user_id, store_name, contact_email) VALUES (?, ?, ?)')
            ->execute([$id, 'Toko Uji', 'contact@example.com']);

        $model = $this->modelWithFixture(\IndoFX\Models\User::class);
        $user = $model->getUserById($id);
        self::assertTrue($user['is_active']);
        self::assertSame('contact@example.com', $user['contact_email']);
        self::assertSame('seller', $user['role']);
        self::assertSame('Toko Uji', $user['store_name']);
    }

    public function testHashedRememberCookieRestoresLoginAndBlockingRevokesAccess(): void
    {
        $this->insertUser('remember@example.com', 'rahasia123', 'Remember Uji');
        $jar = [];
        $login = $this->request('POST', '/login', $jar, [
            'email' => 'remember@example.com', 'password' => 'rahasia123', 'remember_me' => '1',
        ]);
        self::assertSame(302, $login['status']);
        self::assertArrayHasKey('remember_token', $jar);
        $token = $jar['remember_token'];
        self::assertNotSame('', $token);
        $storedToken = self::$pdo->query("SELECT remember_token FROM users WHERE email='remember@example.com'")->fetchColumn();
        self::assertSame(hash('sha256', $token), $storedToken);
        self::assertNotSame($token, $storedToken);

        // A new browser session has only the persistent cookie.
        $restoredJar = ['remember_token' => $token];
        $library = $this->request('GET', '/library', $restoredJar);
        self::assertSame(200, $library['status']);
        self::assertArrayHasKey('indofx_test_session', $restoredJar);

        self::$pdo->exec("UPDATE users SET is_active=FALSE WHERE email='remember@example.com'");
        $blockedSession = $this->request('GET', '/library', $restoredJar);
        self::assertSame(302, $blockedSession['status']);
        self::assertSame('/login', $blockedSession['headers']['location']);
        $guest = $this->request('GET', '/', $restoredJar);
        self::assertSame(200, $guest['status']);
        self::assertStringContainsString('data-auth-state="guest"', $guest['body']);

        $blockedCookieJar = ['remember_token' => $token];
        $blockedCookie = $this->request('GET', '/library', $blockedCookieJar);
        self::assertSame(302, $blockedCookie['status']);
        self::assertSame('/login', $blockedCookie['headers']['location']);
    }

    public function testAdminCanArchiveAndRestoreAnAsset(): void
    {
        $this->insertUser('moderator@example.com', 'rahasia123');
        $this->insertUser('creator@example.com', 'rahasia123');
        self::$pdo->exec("UPDATE users SET role='admin' WHERE email='moderator@example.com'");
        self::$pdo->exec("UPDATE users SET role='seller' WHERE email='creator@example.com'");
        $sellerId = (int) self::$pdo->query("SELECT id FROM users WHERE email='creator@example.com'")->fetchColumn();
        $assetId = $this->insertAsset($sellerId, 'Arsip Aset Uji');
        $jar = [];

        $login = $this->request('POST', '/login', $jar, [
            'email' => 'moderator@example.com', 'password' => 'rahasia123',
        ]);
        self::assertSame('/admin/dashboard', $login['headers']['location']);
        $active = $this->request('GET', '/admin/assets', $jar);
        self::assertSame(200, $active['status']);
        self::assertStringContainsString('Arsip Aset Uji', $active['body']);
        self::assertStringContainsString('action="/admin/assets/delete"', $active['body']);
        self::assertSame(1, substr_count($active['body'], 'onclick="openDeleteAssetModal('));
        self::assertStringNotContainsString('bi-trash', $active['body']);
        self::assertSame(1, preg_match('/name="csrf_token" value="([^"]+)"/', $active['body'], $token));
        $data = ['asset_id' => (string) $assetId, 'csrf_token' => $token[1]];

        self::assertSame(302, $this->request('POST', '/admin/assets/delete', $jar, $data)['status']);
        $active = $this->request('GET', '/admin/assets', $jar);
        self::assertStringNotContainsString('Arsip Aset Uji', $active['body']);
        $archive = $this->request('GET', '/admin/assets?status=Dihapus', $jar);
        self::assertSame(200, $archive['status']);
        self::assertStringContainsString('Arsip Aset Uji', $archive['body']);
        self::assertStringContainsString('action="/admin/assets/restore"', $archive['body']);
        self::assertStringNotContainsString('onclick="openDeleteAssetModal(', $archive['body']);

        self::assertSame(302, $this->request('POST', '/admin/assets/restore', $jar, $data)['status']);
        self::assertStringContainsString('Arsip Aset Uji', $this->request('GET', '/admin/assets', $jar)['body']);
        $restored = self::$pdo->query('SELECT status, deleted_at FROM assets WHERE id=' . $assetId)->fetch(PDO::FETCH_ASSOC);
        self::assertSame(['status' => 'published', 'deleted_at' => null], $restored);
    }

    public function testCatalogCountMatchesFiltersAndHidesUnavailableAssets(): void
    {
        $this->insertUser('seller@example.com', 'rahasia123');
        $sellerId = (int) self::$pdo->query("SELECT id FROM users WHERE email='seller@example.com'")->fetchColumn();
        $this->insertUser('blocked@example.com', 'rahasia123');
        $blockedId = (int) self::$pdo->query("SELECT id FROM users WHERE email='blocked@example.com'")->fetchColumn();
        self::$pdo->exec("UPDATE users SET role='seller'");
        self::$pdo->exec('UPDATE users SET is_active=FALSE WHERE id=' . $blockedId);
        $published = $this->insertAsset($sellerId, 'Spark Published');
        $approved = $this->insertAsset($sellerId, 'Spark Approved', 0, 'approved');
        $this->insertAsset($sellerId, 'Spark Paid', 5000);
        $this->insertAsset($sellerId, 'Spark Draft', 0, 'pending');
        $deleted = $this->insertAsset($sellerId, 'Spark Deleted');
        self::$pdo->exec('UPDATE assets SET deleted_at=NOW() WHERE id=' . $deleted);
        $this->insertAsset($blockedId, 'Spark Blocked');
        $otherPipeline = $this->insertAsset($sellerId, 'Spark HDRP');
        self::$pdo->exec("UPDATE assets SET render_pipeline='HDRP' WHERE id=" . $otherPipeline);
        $this->insertAsset($sellerId, 'Smoke Published');

        $model = $this->modelWithFixture(\IndoFX\Models\Asset::class);
        $filters = ['q' => 'Spark', 'is_free' => '1', 'pipeline' => ['URP'], 'category' => ['vfx-tests'], 'unity_version' => '2022.3'];
        $count = $model->getTotalFilteredAssetsCount($filters);
        $rows = $model->getFilteredAssets($filters);
        self::assertSame(2, $count);
        self::assertCount($count, $rows);
        self::assertEqualsCanonicalizing([$published, $approved], array_map(fn ($row) => (int) $row['id'], $rows));
        $paged = $model->getFilteredAssets($filters + ['limit' => 1, 'offset' => 1]);
        self::assertCount(1, $paged);
        self::assertContains((int) $paged[0]['id'], [$published, $approved]);
        self::assertSame($count, $model->getTotalFilteredAssetsCount($filters + ['limit' => 1, 'offset' => 1]));
    }

    public function testFreeClaimRejectsPaidAndDraftAssetsAndIsIdempotent(): void
    {
        $this->insertUser('buyer@example.com', 'rahasia123');
        $this->insertUser('seller@example.com', 'rahasia123');
        $sellerId = (int) self::$pdo->query("SELECT id FROM users WHERE email='seller@example.com'")->fetchColumn();
        self::$pdo->exec("UPDATE users SET role='seller' WHERE id=" . $sellerId);
        $free = $this->insertAsset($sellerId, 'Free Published');
        $paid = $this->insertAsset($sellerId, 'Paid Published', 5000);
        $draft = $this->insertAsset($sellerId, 'Free Pending', 0, 'pending');
        $jar = [];
        $this->request('POST', '/login', $jar, ['email' => 'buyer@example.com', 'password' => 'rahasia123']);

        foreach ([$paid => 403, $draft => 404] as $assetId => $expectedStatus) {
            $response = $this->request('POST', '/api/library/add', $jar, ['asset_id' => (string) $assetId]);
            self::assertSame($expectedStatus, $response['status']);
            self::assertFalse(json_decode($response['body'], true, flags: JSON_THROW_ON_ERROR)['success']);
        }
        self::assertSame(0, (int) self::$pdo->query('SELECT COUNT(*) FROM entitlements')->fetchColumn());
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $response = $this->request('POST', '/api/library/add', $jar, ['asset_id' => (string) $free]);
            self::assertSame(200, $response['status']);
            self::assertTrue(json_decode($response['body'], true, flags: JSON_THROW_ON_ERROR)['success']);
        }
        $grants = self::$pdo->query('SELECT asset_id, source FROM entitlements')->fetchAll(PDO::FETCH_ASSOC);
        self::assertCount(1, $grants);
        self::assertSame($free, (int) $grants[0]['asset_id']);
        self::assertSame('free', $grants[0]['source']);
    }

    private function modelWithFixture(string $class): \IndoFX\Core\Model
    {
        $reflection = new \ReflectionClass($class);
        $model = $reflection->newInstanceWithoutConstructor();
        $reflection->getProperty('db')->setValue($model, self::$pdo);
        return $model;
    }

    private function insertAsset(int $sellerId, string $title, int $price = 0, string $status = 'published'): int
    {
        self::$pdo->exec("INSERT INTO categories (name, slug) VALUES ('VFX Tests', 'vfx-tests') ON CONFLICT (slug) DO NOTHING");
        $categoryId = (int) self::$pdo->query("SELECT id FROM categories WHERE slug='vfx-tests'")->fetchColumn();
        $stmt = self::$pdo->prepare("INSERT INTO assets (seller_id, category_id, title, slug, description, price, render_pipeline, unity_version, status)
            VALUES (?, ?, ?, ?, 'Regression fixture', ?, 'URP', '2022.3 LTS', ?) RETURNING id");
        $stmt->execute([$sellerId, $categoryId, $title, 'regression-' . bin2hex(random_bytes(6)), $price, $status]);
        return (int) $stmt->fetchColumn();
    }

    private function insertUser(string $email, string $password, string $name = 'Pengguna Uji', bool $active = true): void
    {
        $stmt = self::$pdo->prepare(
            'INSERT INTO users (email, password, role)
             VALUES (:email, :hash, :role) RETURNING id'
        );
        $stmt->execute([
            ':email' => $email,
            ':hash'  => password_hash($password, PASSWORD_DEFAULT),
            ':role'  => 'buyer',
        ]);
        $id = $stmt->fetchColumn();
        self::$pdo->prepare('INSERT INTO user_profiles (user_id, name) VALUES (?, ?)')->execute([$id, $name]);
    }

    /**
     * @param array<string, string> $jar
     * @param array<string, string> $data
     * @return array{status: int, headers: array<string, string>, body: string}
     */
    private function request(string $method, string $path, array &$jar, array $data = []): array
    {
        $handle = curl_init(self::$baseUrl . $path);
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_COOKIE         => $this->cookieHeader($jar),
        ]);

        if ($method === 'POST') {
            curl_setopt($handle, CURLOPT_POST, true);
            curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($data));
        }

        $raw = (string) curl_exec($handle);
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $headerSize = (int) curl_getinfo($handle, CURLINFO_HEADER_SIZE);

        $headerBlock = substr($raw, 0, $headerSize);
        $body = substr($raw, $headerSize);

        $headers = [];
        foreach (explode("\r\n", $headerBlock) as $line) {
            if (stripos($line, 'set-cookie:') === 0) {
                [$pair] = explode(';', substr($line, 11), 2);
                [$name, $value] = array_pad(explode('=', trim($pair), 2), 2, '');
                $jar[$name] = $value;
            } elseif (str_contains($line, ':')) {
                [$name, $value] = explode(':', $line, 2);
                $headers[strtolower(trim($name))] = trim($value);
            }
        }

        return ['status' => $status, 'headers' => $headers, 'body' => $body];
    }

    /** @param array<string, string> $jar */
    private function cookieHeader(array $jar): string
    {
        $pairs = [];
        foreach ($jar as $name => $value) {
            $pairs[] = "{$name}={$value}";
        }

        return implode('; ', $pairs);
    }

    private static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $name = stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr((string) $name, strrpos((string) $name, ':') + 1);
    }

    private static function waitForServer(): void
    {
        for ($i = 0; $i < 100; $i++) {
            $connection = @fsockopen('127.0.0.1', (int) parse_url(self::$baseUrl, PHP_URL_PORT), $errno, $errstr, 0.1);
            if ($connection !== false) {
                fclose($connection);
                return;
            }
            usleep(100000);
        }

        self::fail('Server pengembangan tidak merespons.');
    }
}
