-- All Media Post System Database Schema (Simplified)
-- データベース: all-media-post

-- ユーザーテーブル
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    daily_post_limit INT DEFAULT 10,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 媒体認証情報テーブル
CREATE TABLE media_credentials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    media_type ENUM('x', 'wordpress', 'facebook', 'gbp', 'threads') NOT NULL,
    credential_name VARCHAR(200) NOT NULL,
    credentials JSON NOT NULL, -- 各媒体固有の認証情報
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_media_name (user_id, media_type, credential_name)
);

-- テーマテーブル
CREATE TABLE themes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    media_type ENUM('x', 'wordpress', 'facebook', 'gbp', 'threads') NOT NULL,
    theme_name VARCHAR(200) NOT NULL,
    target_audience VARCHAR(500),
    purpose VARCHAR(500),
    keywords TEXT,
    subject VARCHAR(200),
    writing_style VARCHAR(100),
    min_length INT DEFAULT 0,
    max_length INT DEFAULT 1000,
    is_active BOOLEAN DEFAULT TRUE,
    priority INT DEFAULT 1, -- ラウンドロビンの優先度
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 投稿時間設定テーブル
CREATE TABLE posting_schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    media_type ENUM('x', 'wordpress', 'facebook', 'gbp', 'threads') NOT NULL,
    days_of_week JSON NOT NULL, -- ["monday", "tuesday", ...]
    times JSON NOT NULL, -- ["09:00", "12:00", "18:00"]
    timezone VARCHAR(50) DEFAULT 'Asia/Tokyo',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 投稿履歴テーブル
CREATE TABLE post_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    media_type ENUM('x', 'wordpress', 'facebook', 'gbp', 'threads') NOT NULL,
    theme_id INT,
    schedule_id INT,
    title VARCHAR(500),
    content TEXT NOT NULL,
    media_urls JSON, -- 画像URLなど
    prompt_data JSON, -- 生成時のプロンプト情報
    post_url VARCHAR(500), -- 投稿後のURL
    status ENUM('pending', 'posted', 'failed', 'skipped') DEFAULT 'pending',
    error_message TEXT,
    posted_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (theme_id) REFERENCES themes(id) ON DELETE SET NULL,
    FOREIGN KEY (schedule_id) REFERENCES posting_schedules(id) ON DELETE SET NULL
);

-- 日次投稿数カウントテーブル
CREATE TABLE daily_post_counts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    media_type ENUM('x', 'wordpress', 'facebook', 'gbp', 'threads') NOT NULL,
    post_date DATE NOT NULL,
    post_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_media_date (user_id, media_type, post_date)
);

-- ジョブ実行履歴テーブル（二重投稿防止用）
CREATE TABLE job_executions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    job_id VARCHAR(100) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    media_type ENUM('x', 'wordpress', 'facebook', 'gbp', 'threads') NOT NULL,
    execution_time TIMESTAMP NOT NULL,
    status ENUM('running', 'completed', 'failed') DEFAULT 'running',
    result_data JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- インデックス作成
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_users_username ON users(username);
CREATE INDEX idx_themes_user_media ON themes(user_id, media_type, is_active);
CREATE INDEX idx_schedules_user_media ON posting_schedules(user_id, media_type, is_active);
CREATE INDEX idx_post_history_user_media ON post_history(user_id, media_type, created_at);
CREATE INDEX idx_daily_counts_user_media_date ON daily_post_counts(user_id, media_type, post_date);
CREATE INDEX idx_job_executions_time ON job_executions(execution_time);
