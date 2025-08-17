<?php
require_once __DIR__ . '/../config/config.php';

class User {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    /**
     * ユーザー登録
     */
    public function register($username, $email, $password) {
        try {
            // 既存ユーザーチェック
            $stmt = $this->db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                throw new Exception("ユーザー名またはメールアドレスが既に使用されています");
            }
            
            // パスワードハッシュ化
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // ユーザー作成
            $stmt = $this->db->prepare(
                "INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)"
            );
            $stmt->execute([$username, $email, $password_hash]);
            
            return $this->db->lastInsertId();
        } catch (Exception $e) {
            writeLog('ERROR', 'ユーザー登録エラー: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * ログイン認証
     */
    public function authenticate($username, $password) {
        try {
            $stmt = $this->db->prepare(
                "SELECT id, username, email, password_hash, role, is_active 
                 FROM users 
                 WHERE (username = ? OR email = ?) AND is_active = 1"
            );
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                return $user;
            }
            
            return false;
        } catch (Exception $e) {
            writeLog('ERROR', 'ログイン認証エラー: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * ユーザー情報取得
     */
    public function getUserById($id) {
        try {
            $stmt = $this->db->prepare(
                "SELECT id, username, email, role, is_active, created_at 
                 FROM users 
                 WHERE id = ? AND is_active = 1"
            );
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (Exception $e) {
            writeLog('ERROR', 'ユーザー情報取得エラー: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * ユーザーのクライアント一覧取得
     */
    public function getUserClients($user_id) {
        try {
            $stmt = $this->db->prepare(
                "SELECT c.id, c.name, c.description, c.daily_post_limit, uc.role
                 FROM clients c
                 INNER JOIN user_clients uc ON c.id = uc.client_id
                 WHERE uc.user_id = ? AND c.is_active = 1
                 ORDER BY c.name"
            );
            $stmt->execute([$user_id]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            writeLog('ERROR', 'ユーザークライアント取得エラー: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * パスワード変更
     */
    public function changePassword($user_id, $old_password, $new_password) {
        try {
            // 現在のパスワード確認
            $stmt = $this->db->prepare("SELECT password_hash FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            if (!$user || !password_verify($old_password, $user['password_hash'])) {
                throw new Exception("現在のパスワードが正しくありません");
            }
            
            // 新しいパスワードに更新
            $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$new_password_hash, $user_id]);
            
            return true;
        } catch (Exception $e) {
            writeLog('ERROR', 'パスワード変更エラー: ' . $e->getMessage());
            throw $e;
        }
    }
}
?>
