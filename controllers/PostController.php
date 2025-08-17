<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/PostCreator.php';
require_once __DIR__ . '/../classes/Theme.php';

class PostController {
    private $postCreator;
    private $theme;
    
    public function __construct() {
        startSession();
        $this->postCreator = new PostCreator();
        $this->theme = new Theme();
    }
    
    /**
     * 投稿作成ページ表示
     */
    public function create($media_type = null) {
        if (!isLoggedIn()) {
            redirect('/all-media/auth/login');
        }
        
        $user_id = getCurrentUserId();
        
        // 利用可能な媒体
        $supported_media = ['x', 'wordpress', 'facebook', 'gbp', 'threads'];
        
        // 媒体タイプのバリデーション
        if ($media_type && !in_array($media_type, $supported_media)) {
            redirect('/all-media/posts/create');
        }
        
        // ユーザーのテーマ一覧取得（全媒体）
        $all_themes = [];
        foreach ($supported_media as $media) {
            $media_themes = $this->theme->getByUserAndMedia($user_id, $media);
            $all_themes = array_merge($all_themes, $media_themes);
        }
        $themes = $all_themes;
        
        // 媒体別投稿可能性チェック
        $media_status = [];
        foreach ($supported_media as $media) {
            $poster_class = $this->getPosterClass($media);
            if ($poster_class) {
                $poster = new $poster_class();
                $media_status[$media] = $poster->canPost($user_id);
            }
        }
        
        include __DIR__ . '/../views/post-create.php';
    }
    
    /**
     * プレビュー生成
     */
    public function preview() {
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
            
            $media_type = $_POST['media_type'] ?? '';
            $content_type = $_POST['content_type'] ?? 'manual'; // manual or theme
            
            // 投稿データ準備
            if ($content_type === 'theme') {
                $theme_id = $_POST['theme_id'] ?? '';
                if (empty($theme_id)) {
                    throw new Exception('テーマを選択してください');
                }
                
                // テーマから投稿生成
                $post_data = $this->postCreator->generatePostFromTheme($user_id, $media_type);
            } else {
                // 手動入力
                $post_data = [
                    'content' => $_POST['content'] ?? '',
                    'title' => $_POST['title'] ?? '',
                    'media_type' => $media_type
                ];
                
                if (empty($post_data['content'])) {
                    throw new Exception('投稿内容を入力してください');
                }
            }
            
            // プレビュー生成
            $poster_class = $this->getPosterClass($media_type);
            if (!$poster_class) {
                throw new Exception('サポートされていない媒体です');
            }
            
            $poster = new $poster_class();
            $preview = $poster->generatePreview($post_data);
            
            sendJsonResponse([
                'success' => true,
                'preview' => $preview,
                'post_data' => $post_data
            ]);
            
        } catch (Exception $e) {
            writeLog('WARN', '投稿プレビュー生成エラー', [
                'user_id' => $user_id,
                'error' => $e->getMessage()
            ]);
            sendJsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
    
    /**
     * 投稿実行
     */
    public function execute() {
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
            
            $media_type = $_POST['media_type'] ?? '';
            $content_type = $_POST['content_type'] ?? 'manual';
            
            // 日次投稿制限チェック
            if (!$this->postCreator->checkDailyPostLimit($user_id, $media_type)) {
                throw new Exception('本日の投稿制限に達しています');
            }
            
            // 投稿データ準備
            if ($content_type === 'theme') {
                $theme_id = $_POST['theme_id'] ?? '';
                if (empty($theme_id)) {
                    throw new Exception('テーマを選択してください');
                }
                
                $post_data = $this->postCreator->generatePostFromTheme($user_id, $media_type);
            } else {
                $post_data = [
                    'content' => $_POST['content'] ?? '',
                    'title' => $_POST['title'] ?? '',
                    'media_type' => $media_type
                ];
            }
            
            // 投稿実行
            $result = $this->postCreator->createPost($user_id, $media_type, $post_data);
            
            // 投稿履歴保存
            $history_id = $this->postCreator->savePostHistory($user_id, $media_type, $post_data, $result);
            
            // 成功時は日次投稿数を更新
            if ($result['success']) {
                $this->postCreator->updateDailyPostCount($user_id, $media_type);
            }
            
            writeLog('INFO', '投稿実行完了', [
                'user_id' => $user_id,
                'media_type' => $media_type,
                'success' => $result['success'],
                'history_id' => $history_id
            ]);
            
            sendJsonResponse([
                'success' => $result['success'],
                'message' => $result['message'],
                'post_url' => $result['post_url'] ?? null,
                'history_id' => $history_id
            ]);
            
        } catch (Exception $e) {
            writeLog('WARN', '投稿実行エラー', [
                'user_id' => $user_id,
                'error' => $e->getMessage()
            ]);
            sendJsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
    
    /**
     * 投稿履歴一覧
     */
    public function history() {
        if (!isLoggedIn()) {
            redirect('/all-media/auth/login');
        }
        
        $user_id = getCurrentUserId();
        
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // ページネーション
            $page = $_GET['page'] ?? 1;
            $limit = 20;
            $offset = ($page - 1) * $limit;
            
            // 投稿履歴取得
            $stmt = $db->prepare(
                "SELECT * FROM post_history 
                 WHERE user_id = ? 
                 ORDER BY created_at DESC 
                 LIMIT ? OFFSET ?"
            );
            $stmt->execute([$user_id, $limit, $offset]);
            $posts = $stmt->fetchAll();
            
            // 総件数取得
            $stmt = $db->prepare("SELECT COUNT(*) as total FROM post_history WHERE user_id = ?");
            $stmt->execute([$user_id]);
            $total = $stmt->fetch()['total'];
            
            // 統計情報
            $stmt = $db->prepare(
                "SELECT 
                    media_type,
                    COUNT(*) as total_posts,
                    SUM(CASE WHEN status = 'posted' THEN 1 ELSE 0 END) as successful_posts,
                    MAX(posted_at) as last_posted
                 FROM post_history 
                 WHERE user_id = ?
                 GROUP BY media_type"
            );
            $stmt->execute([$user_id]);
            $stats = $stmt->fetchAll();
            
            include __DIR__ . '/../views/post-history.php';
            
        } catch (Exception $e) {
            writeLog('ERROR', '投稿履歴取得エラー: ' . $e->getMessage());
            redirect('/all-media/dashboard?error=history_error');
        }
    }
    
    /**
     * 投稿詳細表示
     */
    public function detail($history_id) {
        if (!isLoggedIn()) {
            redirect('/all-media/auth/login');
        }
        
        $user_id = getCurrentUserId();
        
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            $stmt = $db->prepare(
                "SELECT * FROM post_history WHERE id = ? AND user_id = ?"
            );
            $stmt->execute([$history_id, $user_id]);
            $post = $stmt->fetch();
            
            if (!$post) {
                redirect('/all-media/posts/history?error=not_found');
            }
            
            // プロンプトデータのデコード
            if ($post['prompt_data']) {
                $post['prompt_data'] = json_decode($post['prompt_data'], true);
            }
            
            include __DIR__ . '/../views/post-detail.php';
            
        } catch (Exception $e) {
            writeLog('ERROR', '投稿詳細取得エラー: ' . $e->getMessage());
            redirect('/all-media/posts/history?error=detail_error');
        }
    }
    
    /**
     * 媒体別投稿クラス取得
     */
    private function getPosterClass($media_type) {
        $poster_classes = [
            'x' => 'XPoster',
            'wordpress' => 'WordPressPoster',
            'facebook' => 'FacebookPoster',
            'gbp' => 'GBPPoster',
            'threads' => 'ThreadsPoster'
        ];
        
        if (!isset($poster_classes[$media_type])) {
            return null;
        }
        
        $class_name = $poster_classes[$media_type];
        $class_file = __DIR__ . "/../classes/posting/{$class_name}.php";
        
        if (file_exists($class_file)) {
            require_once $class_file;
            return $class_name;
        }
        
        return null;
    }
}
?>
