<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>エラー - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .error-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        .error-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            padding: 3rem;
            text-align: center;
            max-width: 500px;
            width: 100%;
        }
        .error-icon {
            font-size: 4rem;
            color: #dc3545;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="error-container">
        <div class="error-card">
            <i class="bi bi-exclamation-triangle error-icon"></i>
            <h1 class="h3 mb-3">
                <?php
                $error_titles = [
                    404 => 'ページが見つかりません',
                    403 => 'アクセスが拒否されました',
                    500 => 'サーバーエラーが発生しました',
                ];
                echo $error_titles[$code] ?? 'エラーが発生しました';
                ?>
            </h1>
            <p class="text-muted mb-4">
                <?= htmlspecialchars($message) ?>
            </p>
            <p class="text-muted small mb-4">
                <?php
                $error_descriptions = [
                    404 => 'お探しのページは存在しないか、移動された可能性があります。',
                    403 => 'このページにアクセスする権限がありません。',
                    500 => '一時的な問題が発生しています。しばらく経ってから再度お試しください。',
                ];
                echo $error_descriptions[$code] ?? 'お手数ですが、サポートにお問い合わせください。';
                ?>
            </p>
            <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                <a href="/all-media/dashboard" class="btn btn-primary">
                    <i class="bi bi-house"></i> ダッシュボードに戻る
                </a>
                <button onclick="history.back()" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> 前のページに戻る
                </button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
