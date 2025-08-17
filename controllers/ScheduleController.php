<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/PostingSchedule.php';

class ScheduleController {
    private $schedule;
    
    public function __construct() {
        startSession();
        $this->schedule = new PostingSchedule();
    }
    
    /**
     * スケジュール一覧表示
     */
    public function index() {
        if (!isLoggedIn()) {
            redirect('/all-media/auth/login');
        }
        
        $user_id = getCurrentUserId();
        
        // スケジュール一覧取得
        $schedules = $this->schedule->getByUserAndMedia($user_id);
        $schedule_stats = $this->schedule->getScheduleStats($user_id);
        
        // 媒体別にグループ化
        $schedules_by_media = [];
        foreach ($schedules as $schedule) {
            $schedules_by_media[$schedule['media_type']][] = $schedule;
        }
        
        include __DIR__ . '/../views/schedules.php';
    }
    
    /**
     * 特定媒体のスケジュール一覧表示
     */
    public function showByMedia($media_type) {
        if (!isLoggedIn()) {
            redirect('/all-media/auth/login');
        }
        
        $user_id = getCurrentUserId();
        
        // サポートされている媒体かチェック
        $supported_media = ['x', 'wordpress', 'facebook', 'gbp', 'threads'];
        if (!in_array($media_type, $supported_media)) {
            redirect('/all-media/schedules');
        }
        
        // スケジュール取得
        $schedules = $this->schedule->getByUserAndMedia($user_id, $media_type);
        
        include __DIR__ . '/../views/schedule-media.php';
    }
    
    /**
     * スケジュール作成・編集フォーム表示
     */
    public function create($media_type = null) {
        if (!isLoggedIn()) {
            redirect('/all-media/auth/login');
        }
        
        $schedule = null;
        $is_edit = false;
        
        include __DIR__ . '/../views/schedule-form.php';
    }
    
    /**
     * スケジュール編集フォーム表示
     */
    public function edit($schedule_id) {
        if (!isLoggedIn()) {
            redirect('/all-media/auth/login');
        }
        
        $user_id = getCurrentUserId();
        
        // スケジュール取得
        $schedule = $this->schedule->getById($schedule_id, $user_id);
        if (!$schedule) {
            redirect('/all-media/schedules?error=schedule_not_found');
        }
        
        $is_edit = true;
        $media_type = $schedule['media_type'];
        
        include __DIR__ . '/../views/schedule-form.php';
    }
    
    /**
     * スケジュール保存
     */
    public function save() {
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
            
            $schedule_data = [
                'media_type' => trim($_POST['media_type'] ?? ''),
                'days_of_week' => $_POST['days_of_week'] ?? [],
                'times' => $_POST['times'] ?? [],
                'timezone' => trim($_POST['timezone'] ?? 'Asia/Tokyo'),
                'is_active' => !empty($_POST['is_active'])
            ];
            
            // バリデーション
            $errors = $this->schedule->validate($schedule_data);
            if (!empty($errors)) {
                throw new Exception(implode(', ', $errors));
            }
            
            $schedule_id = $_POST['schedule_id'] ?? null;
            
            if ($schedule_id) {
                // 更新
                $result = $this->schedule->update($schedule_id, $user_id, $schedule_data);
                if (!$result) {
                    throw new Exception('スケジュールの更新に失敗しました');
                }
                $message = 'スケジュールを更新しました';
            } else {
                // 新規作成
                $schedule_id = $this->schedule->create($user_id, $schedule_data['media_type'], $schedule_data);
                $message = 'スケジュールを作成しました';
            }
            
            // 投稿枠数を計算
            $post_slots = $this->schedule->calculatePostSlots($schedule_data);
            
            writeLog('INFO', 'スケジュール保存', [
                'user_id' => $user_id,
                'schedule_id' => $schedule_id,
                'media_type' => $schedule_data['media_type'],
                'post_slots' => $post_slots
            ]);
            
            sendJsonResponse([
                'success' => true, 
                'message' => $message,
                'schedule_id' => $schedule_id,
                'post_slots' => $post_slots,
                'redirect' => '/all-media/schedules/' . $schedule_data['media_type']
            ]);
            
        } catch (Exception $e) {
            writeLog('WARN', 'スケジュール保存失敗', [
                'user_id' => $user_id,
                'error' => $e->getMessage()
            ]);
            sendJsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
    
    /**
     * スケジュール削除
     */
    public function delete($schedule_id) {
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
            
            $result = $this->schedule->delete($schedule_id, $user_id);
            if (!$result) {
                throw new Exception('スケジュールの削除に失敗しました');
            }
            
            writeLog('INFO', 'スケジュール削除', [
                'user_id' => $user_id,
                'schedule_id' => $schedule_id
            ]);
            
            sendJsonResponse([
                'success' => true, 
                'message' => 'スケジュールを削除しました'
            ]);
            
        } catch (Exception $e) {
            writeLog('WARN', 'スケジュール削除失敗', [
                'user_id' => $user_id,
                'schedule_id' => $schedule_id,
                'error' => $e->getMessage()
            ]);
            sendJsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
    
    /**
     * スケジュール有効/無効切り替え
     */
    public function toggle($schedule_id) {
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
            
            $result = $this->schedule->toggleActive($schedule_id, $user_id);
            if (!$result) {
                throw new Exception('スケジュールの状態変更に失敗しました');
            }
            
            writeLog('INFO', 'スケジュール状態変更', [
                'user_id' => $user_id,
                'schedule_id' => $schedule_id
            ]);
            
            sendJsonResponse([
                'success' => true, 
                'message' => 'スケジュールの状態を変更しました'
            ]);
            
        } catch (Exception $e) {
            writeLog('WARN', 'スケジュール状態変更失敗', [
                'user_id' => $user_id,
                'schedule_id' => $schedule_id,
                'error' => $e->getMessage()
            ]);
            sendJsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
}
?>
