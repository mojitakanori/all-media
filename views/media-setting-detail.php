<?php
// 媒体別の設定情報
$media_info = [
    'x' => [
        'name' => 'X (Twitter)',
        'icon' => 'bi-twitter',
        'color' => 'primary',
        'description' => 'テキスト投稿（最大280文字）とリアルタイム情報発信'
    ],
    'wordpress' => [
        'name' => 'WordPress',
        'icon' => 'bi-wordpress',
        'color' => 'info',
        'description' => 'ブログ記事投稿（画像対応）とSEO効果の高いコンテンツ作成'
    ],
    'facebook' => [
        'name' => 'Facebook',
        'icon' => 'bi-facebook',
        'color' => 'primary',
        'description' => 'Facebookページ投稿と幅広い年齢層へのアプローチ'
    ],
    'gbp' => [
        'name' => 'Google Business Profile',
        'icon' => 'bi-geo-alt',
        'color' => 'success',
        'description' => 'Googleビジネスプロフィール投稿とローカル検索での露出向上'
    ],
    'threads' => [
        'name' => 'Threads',
        'icon' => 'bi-chat-dots',
        'color' => 'dark',
        'description' => 'Metaのテキスト投稿サービスとリアルタイムコミュニケーション'
    ]
];

$current_media = $media_info[$media_type] ?? null;
if (!$current_media) {
    redirect('/all-media/media-settings');
}

// 既存の認証情報を取得
$existing_credentials = [];
if ($credentials && isset($credentials['credentials'])) {
    $existing_credentials = $credentials['credentials'];
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($current_media['name']) ?> 設定 - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .media-header {
            background: linear-gradient(135deg, var(--bs-<?= $current_media['color'] ?>) 0%, var(--bs-<?= $current_media['color'] ?>-dark) 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .form-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        .credential-item {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        .test-result {
            margin-top: 1rem;
            padding: 1rem;
            border-radius: 10px;
            display: none;
        }
        .loading {
            display: none;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-<?= $current_media['color'] ?>">
        <div class="container-fluid">
            <a class="navbar-brand" href="/all-media/dashboard">
                <i class="bi bi-share"></i> <?= APP_NAME ?>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="/all-media/media-settings">
                    <i class="bi bi-arrow-left"></i> 媒体設定一覧
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <!-- 媒体ヘッダー -->
        <div class="media-header text-center">
            <i class="<?= $current_media['icon'] ?> fs-1 mb-3"></i>
            <h2 class="mb-2"><?= htmlspecialchars($current_media['name']) ?></h2>
            <p class="mb-0 opacity-75"><?= htmlspecialchars($current_media['description']) ?></p>
        </div>

        <div class="row">
            <div class="col-lg-8 mx-auto">
                <!-- 認証情報設定フォーム -->
                <div class="card form-card">
                    <div class="card-body">
                        <h4 class="card-title mb-4">
                            <i class="bi bi-key text-<?= $current_media['color'] ?>"></i>
                            認証情報設定
                        </h4>

                        <form id="credentialForm">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            
                            <div class="mb-3">
                                <label for="credential_name" class="form-label">設定名</label>
                                <input type="text" class="form-control" id="credential_name" name="credential_name" 
                                       value="<?= htmlspecialchars($credentials['credential_name'] ?? 'default') ?>"
                                       placeholder="例: メインアカウント">
                                <div class="form-text">複数の認証情報を管理する場合の識別名</div>
                            </div>

                            <?php if ($media_type === 'x'): ?>
                                <!-- X (Twitter) 認証情報 -->
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="api_key" class="form-label">API Key <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="api_key" name="api_key" 
                                               value="<?= htmlspecialchars($existing_credentials['api_key'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="api_secret" class="form-label">API Secret <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control" id="api_secret" name="api_secret" 
                                               value="<?= htmlspecialchars($existing_credentials['api_secret'] ?? '') ?>" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="access_token" class="form-label">Access Token <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="access_token" name="access_token" 
                                               value="<?= htmlspecialchars($existing_credentials['access_token'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="access_token_secret" class="form-label">Access Token Secret <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control" id="access_token_secret" name="access_token_secret" 
                                               value="<?= htmlspecialchars($existing_credentials['access_token_secret'] ?? '') ?>" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="bearer_token" class="form-label">Bearer Token</label>
                                    <input type="password" class="form-control" id="bearer_token" name="bearer_token" 
                                           value="<?= htmlspecialchars($existing_credentials['bearer_token'] ?? '') ?>">
                                    <div class="form-text">読み取り専用操作用（オプション）</div>
                                </div>

                            <?php elseif ($media_type === 'wordpress'): ?>
                                <!-- WordPress 認証情報 -->
                                <div class="mb-3">
                                    <label for="site_url" class="form-label">サイトURL <span class="text-danger">*</span></label>
                                    <input type="url" class="form-control" id="site_url" name="site_url" 
                                           value="<?= htmlspecialchars($existing_credentials['site_url'] ?? '') ?>" 
                                           placeholder="https://example.com" required>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="username" class="form-label">ユーザー名 <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="username" name="username" 
                                               value="<?= htmlspecialchars($existing_credentials['username'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="app_password" class="form-label">アプリケーションパスワード <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control" id="app_password" name="app_password" 
                                               value="<?= htmlspecialchars($existing_credentials['app_password'] ?? '') ?>" required>
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="default_category" class="form-label">デフォルトカテゴリ</label>
                                        <input type="text" class="form-control" id="default_category" name="default_category" 
                                               value="<?= htmlspecialchars($existing_credentials['default_category'] ?? '') ?>" 
                                               placeholder="例: お知らせ">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="default_status" class="form-label">デフォルト投稿状態</label>
                                        <select class="form-select" id="default_status" name="default_status">
                                            <option value="publish" <?= ($existing_credentials['default_status'] ?? 'publish') === 'publish' ? 'selected' : '' ?>>公開</option>
                                            <option value="draft" <?= ($existing_credentials['default_status'] ?? '') === 'draft' ? 'selected' : '' ?>>下書き</option>
                                            <option value="private" <?= ($existing_credentials['default_status'] ?? '') === 'private' ? 'selected' : '' ?>>非公開</option>
                                        </select>
                                    </div>
                                </div>

                            <?php elseif ($media_type === 'facebook'): ?>
                                <!-- Facebook 認証情報 -->
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="app_id" class="form-label">App ID <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="app_id" name="app_id" 
                                               value="<?= htmlspecialchars($existing_credentials['app_id'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="app_secret" class="form-label">App Secret <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control" id="app_secret" name="app_secret" 
                                               value="<?= htmlspecialchars($existing_credentials['app_secret'] ?? '') ?>" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="page_access_token" class="form-label">ページアクセストークン <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="page_access_token" name="page_access_token" rows="3" required><?= htmlspecialchars($existing_credentials['page_access_token'] ?? '') ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="page_id" class="form-label">ページID</label>
                                    <input type="text" class="form-control" id="page_id" name="page_id" 
                                           value="<?= htmlspecialchars($existing_credentials['page_id'] ?? '') ?>" 
                                           placeholder="自動取得されます">
                                </div>

                            <?php elseif ($media_type === 'gbp'): ?>
                                <!-- Google Business Profile 認証情報 -->
                                <div class="mb-3">
                                    <label for="service_account_json" class="form-label">サービスアカウントキー（JSON） <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="service_account_json" name="service_account_json" rows="8" required><?= htmlspecialchars($existing_credentials['service_account_json'] ?? '') ?></textarea>
                                    <div class="form-text">Google Cloud ConsoleからダウンロードしたJSONファイルの内容</div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="business_account_id" class="form-label">ビジネスアカウントID</label>
                                        <input type="text" class="form-control" id="business_account_id" name="business_account_id" 
                                               value="<?= htmlspecialchars($existing_credentials['business_account_id'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="location_id" class="form-label">ロケーションID</label>
                                        <input type="text" class="form-control" id="location_id" name="location_id" 
                                               value="<?= htmlspecialchars($existing_credentials['location_id'] ?? '') ?>">
                                    </div>
                                </div>

                            <?php elseif ($media_type === 'threads'): ?>
                                <!-- Threads 認証情報 -->
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="app_id" class="form-label">App ID <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="app_id" name="app_id" 
                                               value="<?= htmlspecialchars($existing_credentials['app_id'] ?? '') ?>" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="app_secret" class="form-label">App Secret <span class="text-danger">*</span></label>
                                        <input type="password" class="form-control" id="app_secret" name="app_secret" 
                                               value="<?= htmlspecialchars($existing_credentials['app_secret'] ?? '') ?>" required>
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label for="access_token" class="form-label">アクセストークン <span class="text-danger">*</span></label>
                                    <textarea class="form-control" id="access_token" name="access_token" rows="3" required><?= htmlspecialchars($existing_credentials['access_token'] ?? '') ?></textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="user_id" class="form-label">ユーザーID</label>
                                    <input type="text" class="form-control" id="user_id" name="user_id" 
                                           value="<?= htmlspecialchars($existing_credentials['user_id'] ?? '') ?>" 
                                           placeholder="自動取得されます">
                                </div>
                            <?php endif; ?>

                            <!-- テスト結果表示エリア -->
                            <div id="testResult" class="test-result"></div>

                            <!-- ボタン -->
                            <div class="d-grid gap-2 d-md-flex justify-content-md-between">
                                <div>
                                    <?php if ($credentials): ?>
                                    <button type="button" class="btn btn-outline-danger" id="deleteBtn">
                                        <span class="loading spinner-border spinner-border-sm me-2" role="status"></span>
                                        <i class="bi bi-trash"></i> 削除
                                    </button>
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-outline-secondary" id="testBtn">
                                        <span class="loading spinner-border spinner-border-sm me-2" role="status"></span>
                                        <i class="bi bi-wifi"></i> 接続テスト
                                    </button>
                                    <button type="submit" class="btn btn-<?= $current_media['color'] ?>">
                                        <span class="loading spinner-border spinner-border-sm me-2" role="status"></span>
                                        <i class="bi bi-check-circle"></i> <?= $credentials ? '更新' : '保存' ?>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- 設定ガイド -->
                <div class="card mt-4">
                    <div class="card-body">
                        <h5 class="card-title">
                            <i class="bi bi-info-circle text-info"></i> 
                            <?= htmlspecialchars($current_media['name']) ?> 設定ガイド
                        </h5>
                        
                        <?php if ($media_type === 'x'): ?>
                            <p>X API v2を使用します。以下の手順で認証情報を取得してください：</p>
                            <ol>
                                <li><a href="https://developer.twitter.com/" target="_blank">Twitter Developer Portal</a>でアプリを作成</li>
                                <li>「Keys and tokens」タブからAPI KeyとSecretをコピー</li>
                                <li>「Generate」ボタンでAccess TokenとSecretを生成</li>
                                <li>必要に応じてBearer Tokenも取得</li>
                            </ol>
                        <?php elseif ($media_type === 'wordpress'): ?>
                            <p>WordPress REST APIを使用します。以下の手順で認証情報を設定してください：</p>
                            <ol>
                                <li>WordPressの管理画面にログイン</li>
                                <li>「ユーザー」→「プロフィール」へ移動</li>
                                <li>「アプリケーションパスワード」でパスワードを生成</li>
                                <li>生成されたパスワードをコピーして設定</li>
                            </ol>
                        <?php elseif ($media_type === 'facebook'): ?>
                            <p>Facebook Graph APIを使用します。以下の手順で認証情報を取得してください：</p>
                            <ol>
                                <li><a href="https://developers.facebook.com/" target="_blank">Facebook Developers</a>でアプリを作成</li>
                                <li>「設定」→「ベーシック」からApp IDとApp Secretを確認</li>
                                <li>Graph API Explorerでページアクセストークンを取得</li>
                                <li>トークンの有効期限を延長</li>
                            </ol>
                        <?php elseif ($media_type === 'gbp'): ?>
                            <p>Google Business Profile APIを使用します。以下の手順で認証情報を設定してください：</p>
                            <ol>
                                <li><a href="https://console.cloud.google.com/" target="_blank">Google Cloud Console</a>でプロジェクトを作成</li>
                                <li>「APIs & Services」でBusiness Profile APIを有効化</li>
                                <li>サービスアカウントを作成してキーファイル（JSON）をダウンロード</li>
                                <li>ビジネスプロフィールにサービスアカウントを管理者として追加</li>
                            </ol>
                        <?php elseif ($media_type === 'threads'): ?>
                            <p>Threads APIを使用します。以下の手順で認証情報を取得してください：</p>
                            <ol>
                                <li><a href="https://developers.facebook.com/" target="_blank">Facebook Developers</a>でアプリを作成</li>
                                <li>Threads APIを有効化</li>
                                <li>アクセストークンを生成</li>
                                <li>適切な権限（threads_basic, threads_content_publish）を設定</li>
                            </ol>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const mediaType = '<?= $media_type ?>';
        const csrfToken = '<?= generateCSRFToken() ?>';

        // 接続テスト
        document.getElementById('testBtn').addEventListener('click', function() {
            const form = document.getElementById('credentialForm');
            const formData = new FormData(form);
            const testBtn = this;
            const testResult = document.getElementById('testResult');

            // ローディング表示
            testBtn.querySelector('.loading').style.display = 'inline-block';
            testBtn.disabled = true;
            testResult.style.display = 'none';

            fetch(`/all-media/media-settings/${mediaType}/test`, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                testResult.className = `test-result alert alert-${data.success ? 'success' : 'danger'}`;
                testResult.innerHTML = `
                    <i class="bi bi-${data.success ? 'check-circle' : 'exclamation-triangle'}"></i>
                    ${data.message}
                `;
                testResult.style.display = 'block';
            })
            .catch(error => {
                testResult.className = 'test-result alert alert-danger';
                testResult.innerHTML = `
                    <i class="bi bi-exclamation-triangle"></i>
                    接続テストでエラーが発生しました: ${error.message}
                `;
                testResult.style.display = 'block';
            })
            .finally(() => {
                testBtn.querySelector('.loading').style.display = 'none';
                testBtn.disabled = false;
            });
        });

        // 削除ボタン
        const deleteBtn = document.getElementById('deleteBtn');
        if (deleteBtn) {
            deleteBtn.addEventListener('click', function() {
                if (!confirm('この認証情報を削除しますか？\nこの操作は取り消せません。')) {
                    return;
                }

                const formData = new FormData();
                formData.append('csrf_token', csrfToken);
                const testResult = document.getElementById('testResult');

                // ローディング表示
                this.querySelector('.loading').style.display = 'inline-block';
                this.disabled = true;

                fetch(`/all-media/media-settings/${mediaType}/delete`, {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    testResult.className = `test-result alert alert-${data.success ? 'success' : 'danger'}`;
                    testResult.innerHTML = `
                        <i class="bi bi-${data.success ? 'check-circle' : 'exclamation-triangle'}"></i>
                        ${data.message}
                    `;
                    testResult.style.display = 'block';

                    if (data.success) {
                        setTimeout(() => {
                            window.location.href = '/all-media/media-settings';
                        }, 2000);
                    }
                })
                .catch(error => {
                    testResult.className = 'test-result alert alert-danger';
                    testResult.innerHTML = `
                        <i class="bi bi-exclamation-triangle"></i>
                        削除でエラーが発生しました: ${error.message}
                    `;
                    testResult.style.display = 'block';
                })
                .finally(() => {
                    this.querySelector('.loading').style.display = 'none';
                    this.disabled = false;
                });
            });
        }

        // フォーム送信
        document.getElementById('credentialForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const form = this;
            const formData = new FormData(form);
            const submitBtn = form.querySelector('button[type="submit"]');
            const testResult = document.getElementById('testResult');

            // ローディング表示
            submitBtn.querySelector('.loading').style.display = 'inline-block';
            submitBtn.disabled = true;

            fetch(`/all-media/media-settings/${mediaType}/save`, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                testResult.className = `test-result alert alert-${data.success ? 'success' : 'danger'}`;
                testResult.innerHTML = `
                    <i class="bi bi-${data.success ? 'check-circle' : 'exclamation-triangle'}"></i>
                    ${data.message}
                `;
                testResult.style.display = 'block';

                if (data.success) {
                    setTimeout(() => {
                        window.location.href = '/all-media/media-settings';
                    }, 2000);
                }
            })
            .catch(error => {
                testResult.className = 'test-result alert alert-danger';
                testResult.innerHTML = `
                    <i class="bi bi-exclamation-triangle"></i>
                    保存でエラーが発生しました: ${error.message}
                `;
                testResult.style.display = 'block';
            })
            .finally(() => {
                submitBtn.querySelector('.loading').style.display = 'none';
                submitBtn.disabled = false;
            });
        });
    </script>
</body>
</html>
