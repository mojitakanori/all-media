<?php
// 媒体別の設定情報
$media_info = [
    'x' => [
        'name' => 'X (Twitter)',
        'icon' => 'bi-twitter',
        'color' => 'primary',
        'description' => 'テキスト投稿（最大280文字）',
        'max_length' => 280,
        'placeholder' => [
            'target_audience' => '例: 20-40代のビジネスパーソン、IT関係者',
            'purpose' => '例: 最新のIT情報を共有、ブランド認知向上',
            'keywords' => '例: DX, AI, デジタル変革, 業務効率化',
            'subject' => '例: 弊社, 私たち, チーム',
            'writing_style' => '例: 親しみやすい, 専門的, カジュアル'
        ]
    ],
    'wordpress' => [
        'name' => 'WordPress',
        'icon' => 'bi-wordpress',
        'color' => 'info',
        'description' => 'ブログ記事投稿（画像対応）',
        'max_length' => 3000,
        'placeholder' => [
            'target_audience' => '例: Webマーケター、ブログ運営者',
            'purpose' => '例: SEO知識の共有、読者の課題解決',
            'keywords' => '例: SEO, コンテンツマーケティング, アクセス向上',
            'subject' => '例: 当社, 弊社, 私たち',
            'writing_style' => '例: 丁寧語, 解説調, わかりやすく'
        ]
    ],
    'facebook' => [
        'name' => 'Facebook',
        'icon' => 'bi-facebook',
        'color' => 'primary',
        'description' => 'Facebookページ投稿',
        'max_length' => 2000,
        'placeholder' => [
            'target_audience' => '例: 地域住民、既存顧客、30-50代',
            'purpose' => '例: 地域密着型の情報発信、顧客との関係構築',
            'keywords' => '例: 地域貢献, サービス紹介, お客様の声',
            'subject' => '例: 私たち, スタッフ一同, 当店',
            'writing_style' => '例: 親しみやすい, 温かみのある, 丁寧'
        ]
    ],
    'gbp' => [
        'name' => 'Google Business Profile',
        'icon' => 'bi-geo-alt',
        'color' => 'success',
        'description' => 'Googleビジネスプロフィール投稿',
        'max_length' => 1500,
        'placeholder' => [
            'target_audience' => '例: 地域のお客様、来店見込み客',
            'purpose' => '例: 店舗の魅力発信、来店促進',
            'keywords' => '例: 新メニュー, 営業時間, アクセス, お得情報',
            'subject' => '例: 当店, お店, スタッフ',
            'writing_style' => '例: 親しみやすい, 誘導的, 丁寧'
        ]
    ],
    'threads' => [
        'name' => 'Threads',
        'icon' => 'bi-chat-dots',
        'color' => 'dark',
        'description' => 'Metaのテキスト投稿サービス',
        'max_length' => 500,
        'placeholder' => [
            'target_audience' => '例: SNSユーザー、フォロワー',
            'purpose' => '例: リアルタイム情報発信、コミュニティ形成',
            'keywords' => '例: 最新情報, 裏話, 日常, トレンド',
            'subject' => '例: 私たち, チーム, みんな',
            'writing_style' => '例: カジュアル, フレンドリー, 親近感'
        ]
    ]
];

// URLパラメータから媒体タイプを取得
if (!$media_type && isset($_GET['media'])) {
    $media_type = $_GET['media'];
}

$current_media = null;
if ($media_type && isset($media_info[$media_type])) {
    $current_media = $media_info[$media_type];
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $is_edit ? 'テーマ編集' : 'テーマ作成' ?> - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .form-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        .media-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .form-section {
            border-left: 4px solid #e9ecef;
            padding-left: 1rem;
            margin-bottom: 2rem;
        }
        .length-counter {
            font-size: 0.8rem;
            color: #6c757d;
        }
        .length-warning {
            color: #ffc107;
        }
        .length-error {
            color: #dc3545;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="/all-media/dashboard">
                <i class="bi bi-share"></i> <?= APP_NAME ?>
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="/all-media/themes">
                    <i class="bi bi-arrow-left"></i> テーマ設定
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <!-- ヘッダー -->
        <div class="media-header text-center">
            <i class="bi bi-lightbulb fs-1 mb-3"></i>
            <h2 class="mb-2"><?= $is_edit ? 'テーマ編集' : '新しいテーマを作成' ?></h2>
            <p class="mb-0 opacity-75">
                <?= $is_edit ? 'テーマの設定を変更します' : '投稿の目的、ターゲット、文体などを詳細に設定できます' ?>
            </p>
        </div>

        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="card form-card">
                    <div class="card-body">
                        <form id="themeForm">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            <?php if ($is_edit): ?>
                                <input type="hidden" name="theme_id" value="<?= $theme['id'] ?>">
                            <?php endif; ?>

                            <!-- 基本情報 -->
                            <div class="form-section">
                                <h5 class="mb-3">
                                    <i class="bi bi-info-circle text-primary"></i> 基本情報
                                </h5>

                                <div class="row mb-3">
                                    <div class="col-md-8">
                                        <label for="theme_name" class="form-label">テーマ名 <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="theme_name" name="theme_name" 
                                               value="<?= htmlspecialchars($theme['theme_name'] ?? '') ?>" 
                                               placeholder="例: 製品紹介シリーズ" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="media_type" class="form-label">投稿媒体 <span class="text-danger">*</span></label>
                                        <select class="form-select" id="media_type" name="media_type" required <?= $is_edit ? 'disabled' : '' ?>>
                                            <option value="">媒体を選択</option>
                                            <?php foreach ($media_info as $key => $info): ?>
                                                <option value="<?= $key ?>" 
                                                        <?= ($theme['media_type'] ?? $media_type) === $key ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($info['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if ($is_edit): ?>
                                            <input type="hidden" name="media_type" value="<?= $theme['media_type'] ?>">
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="priority" class="form-label">優先度</label>
                                        <select class="form-select" id="priority" name="priority">
                                            <?php for ($i = 1; $i <= 10; $i++): ?>
                                                <option value="<?= $i ?>" <?= ($theme['priority'] ?? 1) == $i ? 'selected' : '' ?>>
                                                    <?= $i ?> <?= $i === 1 ? '(最優先)' : ($i === 10 ? '(最低)' : '') ?>
                                                </option>
                                            <?php endfor; ?>
                                        </select>
                                        <div class="form-text">数値が小さいほど優先的に選択されます</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">状態</label>
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                                   <?= ($theme['is_active'] ?? true) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="is_active">
                                                アクティブ（投稿対象にする）
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- ターゲット・目的 -->
                            <div class="form-section">
                                <h5 class="mb-3">
                                    <i class="bi bi-people text-info"></i> ターゲット・目的
                                </h5>

                                <div class="mb-3">
                                    <label for="target_audience" class="form-label">ターゲット（想定読者・顧客層）</label>
                                    <textarea class="form-control" id="target_audience" name="target_audience" rows="2" 
                                              placeholder="<?= $current_media['placeholder']['target_audience'] ?? '例: 20-40代のビジネスパーソン' ?>"><?= htmlspecialchars($theme['target_audience'] ?? '') ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="purpose" class="form-label">目的（投稿の目標・意図）</label>
                                    <textarea class="form-control" id="purpose" name="purpose" rows="2" 
                                              placeholder="<?= $current_media['placeholder']['purpose'] ?? '例: ブランド認知向上、サービス紹介' ?>"><?= htmlspecialchars($theme['purpose'] ?? '') ?></textarea>
                                </div>

                                <div class="mb-3">
                                    <label for="keywords" class="form-label">キーワード（含めたいキーワード）</label>
                                    <textarea class="form-control" id="keywords" name="keywords" rows="2" 
                                              placeholder="<?= $current_media['placeholder']['keywords'] ?? '例: DX, AI, デジタル変革, 業務効率化' ?>"><?= htmlspecialchars($theme['keywords'] ?? '') ?></textarea>
                                    <div class="form-text">カンマ区切りで複数入力可能</div>
                                </div>
                            </div>

                            <!-- 文体・表現 -->
                            <div class="form-section">
                                <h5 class="mb-3">
                                    <i class="bi bi-chat-text text-success"></i> 文体・表現
                                </h5>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="subject" class="form-label">主語（投稿の主語）</label>
                                        <input type="text" class="form-control" id="subject" name="subject" 
                                               value="<?= htmlspecialchars($theme['subject'] ?? '') ?>" 
                                               placeholder="<?= $current_media['placeholder']['subject'] ?? '例: 弊社, 私たち, チーム' ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="writing_style" class="form-label">文体（書き方の特徴）</label>
                                        <input type="text" class="form-control" id="writing_style" name="writing_style" 
                                               value="<?= htmlspecialchars($theme['writing_style'] ?? '') ?>" 
                                               placeholder="<?= $current_media['placeholder']['writing_style'] ?? '例: 丁寧語, カジュアル, 親しみやすい' ?>">
                                    </div>
                                </div>
                            </div>

                            <!-- 文字数制限 -->
                            <div class="form-section">
                                <h5 class="mb-3">
                                    <i class="bi bi-textarea-resize text-warning"></i> 文字数制限
                                </h5>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="min_length" class="form-label">文字数下限</label>
                                        <input type="number" class="form-control" id="min_length" name="min_length" 
                                               value="<?= $theme['min_length'] ?? '' ?>" min="0" placeholder="0">
                                        <div class="form-text">0 = 制限なし</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="max_length" class="form-label">文字数上限</label>
                                        <input type="number" class="form-control" id="max_length" name="max_length" 
                                               value="<?= $theme['max_length'] ?? ($current_media['max_length'] ?? 1000) ?>" 
                                               min="1" placeholder="<?= $current_media['max_length'] ?? 1000 ?>">
                                        <div class="form-text">
                                            <span id="media-recommendation"></span>
                                        </div>
                                    </div>
                                </div>

                                <div id="length-preview" class="alert alert-info d-none">
                                    <strong>文字数設定:</strong> <span id="length-summary"></span>
                                </div>
                            </div>

                            <!-- 送信ボタン -->
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="/all-media/themes" class="btn btn-outline-secondary">
                                    <i class="bi bi-x-circle"></i> キャンセル
                                </a>
                                <button type="submit" class="btn btn-primary">
                                    <span class="loading spinner-border spinner-border-sm me-2 d-none" role="status"></span>
                                    <i class="bi bi-check-circle"></i> <?= $is_edit ? '更新' : '作成' ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // エラーハンドリング
        window.addEventListener('error', function(e) {
            console.error('JavaScript Error:', e.error);
            console.error('Message:', e.message);
            console.error('Filename:', e.filename);
            console.error('Line:', e.lineno);
            console.error('Column:', e.colno);
        });

        // 未処理のPromise拒否をキャッチ
        window.addEventListener('unhandledrejection', function(e) {
            console.error('Unhandled Promise Rejection:', e.reason);
        });

        console.log('Theme form script starting...');

        // 媒体情報をJavaScript変数として安全に定義
        const mediaInfo = {
            'x': {
                'name': 'X (Twitter)',
                'icon': 'bi-twitter',
                'color': 'primary',
                'description': 'テキスト投稿（最大280文字）',
                'max_length': 280
            },
            'wordpress': {
                'name': 'WordPress',
                'icon': 'bi-wordpress',
                'color': 'info',
                'description': 'ブログ記事投稿（画像対応）',
                'max_length': 3000
            },
            'facebook': {
                'name': 'Facebook',
                'icon': 'bi-facebook',
                'color': 'primary',
                'description': 'SNS投稿（テキスト・画像）',
                'max_length': 2000
            },
            'gbp': {
                'name': 'Google Business Profile',
                'icon': 'bi-geo-alt',
                'color': 'success',
                'description': 'ビジネス情報投稿',
                'max_length': 1500
            },
            'threads': {
                'name': 'Threads',
                'icon': 'bi-chat-dots',
                'color': 'dark',
                'description': 'コミュニティ投稿',
                'max_length': 500
            }
        };

        // 媒体選択時の処理
        document.getElementById('media_type').addEventListener('change', function() {
            updateMediaRecommendation();
        });

        // 文字数変更時の処理
        ['min_length', 'max_length'].forEach(id => {
            document.getElementById(id).addEventListener('input', function() {
                updateLengthPreview();
            });
        });

        // 媒体推奨設定の更新
        function updateMediaRecommendation() {
            try {
                console.log('updateMediaRecommendation called');
                const mediaType = document.getElementById('media_type').value;
                const recommendationEl = document.getElementById('media-recommendation');
                
                console.log('Selected media type:', mediaType);
                console.log('Recommendation element:', recommendationEl);
                
                if (mediaType && mediaInfo[mediaType]) {
                    const info = mediaInfo[mediaType];
                    recommendationEl.innerHTML = info.name + '推奨: 最大' + info.max_length + '文字';
                    
                    // 上限値を推奨値に更新（既に値がある場合は更新しない）
                    const maxLengthEl = document.getElementById('max_length');
                    if (!maxLengthEl.value || maxLengthEl.value == '1000') {
                        maxLengthEl.value = info.max_length;
                    }
                } else {
                    recommendationEl.innerHTML = '';
                }
                
                updateLengthPreview();
                console.log('updateMediaRecommendation completed');
            } catch (error) {
                console.error('Error in updateMediaRecommendation:', error);
            }
        }

        // 文字数プレビューの更新
        function updateLengthPreview() {
            try {
                console.log('updateLengthPreview called');
                const minLength = parseInt(document.getElementById('min_length').value) || 0;
                const maxLength = parseInt(document.getElementById('max_length').value) || 0;
                const previewEl = document.getElementById('length-preview');
                const summaryEl = document.getElementById('length-summary');

                if (minLength > 0 || maxLength > 0) {
                    let summary = '';
                    if (minLength > 0 && maxLength > 0) {
                        summary = minLength + '-' + maxLength + '文字';
                        if (minLength > maxLength) {
                            summary += ' <span class="text-danger">(下限が上限を超えています)</span>';
                        }
                    } else if (minLength > 0) {
                        summary = minLength + '文字以上';
                    } else if (maxLength > 0) {
                        summary = maxLength + '文字以下';
                    }
                    
                    summaryEl.innerHTML = summary;
                    previewEl.classList.remove('d-none');
                } else {
                    previewEl.classList.add('d-none');
                }
                console.log('updateLengthPreview completed');
            } catch (error) {
                console.error('Error in updateLengthPreview:', error);
            }
        }

        // フォーム送信
        document.getElementById('themeForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const form = this;
            const formData = new FormData(form);
            const submitBtn = form.querySelector('button[type="submit"]');
            const loadingSpinner = submitBtn.querySelector('.loading');

            // バリデーション
            const minLength = parseInt(document.getElementById('min_length').value) || 0;
            const maxLength = parseInt(document.getElementById('max_length').value) || 0;
            
            if (minLength > 0 && maxLength > 0 && minLength > maxLength) {
                alert('文字数下限が上限を超えています');
                return;
            }

            // ローディング表示
            loadingSpinner.classList.remove('d-none');
            submitBtn.disabled = true;

            fetch('/all-media/themes/save', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    } else {
                        window.location.href = '/all-media/themes';
                    }
                } else {
                    alert('エラー: ' + data.message);
                }
            })
            .catch(error => {
                alert('エラーが発生しました: ' + error.message);
            })
            .finally(() => {
                loadingSpinner.classList.add('d-none');
                submitBtn.disabled = false;
            });
        });

        // 初期化
        try {
            console.log('Initializing theme form...');
            console.log('MediaInfo loaded:', mediaInfo);
            
            updateMediaRecommendation();
            updateLengthPreview();
            
            console.log('Theme form initialized successfully');
        } catch (error) {
            console.error('Initialization error:', error);
            console.error('Error stack:', error.stack);
        }
    </script>
</body>
</html>
