<?php
require_once __DIR__ . '/../config/config.php';

class MediaCredential {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    /**
     * 媒体認証情報作成
     */
    public function create($user_id, $media_type, $credential_data) {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO media_credentials (user_id, media_type, credential_name, credentials) 
                 VALUES (?, ?, ?, ?)"
            );
            
            $credentials_json = json_encode($credential_data['credentials'], JSON_UNESCAPED_UNICODE);
            $stmt->execute([$user_id, $media_type, $credential_data['credential_name'], $credentials_json]);
            
            return $this->db->lastInsertId();
        } catch (Exception $e) {
            writeLog('ERROR', '媒体認証情報作成エラー: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * 媒体認証情報更新
     */
    public function update($credential_id, $user_id, $credential_data) {
        try {
            $stmt = $this->db->prepare(
                "UPDATE media_credentials 
                 SET credential_name = ?, credentials = ?, is_active = 1
                 WHERE id = ? AND user_id = ?"
            );
            
            $credentials_json = json_encode($credential_data['credentials'], JSON_UNESCAPED_UNICODE);
            return $stmt->execute([
                $credential_data['credential_name'], 
                $credentials_json, 
                $credential_id, 
                $user_id
            ]);
        } catch (Exception $e) {
            writeLog('ERROR', '媒体認証情報更新エラー: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * 媒体認証情報取得（ユーザー・媒体タイプ別）
     */
    public function getByUserAndType($user_id, $media_type) {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM media_credentials 
                 WHERE user_id = ? AND media_type = ? AND is_active = 1
                 ORDER BY credential_name
                 LIMIT 1"
            );
            $stmt->execute([$user_id, $media_type]);
            $result = $stmt->fetch();
            
            if ($result) {
                $result['credentials'] = json_decode($result['credentials'], true);
            }
            return $result;
        } catch (Exception $e) {
            writeLog('ERROR', '媒体認証情報取得エラー: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * 媒体認証情報一覧取得（ユーザー全体）
     */
    public function getAllByUser($user_id) {
        try {
            $stmt = $this->db->prepare(
                "SELECT media_type, credential_name, is_active, created_at 
                 FROM media_credentials 
                 WHERE user_id = ? 
                 ORDER BY media_type, credential_name"
            );
            $stmt->execute([$user_id]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            writeLog('ERROR', '媒体認証情報一覧取得エラー: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * 媒体認証情報削除
     */
    public function delete($credential_id, $user_id) {
        try {
            $stmt = $this->db->prepare(
                "DELETE FROM media_credentials 
                 WHERE id = ? AND user_id = ?"
            );
            return $stmt->execute([$credential_id, $user_id]);
        } catch (Exception $e) {
            writeLog('ERROR', '媒体認証情報削除エラー: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * 媒体認証情報テスト
     */
    public function testConnection($media_type, $credentials) {
        try {
            switch ($media_type) {
                case 'x':
                    return $this->testXConnection($credentials);
                case 'wordpress':
                    return $this->testWordPressConnection($credentials);
                case 'facebook':
                    return $this->testFacebookConnection($credentials);
                case 'gbp':
                    return $this->testGBPConnection($credentials);
                case 'threads':
                    return $this->testThreadsConnection($credentials);
                default:
                    throw new Exception("サポートされていない媒体です: {$media_type}");
            }
        } catch (Exception $e) {
            writeLog('WARN', '媒体接続テストエラー: ' . $e->getMessage(), ['media_type' => $media_type]);
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * X API 接続テスト
     */
    private function testXConnection($credentials) {
        // 必要な項目チェック
        $required = ['api_key', 'api_secret', 'access_token', 'access_token_secret'];
        foreach ($required as $field) {
            if (empty($credentials[$field])) {
                throw new Exception("必須項目が不足しています: {$field}");
            }
        }
        
        // TODO: 実際のX API接続テスト
        return ['success' => true, 'message' => 'X API認証情報が設定されました'];
    }
    
    /**
     * WordPress REST API 接続テスト
     */
    private function testWordPressConnection($credentials) {
        $required = ['site_url', 'username', 'app_password'];
        foreach ($required as $field) {
            if (empty($credentials[$field])) {
                throw new Exception("必須項目が不足しています: {$field}");
            }
        }
        
        // URL形式チェック
        if (!filter_var($credentials['site_url'], FILTER_VALIDATE_URL)) {
            throw new Exception("正しいURLを入力してください");
        }
        
        // TODO: 実際のWordPress API接続テスト
        return ['success' => true, 'message' => 'WordPress API認証情報が設定されました'];
    }
    
    /**
     * Facebook Graph API 接続テスト
     */
    private function testFacebookConnection($credentials) {
        $required = ['app_id', 'app_secret', 'page_access_token'];
        foreach ($required as $field) {
            if (empty($credentials[$field])) {
                throw new Exception("必須項目が不足しています: {$field}");
            }
        }
        
        // TODO: 実際のFacebook API接続テスト
        return ['success' => true, 'message' => 'Facebook API認証情報が設定されました'];
    }
    
    /**
     * Google Business Profile API 接続テスト
     */
    private function testGBPConnection($credentials) {
        $required = ['service_account_json'];
        foreach ($required as $field) {
            if (empty($credentials[$field])) {
                throw new Exception("必須項目が不足しています: {$field}");
            }
        }
        
        // JSONフォーマットチェック
        $json_data = json_decode($credentials['service_account_json'], true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("正しいJSON形式で入力してください");
        }
        
        // TODO: 実際のGBP API接続テスト
        return ['success' => true, 'message' => 'Google Business Profile API認証情報が設定されました'];
    }
    
    /**
     * Threads API 接続テスト
     */
    private function testThreadsConnection($credentials) {
        $required = ['app_id', 'app_secret', 'access_token'];
        foreach ($required as $field) {
            if (empty($credentials[$field])) {
                throw new Exception("必須項目が不足しています: {$field}");
            }
        }
        
        // TODO: 実際のThreads API接続テスト
        return ['success' => true, 'message' => 'Threads API認証情報が設定されました'];
    }
}
?>
