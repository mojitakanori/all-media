-- マイグレーション: クライアント概念を削除してシンプルな構造に変更
-- 実行前に必ずデータベースのバックアップを取ってください

-- 1. daily_post_limitをusersテーブルに追加
ALTER TABLE users ADD COLUMN daily_post_limit INT DEFAULT 10 AFTER role;

-- 2. 既存データを移行する準備（テーマテーブル）
-- 既存のテーマをユーザーIDに基づいて移行
UPDATE themes t 
INNER JOIN user_clients uc ON t.client_id = uc.client_id 
SET t.client_id = uc.user_id;

-- テーマテーブルの構造を変更
ALTER TABLE themes 
DROP FOREIGN KEY themes_ibfk_1,
CHANGE COLUMN client_id user_id INT NOT NULL,
ADD FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

-- 3. 媒体認証情報テーブルの移行
UPDATE media_credentials mc 
INNER JOIN user_clients uc ON mc.client_id = uc.client_id 
SET mc.client_id = uc.user_id;

ALTER TABLE media_credentials 
DROP FOREIGN KEY media_credentials_ibfk_1,
CHANGE COLUMN client_id user_id INT NOT NULL,
ADD FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

-- unique制約を更新
ALTER TABLE media_credentials 
DROP INDEX unique_client_media_name,
ADD UNIQUE KEY unique_user_media_name (user_id, media_type, credential_name);

-- 4. 投稿スケジュールテーブルの移行
UPDATE posting_schedules ps 
INNER JOIN user_clients uc ON ps.client_id = uc.client_id 
SET ps.client_id = uc.user_id;

ALTER TABLE posting_schedules 
DROP FOREIGN KEY posting_schedules_ibfk_1,
CHANGE COLUMN client_id user_id INT NOT NULL,
ADD FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

-- 5. 投稿履歴テーブルの移行
UPDATE post_history ph 
INNER JOIN user_clients uc ON ph.client_id = uc.client_id 
SET ph.client_id = uc.user_id;

ALTER TABLE post_history 
DROP FOREIGN KEY post_history_ibfk_1,
CHANGE COLUMN client_id user_id INT NOT NULL,
ADD FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

-- 6. 日次投稿数カウントテーブルの移行
UPDATE daily_post_counts dpc 
INNER JOIN user_clients uc ON dpc.client_id = uc.client_id 
SET dpc.client_id = uc.user_id;

ALTER TABLE daily_post_counts 
DROP FOREIGN KEY daily_post_counts_ibfk_1,
CHANGE COLUMN client_id user_id INT NOT NULL,
ADD FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

-- unique制約を更新
ALTER TABLE daily_post_counts 
DROP INDEX unique_client_media_date,
ADD UNIQUE KEY unique_user_media_date (user_id, media_type, post_date);

-- 7. ジョブ実行履歴テーブルの移行
UPDATE job_executions je 
INNER JOIN user_clients uc ON je.client_id = uc.client_id 
SET je.client_id = uc.user_id;

ALTER TABLE job_executions 
DROP FOREIGN KEY job_executions_ibfk_1,
CHANGE COLUMN client_id user_id INT NOT NULL,
ADD FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

-- 8. インデックスの更新
DROP INDEX idx_themes_client_media ON themes;
CREATE INDEX idx_themes_user_media ON themes(user_id, media_type, is_active);

DROP INDEX idx_schedules_client_media ON posting_schedules;
CREATE INDEX idx_schedules_user_media ON posting_schedules(user_id, media_type, is_active);

DROP INDEX idx_post_history_client_media ON post_history;
CREATE INDEX idx_post_history_user_media ON post_history(user_id, media_type, created_at);

DROP INDEX idx_daily_counts_client_media_date ON daily_post_counts;
CREATE INDEX idx_daily_counts_user_media_date ON daily_post_counts(user_id, media_type, post_date);

-- 9. 不要なテーブルを削除
DROP TABLE user_clients;
DROP TABLE clients;

-- 10. 不要なインデックスを削除
DROP INDEX idx_clients_created_by;
