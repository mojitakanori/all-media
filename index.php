<?php
/**
 * All Media Post System - メインルーター
 */

// エラーレポート設定
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 設定ファイル読み込み
require_once __DIR__ . '/config/config.php';

// コントローラー読み込み
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/DashboardController.php';
require_once __DIR__ . '/controllers/MediaController.php';
require_once __DIR__ . '/controllers/ThemeController.php';
require_once __DIR__ . '/controllers/ScheduleController.php';
require_once __DIR__ . '/controllers/PostController.php';

// ルーター初期化
$request_uri = $_SERVER['REQUEST_URI'];
$script_name = $_SERVER['SCRIPT_NAME'];
$base_path = str_replace('/index.php', '', $script_name);

// ベースパスを除去してルートを取得
$route = str_replace($base_path, '', $request_uri);

// クエリパラメータを除去
if (($pos = strpos($route, '?')) !== false) {
    $route = substr($route, 0, $pos);
}

// 末尾のスラッシュを除去
$route = rtrim($route, '/');

// ルートが空の場合はダッシュボードにリダイレクト
if (empty($route)) {
    $route = '/dashboard';
}

// ルーティング処理
try {
    switch (true) {
        // 認証関連
        case $route === '/auth/login':
            $controller = new AuthController();
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $controller->login();
            } else {
                $controller->showLogin();
            }
            break;
            
        case $route === '/auth/register':
            $controller = new AuthController();
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $controller->register();
            } else {
                $controller->showRegister();
            }
            break;
            
        case $route === '/auth/logout':
            $controller = new AuthController();
            $controller->logout();
            break;
            
        case $route === '/profile':
            $controller = new AuthController();
            $controller->showProfile();
            break;
            
        case $route === '/auth/change-password':
            $controller = new AuthController();
            $controller->changePassword();
            break;
            
        // ダッシュボード
        case $route === '/dashboard':
            $controller = new DashboardController();
            $controller->index();
            break;
            
        // クライアント切り替え
        case preg_match('/^\/client\/switch\/(\d+)$/', $route, $matches):
            $controller = new DashboardController();
            $controller->switchClient($matches[1]);
            break;
            
        // 媒体設定
        case $route === '/media-settings':
            $controller = new MediaController();
            $controller->index();
            break;
            
        case preg_match('/^\/media-settings\/(x|wordpress|facebook|gbp|threads)$/', $route, $matches):
            $controller = new MediaController();
            $controller->show($matches[1]);
            break;
            
        case preg_match('/^\/media-settings\/(x|wordpress|facebook|gbp|threads)\/save$/', $route, $matches):
            $controller = new MediaController();
            $controller->save($matches[1]);
            break;
            
        case preg_match('/^\/media-settings\/(x|wordpress|facebook|gbp|threads)\/test$/', $route, $matches):
            $controller = new MediaController();
            $controller->test($matches[1]);
            break;
            
        case preg_match('/^\/media-settings\/(x|wordpress|facebook|gbp|threads)\/delete$/', $route, $matches):
            $controller = new MediaController();
            $controller->delete($matches[1]);
            break;
            
        // テーマ設定
        case $route === '/themes':
            $controller = new ThemeController();
            $controller->index();
            break;
            
        case preg_match('/^\/themes\/(x|wordpress|facebook|gbp|threads)$/', $route, $matches):
            $controller = new ThemeController();
            $controller->showByMedia($matches[1]);
            break;
            
        case $route === '/themes/create':
            $controller = new ThemeController();
            $controller->create();
            break;
            
        case preg_match('/^\/themes\/edit\/(\d+)$/', $route, $matches):
            $controller = new ThemeController();
            $controller->edit($matches[1]);
            break;
            
        case $route === '/themes/save':
            $controller = new ThemeController();
            $controller->save();
            break;
            
        case preg_match('/^\/themes\/delete\/(\d+)$/', $route, $matches):
            $controller = new ThemeController();
            $controller->delete($matches[1]);
            break;
            
        case preg_match('/^\/themes\/toggle\/(\d+)$/', $route, $matches):
            $controller = new ThemeController();
            $controller->toggle($matches[1]);
            break;
            
        // スケジュール設定
        case $route === '/schedules':
            $controller = new ScheduleController();
            $controller->index();
            break;
            
        case preg_match('/^\/schedules\/(x|wordpress|facebook|gbp|threads)$/', $route, $matches):
            $controller = new ScheduleController();
            $controller->showByMedia($matches[1]);
            break;
            
        case $route === '/schedules/create':
            $controller = new ScheduleController();
            $controller->create();
            break;
            
        case preg_match('/^\/schedules\/edit\/(\d+)$/', $route, $matches):
            $controller = new ScheduleController();
            $controller->edit($matches[1]);
            break;
            
        case $route === '/schedules/save':
            $controller = new ScheduleController();
            $controller->save();
            break;
            
        case preg_match('/^\/schedules\/delete\/(\d+)$/', $route, $matches):
            $controller = new ScheduleController();
            $controller->delete($matches[1]);
            break;
            
        case preg_match('/^\/schedules\/toggle\/(\d+)$/', $route, $matches):
            $controller = new ScheduleController();
            $controller->toggle($matches[1]);
            break;
            
        // 投稿作成・管理
        case $route === '/posts/create':
            $controller = new PostController();
            $controller->create();
            break;
            
        case preg_match('/^\/posts\/create\/(x|wordpress|facebook|gbp|threads)$/', $route, $matches):
            $controller = new PostController();
            $controller->create($matches[1]);
            break;
            
        case $route === '/posts/preview':
            $controller = new PostController();
            $controller->preview();
            break;
            
        case $route === '/posts/execute':
            $controller = new PostController();
            $controller->execute();
            break;
            
        case $route === '/posts/history':
        case $route === '/post-history':
            $controller = new PostController();
            $controller->history();
            break;
            
        case preg_match('/^\/posts\/detail\/(\d+)$/', $route, $matches):
            $controller = new PostController();
            $controller->detail($matches[1]);
            break;
            
        // 静的ファイル（assets）
        case preg_match('/^\/assets\//', $route):
            // 静的ファイルはWebサーバーに処理を委ねる
            return false;
            
        // デフォルト: 404エラー
        default:
            http_response_code(404);
            showError('ページが見つかりません', 404);
            break;
    }
    
} catch (Exception $e) {
    writeLog('ERROR', 'ルーティングエラー: ' . $e->getMessage(), ['route' => $route]);
    showError('サーバーエラーが発生しました', 500);
}
?>
