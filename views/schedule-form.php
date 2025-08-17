<?php
// 媒体別の設定情報
$media_info = [
    'x' => [
        'name' => 'X (Twitter)',
        'icon' => 'bi-twitter',
        'color' => 'primary',
        'description' => 'リアルタイム性重視（頻度高め推奨）',
        'recommended' => '平日: 7-9時, 12-13時, 18-20時'
    ],
    'wordpress' => [
        'name' => 'WordPress',
        'icon' => 'bi-wordpress',
        'color' => 'info',
        'description' => 'SEO効果重視（質重視）',
        'recommended' => '週2-3回: 10-11時, 14-15時'
    ],
    'facebook' => [
        'name' => 'Facebook',
        'icon' => 'bi-facebook',
        'color' => 'primary',
        'description' => 'エンゲージメント重視',
        'recommended' => '平日: 9-10時, 15-16時, 20-21時'
    ],
    'gbp' => [
        'name' => 'Google Business Profile',
        'icon' => 'bi-geo-alt',
        'color' => 'success',
        'description' => 'ローカル検索対応',
        'recommended' => '営業時間内: 9-12時, 13-17時'
    ],
    'threads' => [
        'name' => 'Threads',
        'icon' => 'bi-chat-dots',
        'color' => 'dark',
        'description' => 'コミュニティ重視',
        'recommended' => '平日: 8-9時, 12-13時, 19-21時'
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
    <title><?= $is_edit ? 'スケジュール編集' : 'スケジュール作成' ?> - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .form-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }
        .schedule-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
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
        .day-checkbox, .time-input {
            margin: 0.25rem;
        }
        .time-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 0.5rem;
        }
        .slots-preview {
            background: #e8f5e8;
            border-radius: 10px;
            padding: 1rem;
            margin-top: 1rem;
        }
        .quick-time-btn {
            margin: 0.25rem;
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
                    <i class="bi bi-arrow-left"></i> スケジュール設定
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <!-- ヘッダー -->
        <div class="schedule-header text-center">
            <i class="bi bi-calendar3 fs-1 mb-3"></i>
            <h2 class="mb-2"><?= $is_edit ? 'スケジュール編集' : '新しいスケジュールを作成' ?></h2>
            <p class="mb-0 opacity-75">
                <?= $is_edit ? 'スケジュールの設定を変更します' : '投稿タイミングを曜日と時間の組み合わせで設定できます' ?>
            </p>
        </div>

        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="card form-card">
                    <div class="card-body">
                        <form id="scheduleForm">
                            <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                            <?php if ($is_edit): ?>
                                <input type="hidden" name="schedule_id" value="<?= $schedule['id'] ?>">
                            <?php endif; ?>

                            <!-- 基本情報 -->
                            <div class="form-section">
                                <h5 class="mb-3">
                                    <i class="bi bi-info-circle text-success"></i> 基本情報
                                </h5>

                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label for="media_type" class="form-label">投稿媒体 <span class="text-danger">*</span></label>
                                        <select class="form-select" id="media_type" name="media_type" required <?= $is_edit ? 'disabled' : '' ?>>
                                            <option value="">媒体を選択</option>
                                            <?php foreach ($media_info as $key => $info): ?>
                                                <option value="<?= $key ?>" 
                                                        <?= ($schedule['media_type'] ?? $media_type) === $key ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($info['name']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if ($is_edit): ?>
                                            <input type="hidden" name="media_type" value="<?= $schedule['media_type'] ?>">
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="timezone" class="form-label">タイムゾーン</label>
                                        <select class="form-select" id="timezone" name="timezone">
                                            <option value="Asia/Tokyo" <?= ($schedule['timezone'] ?? 'Asia/Tokyo') === 'Asia/Tokyo' ? 'selected' : '' ?>>Asia/Tokyo (JST)</option>
                                            <option value="UTC" <?= ($schedule['timezone'] ?? '') === 'UTC' ? 'selected' : '' ?>>UTC</option>
                                            <option value="America/New_York" <?= ($schedule['timezone'] ?? '') === 'America/New_York' ? 'selected' : '' ?>>America/New_York (EST)</option>
                                            <option value="Europe/London" <?= ($schedule['timezone'] ?? '') === 'Europe/London' ? 'selected' : '' ?>>Europe/London (GMT)</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                           <?= ($schedule['is_active'] ?? true) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="is_active">
                                        アクティブ（投稿対象にする）
                                    </label>
                                </div>
                            </div>

                            <!-- 曜日選択 -->
                            <div class="form-section">
                                <h5 class="mb-3">
                                    <i class="bi bi-calendar-week text-primary"></i> 投稿曜日
                                </h5>

                                <div class="row">
                                    <?php
                                    $days = [
                                        'monday' => '月曜日',
                                        'tuesday' => '火曜日', 
                                        'wednesday' => '水曜日',
                                        'thursday' => '木曜日',
                                        'friday' => '金曜日',
                                        'saturday' => '土曜日',
                                        'sunday' => '日曜日'
                                    ];
                                    $selected_days = $schedule['days_of_week'] ?? [];
                                    
                                    foreach ($days as $day_key => $day_name):
                                    ?>
                                    <div class="col-md-6 col-lg-4 mb-2">
                                        <div class="form-check day-checkbox">
                                            <input class="form-check-input" type="checkbox" 
                                                   id="day_<?= $day_key ?>" name="days_of_week[]" value="<?= $day_key ?>"
                                                   <?= in_array($day_key, $selected_days) ? 'checked' : '' ?>>
                                            <label class="form-check-label" for="day_<?= $day_key ?>">
                                                <?= $day_name ?>
                                            </label>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>

                                <div class="mt-3">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="selectWeekdays()">平日選択</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="selectWeekends()">土日選択</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="selectAllDays()">全日選択</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="clearDays()">クリア</button>
                                </div>
                            </div>

                            <!-- 時間選択 -->
                            <div class="form-section">
                                <h5 class="mb-3">
                                    <i class="bi bi-clock text-warning"></i> 投稿時間
                                </h5>

                                <div class="mb-3">
                                    <label class="form-label">クイック設定</label>
                                    <div>
                                        <button type="button" class="btn btn-outline-info btn-sm quick-time-btn" onclick="addQuickTime('09:00')">朝 (9:00)</button>
                                        <button type="button" class="btn btn-outline-info btn-sm quick-time-btn" onclick="addQuickTime('12:00')">昼 (12:00)</button>
                                        <button type="button" class="btn btn-outline-info btn-sm quick-time-btn" onclick="addQuickTime('18:00')">夕 (18:00)</button>
                                        <button type="button" class="btn btn-outline-info btn-sm quick-time-btn" onclick="addQuickTime('21:00')">夜 (21:00)</button>
                                        <button type="button" class="btn btn-outline-secondary btn-sm quick-time-btn" onclick="clearTimes()">クリア</button>
                                    </div>
                                </div>

                                <div id="timeInputs" class="time-grid">
                                    <?php 
                                    $selected_times = $schedule['times'] ?? [];
                                    if (empty($selected_times)) {
                                        $selected_times = ['09:00']; // デフォルト
                                    }
                                    foreach ($selected_times as $time): 
                                    ?>
                                    <div class="input-group time-input">
                                        <input type="time" class="form-control" name="times[]" value="<?= $time ?>" required>
                                        <button type="button" class="btn btn-outline-danger" onclick="removeTimeInput(this)">
                                            <i class="bi bi-x"></i>
                                        </button>
                                    </div>
                                    <?php endforeach; ?>
                                </div>

                                <button type="button" class="btn btn-outline-success btn-sm mt-2" onclick="addTimeInput()">
                                    <i class="bi bi-plus"></i> 時間を追加
                                </button>
                            </div>

                            <!-- 投稿枠プレビュー -->
                            <div id="slotsPreview" class="slots-preview">
                                <h6><i class="bi bi-calendar-check"></i> 投稿枠プレビュー</h6>
                                <div id="slotsContent">
                                    計算中...
                                </div>
                            </div>

                            <!-- 送信ボタン -->
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                                <a href="/all-media/schedules" class="btn btn-outline-secondary">
                                    <i class="bi bi-x-circle"></i> キャンセル
                                </a>
                                <button type="submit" class="btn btn-success">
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
        // 曜日選択関数
        function selectWeekdays() {
            const weekdays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday'];
            weekdays.forEach(day => {
                document.getElementById(`day_${day}`).checked = true;
            });
            updateSlotsPreview();
        }

        function selectWeekends() {
            const weekends = ['saturday', 'sunday'];
            weekends.forEach(day => {
                document.getElementById(`day_${day}`).checked = true;
            });
            updateSlotsPreview();
        }

        function selectAllDays() {
            const allDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
            allDays.forEach(day => {
                document.getElementById(`day_${day}`).checked = true;
            });
            updateSlotsPreview();
        }

        function clearDays() {
            const allDays = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
            allDays.forEach(day => {
                document.getElementById(`day_${day}`).checked = false;
            });
            updateSlotsPreview();
        }

        // 時間入力関数
        function addTimeInput() {
            const timeInputs = document.getElementById('timeInputs');
            const div = document.createElement('div');
            div.className = 'input-group time-input';
            div.innerHTML = `
                <input type="time" class="form-control" name="times[]" required>
                <button type="button" class="btn btn-outline-danger" onclick="removeTimeInput(this)">
                    <i class="bi bi-x"></i>
                </button>
            `;
            timeInputs.appendChild(div);
            updateSlotsPreview();
        }

        function removeTimeInput(button) {
            const timeInputs = document.getElementById('timeInputs');
            if (timeInputs.children.length > 1) {
                button.parentElement.remove();
                updateSlotsPreview();
            }
        }

        function addQuickTime(time) {
            // 既存の時間と重複チェック
            const existingTimes = Array.from(document.querySelectorAll('input[name="times[]"]')).map(input => input.value);
            if (!existingTimes.includes(time)) {
                const timeInputs = document.getElementById('timeInputs');
                const div = document.createElement('div');
                div.className = 'input-group time-input';
                div.innerHTML = `
                    <input type="time" class="form-control" name="times[]" value="${time}" required>
                    <button type="button" class="btn btn-outline-danger" onclick="removeTimeInput(this)">
                        <i class="bi bi-x"></i>
                    </button>
                `;
                timeInputs.appendChild(div);
                updateSlotsPreview();
            }
        }

        function clearTimes() {
            const timeInputs = document.getElementById('timeInputs');
            timeInputs.innerHTML = `
                <div class="input-group time-input">
                    <input type="time" class="form-control" name="times[]" value="09:00" required>
                    <button type="button" class="btn btn-outline-danger" onclick="removeTimeInput(this)">
                        <i class="bi bi-x"></i>
                    </button>
                </div>
            `;
            updateSlotsPreview();
        }

        // 投稿枠プレビュー更新
        function updateSlotsPreview() {
            const selectedDays = Array.from(document.querySelectorAll('input[name="days_of_week[]"]:checked')).length;
            const selectedTimes = Array.from(document.querySelectorAll('input[name="times[]"]')).filter(input => input.value).length;
            const totalSlots = selectedDays * selectedTimes;

            const dayNames = {
                'monday': '月', 'tuesday': '火', 'wednesday': '水',
                'thursday': '木', 'friday': '金', 'saturday': '土', 'sunday': '日'
            };

            const selectedDayNames = Array.from(document.querySelectorAll('input[name="days_of_week[]"]:checked'))
                .map(input => dayNames[input.value]).join(', ');

            const selectedTimeValues = Array.from(document.querySelectorAll('input[name="times[]"]'))
                .filter(input => input.value)
                .map(input => input.value).join(', ');

            document.getElementById('slotsContent').innerHTML = `
                <div class="row">
                    <div class="col-md-6">
                        <strong>選択曜日:</strong> ${selectedDayNames || 'なし'}<br>
                        <strong>選択時間:</strong> ${selectedTimeValues || 'なし'}
                    </div>
                    <div class="col-md-6 text-end">
                        <h5 class="text-success mb-0">週 ${totalSlots} 回投稿</h5>
                        <small class="text-muted">曜日 ${selectedDays}日 × 時間 ${selectedTimes}回</small>
                    </div>
                </div>
            `;
        }

        // イベントリスナー設定
        document.addEventListener('DOMContentLoaded', function() {
            // 曜日・時間変更時にプレビュー更新
            document.addEventListener('change', function(e) {
                if (e.target.type === 'checkbox' || e.target.type === 'time') {
                    updateSlotsPreview();
                }
            });

            // 初期プレビュー表示
            updateSlotsPreview();
        });

        // フォーム送信
        document.getElementById('scheduleForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const form = this;
            const formData = new FormData(form);
            const submitBtn = form.querySelector('button[type="submit"]');
            const loadingSpinner = submitBtn.querySelector('.loading');

            // バリデーション
            const selectedDays = Array.from(document.querySelectorAll('input[name="days_of_week[]"]:checked'));
            const selectedTimes = Array.from(document.querySelectorAll('input[name="times[]"]')).filter(input => input.value);

            if (selectedDays.length === 0) {
                alert('投稿曜日を選択してください');
                return;
            }

            if (selectedTimes.length === 0) {
                alert('投稿時間を設定してください');
                return;
            }

            // ローディング表示
            loadingSpinner.classList.remove('d-none');
            submitBtn.disabled = true;

            fetch('/all-media/schedules/save', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert(data.message + `\n週${data.post_slots}回の投稿が設定されました。`);
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    } else {
                        window.location.href = '/all-media/schedules';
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
    </script>
</body>
</html>
