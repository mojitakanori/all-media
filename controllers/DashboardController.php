<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Client.php';

class DashboardController {
    private $user;
    private $client;
    
    public function __construct() {
        startSession();
        $this->user = new User();
        $this->client = new Client();
    }
    
    /**
     * ダッシュボード表示
     */
    public function index() {
        if (!isLoggedIn()) {
            redirect('/all-media/auth/login');
        }
        
        $user_id = getCurrentUserId();
        
        // 統計データ初期化
        $today_posts = 0;
        $month_posts = 0;
        $active_themes = 0;
        $configured_media = 0;
        $media_status = [
            'x' => ['configured' => false, 'themes' => 0, 'schedules' => 0],
            'wordpress' => ['configured' => false, 'themes' => 0, 'schedules' => 0],
            'facebook' => ['configured' => false, 'themes' => 0, 'schedules' => 0],
            'gbp' => ['configured' => false, 'themes' => 0, 'schedules' => 0],
            'threads' => ['configured' => false, 'themes' => 0, 'schedules' => 0],
        ];
        
        // ユーザーの統計データを取得
        $stats = $this->getUserStats($user_id);
        $today_posts = $stats['today_posts'];
        $month_posts = $stats['month_posts'];
        $active_themes = $stats['active_themes'];
        $configured_media = $stats['configured_media'];
        $media_status = $stats['media_status'];
        
        include __DIR__ . '/../views/dashboard.php';
    }
    

    
    /**
     * ユーザー統計データ取得
     */
    private function getUserStats($user_id) {
        try {
            $database = new Database();
            $db = $database->getConnection();
            
            // 今日の投稿数
            $stmt = $db->prepare(
                "SELECT COUNT(*) as count FROM post_history 
                 WHERE user_id = ? AND DATE(created_at) = CURDATE() AND status = 'posted'"
            );
            $stmt->execute([$user_id]);
            $today_posts = $stmt->fetch()['count'];
            
            // 今月の投稿数
            $stmt = $db->prepare(
                "SELECT COUNT(*) as count FROM post_history 
                 WHERE user_id = ? AND YEAR(created_at) = YEAR(NOW()) AND MONTH(created_at) = MONTH(NOW()) AND status = 'posted'"
            );
            $stmt->execute([$user_id]);
            $month_posts = $stmt->fetch()['count'];
            
            // アクティブなテーマ数
            $stmt = $db->prepare(
                "SELECT COUNT(*) as count FROM themes WHERE user_id = ? AND is_active = 1"
            );
            $stmt->execute([$user_id]);
            $active_themes = $stmt->fetch()['count'];
            
            // 媒体別ステータス
            $media_types = ['x', 'wordpress', 'facebook', 'gbp', 'threads'];
            $media_status = [];
            $configured_count = 0;
            
            foreach ($media_types as $media_type) {
                // 認証情報の設定状況
                $stmt = $db->prepare(
                    "SELECT COUNT(*) as count FROM media_credentials 
                     WHERE user_id = ? AND media_type = ? AND is_active = 1"
                );
                $stmt->execute([$user_id, $media_type]);
                $configured = $stmt->fetch()['count'] > 0;
                
                if ($configured) {
                    $configured_count++;
                }
                
                // テーマ数
                $stmt = $db->prepare(
                    "SELECT COUNT(*) as count FROM themes 
                     WHERE user_id = ? AND media_type = ? AND is_active = 1"
                );
                $stmt->execute([$user_id, $media_type]);
                $themes = $stmt->fetch()['count'];
                
                // スケジュール数
                $stmt = $db->prepare(
                    "SELECT COUNT(*) as count FROM posting_schedules 
                     WHERE user_id = ? AND media_type = ? AND is_active = 1"
                );
                $stmt->execute([$user_id, $media_type]);
                $schedules = $stmt->fetch()['count'];
                
                $media_status[$media_type] = [
                    'configured' => $configured,
                    'themes' => $themes,
                    'schedules' => $schedules
                ];
            }
            
            return [
                'today_posts' => $today_posts,
                'month_posts' => $month_posts,
                'active_themes' => $active_themes,
                'configured_media' => $configured_count,
                'media_status' => $media_status
            ];
            
        } catch (Exception $e) {
            writeLog('ERROR', 'ユーザー統計取得エラー', ['user_id' => $user_id, 'error' => $e->getMessage()]);
            
            return [
                'today_posts' => 0,
                'month_posts' => 0,
                'active_themes' => 0,
                'configured_media' => 0,
                'media_status' => [
                    'x' => ['configured' => false, 'themes' => 0, 'schedules' => 0],
                    'wordpress' => ['configured' => false, 'themes' => 0, 'schedules' => 0],
                    'facebook' => ['configured' => false, 'themes' => 0, 'schedules' => 0],
                    'gbp' => ['configured' => false, 'themes' => 0, 'schedules' => 0],
                    'threads' => ['configured' => false, 'themes' => 0, 'schedules' => 0],
                ]
            ];
        }
    }
}
?>
