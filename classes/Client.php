<?php
require_once __DIR__ . '/../config/config.php';

class Client {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    /**
     * クライアント作成
     */
    public function create($name, $description, $created_by, $daily_post_limit = 10) {
        try {
            $this->db->beginTransaction();
            
            // クライアント作成
            $stmt = $this->db->prepare(
                "INSERT INTO clients (name, description, daily_post_limit, created_by) 
                 VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([$name, $description, $daily_post_limit, $created_by]);
            $client_id = $this->db->lastInsertId();
            
            // 作成者をownerとして関連付け
            $stmt = $this->db->prepare(
                "INSERT INTO user_clients (user_id, client_id, role) VALUES (?, ?, 'owner')"
            );
            $stmt->execute([$created_by, $client_id]);
            
            $this->db->commit();
            return $client_id;
        } catch (Exception $e) {
            $this->db->rollBack();
            writeLog('ERROR', 'クライアント作成エラー: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * クライアント情報取得
     */
    public function getById($id) {
        try {
            $stmt = $this->db->prepare(
                "SELECT id, name, description, daily_post_limit, created_by, is_active, created_at 
                 FROM clients 
                 WHERE id = ? AND is_active = 1"
            );
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (Exception $e) {
            writeLog('ERROR', 'クライアント情報取得エラー: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * クライアント更新
     */
    public function update($id, $name, $description, $daily_post_limit) {
        try {
            $stmt = $this->db->prepare(
                "UPDATE clients 
                 SET name = ?, description = ?, daily_post_limit = ? 
                 WHERE id = ?"
            );
            return $stmt->execute([$name, $description, $daily_post_limit, $id]);
        } catch (Exception $e) {
            writeLog('ERROR', 'クライアント更新エラー: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * ユーザーの権限チェック
     */
    public function hasAccess($user_id, $client_id, $required_role = 'viewer') {
        try {
            $role_hierarchy = ['owner' => 3, 'editor' => 2, 'viewer' => 1];
            
            $stmt = $this->db->prepare(
                "SELECT role FROM user_clients WHERE user_id = ? AND client_id = ?"
            );
            $stmt->execute([$user_id, $client_id]);
            $result = $stmt->fetch();
            
            if (!$result) {
                return false;
            }
            
            return $role_hierarchy[$result['role']] >= $role_hierarchy[$required_role];
        } catch (Exception $e) {
            writeLog('ERROR', 'アクセス権限チェックエラー: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * クライアントメンバー一覧取得
     */
    public function getMembers($client_id) {
        try {
            $stmt = $this->db->prepare(
                "SELECT u.id, u.username, u.email, uc.role
                 FROM users u
                 INNER JOIN user_clients uc ON u.id = uc.user_id
                 WHERE uc.client_id = ? AND u.is_active = 1
                 ORDER BY uc.role DESC, u.username"
            );
            $stmt->execute([$client_id]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            writeLog('ERROR', 'クライアントメンバー取得エラー: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * メンバー追加
     */
    public function addMember($client_id, $user_id, $role = 'viewer') {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO user_clients (user_id, client_id, role) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE role = VALUES(role)"
            );
            return $stmt->execute([$user_id, $client_id, $role]);
        } catch (Exception $e) {
            writeLog('ERROR', 'メンバー追加エラー: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * メンバー削除
     */
    public function removeMember($client_id, $user_id) {
        try {
            $stmt = $this->db->prepare(
                "DELETE FROM user_clients WHERE user_id = ? AND client_id = ?"
            );
            return $stmt->execute([$user_id, $client_id]);
        } catch (Exception $e) {
            writeLog('ERROR', 'メンバー削除エラー: ' . $e->getMessage());
            throw $e;
        }
    }
}
?>
