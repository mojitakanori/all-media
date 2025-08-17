<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>テーマ設定 - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .media-card {
            border: none;
            border-radius: 15px;
            transition: transform 0.2s, box-shadow 0.2s;
            height: 100%;
        }
        .media-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }
        .media-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: white;
            margin-right: 1rem;
        }
        .media-x { background: linear-gradient(135deg, #1DA1F2, #0d8bd9); }
        .media-wordpress { background: linear-gradient(135deg, #21759B, #1e6ba8); }
        .media-facebook { background: linear-gradient(135deg, #1877F2, #166fe5); }
        .media-gbp { background: linear-gradient(135deg, #34A853, #2d9148); }
        .media-threads { background: linear-gradient(135deg, #000000, #333333); }
        
        .stats-badge {
            font-size: 0.8rem;
        }
        
        .overview-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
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
                <a class="nav-link" href="/all-media/dashboard">
                    <i class="bi bi-arrow-left"></i> ダッシュボード
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h2 class="mb-1">テーマ設定</h2>
                        <p class="text-muted mb-0">各媒体の投稿テーマを設定・管理します</p>
                    </div>
                    <div>
                        <a href="/all-media/themes/create" class="btn btn-primary">
                            <i class="bi bi-plus-circle"></i> 新しいテーマ
                        </a>
                    </div>
                </div>

                <!-- 概要カード -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card overview-card">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col-md-8">
                                        <h4 class="card-title mb-2">
                                            <i class="bi bi-lightbulb"></i> テーマ管理
                                        </h4>
                                        <p class="card-text mb-0">
                                            各媒体ごとに投稿テーマを設定して、自動投稿の内容をカスタマイズできます。
                                            テーマには目的、ターゲット、文体などを詳細に設定可能です。
                                        </p>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <?php
                                        $total_themes = 0;
                                        $active_themes = 0;
                                        foreach ($theme_stats as $stat) {
                                            $total_themes += $stat['total'];
                                            $active_themes += $stat['active'];
                                        }
                                        ?>
                                        <h3 class="mb-1"><?= $active_themes ?> / <?= $total_themes ?></h3>
                                        <small class="opacity-75">アクティブ / 総テーマ数</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 媒体別テーマ一覧 -->
                <div class="row g-4">
                    <?php
                    $media_info = [
                        'x' => ['name' => 'X (Twitter)', 'icon' => 'bi-twitter', 'color' => 'primary'],
                        'wordpress' => ['name' => 'WordPress', 'icon' => 'bi-wordpress', 'color' => 'info'],
                        'facebook' => ['name' => 'Facebook', 'icon' => 'bi-facebook', 'color' => 'primary'],
                        'gbp' => ['name' => 'Google Business', 'icon' => 'bi-geo-alt', 'color' => 'success'],
                        'threads' => ['name' => 'Threads', 'icon' => 'bi-chat-dots', 'color' => 'dark']
                    ];
                    
                    foreach ($media_info as $media_type => $info):
                        $media_themes = $themes_by_media[$media_type] ?? [];
                        $stats = $theme_stats[$media_type] ?? ['total' => 0, 'active' => 0];
                    ?>
                    
                    <div class="col-lg-6 col-xl-4">
                        <div class="card media-card">
                            <div class="card-body">
                                <div class="d-flex align-items-center mb-3">
                                    <div class="media-icon media-<?= $media_type ?>">
                                        <i class="<?= $info['icon'] ?>"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <h5 class="card-title mb-1"><?= htmlspecialchars($info['name']) ?></h5>
                                        <div class="d-flex gap-2">
                                            <span class="badge bg-success stats-badge">
                                                アクティブ: <?= $stats['active'] ?>
                                            </span>
                                            <span class="badge bg-secondary stats-badge">
                                                総数: <?= $stats['total'] ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>

                                <?php if (!empty($media_themes)): ?>
                                    <div class="mb-3">
                                        <h6 class="text-muted mb-2">最近のテーマ</h6>
                                        <?php 
                                        $recent_themes = array_slice($media_themes, 0, 3);
                                        foreach ($recent_themes as $theme): 
                                        ?>
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="badge bg-<?= $theme['is_active'] ? 'success' : 'secondary' ?> text-truncate" style="max-width: 120px;">
                                                    <?= htmlspecialchars($theme['theme_name']) ?>
                                                </span>
                                                <small class="text-muted">
                                                    <?= date('m/d', strtotime($theme['created_at'])) ?>
                                                </small>
                                            </div>
                                        <?php endforeach; ?>
                                        
                                        <?php if (count($media_themes) > 3): ?>
                                            <small class="text-muted">他 <?= count($media_themes) - 3 ?>件...</small>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="mb-3">
                                        <p class="text-muted mb-0">まだテーマが設定されていません</p>
                                    </div>
                                <?php endif; ?>

                                <div class="d-grid gap-2 d-md-flex">
                                    <a href="/all-media/themes/<?= $media_type ?>" class="btn btn-outline-<?= $info['color'] ?> flex-fill">
                                        <i class="bi bi-list"></i> 一覧表示
                                    </a>
                                    <a href="/all-media/themes/create?media=<?= $media_type ?>" class="btn btn-<?= $info['color'] ?>">
                                        <i class="bi bi-plus"></i> 新規作成
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <?php endforeach; ?>
                </div>

                <!-- 設定ガイド -->
                <div class="row mt-5">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">
                                    <i class="bi bi-info-circle text-info"></i> テーマ設定ガイド
                                </h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6 class="fw-bold">テーマ設定項目</h6>
                                        <ul class="list-unstyled">
                                            <li><strong>テーマ名</strong>: 識別しやすい名前</li>
                                            <li><strong>ターゲット</strong>: 想定読者・顧客層</li>
                                            <li><strong>目的</strong>: 投稿の目標・意図</li>
                                            <li><strong>キーワード</strong>: 含めたいキーワード</li>
                                            <li><strong>主語</strong>: 投稿の主語（私たち、弊社等）</li>
                                            <li><strong>文体</strong>: 丁寧語、カジュアル等</li>
                                            <li><strong>文字数</strong>: 上限・下限の設定</li>
                                        </ul>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="fw-bold">運用のポイント</h6>
                                        <ul class="list-unstyled">
                                            <li>• 媒体ごとに適切な文字数を設定</li>
                                            <li>• 複数テーマでバリエーション豊富に</li>
                                            <li>• アクティブ設定で投稿制御</li>
                                            <li>• 優先度でテーマ選択順序を調整</li>
                                            <li>• 定期的な効果測定と改善</li>
                                            <li>• 季節やイベントに合わせた更新</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
