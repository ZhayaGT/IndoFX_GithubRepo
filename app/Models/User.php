<?php

namespace IndoFX\Models;

use IndoFX\Core\Model;
use PDO;

class User extends Model
{
    // Mencari pengguna berdasarkan email dari View v_user_accounts
    public function findByEmail($email)
    {
        $sql = "SELECT *
                FROM v_user_accounts
                WHERE email = :email
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':email', $email, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Menyimpan pengguna baru (Register) menggunakan Stored Procedure sp_register_user
    public function create($name, $email, $passwordHash, $role = 'buyer')
    {
        $stmtCall = $this->db->prepare("CALL sp_register_user(:name, :email, :password, :role)");
        $stmtCall->execute([
            ':name'     => $name,
            ':email'    => $email,
            ':password' => $passwordHash,
            ':role'     => $role,
        ]);

        $stmtId = $this->db->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
        $stmtId->execute([':email' => $email]);
        return (int) $stmtId->fetchColumn();
    }

    // Memperbarui token Remember Me di database
    public function updateRememberToken($userId, $token)
    {
        $sql = "UPDATE users SET remember_token = :token WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':token' => $token,
            ':id'    => $userId
        ]);
    }

    // Mencari user berdasarkan hash token Remember Me dari View v_user_accounts
    public function findByRememberToken($tokenHash)
    {
        $sql = "SELECT *
                FROM v_user_accounts
                WHERE remember_token = :token
                  AND (is_active IS NULL OR is_active = TRUE)
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':token', $tokenHash, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Mengambil user berdasarkan ID Internal dari View v_user_accounts
    public function getUserById($id)
    {
        $sql = "SELECT id, public_id, email, role, is_active, name, bio,
                       store_name, contact_email, address, reason, portfolio_url, website_url,
                       sample_asset_path, sample_asset_desc, seller_status,
                       payout_number, payout_account_name
                FROM v_user_accounts
                WHERE id = :id
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Mengambil user berdasarkan UUID Publik dari View v_user_accounts
    public function getUserByPublicId($publicId)
    {
        $sql = "SELECT id, public_id, role, name, bio,
                       store_name, contact_email, portfolio_url, website_url
                FROM v_user_accounts
                WHERE public_id = CAST(:public_id AS uuid)
                  AND (is_active IS NULL OR is_active = TRUE)
                LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':public_id', $publicId, PDO::PARAM_STR);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Update Profil Pembeli (updated_at otomatis diperbarui oleh Trigger)
    public function updateBuyerProfile($id, $name, $bio)
    {
        $sql = "UPDATE user_profiles
                SET name = :name, bio = :bio, updated_at = NOW()
                WHERE user_id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':name' => $name,
            ':bio'  => $bio,
            ':id'   => $id
        ]);
    }

    // Update Profil Penjual (updated_at otomatis diperbarui oleh Trigger)
    public function updateSellerProfile($id, $data)
    {
        $sql = "UPDATE seller_profiles SET
                store_name = :store_name,
                contact_email = :contact_email,
                address = :address,
                reason = :reason,
                portfolio_url = :portfolio_url,
                website_url = :website_url,
                payout_number = :payout_number,
                payout_account_name = :payout_account_name,
                updated_at = NOW()
                WHERE user_id = :id";
        $stmt = $this->db->prepare($sql);
        $data[':id'] = $id;
        return $stmt->execute($data);
    }

    // Menyimpan Pengajuan Daftar Jadi Penjual
    public function createSellerApplication(int $userId, array $data)
    {
        $sqlSeller = "INSERT INTO seller_profiles (
                          user_id, store_name, address, reason, portfolio_url,
                          sample_asset_path, sample_asset_desc, status, created_at, updated_at
                      ) VALUES (
                          :user_id, :store_name, :address, :reason, :portfolio_url,
                          :sample_asset_path, :sample_asset_desc, 'pending review', NOW(), NOW()
                      )
                      ON CONFLICT (user_id) DO UPDATE SET
                          store_name        = EXCLUDED.store_name,
                          address           = EXCLUDED.address,
                          reason            = EXCLUDED.reason,
                          portfolio_url     = EXCLUDED.portfolio_url,
                          sample_asset_path = EXCLUDED.sample_asset_path,
                          sample_asset_desc = EXCLUDED.sample_asset_desc,
                          status            = 'pending',
                          reject_reason     = NULL,
                           reviewed_by       = NULL,
                           reviewed_at       = NULL,
                          updated_at        = NOW()";

        $stmtSeller = $this->db->prepare($sqlSeller);
        $stmtSeller->execute([
            ':user_id'           => $userId,
            ':store_name'        => $data['store_name'],
            ':address'           => $data['address'],
            ':reason'            => $data['reason'],
            ':portfolio_url'     => $data['portfolio_url'],
            ':sample_asset_path' => $data['sample_asset_path'],
            ':sample_asset_desc' => $data['sample_asset_desc']
        ]);

        return $this->getUserById($userId);
    }
}
