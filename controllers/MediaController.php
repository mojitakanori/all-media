<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/MediaCredential.php';

class MediaController {
    private $mediaCredential;
    
    public function __construct() {
        startSession();
        $this->mediaCredential = new MediaCredential();
    }
    
    /**
     * 媒体設定一覧表示
     */
    public function index() {
        if (!isLoggedIn()) {
            redirect('/all-media/auth/login');
        }
        
        $user_id = getCurrentUserId();
        
        // 媒体認証情報一覧取得
        $credentials = $this->mediaCredential->getAllByUser($user_id);
        
        // 媒体別にグループ化
        $media_credentials = [];
        foreach ($credentials as $cred) {
            $media_credentials[$cred['media_type']][] = $cred;
        }
        
        include __DIR__ . '/../views/media-settings.php';
    }
    
    /**
     * 特定媒体の設定ページ表示
     */
    public function show($media_type) {
        if (!isLoggedIn()) {
            redirect('/all-media/auth/login');
        }
        
        $user_id = getCurrentUserId();
        
        // サポートされている媒体かチェック
        $supported_media = ['x', 'wordpress', 'facebook', 'gbp', 'threads'];
        if (!in_array($media_type, $supported_media)) {
            redirect('/all-media/media-settings');
        }
        
        // 既存の認証情報取得
        $credentials = $this->mediaCredential->getByUserAndType($user_id, $media_type);
        
        include __DIR__ . '/../views/media-setting-detail.php';
    }
    
    /**
     * 媒体認証情報保存
     */
    public function save($media_type) {
        if (!isLoggedIn()) {
            sendJsonResponse(['success' => false, 'message' => '認証が必要です'], 401);
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendJsonResponse(['success' => false, 'message' => '不正なリクエスト'], 400);
        }
        
        $user_id = getCurrentUserId();
        
        try {
            // CSRF トークン検証
            if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                throw new Exception("不正なリクエストです");
            }
            
            $credential_name = trim($_POST['credential_name'] ?? 'default');
            if (empty($credential_name)) {
                $credential_name = 'default';
            }
            
            // 媒体別の認証情報処理
            $credentials = $this->processCredentials($media_type, $_POST);
            
            // 接続テスト
            $test_result = $this->mediaCredential->testConnection($media_type, $credentials);
            if (!$test_result['success']) {
                throw new Exception($test_result['message']);
            }
            
            // 既存の認証情報をチェック
            $existing = $this->mediaCredential->getByUserAndType($user_id, $media_type);
            
            if ($existing) {
                // 更新
                $result = $this->mediaCredential->update($existing['id'], $user_id, [
                    'credential_name' => $credential_name,
                    'credentials' => $credentials
                ]);
                $message = '認証情報を更新しました';
            } else {
                // 新規作成
                $credential_id = $this->mediaCredential->create($user_id, $media_type, [
                    'credential_name' => $credential_name,
                    'credentials' => $credentials
                ]);
                $message = '認証情報を保存しました';
            }
            
            writeLog('INFO', '媒体認証情報保存', [
                'user_id' => $user_id,
                'media_type' => $media_type,
                'credential_name' => $credential_name
            ]);
            
            sendJsonResponse([
                'success' => true, 
                'message' => $test_result['message'],
                'credential_id' => $credential_id ?? $existing['id']
            ]);
            
        } catch (Exception $e) {
            writeLog('WARN', '媒体認証情報保存失敗', [
                'user_id' => $user_id,
                'media_type' => $media_type,
                'error' => $e->getMessage()
            ]);
            sendJsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
    
    /**
     * 媒体認証情報削除
     */
    public function delete($media_type) {
        if (!isLoggedIn()) {
            sendJsonResponse(['success' => false, 'message' => '認証が必要です'], 401);
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendJsonResponse(['success' => false, 'message' => '不正なリクエスト'], 400);
        }
        
        $user_id = getCurrentUserId();
        
        try {
            // CSRF トークン検証
            if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                throw new Exception("不正なリクエストです");
            }
            
            // 認証情報取得
            $credential = $this->mediaCredential->getByUserAndType($user_id, $media_type);
            if (!$credential) {
                throw new Exception('認証情報が見つかりません');
            }
            
            $result = $this->mediaCredential->delete($credential['id'], $user_id);
            if (!$result) {
                throw new Exception('認証情報の削除に失敗しました');
            }
            
            writeLog('INFO', '媒体認証情報削除', [
                'user_id' => $user_id,
                'media_type' => $media_type,
                'credential_id' => $credential['id']
            ]);
            
            sendJsonResponse([
                'success' => true, 
                'message' => '認証情報を削除しました'
            ]);
            
        } catch (Exception $e) {
            writeLog('WARN', '媒体認証情報削除失敗', [
                'user_id' => $user_id,
                'media_type' => $media_type,
                'error' => $e->getMessage()
            ]);
            sendJsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
    
    /**
     * 媒体認証情報接続テスト
     */
    public function test($media_type) {
        if (!isLoggedIn()) {
            sendJsonResponse(['success' => false, 'message' => '認証が必要です'], 401);
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendJsonResponse(['success' => false, 'message' => '不正なリクエスト'], 400);
        }
        
        $user_id = getCurrentUserId();
        
        try {
            // CSRF トークン検証
            if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                throw new Exception("不正なリクエストです");
            }
            
            // 媒体別の認証情報処理
            $credentials = $this->processCredentials($media_type, $_POST);
            
            // 接続テスト
            $test_result = $this->mediaCredential->testConnection($media_type, $credentials);
            
            writeLog('INFO', '媒体認証テスト', [
                'user_id' => $user_id,
                'media_type' => $media_type,
                'success' => $test_result['success']
            ]);
            
            sendJsonResponse($test_result);
            
        } catch (Exception $e) {
            writeLog('WARN', '媒体認証テスト失敗', [
                'user_id' => $user_id,
                'media_type' => $media_type,
                'error' => $e->getMessage()
            ]);
            sendJsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
    
    /**
     * 媒体別認証情報処理
     */
    private function processCredentials($media_type, $post_data) {
        switch ($media_type) {
            case 'x':
                return [
                    'api_key' => trim($post_data['api_key'] ?? ''),
                    'api_secret' => trim($post_data['api_secret'] ?? ''),
                    'access_token' => trim($post_data['access_token'] ?? ''),
                    'access_token_secret' => trim($post_data['access_token_secret'] ?? ''),
                    'bearer_token' => trim($post_data['bearer_token'] ?? '')
                ];
                
            case 'wordpress':
                return [
                    'site_url' => rtrim(trim($post_data['site_url'] ?? ''), '/'),
                    'username' => trim($post_data['username'] ?? ''),
                    'app_password' => trim($post_data['app_password'] ?? ''),
                    'default_category' => trim($post_data['default_category'] ?? ''),
                    'default_status' => trim($post_data['default_status'] ?? 'publish')
                ];
                
            case 'facebook':
                return [
                    'app_id' => trim($post_data['app_id'] ?? ''),
                    'app_secret' => trim($post_data['app_secret'] ?? ''),
                    'page_access_token' => trim($post_data['page_access_token'] ?? ''),
                    'page_id' => trim($post_data['page_id'] ?? '')
                ];
                
            case 'gbp':
                return [
                    'service_account_json' => trim($post_data['service_account_json'] ?? ''),
                    'business_account_id' => trim($post_data['business_account_id'] ?? ''),
                    'location_id' => trim($post_data['location_id'] ?? '')
                ];
                
            case 'threads':
                return [
                    'app_id' => trim($post_data['app_id'] ?? ''),
                    'app_secret' => trim($post_data['app_secret'] ?? ''),
                    'access_token' => trim($post_data['access_token'] ?? ''),
                    'user_id' => trim($post_data['user_id'] ?? '')
                ];
                
            default:
                throw new Exception("サポートされていない媒体です: {$media_type}");
        }
    }
}
?>
