<?php
$media_info = [
    'x' => ['name' => 'X (Twitter)', 'icon' => 'bi-twitter', 'color' => 'primary'],
    'wordpress' => ['name' => 'WordPress', 'icon' => 'bi-wordpress', 'color' => 'info'],
    'facebook' => ['name' => 'Facebook', 'icon' => 'bi-facebook', 'color' => 'primary'],
    'gbp' => ['name' => 'Google Business Profile', 'icon' => 'bi-geo-alt', 'color' => 'success'],
    'threads' => ['name' => 'Threads', 'icon' => 'bi-chat-dots', 'color' => 'dark']
];

$current_media = $media_info[$media_type] ?? null;
?>
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($current_media['name']) ?> スケジュール - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .schedule-card {
            border: none;
            border-radius: 15px;
            transition: transform 0.2s, box-shadow 0.2s;
            margin-bottom: 1rem;
        }
        .schedule-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }
        .schedule-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
        }
        .days-display {
            display: flex;
            gap: 0.25rem;
            flex-wrap: wrap;
        }
        .day-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        .times-display {
            display: flex;
            gap: 0.25rem;
            flex-wrap: wrap;
        }
        .time-badge {
            display: inline-block;
            padding: 0.25rem 0.5rem;
            border-radius: 10px;
            font-size: 0.75rem;
            background: #e9ecef;
            color: #495057;
        }
        .schedule-stats {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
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
                <a class="nav-link" href="/all-media/schedules">
                    <i class="bi bi-arrow-left"></i> スケジュール一覧
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <!-- ヘッダー -->
        <div class="schedule-header text-center">
            <i class="<?= $current_media['icon'] ?> fs-1 mb-3"></i>
            <h2 class="mb-2"><?= htmlspecialchars($current_media['name']) ?></h2>
            <p class="mb-0 opacity-75">投稿スケジュール設定</p>
        </div>

        <div class="row">
            <div class="col-lg-8">
                <!-- スケジュール一覧 -->
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h4>
                        <i class="bi bi-calendar-check"></i> スケジュール一覧
                        <span class="badge bg-secondary ms-2"><?= count($schedules) ?>件</span>
                    </h4>
                    <a href="/all-media/schedules/create?media=<?= $media_type ?>" class="btn btn-<?= $current_media['color'] ?>">
                        <i class="bi bi-plus-circle"></i> 新規作成
                    </a>
                </div>

                <?php if (!empty($schedules)): ?>
                    <?php foreach ($schedules as $schedule): 
                        $day_names = [
                            'monday' => '月', 'tuesday' => '火', 'wednesday' => '水',
                            'thursday' => '木', 'friday' => '金', 'saturday' => '土', 'sunday' => '日'
                        ];
                        $total_slots = count($schedule['days_of_week']) * count($schedule['times']);
                    ?>
                    <div class="card schedule-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center mb-2">
                                        <span class="badge bg-<?= $schedule['is_active'] ? 'success' : 'secondary' ?> me-2">
                                            <?= $schedule['is_active'] ? 'アクティブ' : '無効' ?>
                                        </span>
                                        <span class="badge bg-primary">
                                            週<?= $total_slots ?>回投稿
                                        </span>
                                    </div>
                                    
                                    <h6 class="mb-2">投稿曜日</h6>
                                    <div class="days-display mb-3">
                                        <?php foreach ($schedule['days_of_week'] as $day): ?>
                                            <span class="day-badge bg-info text-white">
                                                <?= $day_names[$day] ?? $day ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                    
                                    <h6 class="mb-2">投稿時間</h6>
                                    <div class="times-display">
                                        <?php foreach ($schedule['times'] as $time): ?>
                                            <span class="time-badge"><?= $time ?></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                
                                <div class="dropdown">
                                    <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="dropdown">
                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <a class="dropdown-item" href="/all-media/schedules/edit/<?= $schedule['id'] ?>">
                                                <i class="bi bi-pencil"></i> 編集
                                            </a>
                                        </li>
                                        <li>
                                            <button class="dropdown-item" onclick="toggleSchedule(<?= $schedule['id'] ?>)">
                                                <i class="bi bi-toggle-<?= $schedule['is_active'] ? 'on' : 'off' ?>"></i> 
                                                <?= $schedule['is_active'] ? '無効化' : '有効化' ?>
                                            </button>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <button class="dropdown-item text-danger" onclick="deleteSchedule(<?= $schedule['id'] ?>)">
                                                <i class="bi bi-trash"></i> 削除
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            
                            <div class="schedule-stats">
                                <div class="row text-center">
                                    <div class="col-4">
                                        <div class="fw-bold"><?= count($schedule['days_of_week']) ?></div>
                                        <small class="text-muted">曜日数</small>
                                    </div>
                                    <div class="col-4">
                                        <div class="fw-bold"><?= count($schedule['times']) ?></div>
                                        <small class="text-muted">時間数</small>
                                    </div>
                                    <div class="col-4">
                                        <div class="fw-bold text-primary"><?= $total_slots ?></div>
                                        <small class="text-muted">週間投稿数</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mt-2">
                                <small class="text-muted">
                                    <i class="bi bi-calendar"></i> 作成日: <?= date('Y/m/d', strtotime($schedule['created_at'])) ?>
                                    <?php if ($schedule['updated_at'] !== $schedule['created_at']): ?>
                                        <i class="bi bi-pencil ms-2"></i> 更新日: <?= date('Y/m/d', strtotime($schedule['updated_at'])) ?>
                                    <?php endif; ?>
                                </small>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                <?php else: ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="bi bi-calendar-x text-muted fs-1 mb-3"></i>
                            <h5 class="text-muted">スケジュールが設定されていません</h5>
                            <p class="text-muted mb-4">
                                <?= htmlspecialchars($current_media['name']) ?>の投稿スケジュールを作成してください。
                            </p>
                            <a href="/all-media/schedules/create?media=<?= $media_type ?>" class="btn btn-<?= $current_media['color'] ?>">
                                <i class="bi bi-plus-circle"></i> 最初のスケジュールを作成
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="col-lg-4">
                <!-- サイドバー -->
                <div class="card mb-3">
                    <div class="card-body">
                        <h6 class="card-title">
                            <i class="bi bi-lightbulb text-warning"></i> スケジュール設定のコツ
                        </h6>
                        <ul class="list-unstyled small">
                            <li class="mb-2">• ターゲット層がアクティブな時間を選択</li>
                            <li class="mb-2">• 投稿頻度は媒体の特性に合わせて調整</li>
                            <li class="mb-2">• 複数スケジュールで柔軟な運用が可能</li>
                            <li class="mb-2">• 定期的な効果測定と見直しを実施</li>
                        </ul>
                    </div>
                </div>
                
                <div class="card">
                    <div class="card-body">
                        <h6 class="card-title">
                            <i class="bi bi-info-circle text-info"></i> <?= htmlspecialchars($current_media['name']) ?>の推奨設定
                        </h6>
                        <?php
                        $recommendations = [
                            'x' => ['頻度' => '1日3-5回', '時間' => '朝(7-9時), 昼(12-13時), 夕(18-20時)', '特徴' => 'リアルタイム性重視'],
                            'wordpress' => ['頻度' => '週2-3回', '時間' => '平日10-11時, 14-15時', '特徴' => 'SEO効果重視'],
                            'facebook' => ['頻度' => '1日1-2回', '時間' => '朝(9-10時), 夕(20-21時)', '特徴' => 'エンゲージメント重視'],
                            'gbp' => ['頻度' => '週3-5回', '時間' => '営業時間内', '特徴' => 'ローカル検索対応'],
                            'threads' => ['頻度' => '1日2-3回', '時間' => '朝(8-9時), 昼(12-13時), 夜(19-21時)', '特徴' => 'コミュニティ重視']
                        ];
                        
                        $rec = $recommendations[$media_type] ?? null;
                        if ($rec):
                        ?>
                        <div class="small">
                            <div class="mb-2"><strong>推奨頻度:</strong> <?= $rec['頻度'] ?></div>
                            <div class="mb-2"><strong>推奨時間:</strong> <?= $rec['時間'] ?></div>
                            <div class="mb-2"><strong>特徴:</strong> <?= $rec['特徴'] ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // CSRFトークンを取得
        function getCSRFToken() {
            return '<?= generateCSRFToken() ?>';
        }

        // スケジュール有効/無効切り替え
        function toggleSchedule(scheduleId) {
            if (!confirm('スケジュールの状態を変更しますか？')) {
                return;
            }

            const formData = new FormData();
            formData.append('csrf_token', getCSRFToken());

            fetch(`/all-media/schedules/toggle/${scheduleId}`, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert('エラー: ' + data.message);
                }
            })
            .catch(error => {
                alert('エラーが発生しました: ' + error.message);
            });
        }

        // スケジュール削除
        function deleteSchedule(scheduleId) {
            if (!confirm('このスケジュールを削除しますか？\nこの操作は取り消せません。')) {
                return;
            }

            const formData = new FormData();
            formData.append('csrf_token', getCSRFToken());

            fetch(`/all-media/schedules/delete/${scheduleId}`, {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message);
                    location.reload();
                } else {
                    alert('エラー: ' + data.message);
                }
            })
            .catch(error => {
                alert('エラーが発生しました: ' + error.message);
            });
        }
    </script>
</body>
</html>
