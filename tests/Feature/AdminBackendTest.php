<?php

declare(strict_types=1);

namespace IndoFX\Tests\Feature;

use RuntimeException;
use IndoFX\Models\Admin;
use PDO;
use PHPUnit\Framework\TestCase;

final class AdminBackendTest extends TestCase
{
    private PDO $db;
    private Admin $admin;
    private string $schema;

    protected function setUp(): void
    {
        $dsn = getenv('ADMIN_TEST_DSN');
        if (!$dsn) {
            $this->markTestSkipped('Set ADMIN_TEST_DSN to a disposable local PostgreSQL database.');
        }
        if (!str_contains($dsn, 'host=127.0.0.1;')) {
            $this->fail('Admin tests only accept a local PostgreSQL connection.');
        }
        $this->db = new PDO(
            $dsn,
            getenv('ADMIN_TEST_USER') ?: null,
            null,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
        $this->schema = 'admin_test_' . bin2hex(random_bytes(6));
        $this->db->exec('CREATE SCHEMA ' . $this->schema);
        $this->db->exec('SET search_path TO ' . $this->schema);
        $this->db->exec(file_get_contents(BASE_PATH . '/tests/fixtures/admin.sql'));
        $schema = (string) file_get_contents(BASE_PATH . '/database/Schema Supabase IndoFx Final.sql');
        if (!preg_match('/CREATE OR REPLACE PROCEDURE public\.sp_approve_seller_request\(.*?\$\$;/s', $schema, $procedure)) {
            throw new RuntimeException('Prosedur persetujuan penjual tidak ditemukan.');
        }
        $this->db->exec(str_replace('public.', $this->schema . '.', $procedure[0]));
        $this->db->exec("INSERT INTO users (email,role) VALUES ('admin@test.invalid','admin'),
            ('buyer@test.invalid','buyer'), ('seller@test.invalid','seller')");
        $this->db->exec("INSERT INTO seller_profiles (user_id,store_name) VALUES (2,'Applicant')");
        $this->db->exec("INSERT INTO categories (name,slug) VALUES ('Shader','shader')");
        $this->db->exec('INSERT INTO assets (seller_id,category_id) VALUES (3,1)');
        $model = new \ReflectionClass(Admin::class);
        $this->admin = $model->newInstanceWithoutConstructor();
        $model->getProperty('db')->setValue($this->admin, $this->db);
    }

    protected function tearDown(): void
    {
        if (isset($this->schema, $this->db)) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $this->db->exec('DROP SCHEMA ' . $this->schema . ' CASCADE');
        }
    }

    public function testSellerApprovalPersistsRoleAndReviewer(): void
    {
        self::assertTrue($this->admin->approveSellerRequest(2, 1));
        self::assertSame('seller', $this->db->query('SELECT role FROM users WHERE id=2')->fetchColumn());
        $row = $this->db->query('SELECT * FROM seller_profiles WHERE user_id=2')->fetch();
        self::assertSame('approved', $row['status']);
        self::assertEquals(1, $row['reviewed_by']);
        self::assertNotNull($row['reviewed_at']);
    }

    public function testAssetApprovalPublishesAndCannotBeReviewedTwice(): void
    {
        self::assertTrue($this->admin->approveAsset(1, 1));
        self::assertSame('published', $this->db->query('SELECT status FROM assets WHERE id=1')->fetchColumn());
        self::assertFalse($this->admin->rejectAsset(1, 'stale request', 1));
    }

    public function testAssetRejectionPersistsReason(): void
    {
        self::assertTrue($this->admin->rejectAsset(1, 'Perbaiki lisensi', 1));
        $asset = $this->db->query('SELECT status, reject_reason FROM assets WHERE id=1')->fetch();
        self::assertSame('rejected', $asset['status']);
        self::assertSame('Perbaiki lisensi', $asset['reject_reason']);
    }

    public function testSoftDeletePreservesAssetAndPreventsFurtherModeration(): void
    {
        self::assertTrue($this->admin->softDeleteAsset(1));

        $asset = $this->db->query('SELECT status, deleted_at FROM assets WHERE id=1')->fetch();
        self::assertSame('pending', $asset['status']);
        self::assertNotNull($asset['deleted_at']);
        self::assertFalse($this->admin->softDeleteAsset(1));
        self::assertFalse($this->admin->softDeleteAsset(999));
        self::assertFalse($this->admin->approveAsset(1, 1));
    }

    public function testCategoryInUseCannotBeDeleted(): void
    {
        $this->expectException(RuntimeException::class);
        $this->admin->deleteCategory(1);
    }

    public function testCategoryChangesArePersisted(): void
    {
        $this->admin->createCategory('Audio', 'audio', '', '');
        $id = $this->db->query("SELECT id FROM categories WHERE slug='audio'")->fetchColumn();
        $this->admin->updateCategory($id, 'Sound', 'sound', '', '');
        self::assertSame('Sound', $this->db->query("SELECT name FROM categories WHERE slug='sound'")->fetchColumn());
        $this->admin->deleteCategory($id);
        self::assertEquals(1, $this->db->query('SELECT COUNT(*) FROM categories')->fetchColumn());
    }

    public function testAdminCannotBeBlockedOrDemoted(): void
    {
        $this->expectException(RuntimeException::class);
        $this->admin->updateUserRoleAndStatus(1, 'Pembeli', 'Diblokir');
    }

    public function testSellerPromotionRequiresApprovedApplication(): void
    {
        $this->expectException(RuntimeException::class);
        $this->admin->updateUserRoleAndStatus(2, 'Penjual', 'Aktif');
    }

    public function testBlockingClearsRememberToken(): void
    {
        $this->db->exec("UPDATE users SET remember_token='test-token' WHERE id=2");
        $this->admin->updateUserRoleAndStatus(2, 'Pembeli', 'Diblokir');
        $user = $this->db->query('SELECT * FROM users WHERE id=2')->fetch();
        self::assertFalse($user['is_active']);
        self::assertNull($user['remember_token']);
    }
}
