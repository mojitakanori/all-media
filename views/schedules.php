<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>投稿スケジュール - <?= APP_NAME ?></title>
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
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border-radius: 15px;
        }
        
        .schedule-preview {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 0.5rem;
            margin: 0.5rem 0;
            font-size: 0.85rem;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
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
                        <h2 class="mb-1">投稿スケジュール</h2>
                        <p class="text-muted mb-0">各媒体の投稿時間を設定・管理します</p>
                    </div>
                    <div>
                        <a href="/all-media/schedules/create" class="btn btn-success">
                            <i class="bi bi-plus-circle"></i> 新しいスケジュール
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
                                            <i class="bi bi-calendar3"></i> スケジュール管理
                                        </h4>
                                        <p class="card-text mb-0">
                                            各媒体ごとに投稿タイミングを設定できます。
                                            曜日と時間の組み合わせで、細かいスケジュール制御が可能です。
                                        </p>
                                    </div>
                                    <div class="col-md-4 text-end">
                                        <?php
                                        $total_schedules = 0;
                                        $active_schedules = 0;
                                        foreach ($schedule_stats as $stat) {
                                            $total_schedules += $stat['total'];
                                            $active_schedules += $stat['active'];
                                        }
                                        ?>
                                        <h3 class="mb-1"><?= $active_schedules ?> / <?= $total_schedules ?></h3>
                                        <small class="opacity-75">アクティブ / 総スケジュール数</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 媒体別スケジュール一覧 -->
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
                        $media_schedules = $schedules_by_media[$media_type] ?? [];
                        $stats = $schedule_stats[$media_type] ?? ['total' => 0, 'active' => 0];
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

                                <?php if (!empty($media_schedules)): ?>
                                    <div class="mb-3">
                                        <h6 class="text-muted mb-2">最近のスケジュール</h6>
                                        <?php 
                                        $recent_schedules = array_slice($media_schedules, 0, 2);
                                        foreach ($recent_schedules as $schedule): 
                                            $days_count = count($schedule['days_of_week']);
                                            $times_count = count($schedule['times']);
                                            $total_slots = $days_count * $times_count;
                                        ?>
                                            <div class="schedule-preview">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="badge bg-<?= $schedule['is_active'] ? 'success' : 'secondary' ?>">
                                                        <?= $schedule['is_active'] ? 'アクティブ' : '無効' ?>
                                                    </span>
                                                    <small class="text-muted">
                                                        週<?= $total_slots ?>回投稿
                                                    </small>
                                                </div>
                                                <div class="mt-1">
                                                    <small class="text-muted">
                                                        <?php
                                                        $day_names = [
                                                            'monday' => '月', 'tuesday' => '火', 'wednesday' => '水',
                                                            'thursday' => '木', 'friday' => '金', 'saturday' => '土', 'sunday' => '日'
                                                        ];
                                                        $display_days = array_map(function($day) use ($day_names) {
                                                            return $day_names[$day] ?? $day;
                                                        }, array_slice($schedule['days_of_week'], 0, 3));
                                                        echo implode(',', $display_days);
                                                        if (count($schedule['days_of_week']) > 3) echo '...';
                                                        ?>
                                                        
                                                        <?php
                                                        $display_times = array_slice($schedule['times'], 0, 2);
                                                        echo ' ' . implode(',', $display_times);
                                                        if (count($schedule['times']) > 2) echo '...';
                                                        ?>
                                                    </small>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                        
                                        <?php if (count($media_schedules) > 2): ?>
                                            <small class="text-muted">他 <?= count($media_schedules) - 2 ?>件...</small>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="mb-3">
                                        <p class="text-muted mb-0">まだスケジュールが設定されていません</p>
                                    </div>
                                <?php endif; ?>

                                <div class="d-grid gap-2 d-md-flex">
                                    <a href="/all-media/schedules/<?= $media_type ?>" class="btn btn-outline-<?= $info['color'] ?> flex-fill">
                                        <i class="bi bi-list"></i> 一覧表示
                                    </a>
                                    <a href="/all-media/schedules/create?media=<?= $media_type ?>" class="btn btn-<?= $info['color'] ?>">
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
                                    <i class="bi bi-info-circle text-info"></i> スケジュール設定ガイド
                                </h5>
                                <div class="row">
                                    <div class="col-md-6">
                                        <h6 class="fw-bold">投稿枠の考え方</h6>
                                        <ul class="list-unstyled">
                                            <li><strong>曜日 × 時間</strong>: 投稿タイミングの組み合わせ</li>
                                            <li><strong>月・水・金 × 09:00,18:00</strong>: 週6回投稿</li>
                                            <li><strong>毎日 × 12:00</strong>: 週7回投稿</li>
                                            <li><strong>複数スケジュール</strong>: 異なるパターンを併用可能</li>
                                        </ul>
                                    </div>
                                    <div class="col-md-6">
                                        <h6 class="fw-bold">効果的な設定のコツ</h6>
                                        <ul class="list-unstyled">
                                            <li>• ターゲット層がアクティブな時間を選択</li>
                                            <li>• 媒体の特性に合わせた頻度調整</li>
                                            <li>• 一度に投稿しすぎないよう分散</li>
                                            <li>• 定期的な効果測定と調整</li>
                                            <li>• テーマとスケジュールのバランス</li>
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
