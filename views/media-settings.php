<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>媒体設定 - <?= APP_NAME ?></title>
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
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin-bottom: 1rem;
        }
        .media-x { background: linear-gradient(135deg, #1DA1F2, #0d8bd9); }
        .media-wordpress { background: linear-gradient(135deg, #21759B, #1e6ba8); }
        .media-facebook { background: linear-gradient(135deg, #1877F2, #166fe5); }
        .media-gbp { background: linear-gradient(135deg, #34A853, #2d9148); }
        .media-threads { background: linear-gradient(135deg, #000000, #333333); }
        
        .status-badge {
            position: absolute;
            top: 15px;
            right: 15px;
        }
        
        .credentials-list {
            font-size: 0.9rem;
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
                        <h2 class="mb-1">媒体設定</h2>
                        <p class="text-muted mb-0">各ソーシャルメディアの認証情報を設定・管理します</p>
                    </div>
                </div>

                <div class="row g-4">
                    <!-- X (Twitter) -->
                    <div class="col-lg-6 col-xl-4">
                        <div class="card media-card position-relative">
                            <div class="card-body">
                                <?php 
                                $x_configured = isset($media_credentials['x']) && !empty($media_credentials['x']);
                                ?>
                                <div class="status-badge">
                                    <span class="badge bg-<?= $x_configured ? 'success' : 'secondary' ?>">
                                        <?= $x_configured ? '設定済み' : '未設定' ?>
                                    </span>
                                </div>
                                
                                <div class="media-icon media-x mx-auto">
                                    <i class="bi bi-twitter"></i>
                                </div>
                                
                                <h5 class="card-title text-center mb-3">X (Twitter)</h5>
                                <p class="card-text text-muted text-center mb-3">
                                    テキスト投稿（最大280文字）<br>
                                    リアルタイム性の高い情報発信
                                </p>

                                <?php if ($x_configured): ?>
                                    <div class="credentials-list mb-3">
                                        <h6 class="fw-bold mb-2">設定済み認証情報:</h6>
                                        <?php foreach ($media_credentials['x'] as $cred): ?>
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="badge bg-light text-dark"><?= htmlspecialchars($cred['credential_name']) ?></span>
                                                <small class="text-muted"><?= date('m/d', strtotime($cred['created_at'])) ?></small>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="d-grid">
                                    <a href="/all-media/media-settings/x" class="btn btn-<?= $x_configured ? 'outline-primary' : 'primary' ?>">
                                        <i class="bi bi-gear"></i> <?= $x_configured ? '設定変更' : '設定開始' ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- WordPress -->
                    <div class="col-lg-6 col-xl-4">
                        <div class="card media-card position-relative">
                            <div class="card-body">
                                <?php 
                                $wp_configured = isset($media_credentials['wordpress']) && !empty($media_credentials['wordpress']);
                                ?>
                                <div class="status-badge">
                                    <span class="badge bg-<?= $wp_configured ? 'success' : 'secondary' ?>">
                                        <?= $wp_configured ? '設定済み' : '未設定' ?>
                                    </span>
                                </div>
                                
                                <div class="media-icon media-wordpress mx-auto">
                                    <i class="bi bi-wordpress"></i>
                                </div>
                                
                                <h5 class="card-title text-center mb-3">WordPress</h5>
                                <p class="card-text text-muted text-center mb-3">
                                    ブログ記事投稿（画像対応）<br>
                                    SEO効果の高いコンテンツ作成
                                </p>

                                <?php if ($wp_configured): ?>
                                    <div class="credentials-list mb-3">
                                        <h6 class="fw-bold mb-2">設定済み認証情報:</h6>
                                        <?php foreach ($media_credentials['wordpress'] as $cred): ?>
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="badge bg-light text-dark"><?= htmlspecialchars($cred['credential_name']) ?></span>
                                                <small class="text-muted"><?= date('m/d', strtotime($cred['created_at'])) ?></small>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="d-grid">
                                    <a href="/all-media/media-settings/wordpress" class="btn btn-<?= $wp_configured ? 'outline-primary' : 'primary' ?>">
                                        <i class="bi bi-gear"></i> <?= $wp_configured ? '設定変更' : '設定開始' ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Facebook -->
                    <div class="col-lg-6 col-xl-4">
                        <div class="card media-card position-relative">
                            <div class="card-body">
                                <?php 
                                $fb_configured = isset($media_credentials['facebook']) && !empty($media_credentials['facebook']);
                                ?>
                                <div class="status-badge">
                                    <span class="badge bg-<?= $fb_configured ? 'success' : 'secondary' ?>">
                                        <?= $fb_configured ? '設定済み' : '未設定' ?>
                                    </span>
                                </div>
                                
                                <div class="media-icon media-facebook mx-auto">
                                    <i class="bi bi-facebook"></i>
                                </div>
                                
                                <h5 class="card-title text-center mb-3">Facebook</h5>
                                <p class="card-text text-muted text-center mb-3">
                                    Facebookページ投稿<br>
                                    幅広い年齢層へのアプローチ
                                </p>

                                <?php if ($fb_configured): ?>
                                    <div class="credentials-list mb-3">
                                        <h6 class="fw-bold mb-2">設定済み認証情報:</h6>
                                        <?php foreach ($media_credentials['facebook'] as $cred): ?>
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="badge bg-light text-dark"><?= htmlspecialchars($cred['credential_name']) ?></span>
                                                <small class="text-muted"><?= date('m/d', strtotime($cred['created_at'])) ?></small>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="d-grid">
                                    <a href="/all-media/media-settings/facebook" class="btn btn-<?= $fb_configured ? 'outline-primary' : 'primary' ?>">
                                        <i class="bi bi-gear"></i> <?= $fb_configured ? '設定変更' : '設定開始' ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Google Business Profile -->
                    <div class="col-lg-6 col-xl-4">
                        <div class="card media-card position-relative">
                            <div class="card-body">
                                <?php 
                                $gbp_configured = isset($media_credentials['gbp']) && !empty($media_credentials['gbp']);
                                ?>
                                <div class="status-badge">
                                    <span class="badge bg-<?= $gbp_configured ? 'success' : 'secondary' ?>">
                                        <?= $gbp_configured ? '設定済み' : '未設定' ?>
                                    </span>
                                </div>
                                
                                <div class="media-icon media-gbp mx-auto">
                                    <i class="bi bi-geo-alt"></i>
                                </div>
                                
                                <h5 class="card-title text-center mb-3">Google Business</h5>
                                <p class="card-text text-muted text-center mb-3">
                                    Googleビジネスプロフィール<br>
                                    ローカル検索での露出向上
                                </p>

                                <?php if ($gbp_configured): ?>
                                    <div class="credentials-list mb-3">
                                        <h6 class="fw-bold mb-2">設定済み認証情報:</h6>
                                        <?php foreach ($media_credentials['gbp'] as $cred): ?>
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="badge bg-light text-dark"><?= htmlspecialchars($cred['credential_name']) ?></span>
                                                <small class="text-muted"><?= date('m/d', strtotime($cred['created_at'])) ?></small>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="d-grid">
                                    <a href="/all-media/media-settings/gbp" class="btn btn-<?= $gbp_configured ? 'outline-primary' : 'primary' ?>">
                                        <i class="bi bi-gear"></i> <?= $gbp_configured ? '設定変更' : '設定開始' ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Threads -->
                    <div class="col-lg-6 col-xl-4">
                        <div class="card media-card position-relative">
                            <div class="card-body">
                                <?php 
                                $threads_configured = isset($media_credentials['threads']) && !empty($media_credentials['threads']);
                                ?>
                                <div class="status-badge">
                                    <span class="badge bg-<?= $threads_configured ? 'success' : 'secondary' ?>">
                                        <?= $threads_configured ? '設定済み' : '未設定' ?>
                                    </span>
                                </div>
                                
                                <div class="media-icon media-threads mx-auto">
                                    <i class="bi bi-chat-dots"></i>
                                </div>
                                
                                <h5 class="card-title text-center mb-3">Threads</h5>
                                <p class="card-text text-muted text-center mb-3">
                                    Metaのテキスト投稿サービス<br>
                                    リアルタイムコミュニケーション
                                </p>

                                <?php if ($threads_configured): ?>
                                    <div class="credentials-list mb-3">
                                        <h6 class="fw-bold mb-2">設定済み認証情報:</h6>
                                        <?php foreach ($media_credentials['threads'] as $cred): ?>
                                            <div class="d-flex justify-content-between align-items-center mb-1">
                                                <span class="badge bg-light text-dark"><?= htmlspecialchars($cred['credential_name']) ?></span>
                                                <small class="text-muted"><?= date('m/d', strtotime($cred['created_at'])) ?></small>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="d-grid">
                                    <a href="/all-media/media-settings/threads" class="btn btn-<?= $threads_configured ? 'outline-primary' : 'primary' ?>">
                                        <i class="bi bi-gear"></i> <?= $threads_configured ? '設定変更' : '設定開始' ?>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 設定ガイド -->
                <div class="row mt-5">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">
                                    <i class="bi bi-info-circle text-info"></i> 媒体設定ガイド
                                </h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6 class="fw-bold">設定の流れ</h6>
                                        <ol class="list-unstyled">
                                            <li>1. 各媒体の認証情報を取得</li>
                                            <li>2. 上記カードから設定画面へ</li>
                                            <li>3. 認証情報を入力・テスト</li>
                                            <li>4. テーマとスケジュールを設定</li>
                                            <li>5. 自動投稿開始</li>
                                        </ol>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="fw-bold">注意事項</h6>
                                        <ul class="list-unstyled">
                                            <li>• 認証情報は暗号化して保存されます</li>
                                            <li>• 定期的な認証情報の更新が必要な場合があります</li>
                                            <li>• 各媒体の利用規約を遵守してください</li>
                                            <li>• テスト投稿で動作確認を行ってください</li>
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
