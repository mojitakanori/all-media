<?php
require_once __DIR__ . '/../config/config.php';

class PostingSchedule {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    /**
     * スケジュール作成
     */
    public function create($user_id, $media_type, $schedule_data) {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO posting_schedules (
                    user_id, media_type, days_of_week, times, timezone, is_active
                ) VALUES (?, ?, ?, ?, ?, ?)"
            );
            
            $stmt->execute([
                $user_id,
                $media_type,
                json_encode($schedule_data['days_of_week'], JSON_UNESCAPED_UNICODE),
                json_encode($schedule_data['times'], JSON_UNESCAPED_UNICODE),
                $schedule_data['timezone'] ?? 'Asia/Tokyo',
                $schedule_data['is_active'] ? 1 : 0
            ]);
            
            return $this->db->lastInsertId();
        } catch (Exception $e) {
            writeLog('ERROR', 'スケジュール作成エラー: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * スケジュール更新
     */
    public function update($schedule_id, $user_id, $schedule_data) {
        try {
            $stmt = $this->db->prepare(
                "UPDATE posting_schedules SET 
                    days_of_week = ?, times = ?, timezone = ?, is_active = ?
                 WHERE id = ? AND user_id = ?"
            );
            
            return $stmt->execute([
                json_encode($schedule_data['days_of_week'], JSON_UNESCAPED_UNICODE),
                json_encode($schedule_data['times'], JSON_UNESCAPED_UNICODE),
                $schedule_data['timezone'] ?? 'Asia/Tokyo',
                $schedule_data['is_active'] ? 1 : 0,
                $schedule_id,
                $user_id
            ]);
        } catch (Exception $e) {
            writeLog('ERROR', 'スケジュール更新エラー: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * スケジュール取得（ID指定）
     */
    public function getById($schedule_id, $user_id) {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM posting_schedules WHERE id = ? AND user_id = ?"
            );
            $stmt->execute([$schedule_id, $user_id]);
            $result = $stmt->fetch();
            
            if ($result) {
                $result['days_of_week'] = json_decode($result['days_of_week'], true);
                $result['times'] = json_decode($result['times'], true);
            }
            
            return $result;
        } catch (Exception $e) {
            writeLog('ERROR', 'スケジュール取得エラー: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * スケジュール一覧取得（ユーザー・媒体別）
     */
    public function getByUserAndMedia($user_id, $media_type = null) {
        try {
            if ($media_type) {
                $stmt = $this->db->prepare(
                    "SELECT * FROM posting_schedules 
                     WHERE user_id = ? AND media_type = ? 
                     ORDER BY is_active DESC, media_type, created_at DESC"
                );
                $stmt->execute([$user_id, $media_type]);
            } else {
                $stmt = $this->db->prepare(
                    "SELECT * FROM posting_schedules 
                     WHERE user_id = ? 
                     ORDER BY is_active DESC, media_type, created_at DESC"
                );
                $stmt->execute([$user_id]);
            }
            
            $results = $stmt->fetchAll();
            
            foreach ($results as &$result) {
                $result['days_of_week'] = json_decode($result['days_of_week'], true);
                $result['times'] = json_decode($result['times'], true);
            }
            
            return $results;
        } catch (Exception $e) {
            writeLog('ERROR', 'スケジュール一覧取得エラー: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * アクティブなスケジュール取得（媒体別）
     */
    public function getActiveSchedules($user_id, $media_type) {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM posting_schedules 
                 WHERE user_id = ? AND media_type = ? AND is_active = 1
                 ORDER BY created_at ASC"
            );
            $stmt->execute([$user_id, $media_type]);
            $results = $stmt->fetchAll();
            
            foreach ($results as &$result) {
                $result['days_of_week'] = json_decode($result['days_of_week'], true);
                $result['times'] = json_decode($result['times'], true);
            }
            
            return $results;
        } catch (Exception $e) {
            writeLog('ERROR', 'アクティブスケジュール取得エラー: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * スケジュール削除
     */
    public function delete($schedule_id, $user_id) {
        try {
            $stmt = $this->db->prepare(
                "DELETE FROM posting_schedules WHERE id = ? AND user_id = ?"
            );
            return $stmt->execute([$schedule_id, $user_id]);
        } catch (Exception $e) {
            writeLog('ERROR', 'スケジュール削除エラー: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * スケジュール有効/無効切り替え
     */
    public function toggleActive($schedule_id, $user_id) {
        try {
            $stmt = $this->db->prepare(
                "UPDATE posting_schedules SET is_active = NOT is_active WHERE id = ? AND user_id = ?"
            );
            return $stmt->execute([$schedule_id, $user_id]);
        } catch (Exception $e) {
            writeLog('ERROR', 'スケジュール有効切り替えエラー: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * 媒体別スケジュール統計取得
     */
    public function getScheduleStats($user_id) {
        try {
            $stmt = $this->db->prepare(
                "SELECT 
                    media_type,
                    COUNT(*) as total_schedules,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_schedules
                 FROM posting_schedules 
                 WHERE user_id = ?
                 GROUP BY media_type"
            );
            $stmt->execute([$user_id]);
            
            $results = $stmt->fetchAll();
            $stats = [];
            
            foreach ($results as $result) {
                $stats[$result['media_type']] = [
                    'total' => $result['total_schedules'],
                    'active' => $result['active_schedules']
                ];
            }
            
            return $stats;
        } catch (Exception $e) {
            writeLog('ERROR', 'スケジュール統計取得エラー: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * 現在時刻に実行すべきスケジュール取得
     */
    public function getSchedulesToExecute($current_time = null, $timezone = 'Asia/Tokyo') {
        try {
            if (!$current_time) {
                $current_time = new DateTime('now', new DateTimeZone($timezone));
            }
            
            $current_day = strtolower($current_time->format('l')); // monday, tuesday, etc.
            $current_time_str = $current_time->format('H:i');
            
            $stmt = $this->db->prepare(
                "SELECT ps.*, u.daily_post_limit 
                 FROM posting_schedules ps
                 INNER JOIN users u ON ps.user_id = u.id
                 WHERE ps.is_active = 1 AND u.is_active = 1"
            );
            $stmt->execute();
            $schedules = $stmt->fetchAll();
            
            $executable_schedules = [];
            
            foreach ($schedules as $schedule) {
                $days_of_week = json_decode($schedule['days_of_week'], true);
                $times = json_decode($schedule['times'], true);
                
                // 今日の曜日がスケジュールに含まれているかチェック
                if (in_array($current_day, $days_of_week)) {
                    // 現在時刻がスケジュールの時間に含まれているかチェック
                    if (in_array($current_time_str, $times)) {
                        $executable_schedules[] = $schedule;
                    }
                }
            }
            
            return $executable_schedules;
        } catch (Exception $e) {
            writeLog('ERROR', '実行可能スケジュール取得エラー: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * バリデーション
     */
    public function validate($schedule_data) {
        $errors = [];
        
        if (empty($schedule_data['media_type'])) {
            $errors[] = '媒体タイプは必須です';
        }
        
        $valid_media_types = ['x', 'wordpress', 'facebook', 'gbp', 'threads'];
        if (!in_array($schedule_data['media_type'], $valid_media_types)) {
            $errors[] = '無効な媒体タイプです';
        }
        
        if (empty($schedule_data['days_of_week']) || !is_array($schedule_data['days_of_week'])) {
            $errors[] = '曜日を選択してください';
        }
        
        $valid_days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
        foreach ($schedule_data['days_of_week'] as $day) {
            if (!in_array($day, $valid_days)) {
                $errors[] = '無効な曜日が含まれています';
                break;
            }
        }
        
        if (empty($schedule_data['times']) || !is_array($schedule_data['times'])) {
            $errors[] = '時間を選択してください';
        }
        
        foreach ($schedule_data['times'] as $time) {
            if (!preg_match('/^([0-1]?[0-9]|2[0-3]):[0-5][0-9]$/', $time)) {
                $errors[] = '無効な時間形式が含まれています（HH:MM形式で入力してください）';
                break;
            }
        }
        
        return $errors;
    }
    
    /**
     * スケジュールの投稿枠数計算
     */
    public function calculatePostSlots($schedule_data) {
        $days_count = count($schedule_data['days_of_week']);
        $times_count = count($schedule_data['times']);
        return $days_count * $times_count; // 週間の投稿枠数
    }
}
?>
