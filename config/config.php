<?php
/**
 * アプリケーション設定
 */

// セッション設定
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);

// エラーレポート設定（開発環境）
error_reporting(E_ALL);
ini_set('display_errors', 1);

// タイムゾーン設定
date_default_timezone_set('Asia/Tokyo');

// アプリケーション設定
define('APP_NAME', 'All Media Post System');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/all-media');

// セキュリティ設定
define('CSRF_TOKEN_NAME', 'csrf_token');
define('SESSION_TIMEOUT', 3600); // 1時間

// 外部API設定（環境変数から取得）
define('OPENAI_API_KEY', getenv('OPENAI_API_KEY') ?: '');
define('TWITTER_API_KEY', getenv('TWITTER_API_KEY') ?: '');
define('TWITTER_API_SECRET', getenv('TWITTER_API_SECRET') ?: '');
define('FACEBOOK_APP_ID', getenv('FACEBOOK_APP_ID') ?: '');
define('FACEBOOK_APP_SECRET', getenv('FACEBOOK_APP_SECRET') ?: '');

// ファイルアップロード設定
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

// ログ設定
define('LOG_DIR', __DIR__ . '/../logs');
define('LOG_LEVEL', 'INFO'); // DEBUG, INFO, WARN, ERROR

// データベース設定を読み込み
require_once __DIR__ . '/database.php';

/**
 * CSRF トークン生成
 */
function generateCSRFToken() {
    if (!isset($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * CSRF トークン検証
 */
function verifyCSRFToken($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * セッション開始
 */
function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
        
        // セッションタイムアウトチェック
        if (isset($_SESSION['last_activity']) && 
            (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
            session_unset();
            session_destroy();
            session_start();
        }
        
        $_SESSION['last_activity'] = time();
    }
}

/**
 * ログイン状態チェック
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * 現在のユーザーID取得
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * 現在のユーザーロール取得
 */
function getCurrentUserRole() {
    return $_SESSION['user_role'] ?? 'user';
}

/**
 * 管理者権限チェック
 */
function isAdmin() {
    return getCurrentUserRole() === 'admin';
}

/**
 * ログ出力
 */
function writeLog($level, $message, $context = []) {
    // ログディレクトリが存在しない場合の作成処理
    if (!is_dir(LOG_DIR)) {
        if (!@mkdir(LOG_DIR, 0755, true)) {
            // ディレクトリ作成に失敗した場合は何もしない（エラーを出さない）
            return;
        }
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = !empty($context) ? json_encode($context, JSON_UNESCAPED_UNICODE) : '';
    $logMessage = "[{$timestamp}] {$level}: {$message} {$contextStr}" . PHP_EOL;
    
    $logFile = LOG_DIR . '/app.log';
    
    // ファイル書き込みができない場合は何もしない（エラーを出さない）
    @file_put_contents($logFile, $logMessage, FILE_APPEND | LOCK_EX);
}

/**
 * JSON レスポンス送信
 */
function sendJsonResponse($data, $status_code = 200) {
    http_response_code($status_code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * リダイレクト
 */
function redirect($url) {
    header("Location: {$url}");
    exit;
}

/**
 * エラーページ表示
 */
function showError($message, $code = 500) {
    http_response_code($code);
    include __DIR__ . '/../views/error.php';
    exit;
}
?>
