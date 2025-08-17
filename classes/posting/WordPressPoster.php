<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../MediaCredential.php';

/**
 * WordPress 投稿クラス
 */
class WordPressPoster {
    private $mediaCredential;
    
    public function __construct() {
        $this->mediaCredential = new MediaCredential();
    }
    
    /**
     * WordPress投稿作成
     */
    public function createPost($user_id, $post_data) {
        try {
            // 認証情報取得
            $credentials = $this->mediaCredential->getByUserAndType($user_id, 'wordpress');
            if (!$credentials) {
                throw new Exception('WordPress の認証情報が設定されていません');
            }
            
            // 投稿内容の準備
            $wp_post_data = $this->preparePostData($post_data);
            
            // WordPress REST API投稿実行
            $result = $this->postToWordPress($credentials['credentials'], $wp_post_data);
            
            writeLog('INFO', 'WordPress投稿作成完了', [
                'user_id' => $user_id,
                'title' => $wp_post_data['title'],
                'content_length' => mb_strlen($wp_post_data['content']),
                'success' => $result['success']
            ]);
            
            return $result;
            
        } catch (Exception $e) {
            writeLog('ERROR', 'WordPress投稿作成エラー: ' . $e->getMessage(), [
                'user_id' => $user_id,
                'post_data' => $post_data
            ]);
            
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'media_type' => 'wordpress'
            ];
        }
    }
    
    /**
     * WordPress投稿データ準備
     */
    private function preparePostData($post_data) {
        $content = $post_data['content'];
        
        // タイトル生成（コンテンツの最初の行から抽出、またはデフォルト）
        $title = $this->extractTitle($content);
        
        // SEO最適化されたコンテンツに変換
        $formatted_content = $this->formatContent($content);
        
        // カテゴリとタグの処理
        $categories = $this->extractCategories($post_data);
        $tags = $this->extractTags($post_data);
        
        $wp_post_data = [
            'title' => $title,
            'content' => $formatted_content,
            'status' => 'publish', // publish, draft, private
            'categories' => $categories,
            'tags' => $tags,
            'featured_media' => null, // 画像ID（後で実装）
            'excerpt' => $this->generateExcerpt($formatted_content),
            'meta' => $this->generateMetaData($post_data)
        ];
        
        return $wp_post_data;
    }
    
    /**
     * タイトル抽出
     */
    private function extractTitle($content) {
        // マークダウンのh1タグを探す
        if (preg_match('/^# (.+)$/m', $content, $matches)) {
            return trim($matches[1]);
        }
        
        // 最初の行を使用（改行まで）
        $lines = explode("\n", $content);
        $first_line = trim($lines[0]);
        
        if (!empty($first_line)) {
            // 記号を除去してタイトルに適した形に
            $title = preg_replace('/^[#\*\-\s]+/', '', $first_line);
            $title = preg_replace('/[#\*\-\s]+$/', '', $title);
            
            if (mb_strlen($title) > 60) {
                $title = mb_substr($title, 0, 60) . '...';
            }
            
            return $title;
        }
        
        // デフォルトタイトル
        return '投稿 - ' . date('Y年m月d日');
    }
    
    /**
     * コンテンツフォーマット
     */
    private function formatContent($content) {
        // マークダウンをHTMLに変換（簡易版）
        $formatted = $content;
        
        // 見出しの変換
        $formatted = preg_replace('/^### (.+)$/m', '<h3>$1</h3>', $formatted);
        $formatted = preg_replace('/^## (.+)$/m', '<h2>$1</h2>', $formatted);
        $formatted = preg_replace('/^# (.+)$/m', '<h1>$1</h1>', $formatted);
        
        // 強調の変換
        $formatted = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $formatted);
        $formatted = preg_replace('/\*(.+?)\*/', '<em>$1</em>', $formatted);
        
        // リストの変換
        $formatted = preg_replace('/^- (.+)$/m', '<li>$1</li>', $formatted);
        $formatted = preg_replace('/(<li>.*<\/li>)/s', '<ul>$1</ul>', $formatted);
        
        // 段落の処理
        $paragraphs = explode("\n\n", $formatted);
        $formatted_paragraphs = [];
        
        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);
            if (!empty($paragraph) && !preg_match('/^<[h1-6|ul|ol]/', $paragraph)) {
                $formatted_paragraphs[] = '<p>' . nl2br($paragraph) . '</p>';
            } else {
                $formatted_paragraphs[] = $paragraph;
            }
        }
        
        $formatted = implode("\n\n", $formatted_paragraphs);
        
        // SEO最適化
        $formatted = $this->optimizeForSEO($formatted);
        
        return $formatted;
    }
    
    /**
     * SEO最適化
     */
    private function optimizeForSEO($content) {
        // 内部リンクの最適化
        $content = preg_replace_callback(
            '/\[([^\]]+)\]\(([^)]+)\)/',
            function($matches) {
                $text = $matches[1];
                $url = $matches[2];
                return "<a href=\"{$url}\" title=\"{$text}\">{$text}</a>";
            },
            $content
        );
        
        // 画像のalt属性最適化
        $content = preg_replace(
            '/<img([^>]+)src="([^"]+)"([^>]*)>/',
            '<img$1src="$2" alt="関連画像"$3>',
            $content
        );
        
        return $content;
    }
    
    /**
     * カテゴリ抽出
     */
    private function extractCategories($post_data) {
        $categories = [];
        
        // テーマからカテゴリを推定
        if (!empty($post_data['theme_id'])) {
            // TODO: テーマベースのカテゴリマッピング
            $categories[] = 'お知らせ';
        }
        
        // キーワードからカテゴリを抽出
        if (!empty($post_data['keywords'])) {
            $keywords = explode(',', $post_data['keywords']);
            foreach ($keywords as $keyword) {
                $keyword = trim($keyword);
                if (!empty($keyword)) {
                    $categories[] = $keyword;
                }
            }
        }
        
        return array_unique($categories);
    }
    
    /**
     * タグ抽出
     */
    private function extractTags($post_data) {
        $tags = [];
        
        // ハッシュタグを抽出
        if (preg_match_all('/#([a-zA-Z0-9_\p{L}]+)/u', $post_data['content'], $matches)) {
            $tags = array_merge($tags, $matches[1]);
        }
        
        // キーワードからタグを生成
        if (!empty($post_data['keywords'])) {
            $keywords = explode(',', $post_data['keywords']);
            foreach ($keywords as $keyword) {
                $keyword = trim($keyword);
                if (!empty($keyword)) {
                    $tags[] = $keyword;
                }
            }
        }
        
        return array_unique($tags);
    }
    
    /**
     * 抜粋生成
     */
    private function generateExcerpt($content) {
        // HTMLタグを除去
        $text = strip_tags($content);
        
        // 改行を空白に置換
        $text = preg_replace('/\s+/', ' ', $text);
        
        // 160文字に制限
        if (mb_strlen($text) > 160) {
            $text = mb_substr($text, 0, 157) . '...';
        }
        
        return trim($text);
    }
    
    /**
     * メタデータ生成
     */
    private function generateMetaData($post_data) {
        $meta = [];
        
        // SEO関連メタデータ
        $meta['_yoast_wpseo_title'] = $post_data['title'] ?? '';
        $meta['_yoast_wpseo_metadesc'] = $this->generateExcerpt($post_data['content']);
        
        // 投稿関連メタデータ
        $meta['auto_generated'] = '1';
        $meta['generation_date'] = date('Y-m-d H:i:s');
        $meta['theme_id'] = $post_data['theme_id'] ?? '';
        
        return $meta;
    }
    
    /**
     * WordPress REST API投稿実行
     */
    private function postToWordPress($credentials, $wp_post_data) {
        try {
            $site_url = rtrim($credentials['site_url'], '/');
            $username = $credentials['username'];
            $app_password = $credentials['app_password'];
            $default_status = $credentials['default_status'] ?? 'publish';
            
            // REST API エンドポイント
            $api_url = $site_url . '/wp-json/wp/v2/posts';
            
            // リクエストデータ準備
            $request_data = [
                'title' => $wp_post_data['title'],
                'content' => $wp_post_data['content'],
                'excerpt' => $wp_post_data['excerpt'],
                'status' => $default_status,
                'meta' => $wp_post_data['meta']
            ];
            
            // カテゴリ処理（IDに変換）
            if (!empty($wp_post_data['categories'])) {
                $category_ids = $this->getCategoryIds($credentials, $wp_post_data['categories']);
                if (!empty($category_ids)) {
                    $request_data['categories'] = $category_ids;
                }
            }
            
            // タグ処理（IDに変換）
            if (!empty($wp_post_data['tags'])) {
                $tag_ids = $this->getTagIds($credentials, $wp_post_data['tags']);
                if (!empty($tag_ids)) {
                    $request_data['tags'] = $tag_ids;
                }
            }
            
            // TODO: 実際のWordPress REST API呼び出し
            // 現在はダミー応答
            $success = $this->simulateAPICall($request_data);
            
            if ($success) {
                $post_id = rand(1000, 9999);
                $post_url = $site_url . '/?p=' . $post_id;
                
                return [
                    'success' => true,
                    'message' => 'WordPress に投稿しました',
                    'post_url' => $post_url,
                    'post_id' => $post_id,
                    'media_type' => 'wordpress'
                ];
            } else {
                throw new Exception('WordPress API投稿に失敗しました');
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'WordPress API エラー: ' . $e->getMessage(),
                'media_type' => 'wordpress'
            ];
        }
    }
    
    /**
     * カテゴリID取得
     */
    private function getCategoryIds($credentials, $categories) {
        // TODO: WordPress API でカテゴリIDを取得
        // 現在はダミー実装
        $category_ids = [];
        foreach ($categories as $category) {
            $category_ids[] = rand(1, 10); // ダミーID
        }
        return $category_ids;
    }
    
    /**
     * タグID取得
     */
    private function getTagIds($credentials, $tags) {
        // TODO: WordPress API でタグIDを取得
        // 現在はダミー実装
        $tag_ids = [];
        foreach ($tags as $tag) {
            $tag_ids[] = rand(11, 50); // ダミーID
        }
        return $tag_ids;
    }
    
    /**
     * API呼び出しシミュレーション
     */
    private function simulateAPICall($request_data) {
        // ダミー実装：85%の確率で成功
        $random = rand(1, 100);
        
        writeLog('INFO', 'WordPress API呼び出しシミュレーション', [
            'title' => $request_data['title'],
            'content_length' => mb_strlen($request_data['content']),
            'status' => $request_data['status'],
            'success_rate' => $random <= 85 ? 'success' : 'failure'
        ]);
        
        // 基本的な検証
        if (empty($request_data['title']) || empty($request_data['content'])) {
            return false;
        }
        
        return $random <= 85; // 85%成功率
    }
    
    /**
     * 投稿プレビュー生成
     */
    public function generatePreview($post_data) {
        $wp_post_data = $this->preparePostData($post_data);
        
        return [
            'media_type' => 'wordpress',
            'platform_name' => 'WordPress',
            'title' => $wp_post_data['title'],
            'content' => $wp_post_data['content'],
            'excerpt' => $wp_post_data['excerpt'],
            'categories' => $wp_post_data['categories'],
            'tags' => $wp_post_data['tags'],
            'word_count' => mb_strlen(strip_tags($wp_post_data['content'])),
            'warnings' => $this->getPreviewWarnings($wp_post_data),
            'preview_html' => $this->generatePreviewHTML($wp_post_data)
        ];
    }
    
    /**
     * プレビュー警告生成
     */
    private function getPreviewWarnings($wp_post_data) {
        $warnings = [];
        
        $content_length = mb_strlen(strip_tags($wp_post_data['content']));
        
        if ($content_length < 300) {
            $warnings[] = "コンテンツが短すぎます（{$content_length}文字）。SEO効果を高めるため300文字以上を推奨します。";
        }
        
        if (mb_strlen($wp_post_data['title']) > 60) {
            $warnings[] = "タイトルが長すぎます。SEOを考慮して60文字以内に抑えることを推奨します。";
        }
        
        if (empty($wp_post_data['excerpt'])) {
            $warnings[] = "抜粋が設定されていません。";
        }
        
        if (count($wp_post_data['categories']) === 0) {
            $warnings[] = "カテゴリが設定されていません。";
        }
        
        return $warnings;
    }
    
    /**
     * プレビューHTML生成
     */
    private function generatePreviewHTML($wp_post_data) {
        $html = '<article class="wordpress-preview">';
        $html .= '<h1 class="post-title">' . htmlspecialchars($wp_post_data['title']) . '</h1>';
        
        if (!empty($wp_post_data['excerpt'])) {
            $html .= '<div class="post-excerpt">' . htmlspecialchars($wp_post_data['excerpt']) . '</div>';
        }
        
        $html .= '<div class="post-content">' . $wp_post_data['content'] . '</div>';
        
        if (!empty($wp_post_data['categories'])) {
            $html .= '<div class="post-categories">カテゴリ: ' . implode(', ', $wp_post_data['categories']) . '</div>';
        }
        
        if (!empty($wp_post_data['tags'])) {
            $html .= '<div class="post-tags">タグ: ' . implode(', ', $wp_post_data['tags']) . '</div>';
        }
        
        $html .= '</article>';
        
        return $html;
    }
    
    /**
     * 投稿可能性チェック
     */
    public function canPost($user_id) {
        try {
            // 認証情報チェック
            $credentials = $this->mediaCredential->getByUserAndType($user_id, 'wordpress');
            if (!$credentials || !$credentials['is_active']) {
                return [
                    'can_post' => false,
                    'reason' => 'WordPress の認証情報が設定されていないか、無効になっています'
                ];
            }
            
            // 必要な認証項目チェック
            $required_fields = ['site_url', 'username', 'app_password'];
            foreach ($required_fields as $field) {
                if (empty($credentials['credentials'][$field])) {
                    return [
                        'can_post' => false,
                        'reason' => "WordPress の認証情報に{$field}が設定されていません"
                    ];
                }
            }
            
            // URL形式チェック
            if (!filter_var($credentials['credentials']['site_url'], FILTER_VALIDATE_URL)) {
                return [
                    'can_post' => false,
                    'reason' => 'WordPress のサイトURLが正しい形式ではありません'
                ];
            }
            
            return [
                'can_post' => true,
                'reason' => 'WordPress への投稿が可能です'
            ];
            
        } catch (Exception $e) {
            return [
                'can_post' => false,
                'reason' => 'WordPress 設定確認エラー: ' . $e->getMessage()
            ];
        }
    }
}
?>
