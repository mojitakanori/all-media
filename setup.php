<?php
/**
 * データベースセットアップスクリプト
 * ブラウザでアクセスして初期設定を実行
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// 既に設定済みかチェック
$setup_complete_file = __DIR__ . '/database/.setup_complete';
$force_setup = isset($_GET['force']) && $_GET['force'] === '1';

if (file_exists($setup_complete_file) && !$force_setup) {
    header('Location: /all-media/auth/login');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $host = $_POST['host'] ?? 'localhost';
        $dbname = $_POST['dbname'] ?? 'all-media-post';
        $username = $_POST['username'] ?? 'root';
        $password = $_POST['password'] ?? '';
        
        // データベース接続テスト
        $pdo = new PDO("mysql:host={$host};charset=utf8mb4", $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        
        // データベース作成
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$dbname}`");
        
        // スキーマ実行
        $schema_sql = file_get_contents(__DIR__ . '/database/schema.sql');
        $statements = explode(';', $schema_sql);
        
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if (!empty($statement)) {
                $pdo->exec($statement);
            }
        }
        
        // 管理者ユーザー作成
        if (!empty($_POST['admin_username']) && !empty($_POST['admin_password'])) {
            $admin_username = $_POST['admin_username'];
            $admin_email = $_POST['admin_email'];
            $admin_password = password_hash($_POST['admin_password'], PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare(
                "INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, 'admin')"
            );
            $stmt->execute([$admin_username, $admin_email, $admin_password]);
            
            $message = "データベースのセットアップが完了しました。管理者ユーザー「{$admin_username}」が作成されました。";
        } else {
            $message = "データベースのセットアップが完了しました。";
        }
        
        // セットアップ完了フラグ作成
        if (!is_dir(__DIR__ . '/database')) {
            mkdir(__DIR__ . '/database', 0755, true);
        }
        file_put_contents($setup_complete_file, date('Y-m-d H:i:s'));
        
    } catch (Exception $e) {
        $error = 'セットアップエラー: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>初期セットアップ - All Media Post System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .setup-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 2rem 0;
        }
        .setup-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 600px;
        }
        .setup-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            text-align: center;
            border-radius: 15px 15px 0 0;
        }
        .setup-body {
            padding: 2rem;
        }
    </style>
</head>
<body>
    <div class="setup-container">
        <div class="setup-card">
            <div class="setup-header">
                <i class="bi bi-gear fs-1 mb-3"></i>
                <h2 class="mb-0">All Media Post System</h2>
                <p class="mb-0 opacity-75">初期セットアップ</p>
            </div>
            <div class="setup-body">
                <?php if ($message): ?>
                    <div class="alert alert-success" role="alert">
                        <i class="bi bi-check-circle"></i> <?= htmlspecialchars($message) ?>
                        <hr>
                        <a href="/all-media/auth/login" class="btn btn-success">
                            <i class="bi bi-box-arrow-in-right"></i> ログインページへ
                        </a>
                    </div>
                <?php else: ?>
                    <?php if ($error): ?>
                        <div class="alert alert-danger" role="alert">
                            <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <h4 class="mb-3">データベース設定</h4>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="host" class="form-label">ホスト</label>
                                <input type="text" class="form-control" id="host" name="host" 
                                       value="<?= htmlspecialchars($_POST['host'] ?? 'localhost') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="dbname" class="form-label">データベース名</label>
                                <input type="text" class="form-control" id="dbname" name="dbname" 
                                       value="<?= htmlspecialchars($_POST['dbname'] ?? 'all-media-post') ?>" required>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="username" class="form-label">ユーザー名</label>
                                <input type="text" class="form-control" id="username" name="username" 
                                       value="<?= htmlspecialchars($_POST['username'] ?? 'root') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="password" class="form-label">パスワード</label>
                                <input type="password" class="form-control" id="password" name="password" 
                                       value="<?= htmlspecialchars($_POST['password'] ?? '') ?>">
                            </div>
                        </div>

                        <hr class="my-4">
                        
                        <h4 class="mb-3">管理者ユーザー作成 <small class="text-muted">(オプション)</small></h4>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="admin_username" class="form-label">ユーザー名</label>
                                <input type="text" class="form-control" id="admin_username" name="admin_username" 
                                       value="<?= htmlspecialchars($_POST['admin_username'] ?? 'admin') ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="admin_email" class="form-label">メールアドレス</label>
                                <input type="email" class="form-control" id="admin_email" name="admin_email" 
                                       value="<?= htmlspecialchars($_POST['admin_email'] ?? 'admin@example.com') ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="admin_password" class="form-label">パスワード</label>
                            <input type="password" class="form-control" id="admin_password" name="admin_password">
                            <div class="form-text">8文字以上で英字と数字を含む</div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-gear"></i> セットアップ実行
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
