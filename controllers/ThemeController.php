<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Theme.php';

class ThemeController {
    private $theme;
    
    public function __construct() {
        startSession();
        $this->theme = new Theme();
    }
    
    /**
     * テーマ一覧表示
     */
    public function index() {
        if (!isLoggedIn()) {
            redirect('/all-media/auth/login');
        }
        
        $user_id = getCurrentUserId();
        
        // テーマ一覧取得
        $themes = $this->theme->getByUserAndMedia($user_id);
        $theme_stats = $this->theme->getThemeStats($user_id);
        
        // 媒体別にグループ化
        $themes_by_media = [];
        foreach ($themes as $theme) {
            $themes_by_media[$theme['media_type']][] = $theme;
        }
        
        include __DIR__ . '/../views/themes.php';
    }
    
    /**
     * 特定媒体のテーマ一覧表示
     */
    public function showByMedia($media_type) {
        if (!isLoggedIn()) {
            redirect('/all-media/auth/login');
        }
        
        $user_id = getCurrentUserId();
        
        // サポートされている媒体かチェック
        $supported_media = ['x', 'wordpress', 'facebook', 'gbp', 'threads'];
        if (!in_array($media_type, $supported_media)) {
            redirect('/all-media/themes');
        }
        
        // テーマ取得
        $themes = $this->theme->getByUserAndMedia($user_id, $media_type);
        
        include __DIR__ . '/../views/theme-media.php';
    }
    
    /**
     * テーマ作成・編集フォーム表示
     */
    public function create($media_type = null) {
        if (!isLoggedIn()) {
            redirect('/all-media/auth/login');
        }
        
        $user_id = getCurrentUserId();
        
        $theme = null;
        $is_edit = false;
        
        include __DIR__ . '/../views/theme-form.php';
    }
    
    /**
     * テーマ編集フォーム表示
     */
    public function edit($theme_id) {
        if (!isLoggedIn()) {
            redirect('/all-media/auth/login');
        }
        
        $user_id = getCurrentUserId();
        
        // テーマ取得
        $theme = $this->theme->getById($theme_id, $user_id);
        if (!$theme) {
            redirect('/all-media/themes?error=theme_not_found');
        }
        
        $is_edit = true;
        $media_type = $theme['media_type'];
        
        include __DIR__ . '/../views/theme-form.php';
    }
    
    /**
     * テーマ保存
     */
    public function save() {
        if (!isLoggedIn()) {
            sendJsonResponse(['success' => false, 'message' => '認証が必要です'], 401);
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendJsonResponse(['success' => false, 'message' => '不正なリクエスト'], 400);
        }
        
        $current_client_id = getCurrentClientId();
        if (!$current_client_id) {
            sendJsonResponse(['success' => false, 'message' => 'クライアントが選択されていません'], 400);
        }
        
        // アクセス権限チェック
        if (!$this->client->hasAccess(getCurrentUserId(), $current_client_id, 'editor')) {
            sendJsonResponse(['success' => false, 'message' => 'アクセス権限がありません'], 403);
        }
        
        try {
            // CSRF トークン検証
            if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                throw new Exception("不正なリクエストです");
            }
            
            $theme_data = [
                'theme_name' => trim($_POST['theme_name'] ?? ''),
                'media_type' => trim($_POST['media_type'] ?? ''),
                'target_audience' => trim($_POST['target_audience'] ?? ''),
                'purpose' => trim($_POST['purpose'] ?? ''),
                'keywords' => trim($_POST['keywords'] ?? ''),
                'subject' => trim($_POST['subject'] ?? ''),
                'writing_style' => trim($_POST['writing_style'] ?? ''),
                'min_length' => (int)($_POST['min_length'] ?? 0),
                'max_length' => (int)($_POST['max_length'] ?? 1000),
                'is_active' => !empty($_POST['is_active']),
                'priority' => (int)($_POST['priority'] ?? 1)
            ];
            
            // バリデーション
            $errors = $this->theme->validate($theme_data);
            if (!empty($errors)) {
                throw new Exception(implode(', ', $errors));
            }
            
            $theme_id = $_POST['theme_id'] ?? null;
            
            if ($theme_id) {
                // 更新
                $result = $this->theme->update($theme_id, $user_id, $theme_data);
                if (!$result) {
                    throw new Exception('テーマの更新に失敗しました');
                }
                $message = 'テーマを更新しました';
            } else {
                // 新規作成
                $theme_id = $this->theme->create($user_id, $theme_data['media_type'], $theme_data);
                $message = 'テーマを作成しました';
            }
            
            writeLog('INFO', 'テーマ保存', [
                'user_id' => $user_id,
                'theme_id' => $theme_id,
                'media_type' => $theme_data['media_type'],
                'theme_name' => $theme_data['theme_name']
            ]);
            
            sendJsonResponse([
                'success' => true, 
                'message' => $message,
                'theme_id' => $theme_id,
                'redirect' => '/all-media/themes/' . $theme_data['media_type']
            ]);
            
        } catch (Exception $e) {
            writeLog('WARN', 'テーマ保存失敗', [
                'user_id' => $user_id,
                'error' => $e->getMessage()
            ]);
            sendJsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
    
    /**
     * テーマ削除
     */
    public function delete($theme_id) {
        if (!isLoggedIn()) {
            sendJsonResponse(['success' => false, 'message' => '認証が必要です'], 401);
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendJsonResponse(['success' => false, 'message' => '不正なリクエスト'], 400);
        }
        
        $current_client_id = getCurrentClientId();
        if (!$current_client_id) {
            sendJsonResponse(['success' => false, 'message' => 'クライアントが選択されていません'], 400);
        }
        
        // アクセス権限チェック
        if (!$this->client->hasAccess(getCurrentUserId(), $current_client_id, 'editor')) {
            sendJsonResponse(['success' => false, 'message' => 'アクセス権限がありません'], 403);
        }
        
        try {
            // CSRF トークン検証
            if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                throw new Exception("不正なリクエストです");
            }
            
            $result = $this->theme->delete($theme_id, $current_client_id);
            if (!$result) {
                throw new Exception('テーマの削除に失敗しました');
            }
            
            writeLog('INFO', 'テーマ削除', [
                'client_id' => $current_client_id,
                'theme_id' => $theme_id
            ]);
            
            sendJsonResponse([
                'success' => true, 
                'message' => 'テーマを削除しました'
            ]);
            
        } catch (Exception $e) {
            writeLog('WARN', 'テーマ削除失敗', [
                'client_id' => $current_client_id,
                'theme_id' => $theme_id,
                'error' => $e->getMessage()
            ]);
            sendJsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
    
    /**
     * テーマ有効/無効切り替え
     */
    public function toggle($theme_id) {
        if (!isLoggedIn()) {
            sendJsonResponse(['success' => false, 'message' => '認証が必要です'], 401);
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendJsonResponse(['success' => false, 'message' => '不正なリクエスト'], 400);
        }
        
        $current_client_id = getCurrentClientId();
        if (!$current_client_id) {
            sendJsonResponse(['success' => false, 'message' => 'クライアントが選択されていません'], 400);
        }
        
        // アクセス権限チェック
        if (!$this->client->hasAccess(getCurrentUserId(), $current_client_id, 'editor')) {
            sendJsonResponse(['success' => false, 'message' => 'アクセス権限がありません'], 403);
        }
        
        try {
            // CSRF トークン検証
            if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                throw new Exception("不正なリクエストです");
            }
            
            $result = $this->theme->toggleActive($theme_id, $current_client_id);
            if (!$result) {
                throw new Exception('テーマの状態変更に失敗しました');
            }
            
            writeLog('INFO', 'テーマ状態変更', [
                'client_id' => $current_client_id,
                'theme_id' => $theme_id
            ]);
            
            sendJsonResponse([
                'success' => true, 
                'message' => 'テーマの状態を変更しました'
            ]);
            
        } catch (Exception $e) {
            writeLog('WARN', 'テーマ状態変更失敗', [
                'client_id' => $current_client_id,
                'theme_id' => $theme_id,
                'error' => $e->getMessage()
            ]);
            sendJsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
}
?>
