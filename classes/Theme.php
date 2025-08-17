<?php
require_once __DIR__ . '/../config/config.php';

class Theme {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    /**
     * テーマ作成
     */
    public function create($user_id, $media_type, $theme_data) {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO themes (
                    user_id, media_type, theme_name, target_audience, purpose, 
                    keywords, subject, writing_style, min_length, max_length, 
                    is_active, priority
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            
            $stmt->execute([
                $user_id,
                $media_type,
                $theme_data['theme_name'],
                $theme_data['target_audience'],
                $theme_data['purpose'],
                $theme_data['keywords'],
                $theme_data['subject'],
                $theme_data['writing_style'],
                $theme_data['min_length'],
                $theme_data['max_length'],
                $theme_data['is_active'] ? 1 : 0,
                $theme_data['priority'] ?? 1
            ]);
            
            return $this->db->lastInsertId();
        } catch (Exception $e) {
            writeLog('ERROR', 'テーマ作成エラー: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * テーマ更新
     */
    public function update($theme_id, $user_id, $theme_data) {
        try {
            $stmt = $this->db->prepare(
                "UPDATE themes SET 
                    theme_name = ?, target_audience = ?, purpose = ?, 
                    keywords = ?, subject = ?, writing_style = ?, 
                    min_length = ?, max_length = ?, is_active = ?, priority = ?
                 WHERE id = ? AND user_id = ?"
            );
            
            return $stmt->execute([
                $theme_data['theme_name'],
                $theme_data['target_audience'],
                $theme_data['purpose'],
                $theme_data['keywords'],
                $theme_data['subject'],
                $theme_data['writing_style'],
                $theme_data['min_length'],
                $theme_data['max_length'],
                $theme_data['is_active'] ? 1 : 0,
                $theme_data['priority'] ?? 1,
                $theme_id,
                $user_id
            ]);
        } catch (Exception $e) {
            writeLog('ERROR', 'テーマ更新エラー: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * テーマ取得（ID指定）
     */
    public function getById($theme_id, $user_id) {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM themes WHERE id = ? AND user_id = ?"
            );
            $stmt->execute([$theme_id, $user_id]);
            return $stmt->fetch();
        } catch (Exception $e) {
            writeLog('ERROR', 'テーマ取得エラー: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * テーマ一覧取得（ユーザー・媒体別）
     */
    public function getByUserAndMedia($user_id, $media_type = null) {
        try {
            if ($media_type) {
                $stmt = $this->db->prepare(
                    "SELECT * FROM themes 
                     WHERE user_id = ? AND media_type = ? 
                     ORDER BY is_active DESC, priority ASC, theme_name ASC"
                );
                $stmt->execute([$user_id, $media_type]);
            } else {
                $stmt = $this->db->prepare(
                    "SELECT * FROM themes 
                     WHERE user_id = ? 
                     ORDER BY media_type, is_active DESC, priority ASC, theme_name ASC"
                );
                $stmt->execute([$user_id]);
            }
            
            return $stmt->fetchAll();
        } catch (Exception $e) {
            writeLog('ERROR', 'テーマ一覧取得エラー: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * アクティブなテーマ取得（媒体別）
     */
    public function getActiveThemes($user_id, $media_type) {
        try {
            $stmt = $this->db->prepare(
                "SELECT * FROM themes 
                 WHERE user_id = ? AND media_type = ? AND is_active = 1
                 ORDER BY priority ASC, id ASC"
            );
            $stmt->execute([$user_id, $media_type]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            writeLog('ERROR', 'アクティブテーマ取得エラー: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * テーマ削除
     */
    public function delete($theme_id, $user_id) {
        try {
            $stmt = $this->db->prepare(
                "DELETE FROM themes WHERE id = ? AND user_id = ?"
            );
            return $stmt->execute([$theme_id, $user_id]);
        } catch (Exception $e) {
            writeLog('ERROR', 'テーマ削除エラー: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * テーマ有効/無効切り替え
     */
    public function toggleActive($theme_id, $user_id) {
        try {
            $stmt = $this->db->prepare(
                "UPDATE themes SET is_active = NOT is_active WHERE id = ? AND user_id = ?"
            );
            return $stmt->execute([$theme_id, $user_id]);
        } catch (Exception $e) {
            writeLog('ERROR', 'テーマ有効切り替えエラー: ' . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * 媒体別テーマ統計取得
     */
    public function getThemeStats($user_id) {
        try {
            $stmt = $this->db->prepare(
                "SELECT 
                    media_type,
                    COUNT(*) as total_themes,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_themes
                 FROM themes 
                 WHERE user_id = ?
                 GROUP BY media_type"
            );
            $stmt->execute([$user_id]);
            
            $results = $stmt->fetchAll();
            $stats = [];
            
            foreach ($results as $result) {
                $stats[$result['media_type']] = [
                    'total' => $result['total_themes'],
                    'active' => $result['active_themes']
                ];
            }
            
            return $stats;
        } catch (Exception $e) {
            writeLog('ERROR', 'テーマ統計取得エラー: ' . $e->getMessage());
            return [];
        }
    }
    
    /**
     * ランダム/ラウンドロビンでテーマ選択
     */
    public function selectThemeForPosting($user_id, $media_type, $method = 'round_robin') {
        try {
            $active_themes = $this->getActiveThemes($user_id, $media_type);
            
            if (empty($active_themes)) {
                return null;
            }
            
            if ($method === 'random') {
                // ランダム選択
                return $active_themes[array_rand($active_themes)];
            } else {
                // ラウンドロビン（優先度順）
                return $active_themes[0];
            }
        } catch (Exception $e) {
            writeLog('ERROR', 'テーマ選択エラー: ' . $e->getMessage());
            return null;
        }
    }
    
    /**
     * バリデーション
     */
    public function validate($theme_data) {
        $errors = [];
        
        if (empty($theme_data['theme_name'])) {
            $errors[] = 'テーマ名は必須です';
        }
        
        if (empty($theme_data['media_type'])) {
            $errors[] = '媒体タイプは必須です';
        }
        
        $valid_media_types = ['x', 'wordpress', 'facebook', 'gbp', 'threads'];
        if (!in_array($theme_data['media_type'], $valid_media_types)) {
            $errors[] = '無効な媒体タイプです';
        }
        
        if (!empty($theme_data['min_length']) && !empty($theme_data['max_length'])) {
            if ((int)$theme_data['min_length'] > (int)$theme_data['max_length']) {
                $errors[] = '文字数下限が上限を超えています';
            }
        }
        
        if (!empty($theme_data['min_length']) && (int)$theme_data['min_length'] < 0) {
            $errors[] = '文字数下限は0以上で入力してください';
        }
        
        if (!empty($theme_data['max_length']) && (int)$theme_data['max_length'] <= 0) {
            $errors[] = '文字数上限は1以上で入力してください';
        }
        
        return $errors;
    }
}
?>
