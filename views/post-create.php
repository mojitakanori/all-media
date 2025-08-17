<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>投稿作成 - <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .post-header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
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
        .media-tabs .nav-link {
            border-radius: 10px;
            margin: 0 0.25rem;
        }
        .media-tabs .nav-link.active {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
        }
        .preview-area {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            min-height: 200px;
        }
        .content-type-switch {
            background: #e9ecef;
            border-radius: 15px;
            padding: 0.5rem;
        }
        .content-type-switch .btn {
            border-radius: 10px;
            border: none;
        }
        .media-status {
            font-size: 0.8rem;
        }
        .loading {
            display: none;
        }
        .character-count {
            font-size: 0.85rem;
        }
        .theme-selector {
            max-height: 200px;
            overflow-y: auto;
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
                <a class="nav-link" href="/all-media/posts/history">
                    <i class="bi bi-clock-history"></i> 投稿履歴
                </a>
                <a class="nav-link" href="/all-media/dashboard">
                    <i class="bi bi-arrow-left"></i> ダッシュボード
                </a>
            </div>
        </div>
    </nav>

    <div class="container py-4">
        <!-- ヘッダー -->
        <div class="post-header text-center">
            <i class="bi bi-plus-circle fs-1 mb-3"></i>
            <h2 class="mb-2">投稿作成</h2>
            <p class="mb-0 opacity-75">テーマから自動生成、または手動で投稿を作成できます</p>
        </div>

        <div class="row">
            <div class="col-12">
                <!-- 媒体選択タブ -->
                <div class="card form-card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="bi bi-broadcast"></i> 投稿先媒体
                        </h5>
                    </div>
                    <div class="card-body">
                        <ul class="nav nav-pills media-tabs justify-content-center" id="mediaTabs" role="tablist">
                            <?php
                            $media_info = [
                                'x' => ['name' => 'X (Twitter)', 'icon' => 'bi-twitter', 'color' => 'primary'],
                                'wordpress' => ['name' => 'WordPress', 'icon' => 'bi-wordpress', 'color' => 'info'],
                                'facebook' => ['name' => 'Facebook', 'icon' => 'bi-facebook', 'color' => 'primary'],
                                'gbp' => ['name' => 'Google Business', 'icon' => 'bi-geo-alt', 'color' => 'success'],
                                'threads' => ['name' => 'Threads', 'icon' => 'bi-chat-dots', 'color' => 'dark']
                            ];
                            
                            foreach ($media_info as $media_key => $info):
                                $is_available = $media_status[$media_key]['can_post'] ?? false;
                                $is_selected = $media_type === $media_key;
                            ?>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link <?= $is_selected ? 'active' : '' ?> <?= !$is_available ? 'disabled' : '' ?>" 
                                        id="<?= $media_key ?>-tab" 
                                        data-bs-toggle="pill" 
                                        data-bs-target="#<?= $media_key ?>-pane" 
                                        type="button" 
                                        role="tab"
                                        data-media="<?= $media_key ?>"
                                        <?= !$is_available ? 'disabled' : '' ?>>
                                    <i class="<?= $info['icon'] ?> me-2"></i>
                                    <?= htmlspecialchars($info['name']) ?>
                                    <div class="media-status mt-1">
                                        <?php if ($is_available): ?>
                                            <span class="badge bg-success">利用可能</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">設定必要</span>
                                        <?php endif; ?>
                                    </div>
                                </button>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>

                <!-- 投稿作成フォーム -->
                <div class="row">
                    <div class="col-lg-8">
                        <div class="card form-card">
                            <div class="card-header">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">
                                        <i class="bi bi-pencil"></i> 投稿内容
                                    </h5>
                                    
                                    <!-- コンテンツタイプ切り替え -->
                                    <div class="content-type-switch">
                                        <div class="btn-group" role="group" id="contentTypeToggle">
                                            <input type="radio" class="btn-check" name="content_type" id="content_manual" value="manual" checked>
                                            <label class="btn btn-outline-primary" for="content_manual">
                                                <i class="bi bi-keyboard"></i> 手動入力
                                            </label>
                                            
                                            <input type="radio" class="btn-check" name="content_type" id="content_theme" value="theme">
                                            <label class="btn btn-outline-success" for="content_theme">
                                                <i class="bi bi-magic"></i> テーマから生成
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <form id="postForm">
                                    <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                    <input type="hidden" name="media_type" id="selected_media" value="<?= $media_type ?: 'x' ?>">
                                    <input type="hidden" name="content_type" id="selected_content_type" value="manual">

                                    <!-- 手動入力エリア -->
                                    <div id="manualContent">
                                        <div class="mb-3">
                                            <label for="title" class="form-label">タイトル（WordPress用・オプション）</label>
                                            <input type="text" class="form-control" id="title" name="title" placeholder="ブログ記事のタイトル">
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="content" class="form-label">投稿内容 <span class="text-danger">*</span></label>
                                            <textarea class="form-control" id="content" name="content" rows="8" 
                                                      placeholder="投稿したい内容を入力してください..." required></textarea>
                                            <div class="d-flex justify-content-between mt-1">
                                                <div class="form-text">媒体に応じて最適化されます</div>
                                                <div class="character-count text-muted" id="characterCount">0文字</div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- テーマ選択エリア -->
                                    <div id="themeContent" style="display: none;">
                                        <div class="mb-3">
                                            <label for="theme_select" class="form-label">テーマ選択 <span class="text-danger">*</span></label>
                                            <select class="form-select" id="theme_select" name="theme_id">
                                                <option value="">テーマを選択してください</option>
                                                <?php if (isset($themes) && !empty($themes)): ?>
                                                    <?php foreach ($themes as $theme): ?>
                                                        <option value="<?= htmlspecialchars($theme['id'] ?? '') ?>" data-media="<?= htmlspecialchars($theme['media_type'] ?? '') ?>">
                                                            <?= htmlspecialchars($theme['theme_name'] ?? 'テーマ名なし') ?>
                                                            <?= ($theme['is_active'] ?? false) ? '' : ' (無効)' ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </select>
                                            <div class="form-text">選択したテーマに基づいて自動的に投稿内容が生成されます
                                                <?php if (!isset($themes) || empty($themes)): ?>
                                                    <br><small class="text-warning">※ テーマが登録されていません。<a href="/all-media/themes/create" target="_blank">こちら</a>から作成してください。</small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        
                                        <div id="themeInfo" class="alert alert-info d-none">
                                            <h6>選択中のテーマ情報:</h6>
                                            <div id="themeDetails"></div>
                                        </div>
                                    </div>

                                    <!-- ボタン -->
                                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                        <button type="button" class="btn btn-outline-primary" id="previewBtn">
                                            <span class="loading spinner-border spinner-border-sm me-2" role="status"></span>
                                            <i class="bi bi-eye"></i> プレビュー
                                        </button>
                                        <button type="button" class="btn btn-success" id="postBtn" disabled>
                                            <span class="loading spinner-border spinner-border-sm me-2" role="status"></span>
                                            <i class="bi bi-send"></i> 投稿実行
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4">
                        <!-- プレビューエリア -->
                        <div class="card form-card">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="bi bi-eye"></i> プレビュー
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="preview-area" id="previewArea">
                                    <div class="text-center text-muted">
                                        <i class="bi bi-eye-slash fs-1 mb-2"></i>
                                        <p class="mb-0">プレビューボタンを押すと<br>投稿の見た目を確認できます</p>
                                    </div>
                                </div>
                                
                                <!-- プレビュー情報 -->
                                <div id="previewInfo" class="mt-3 d-none">
                                    <div class="row text-center">
                                        <div class="col-6">
                                            <div class="fw-bold text-primary" id="previewCharCount">0</div>
                                            <small class="text-muted">文字数</small>
                                        </div>
                                        <div class="col-6">
                                            <div class="fw-bold text-success" id="previewScore">-</div>
                                            <small class="text-muted">スコア</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- 警告・推奨事項 -->
                                <div id="previewWarnings" class="mt-3"></div>
                            </div>
                        </div>
                        
                        <!-- 投稿設定情報 -->
                        <div class="card form-card mt-3">
                            <div class="card-header">
                                <h5 class="mb-0">
                                    <i class="bi bi-info-circle"></i> 投稿設定
                                </h5>
                            </div>
                            <div class="card-body">
                                <div id="mediaSettings">
                                    <p class="text-muted mb-2">媒体を選択してください</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // グローバル変数
        let currentMedia = '<?= $media_type ?: 'x' ?>';
        let currentPreviewData = null;
        const csrfToken = '<?= generateCSRFToken() ?>';
        
        // 媒体情報
        const mediaInfo = <?= json_encode($media_info ?? [], JSON_UNESCAPED_UNICODE) ?>;
        const mediaStatus = <?= json_encode($media_status ?? [], JSON_UNESCAPED_UNICODE) ?>;
        const themes = <?= json_encode($themes ?? [], JSON_UNESCAPED_UNICODE) ?>;

        // 初期化
        document.addEventListener('DOMContentLoaded', function() {
            updateMediaSettings();
            updateThemeOptions();
            
            // 文字数カウント
            document.getElementById('content').addEventListener('input', updateCharacterCount);
            
            // コンテンツタイプ切り替え
            document.querySelectorAll('input[name="content_type"]').forEach(input => {
                input.addEventListener('change', toggleContentType);
            });
            
            // 媒体タブ切り替え
            document.querySelectorAll('[data-media]').forEach(tab => {
                tab.addEventListener('click', function() {
                    if (!this.classList.contains('disabled')) {
                        currentMedia = this.dataset.media;
                        document.getElementById('selected_media').value = currentMedia;
                        updateMediaSettings();
                        updateThemeOptions();
                        clearPreview();
                    }
                });
            });
            
            // テーマ選択
            document.getElementById('theme_select').addEventListener('change', updateThemeInfo);
        });

        // 文字数カウント更新
        function updateCharacterCount() {
            const content = document.getElementById('content').value;
            const count = content.length;
            document.getElementById('characterCount').textContent = count + '文字';
        }

        // コンテンツタイプ切り替え
        function toggleContentType() {
            const contentType = document.querySelector('input[name="content_type"]:checked').value;
            document.getElementById('selected_content_type').value = contentType;
            
            if (contentType === 'manual') {
                document.getElementById('manualContent').style.display = 'block';
                document.getElementById('themeContent').style.display = 'none';
            } else {
                document.getElementById('manualContent').style.display = 'none';
                document.getElementById('themeContent').style.display = 'block';
            }
            
            clearPreview();
        }

        // 媒体設定表示更新
        function updateMediaSettings() {
            const info = mediaInfo[currentMedia];
            const status = mediaStatus[currentMedia];
            
            let html = `
                <div class="d-flex align-items-center mb-2">
                    <i class="${info.icon} text-${info.color} me-2"></i>
                    <strong>${info.name}</strong>
                </div>
            `;
            
            if (status.can_post) {
                html += `<div class="text-success small"><i class="bi bi-check-circle"></i> ${status.reason}</div>`;
            } else {
                html += `<div class="text-danger small"><i class="bi bi-exclamation-triangle"></i> ${status.reason}</div>`;
            }
            
            document.getElementById('mediaSettings').innerHTML = html;
        }

        // テーマオプション更新
        function updateThemeOptions() {
            const select = document.getElementById('theme_select');
            select.innerHTML = '<option value="">テーマを選択してください</option>';
            
            const mediaThemes = themes.filter(theme => theme.media_type === currentMedia);
            
            if (mediaThemes.length === 0) {
                select.innerHTML += '<option value="" disabled>この媒体用のテーマがありません</option>';
            } else {
                mediaThemes.forEach(theme => {
                    const option = document.createElement('option');
                    option.value = theme.id;
                    option.textContent = theme.theme_name + (theme.is_active ? '' : ' (無効)');
                    if (!theme.is_active) option.disabled = true;
                    select.appendChild(option);
                });
            }
        }

        // テーマ情報表示更新
        function updateThemeInfo() {
            const themeId = document.getElementById('theme_select').value;
            
            if (!themes || !Array.isArray(themes)) {
                document.getElementById('themeInfo').classList.add('d-none');
                return;
            }
            
            const theme = themes.find(t => t && t.id == themeId);
            
            if (theme) {
                let html = `
                    <strong>対象読者:</strong> ${theme.target_audience || 'なし'}<br>
                    <strong>目的:</strong> ${theme.purpose || 'なし'}<br>
                    <strong>キーワード:</strong> ${theme.keywords || 'なし'}<br>
                    <strong>文体:</strong> ${theme.writing_style || 'なし'}
                `;
                
                document.getElementById('themeDetails').innerHTML = html;
                document.getElementById('themeInfo').classList.remove('d-none');
            } else {
                document.getElementById('themeInfo').classList.add('d-none');
            }
        }

        // プレビュー生成
        document.getElementById('previewBtn').addEventListener('click', function() {
            const form = document.getElementById('postForm');
            if (!form) {
                alert('フォームが見つかりません');
                return;
            }
            const formData = new FormData(form);
            const btn = this;
            
            // バリデーション
            const contentType = document.getElementById('selected_content_type').value;
            if (contentType === 'manual') {
                const content = document.getElementById('content').value.trim();
                if (!content) {
                    alert('投稿内容を入力してください');
                    return;
                }
            } else {
                const themeId = document.getElementById('theme_select').value;
                if (!themeId) {
                    alert('テーマを選択してください');
                    return;
                }
            }
            
            // ローディング表示
            btn.querySelector('.loading').style.display = 'inline-block';
            btn.disabled = true;
            
            fetch('/all-media/posts/preview', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    displayPreview(data.preview);
                    currentPreviewData = data.post_data;
                    document.getElementById('postBtn').disabled = false;
                } else {
                    alert('プレビュー生成エラー: ' + data.message);
                }
            })
            .catch(error => {
                alert('エラーが発生しました: ' + error.message);
            })
            .finally(() => {
                btn.querySelector('.loading').style.display = 'none';
                btn.disabled = false;
            });
        });

        // プレビュー表示
        function displayPreview(preview) {
            document.getElementById('previewArea').innerHTML = preview.preview_html;
            
            // 文字数とスコア表示
            document.getElementById('previewCharCount').textContent = 
                preview.character_count + '/' + (preview.character_limit || '∞');
            
            const score = preview.engagement_score || preview.community_score || '-';
            document.getElementById('previewScore').textContent = 
                typeof score === 'number' ? score + '点' : score;
            
            document.getElementById('previewInfo').classList.remove('d-none');
            
            // 警告表示
            let warningHtml = '';
            if (preview.warnings && preview.warnings.length > 0) {
                warningHtml = '<div class="alert alert-warning alert-sm">';
                warningHtml += '<div class="fw-bold mb-1">⚠️ 注意・推奨事項</div>';
                preview.warnings.forEach(warning => {
                    warningHtml += '<div class="small">• ' + warning + '</div>';
                });
                warningHtml += '</div>';
            }
            
            document.getElementById('previewWarnings').innerHTML = warningHtml;
        }

        // プレビュークリア
        function clearPreview() {
            document.getElementById('previewArea').innerHTML = `
                <div class="text-center text-muted">
                    <i class="bi bi-eye-slash fs-1 mb-2"></i>
                    <p class="mb-0">プレビューボタンを押すと<br>投稿の見た目を確認できます</p>
                </div>
            `;
            document.getElementById('previewInfo').classList.add('d-none');
            document.getElementById('previewWarnings').innerHTML = '';
            document.getElementById('postBtn').disabled = true;
            currentPreviewData = null;
        }

        // 投稿実行
        document.getElementById('postBtn').addEventListener('click', function() {
            if (!currentPreviewData) {
                alert('先にプレビューを生成してください');
                return;
            }
            
            if (!confirm('投稿を実行しますか？')) {
                return;
            }
            
            const form = document.getElementById('postForm');
            const formData = new FormData(form);
            const btn = this;
            
            // ローディング表示
            btn.querySelector('.loading').style.display = 'inline-block';
            btn.disabled = true;
            
            fetch('/all-media/posts/execute', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('投稿が完了しました！\n' + data.message);
                    if (data.post_url) {
                        if (confirm('投稿を確認しますか？')) {
                            window.open(data.post_url, '_blank');
                        }
                    }
                    // フォームリセット
                    document.getElementById('postForm').reset();
                    clearPreview();
                } else {
                    alert('投稿エラー: ' + data.message);
                }
            })
            .catch(error => {
                alert('エラーが発生しました: ' + error.message);
            })
            .finally(() => {
                btn.querySelector('.loading').style.display = 'none';
                btn.disabled = false;
            });
        });
    </script>
</body>
</html>
