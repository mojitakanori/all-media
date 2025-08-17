<?php
// 媒体別の設定情報
$media_info = [
    'x' => [
        'name' => 'X (Twitter)',
        'icon' => 'bi-twitter',
        'color' => 'primary',
        'description' => 'テキスト投稿（最大280文字）',
        'recommended_length' => '100-280文字'
    ],
    'wordpress' => [
        'name' => 'WordPress',
        'icon' => 'bi-wordpress',
        'color' => 'info',
        'description' => 'ブログ記事投稿（画像対応）',
        'recommended_length' => '300-1500文字'
    ],
    'facebook' => [
        'name' => 'Facebook',
        'icon' => 'bi-facebook',
        'color' => 'primary',
        'description' => 'Facebookページ投稿',
        'recommended_length' => '100-500文字'
    ],
    'gbp' => [
        'name' => 'Google Business Profile',
        'icon' => 'bi-geo-alt',
        'color' => 'success',
        'description' => 'Googleビジネスプロフィール投稿',
        'recommended_length' => '100-300文字'
    ],
    'threads' => [
        'name' => 'Threads',
        'icon' => 'bi-chat-dots',
        'color' => 'dark',
        'description' => 'Metaのテキスト投稿サービス',
        'recommended_length' => '100-500文字'
    ]
];

$current_media = $media_info[$media_type] ?? null;
if (!$current_media) {
    redirect('/all-media/themes');
}
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($current_media['name']) ?> テーマ設定 - <?= APP_NAME ?></title>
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
        .theme-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            transition: transform 0.2s;
        }
        .theme-card:hover {
            transform: translateY(-3px);
        }
        .theme-active {
            border-left: 4px solid #28a745;
        }
        .theme-inactive {
            border-left: 4px solid #6c757d;
            opacity: 0.7;
        }
        .theme-meta {
            font-size: 0.85rem;
            color: #6c757d;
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
                <a class="nav-link" href="/all-media/themes">
                    <i class="bi bi-arrow-left"></i> テーマ設定
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <!-- 媒体ヘッダー -->
        <div class="media-header text-center">
            <i class="<?= $current_media['icon'] ?> fs-1 mb-3"></i>
            <h2 class="mb-2"><?= htmlspecialchars($current_media['name']) ?> テーマ設定</h2>
            <p class="mb-1 opacity-75"><?= htmlspecialchars($current_media['description']) ?></p>
            <small class="opacity-75">推奨文字数: <?= htmlspecialchars($current_media['recommended_length']) ?></small>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="mb-1">テーマ一覧</h4>
                        <p class="text-muted mb-0"><?= count($themes) ?>件のテーマが設定されています</p>
                    </div>
                    <div>
                        <a href="/all-media/themes/create?media=<?= $media_type ?>" class="btn btn-<?= $current_media['color'] ?>">
                            <i class="bi bi-plus-circle"></i> 新しいテーマ
                        </a>
                    </div>
                </div>

                <?php if (empty($themes)): ?>
                    <!-- テーマが未設定の場合 -->
                    <div class="text-center py-5">
                        <i class="<?= $current_media['icon'] ?> text-<?= $current_media['color'] ?>" style="font-size: 4rem;"></i>
                        <h4 class="mt-3 mb-3">まだテーマが設定されていません</h4>
                        <p class="text-muted mb-4">
                            最初のテーマを作成して、<?= htmlspecialchars($current_media['name']) ?>への自動投稿を開始しましょう。<br>
                            テーマには投稿の目的、ターゲット、文体などを設定できます。
                        </p>
                        <a href="/all-media/themes/create?media=<?= $media_type ?>" class="btn btn-<?= $current_media['color'] ?> btn-lg">
                            <i class="bi bi-plus-circle"></i> 最初のテーマを作成
                        </a>
                    </div>
                <?php else: ?>
                    <!-- テーマリスト -->
                    <div class="row g-4">
                        <?php foreach ($themes as $theme): ?>
                        <div class="col-lg-6 col-xl-4">
                            <div class="card theme-card <?= $theme['is_active'] ? 'theme-active' : 'theme-inactive' ?>">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-3">
                                        <h5 class="card-title mb-0"><?= htmlspecialchars($theme['theme_name']) ?></h5>
                                        <div class="dropdown">
                                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                <i class="bi bi-three-dots-vertical"></i>
                                            </button>
                                            <ul class="dropdown-menu">
                                                <li>
                                                    <a class="dropdown-item" href="/all-media/themes/edit/<?= $theme['id'] ?>">
                                                        <i class="bi bi-pencil"></i> 編集
                                                    </a>
                                                </li>
                                                <li>
                                                    <a class="dropdown-item toggle-theme" href="#" data-theme-id="<?= $theme['id'] ?>">
                                                        <i class="bi bi-<?= $theme['is_active'] ? 'pause' : 'play' ?>"></i> 
                                                        <?= $theme['is_active'] ? '無効化' : '有効化' ?>
                                                    </a>
                                                </li>
                                                <li><hr class="dropdown-divider"></li>
                                                <li>
                                                    <a class="dropdown-item text-danger delete-theme" href="#" data-theme-id="<?= $theme['id'] ?>">
                                                        <i class="bi bi-trash"></i> 削除
                                                    </a>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <span class="badge bg-<?= $theme['is_active'] ? 'success' : 'secondary' ?> mb-2">
                                            <?= $theme['is_active'] ? 'アクティブ' : '無効' ?>
                                        </span>
                                        <span class="badge bg-info mb-2">優先度: <?= $theme['priority'] ?></span>
                                    </div>

                                    <?php if (!empty($theme['target_audience'])): ?>
                                        <div class="mb-2">
                                            <strong>ターゲット:</strong>
                                            <span class="theme-meta"><?= htmlspecialchars($theme['target_audience']) ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($theme['purpose'])): ?>
                                        <div class="mb-2">
                                            <strong>目的:</strong>
                                            <span class="theme-meta"><?= htmlspecialchars($theme['purpose']) ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($theme['keywords'])): ?>
                                        <div class="mb-2">
                                            <strong>キーワード:</strong>
                                            <span class="theme-meta"><?= htmlspecialchars($theme['keywords']) ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <div class="row">
                                        <?php if (!empty($theme['subject'])): ?>
                                        <div class="col-6">
                                            <div class="mb-2">
                                                <strong>主語:</strong><br>
                                                <span class="theme-meta"><?= htmlspecialchars($theme['subject']) ?></span>
                                            </div>
                                        </div>
                                        <?php endif; ?>

                                        <?php if (!empty($theme['writing_style'])): ?>
                                        <div class="col-6">
                                            <div class="mb-2">
                                                <strong>文体:</strong><br>
                                                <span class="theme-meta"><?= htmlspecialchars($theme['writing_style']) ?></span>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($theme['min_length'] > 0 || $theme['max_length'] > 0): ?>
                                        <div class="mb-2">
                                            <strong>文字数:</strong>
                                            <span class="theme-meta">
                                                <?php if ($theme['min_length'] > 0 && $theme['max_length'] > 0): ?>
                                                    <?= $theme['min_length'] ?>-<?= $theme['max_length'] ?>文字
                                                <?php elseif ($theme['min_length'] > 0): ?>
                                                    <?= $theme['min_length'] ?>文字以上
                                                <?php elseif ($theme['max_length'] > 0): ?>
                                                    <?= $theme['max_length'] ?>文字以下
                                                <?php endif; ?>
                                            </span>
                                        </div>
                                    <?php endif; ?>

                                    <div class="theme-meta">
                                        作成日: <?= date('Y/m/d H:i', strtotime($theme['created_at'])) ?>
                                        <?php if ($theme['updated_at'] !== $theme['created_at']): ?>
                                            <br>更新日: <?= date('Y/m/d H:i', strtotime($theme['updated_at'])) ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const csrfToken = '<?= generateCSRFToken() ?>';

        // テーマ有効/無効切り替え
        document.querySelectorAll('.toggle-theme').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const themeId = this.dataset.themeId;
                
                if (confirm('テーマの状態を変更しますか？')) {
                    const formData = new FormData();
                    formData.append('csrf_token', csrfToken);
                    
                    fetch(`/all-media/themes/toggle/${themeId}`, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('エラー: ' + data.message);
                        }
                    })
                    .catch(error => {
                        alert('エラーが発生しました: ' + error.message);
                    });
                }
            });
        });

        // テーマ削除
        document.querySelectorAll('.delete-theme').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const themeId = this.dataset.themeId;
                
                if (confirm('このテーマを削除しますか？この操作は取り消せません。')) {
                    const formData = new FormData();
                    formData.append('csrf_token', csrfToken);
                    
                    fetch(`/all-media/themes/delete/${themeId}`, {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('エラー: ' + data.message);
                        }
                    })
                    .catch(error => {
                        alert('エラーが発生しました: ' + error.message);
                    });
                }
            });
        });
    </script>
</body>
</html>
