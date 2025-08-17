<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/User.php';

class AuthController {
    private $user;
    
    public function __construct() {
        startSession();
        $this->user = new User();
    }
    
    /**
     * ログインページ表示
     */
    public function showLogin() {
        if (isLoggedIn()) {
            redirect('/all-media/dashboard');
        }
        
        include __DIR__ . '/../views/login.php';
    }
    
    /**
     * ログイン処理
     */
    public function login() {
        if (isLoggedIn()) {
            redirect('/all-media/dashboard');
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/all-media/auth/login');
        }
        
        try {
            // CSRF トークン検証
            if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                throw new Exception("不正なリクエストです");
            }
            
            $username = trim($_POST['username'] ?? '');
            $password = $_POST['password'] ?? '';
            
            if (empty($username) || empty($password)) {
                throw new Exception("ユーザー名とパスワードを入力してください");
            }
            
            // 認証
            $user = $this->user->authenticate($username, $password);
            
            if (!$user) {
                throw new Exception("ユーザー名またはパスワードが正しくありません");
            }
            
            // セッション設定
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['login_time'] = time();
            
            // Remember me 機能
            if (!empty($_POST['remember_me'])) {
                $token = bin2hex(random_bytes(32));
                setcookie('remember_token', $token, time() + (30 * 24 * 3600), '/'); // 30日
                // TODO: トークンをDBに保存
            }
            
            writeLog('INFO', 'ユーザーログイン', ['user_id' => $user['id'], 'username' => $user['username']]);
            redirect('/all-media/dashboard');
            
        } catch (Exception $e) {
            $error = $e->getMessage();
            writeLog('WARN', 'ログイン失敗', ['username' => $username ?? '', 'error' => $error]);
            include __DIR__ . '/../views/login.php';
        }
    }
    
    /**
     * 新規登録ページ表示
     */
    public function showRegister() {
        if (isLoggedIn()) {
            redirect('/all-media/dashboard');
        }
        
        include __DIR__ . '/../views/register.php';
    }
    
    /**
     * 新規登録処理
     */
    public function register() {
        if (isLoggedIn()) {
            redirect('/all-media/dashboard');
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/all-media/auth/register');
        }
        
        try {
            // CSRF トークン検証
            if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                throw new Exception("不正なリクエストです");
            }
            
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $password_confirm = $_POST['password_confirm'] ?? '';
            
            // バリデーション
            if (empty($username) || empty($email) || empty($password)) {
                throw new Exception("すべての項目を入力してください");
            }
            
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("正しいメールアドレスを入力してください");
            }
            
            if (!preg_match('/^[a-zA-Z0-9_]{3,20}$/', $username)) {
                throw new Exception("ユーザー名は3-20文字の英数字とアンダースコアのみ使用可能です");
            }
            
            if (strlen($password) < 8) {
                throw new Exception("パスワードは8文字以上で入力してください");
            }
            
            if (!preg_match('/^(?=.*[a-zA-Z])(?=.*\d).{8,}$/', $password)) {
                throw new Exception("パスワードは英字と数字を含む8文字以上で入力してください");
            }
            
            if ($password !== $password_confirm) {
                throw new Exception("パスワードと確認用パスワードが一致しません");
            }
            
            if (empty($_POST['agree_terms'])) {
                throw new Exception("利用規約に同意してください");
            }
            
            // ユーザー登録
            $user_id = $this->user->register($username, $email, $password);
            
            writeLog('INFO', '新規ユーザー登録', ['user_id' => $user_id, 'username' => $username, 'email' => $email]);
            
            $success = "アカウントが作成されました。ログインしてください。";
            include __DIR__ . '/../views/login.php';
            
        } catch (Exception $e) {
            $error = $e->getMessage();
            writeLog('WARN', 'ユーザー登録失敗', ['username' => $username ?? '', 'email' => $email ?? '', 'error' => $error]);
            include __DIR__ . '/../views/register.php';
        }
    }
    
    /**
     * ログアウト処理
     */
    public function logout() {
        if (isLoggedIn()) {
            writeLog('INFO', 'ユーザーログアウト', ['user_id' => getCurrentUserId()]);
        }
        
        // セッション破棄
        session_unset();
        session_destroy();
        
        // Remember me クッキー削除
        if (isset($_COOKIE['remember_token'])) {
            setcookie('remember_token', '', time() - 3600, '/');
        }
        
        redirect('/all-media/auth/login');
    }
    
    /**
     * プロフィールページ表示
     */
    public function showProfile() {
        if (!isLoggedIn()) {
            redirect('/all-media/auth/login');
        }
        
        $user = $this->user->getUserById(getCurrentUserId());
        if (!$user) {
            redirect('/all-media/auth/logout');
        }
        
        include __DIR__ . '/../views/profile.php';
    }
    
    /**
     * パスワード変更処理
     */
    public function changePassword() {
        if (!isLoggedIn()) {
            sendJsonResponse(['success' => false, 'message' => '認証が必要です'], 401);
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            sendJsonResponse(['success' => false, 'message' => '不正なリクエスト'], 400);
        }
        
        try {
            // CSRF トークン検証
            if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                throw new Exception("不正なリクエストです");
            }
            
            $old_password = $_POST['old_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $new_password_confirm = $_POST['new_password_confirm'] ?? '';
            
            if (empty($old_password) || empty($new_password)) {
                throw new Exception("すべての項目を入力してください");
            }
            
            if (strlen($new_password) < 8) {
                throw new Exception("新しいパスワードは8文字以上で入力してください");
            }
            
            if (!preg_match('/^(?=.*[a-zA-Z])(?=.*\d).{8,}$/', $new_password)) {
                throw new Exception("新しいパスワードは英字と数字を含む8文字以上で入力してください");
            }
            
            if ($new_password !== $new_password_confirm) {
                throw new Exception("新しいパスワードと確認用パスワードが一致しません");
            }
            
            $this->user->changePassword(getCurrentUserId(), $old_password, $new_password);
            
            writeLog('INFO', 'パスワード変更', ['user_id' => getCurrentUserId()]);
            sendJsonResponse(['success' => true, 'message' => 'パスワードが変更されました']);
            
        } catch (Exception $e) {
            writeLog('WARN', 'パスワード変更失敗', ['user_id' => getCurrentUserId(), 'error' => $e->getMessage()]);
            sendJsonResponse(['success' => false, 'message' => $e->getMessage()], 400);
        }
    }
}
?>
