<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ダッシュボード - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .sidebar {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .navbar-brand {
            font-weight: bold;
        }
        .nav-link {
            color: rgba(255, 255, 255, 0.8) !important;
        }
        .nav-link:hover, .nav-link.active {
            color: white !important;
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 5px;
        }
        .client-selector {
            background-color: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 2rem;
        }
        .stats-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            transition: transform 0.2s;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .media-card {
            border: none;
            border-radius: 15px;
            transition: transform 0.2s;
        }
        .media-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- サイドバー -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="navbar-brand text-white mb-3">
                        <i class="bi bi-share"></i> <?= APP_NAME ?>
                    </div>
                    
                    <!-- ユーザー情報 -->
                    <div class="client-selector">
                        <label class="form-label text-white-50 small">ログイン中</label>
                        <div class="text-white">
                            <i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['username']) ?>
                            <?php if (isAdmin()): ?>
                                <span class="badge bg-warning text-dark ms-2">管理者</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="/all-media/dashboard">
                                <i class="bi bi-house-door"></i> ダッシュボード
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/all-media/themes">
                                <i class="bi bi-lightbulb"></i> テーマ設定
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/all-media/schedules">
                                <i class="bi bi-calendar3"></i> 投稿スケジュール
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/all-media/media-settings">
                                <i class="bi bi-gear"></i> 媒体設定
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/all-media/posts/create">
                                <i class="bi bi-plus-circle"></i> 投稿作成
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/all-media/posts/history">
                                <i class="bi bi-clock-history"></i> 投稿履歴
                            </a>
                        </li>
                    </ul>

                    <hr class="my-3" style="border-color: rgba(255, 255, 255, 0.2);">
                    
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="/all-media/profile">
                                <i class="bi bi-person"></i> プロフィール
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="/all-media/auth/logout">
                                <i class="bi bi-box-arrow-right"></i> ログアウト
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- メインコンテンツ -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">ダッシュボード</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-download"></i> エクスポート
                            </button>
                        </div>
                    </div>
                </div>


                    <!-- 統計カード -->
                    <div class="row mb-4">
                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stats-card border-left-primary">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                                今日の投稿数
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $today_posts ?></div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="bi bi-send fs-2 text-primary"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stats-card border-left-success">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                                今月の投稿数
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $month_posts ?></div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="bi bi-graph-up fs-2 text-success"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stats-card border-left-info">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                                アクティブテーマ
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $active_themes ?></div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="bi bi-lightbulb fs-2 text-info"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6 mb-4">
                            <div class="card stats-card border-left-warning">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                                設定済み媒体
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?= $configured_media ?></div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="bi bi-gear fs-2 text-warning"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 媒体ステータス -->
                    <div class="row">
                        <div class="col-12">
                            <h3 class="mb-3">媒体別設定状況</h3>
                        </div>
                        
                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="card media-card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <i class="bi bi-twitter fs-3 text-primary me-3"></i>
                                        <div>
                                            <h5 class="card-title mb-0">X (Twitter)</h5>
                                            <small class="text-muted">テキスト投稿</small>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <span class="badge bg-<?= $media_status['x']['configured'] ? 'success' : 'secondary' ?>">
                                            <?= $media_status['x']['configured'] ? '設定済み' : '未設定' ?>
                                        </span>
                                    </div>
                                    <p class="card-text small">
                                        テーマ: <?= $media_status['x']['themes'] ?>個<br>
                                        スケジュール: <?= $media_status['x']['schedules'] ?>個
                                    </p>
                                    <a href="/all-media/settings/x" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-gear"></i> 設定
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="card media-card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <i class="bi bi-wordpress fs-3 text-primary me-3"></i>
                                        <div>
                                            <h5 class="card-title mb-0">WordPress</h5>
                                            <small class="text-muted">ブログ投稿（画像対応）</small>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <span class="badge bg-<?= $media_status['wordpress']['configured'] ? 'success' : 'secondary' ?>">
                                            <?= $media_status['wordpress']['configured'] ? '設定済み' : '未設定' ?>
                                        </span>
                                    </div>
                                    <p class="card-text small">
                                        テーマ: <?= $media_status['wordpress']['themes'] ?>個<br>
                                        スケジュール: <?= $media_status['wordpress']['schedules'] ?>個
                                    </p>
                                    <a href="/all-media/settings/wordpress" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-gear"></i> 設定
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="card media-card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <i class="bi bi-facebook fs-3 text-primary me-3"></i>
                                        <div>
                                            <h5 class="card-title mb-0">Facebook</h5>
                                            <small class="text-muted">ページ投稿</small>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <span class="badge bg-<?= $media_status['facebook']['configured'] ? 'success' : 'secondary' ?>">
                                            <?= $media_status['facebook']['configured'] ? '設定済み' : '未設定' ?>
                                        </span>
                                    </div>
                                    <p class="card-text small">
                                        テーマ: <?= $media_status['facebook']['themes'] ?>個<br>
                                        スケジュール: <?= $media_status['facebook']['schedules'] ?>個
                                    </p>
                                    <a href="/all-media/settings/facebook" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-gear"></i> 設定
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="card media-card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <i class="bi bi-geo-alt fs-3 text-primary me-3"></i>
                                        <div>
                                            <h5 class="card-title mb-0">Google Business</h5>
                                            <small class="text-muted">ビジネスプロフィール</small>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <span class="badge bg-<?= $media_status['gbp']['configured'] ? 'success' : 'secondary' ?>">
                                            <?= $media_status['gbp']['configured'] ? '設定済み' : '未設定' ?>
                                        </span>
                                    </div>
                                    <p class="card-text small">
                                        テーマ: <?= $media_status['gbp']['themes'] ?>個<br>
                                        スケジュール: <?= $media_status['gbp']['schedules'] ?>個
                                    </p>
                                    <a href="/all-media/settings/gbp" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-gear"></i> 設定
                                    </a>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6 col-lg-4 mb-3">
                            <div class="card media-card">
                                <div class="card-body">
                                    <div class="d-flex align-items-center mb-3">
                                        <i class="bi bi-threads fs-3 text-primary me-3"></i>
                                        <div>
                                            <h5 class="card-title mb-0">Threads</h5>
                                            <small class="text-muted">テキスト投稿</small>
                                        </div>
                                    </div>
                                    <div class="mb-2">
                                        <span class="badge bg-<?= $media_status['threads']['configured'] ? 'success' : 'secondary' ?>">
                                            <?= $media_status['threads']['configured'] ? '設定済み' : '未設定' ?>
                                        </span>
                                    </div>
                                    <p class="card-text small">
                                        テーマ: <?= $media_status['threads']['themes'] ?>個<br>
                                        スケジュール: <?= $media_status['threads']['schedules'] ?>個
                                    </p>
                                    <a href="/all-media/settings/threads" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-gear"></i> 設定
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // クライアント選択
        document.getElementById('clientSelector').addEventListener('change', function() {
            const clientId = this.value;
            if (clientId) {
                window.location.href = `/all-media/client/switch/${clientId}`;
            }
        });
    </script>
</body>
</html>
