<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../classes/Theme.php';
require_once __DIR__ . '/../classes/MediaCredential.php';

class PostCreator {
    private $db;
    private $theme;
    private $mediaCredential;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->theme = new Theme();
        $this->mediaCredential = new MediaCredential();
    }
    
    /**
     * 投稿作成（統合メソッド）
     */
    public function createPost($user_id, $media_type, $post_data = null) {
        try {
            // 投稿データの準備
            if (!$post_data) {
                $post_data = $this->generatePostFromTheme($user_id, $media_type);
            }
            
            // 媒体固有の処理
            switch ($media_type) {
                case 'x':
                    return $this->createXPost($user_id, $post_data);
                case 'wordpress':
                    return $this->createWordPressPost($user_id, $post_data);
                case 'facebook':
                    return $this->createFacebookPost($user_id, $post_data);
                case 'gbp':
                    return $this->createGBPPost($user_id, $post_data);
                case 'threads':
                    return $this->createThreadsPost($user_id, $post_data);
                default:
                    throw new Exception("サポートされていない媒体です: {$media_type}");
            }
        } catch (Exception $e) {
            writeLog('ERROR', '投稿作成エラー', [
                'user_id' => $user_id,
                'media_type' => $media_type,
                'error' => $e->getMessage()
            ]);
            throw $e;
        }
    }
    
    /**
     * テーマからの投稿生成
     */
    public function generatePostFromTheme($user_id, $media_type) {
        // アクティブなテーマを取得
        $theme = $this->theme->selectThemeForPosting($user_id, $media_type);
        if (!$theme) {
            throw new Exception("アクティブなテーマが見つかりません");
        }
        
        // OpenAI GPTで投稿内容を生成
        $content = $this->generateContentWithGPT($theme, $media_type);
        
        return [
            'theme_id' => $theme['id'],
            'content' => $content,
            'media_type' => $media_type,
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * GPTによるコンテンツ生成
     */
    private function generateContentWithGPT($theme, $media_type) {
        // 媒体別の制約設定
        $constraints = $this->getMediaConstraints($media_type);
        
        // プロンプト作成
        $prompt = $this->buildPrompt($theme, $constraints);
        
        // TODO: OpenAI API実装
        // 現在はダミーコンテンツを返す
        $dummy_content = $this->generateDummyContent($theme, $media_type);
        
        writeLog('INFO', 'GPTコンテンツ生成', [
            'theme_id' => $theme['id'],
            'media_type' => $media_type,
            'prompt_length' => strlen($prompt)
        ]);
        
        return $dummy_content;
    }
    
    /**
     * 媒体別制約取得
     */
    private function getMediaConstraints($media_type) {
        $constraints = [
            'x' => [
                'max_length' => 280,
                'supports_images' => true,
                'supports_links' => true,
                'hashtag_recommended' => true,
                'tone' => 'casual'
            ],
            'wordpress' => [
                'min_length' => 300,
                'max_length' => 2000,
                'supports_images' => true,
                'supports_formatting' => true,
                'seo_focused' => true,
                'tone' => 'professional'
            ],
            'facebook' => [
                'max_length' => 2000,
                'supports_images' => true,
                'supports_links' => true,
                'engagement_focused' => true,
                'tone' => 'friendly'
            ],
            'gbp' => [
                'max_length' => 1500,
                'supports_images' => true,
                'location_focused' => true,
                'cta_recommended' => true,
                'tone' => 'business'
            ],
            'threads' => [
                'max_length' => 500,
                'supports_images' => true,
                'community_focused' => true,
                'hashtag_recommended' => true,
                'tone' => 'conversational'
            ]
        ];
        
        return $constraints[$media_type] ?? [];
    }
    
    /**
     * プロンプト構築
     */
    private function buildPrompt($theme, $constraints) {
        $prompt = "以下の条件に基づいて、魅力的な投稿コンテンツを作成してください。\n\n";
        
        // テーマ情報
        $prompt .= "【テーマ情報】\n";
        $prompt .= "テーマ名: " . $theme['theme_name'] . "\n";
        $prompt .= "対象読者: " . ($theme['target_audience'] ?: '一般') . "\n";
        $prompt .= "目的: " . ($theme['purpose'] ?: '情報提供') . "\n";
        $prompt .= "キーワード: " . ($theme['keywords'] ?: 'なし') . "\n";
        $prompt .= "件名: " . ($theme['subject'] ?: 'なし') . "\n";
        $prompt .= "文体: " . ($theme['writing_style'] ?: '自然') . "\n\n";
        
        // 制約条件
        $prompt .= "【制約条件】\n";
        if (isset($constraints['max_length'])) {
            $prompt .= "最大文字数: " . $constraints['max_length'] . "文字\n";
        }
        if (isset($constraints['min_length'])) {
            $prompt .= "最小文字数: " . $constraints['min_length'] . "文字\n";
        }
        $prompt .= "トーン: " . ($constraints['tone'] ?? '自然') . "\n";
        
        if ($constraints['hashtag_recommended'] ?? false) {
            $prompt .= "ハッシュタグ: 関連するハッシュタグを2-3個含める\n";
        }
        
        if ($constraints['seo_focused'] ?? false) {
            $prompt .= "SEO: 検索エンジンに最適化された内容\n";
        }
        
        if ($constraints['engagement_focused'] ?? false) {
            $prompt .= "エンゲージメント: いいねやコメントを促す内容\n";
        }
        
        $prompt .= "\n【出力】\n投稿本文のみを出力してください。";
        
        return $prompt;
    }
    
    /**
     * ダミーコンテンツ生成（GPT実装前の代替）
     */
    private function generateDummyContent($theme, $media_type) {
        $templates = [
            'x' => [
                "🚀 {subject}について考えてみました！\n\n{purpose}に関する{keywords}のポイントをシェアします。{target_audience}の皆さんはどう思いますか？\n\n#テスト投稿 #AI自動投稿",
                "✨ 今日の{subject}トピック\n\n{keywords}について調べていたら、興味深い発見がありました。{purpose}の観点から見ると...\n\n#学び #情報共有",
                "💡 {subject}のコツをお伝えします\n\n{target_audience}向けの{purpose}について、実践的なアドバイスです。{keywords}がキーポイントになります！"
            ],
            'wordpress' => [
                "# {subject}について詳しく解説\n\n{target_audience}の皆さんに向けて、{purpose}に関する包括的なガイドをお届けします。\n\n## はじめに\n\n{keywords}は現代において非常に重要な要素となっています。この記事では、実践的なアプローチと具体的な例を交えながら、詳しく解説していきます。\n\n## まとめ\n\n今回ご紹介した内容が、皆さんの{purpose}に少しでもお役に立てれば幸いです。",
                "# {subject}の完全ガイド\n\n{purpose}を目的とした{keywords}の活用方法について、ステップバイステップで解説します。\n\n{target_audience}の方々が直面する課題を解決するための実践的なソリューションを提供します。"
            ],
            'facebook' => [
                "📢 {subject}についてお話しします！\n\n{target_audience}の皆さんに向けて、{purpose}に関する有益な情報をシェアします。{keywords}について、皆さんの体験や意見もぜひコメントで教えてくださいね！\n\n👍 いいね！やシェアで応援していただけると嬉しいです。",
                "🌟 今日は{subject}について考えてみました\n\n{purpose}を達成するための{keywords}のポイントを、わかりやすくまとめました。{target_audience}の皆さんの参考になれば幸いです！\n\nどんな質問でもお気軽にコメントしてください 💬"
            ],
            'gbp' => [
                "📍 {subject}のご案内\n\n{target_audience}の皆様へ、{purpose}に関する{keywords}についてお知らせいたします。詳細については、お気軽にお問い合わせください。\n\n📞 お問い合わせはこちらまで",
                "🏢 {subject}について\n\n当店では{purpose}を重視し、{keywords}に関するサービスを提供しております。{target_audience}の皆様のご来店をお待ちしております。"
            ],
            'threads' => [
                "🧵 {subject}について語りたい\n\n{target_audience}のコミュニティで{purpose}について話し合いませんか？{keywords}に関する皆さんの意見を聞かせてください！",
                "💭 {subject}に関する私の考え\n\n{purpose}について思うことを{keywords}の観点からシェアします。みんなはどう思う？"
            ]
        ];
        
        $media_templates = $templates[$media_type] ?? $templates['x'];
        $template = $media_templates[array_rand($media_templates)];
        
        // テンプレート変数を置換
        $replacements = [
            '{subject}' => $theme['subject'] ?: 'トピック',
            '{target_audience}' => $theme['target_audience'] ?: '皆さん',
            '{purpose}' => $theme['purpose'] ?: '情報共有',
            '{keywords}' => $theme['keywords'] ?: '重要ポイント'
        ];
        
        $content = str_replace(array_keys($replacements), array_values($replacements), $template);
        
        // 文字数制約チェック
        $constraints = $this->getMediaConstraints($media_type);
        if (isset($constraints['max_length']) && mb_strlen($content) > $constraints['max_length']) {
            $content = mb_substr($content, 0, $constraints['max_length'] - 3) . '...';
        }
        
        return $content;
    }
    
    /**
     * X投稿作成（抽象メソッド - 実装は別ファイル）
     */
    public function createXPost($user_id, $post_data) {
        require_once __DIR__ . '/posting/XPoster.php';
        $poster = new XPoster();
        return $poster->createPost($user_id, $post_data);
    }
    
    /**
     * WordPress投稿作成（抽象メソッド - 実装は別ファイル）
     */
    public function createWordPressPost($user_id, $post_data) {
        require_once __DIR__ . '/posting/WordPressPoster.php';
        $poster = new WordPressPoster();
        return $poster->createPost($user_id, $post_data);
    }
    
    /**
     * Facebook投稿作成（抽象メソッド - 実装は別ファイル）
     */
    public function createFacebookPost($user_id, $post_data) {
        require_once __DIR__ . '/posting/FacebookPoster.php';
        $poster = new FacebookPoster();
        return $poster->createPost($user_id, $post_data);
    }
    
    /**
     * GBP投稿作成（抽象メソッド - 実装は別ファイル）
     */
    public function createGBPPost($user_id, $post_data) {
        require_once __DIR__ . '/posting/GBPPoster.php';
        $poster = new GBPPoster();
        return $poster->createPost($user_id, $post_data);
    }
    
    /**
     * Threads投稿作成（抽象メソッド - 実装は別ファイル）
     */
    public function createThreadsPost($user_id, $post_data) {
        require_once __DIR__ . '/posting/ThreadsPoster.php';
        $poster = new ThreadsPoster();
        return $poster->createPost($user_id, $post_data);
    }
    
    /**
     * 投稿履歴保存
     */
    public function savePostHistory($user_id, $media_type, $post_data, $result) {
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO post_history (
                    user_id, media_type, theme_id, title, content, 
                    prompt_data, post_url, status, error_message, posted_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            
            $stmt->execute([
                $user_id,
                $media_type,
                $post_data['theme_id'] ?? null,
                $post_data['title'] ?? null,
                $post_data['content'],
                json_encode($post_data, JSON_UNESCAPED_UNICODE),
                $result['post_url'] ?? null,
                $result['success'] ? 'posted' : 'failed',
                $result['success'] ? null : ($result['message'] ?? 'Unknown error'),
                $result['success'] ? date('Y-m-d H:i:s') : null
            ]);
            
            return $this->db->lastInsertId();
        } catch (Exception $e) {
            writeLog('ERROR', '投稿履歴保存エラー: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * 日次投稿数カウント更新
     */
    public function updateDailyPostCount($user_id, $media_type) {
        try {
            $today = date('Y-m-d');
            $stmt = $this->db->prepare(
                "INSERT INTO daily_post_counts (user_id, media_type, post_date, post_count) 
                 VALUES (?, ?, ?, 1)
                 ON DUPLICATE KEY UPDATE post_count = post_count + 1"
            );
            
            return $stmt->execute([$user_id, $media_type, $today]);
        } catch (Exception $e) {
            writeLog('ERROR', '日次投稿数更新エラー: ' . $e->getMessage());
            return false;
        }
    }
    
    /**
     * 日次投稿制限チェック
     */
    public function checkDailyPostLimit($user_id, $media_type) {
        try {
            // ユーザーの制限数取得
            $stmt = $this->db->prepare("SELECT daily_post_limit FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();
            
            if (!$user) {
                return false;
            }
            
            $limit = $user['daily_post_limit'] ?? 10;
            
            // 今日の投稿数確認
            $today = date('Y-m-d');
            $stmt = $this->db->prepare(
                "SELECT post_count FROM daily_post_counts 
                 WHERE user_id = ? AND media_type = ? AND post_date = ?"
            );
            $stmt->execute([$user_id, $media_type, $today]);
            $count = $stmt->fetch();
            
            $current_count = $count ? $count['post_count'] : 0;
            
            return $current_count < $limit;
        } catch (Exception $e) {
            writeLog('ERROR', '日次投稿制限チェックエラー: ' . $e->getMessage());
            return false;
        }
    }
}
?>
