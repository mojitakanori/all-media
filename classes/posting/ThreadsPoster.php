<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../MediaCredential.php';

/**
 * Threads 投稿クラス
 */
class ThreadsPoster {
    private $mediaCredential;
    
    public function __construct() {
        $this->mediaCredential = new MediaCredential();
    }
    
    /**
     * Threads投稿作成
     */
    public function createPost($user_id, $post_data) {
        try {
            // 認証情報取得
            $credentials = $this->mediaCredential->getByUserAndType($user_id, 'threads');
            if (!$credentials) {
                throw new Exception('Threads の認証情報が設定されていません');
            }
            
            // 投稿内容の準備
            $threads_post_data = $this->preparePostData($post_data);
            
            // 文字数制限チェック
            if (mb_strlen($threads_post_data['text']) > 500) {
                throw new Exception('投稿内容が500文字を超えています');
            }
            
            // Threads API投稿実行
            $result = $this->postToThreads($credentials['credentials'], $threads_post_data);
            
            writeLog('INFO', 'Threads投稿作成完了', [
                'user_id' => $user_id,
                'text_length' => mb_strlen($threads_post_data['text']),
                'success' => $result['success']
            ]);
            
            return $result;
            
        } catch (Exception $e) {
            writeLog('ERROR', 'Threads投稿作成エラー: ' . $e->getMessage(), [
                'user_id' => $user_id,
                'post_data' => $post_data
            ]);
            
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'media_type' => 'threads'
            ];
        }
    }
    
    /**
     * Threads投稿データ準備
     */
    private function preparePostData($post_data) {
        $text = $post_data['content'];
        
        // コミュニティ向けの内容に調整
        $enhanced_text = $this->enhanceForCommunity($text);
        
        // 文字数調整
        if (mb_strlen($enhanced_text) > 500) {
            $enhanced_text = mb_substr($enhanced_text, 0, 497) . '...';
        }
        
        $threads_post_data = [
            'text' => $enhanced_text,
            'media_type' => 'TEXT'
        ];
        
        // 画像がある場合の処理
        if (!empty($post_data['images'])) {
            $threads_post_data['media_type'] = 'IMAGE';
            $threads_post_data['image_url'] = $this->processImages($post_data['images']);
        }
        
        // リンクがある場合の処理
        if (!empty($post_data['link'])) {
            $threads_post_data['link_attachment'] = [
                'url' => $post_data['link']
            ];
        }
        
        return $threads_post_data;
    }
    
    /**
     * コミュニティ向け内容強化
     */
    private function enhanceForCommunity($text) {
        // よりカジュアルで親しみやすい表現に調整
        $community_enhancements = [
            'お客様' => 'みなさん',
            '当社' => '私たち',
            '弊社' => 'うち',
            'ご利用' => '使って',
            'ご確認' => 'チェック',
            '提供' => 'お届け',
            '実施' => 'やって',
            'について' => 'のこと'
        ];
        
        foreach ($community_enhancements as $formal => $casual) {
            $text = str_replace($formal, $casual, $text);
        }
        
        // コミュニティ参加を促す要素を追加
        $community_phrases = [
            "\n\nみんなはどう思う？ 💭",
            "\n\n体験談あったら教えて！ 🗣️",
            "\n\nコメントで話そう 💬",
            "\n\nスレッドで語ろう 🧵",
            "\n\n#みんなで話そう"
        ];
        
        // ランダムに選択（確率40%）
        if (rand(1, 100) <= 40) {
            $phrase = $community_phrases[array_rand($community_phrases)];
            $text .= $phrase;
        }
        
        return $text;
    }
    
    /**
     * 画像処理
     */
    private function processImages($images) {
        // TODO: Threads API 画像アップロード実装
        // 現在はプレースホルダー
        $image_url = null;
        
        if (!empty($images)) {
            writeLog('INFO', 'Threads画像アップロード（未実装）', ['image_path' => $images[0]]);
            // $image_url = 'https://example.com/uploaded_image.jpg';
        }
        
        return $image_url;
    }
    
    /**
     * Threads API投稿実行
     */
    private function postToThreads($credentials, $threads_post_data) {
        try {
            $app_id = $credentials['app_id'];
            $app_secret = $credentials['app_secret'];
            $access_token = $credentials['access_token'];
            $user_id = $credentials['user_id'] ?? null;
            
            // ユーザーIDの自動取得
            if (empty($user_id)) {
                $user_id = $this->getThreadsUserId($access_token);
                if (!$user_id) {
                    throw new Exception('Threads ユーザーIDを取得できませんでした');
                }
            }
            
            // Threads API エンドポイント (Graph API経由)
            $api_url = "https://graph.threads.net/v1.0/{$user_id}/threads";
            
            // リクエストパラメータ
            $params = [
                'text' => $threads_post_data['text'],
                'media_type' => $threads_post_data['media_type'],
                'access_token' => $access_token
            ];
            
            // 画像がある場合
            if (!empty($threads_post_data['image_url'])) {
                $params['image_url'] = $threads_post_data['image_url'];
            }
            
            // リンクがある場合
            if (!empty($threads_post_data['link_attachment'])) {
                $params['link_attachment'] = json_encode($threads_post_data['link_attachment']);
            }
            
            // TODO: 実際のThreads API呼び出し
            // 現在はダミー応答
            $success = $this->simulateAPICall($params);
            
            if ($success) {
                $post_id = 'threads_' . time() . '_' . rand(1000, 9999);
                $post_url = "https://www.threads.net/@username/post/{$post_id}";
                
                return [
                    'success' => true,
                    'message' => 'Threads に投稿しました',
                    'post_url' => $post_url,
                    'post_id' => $post_id,
                    'media_type' => 'threads'
                ];
            } else {
                throw new Exception('Threads API投稿に失敗しました');
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Threads API エラー: ' . $e->getMessage(),
                'media_type' => 'threads'
            ];
        }
    }
    
    /**
     * ThreadsユーザーID取得
     */
    private function getThreadsUserId($access_token) {
        // TODO: Threads API でユーザー情報を取得
        // 現在はダミー実装
        writeLog('INFO', 'Threads ユーザー ID取得（未実装）');
        return 'dummy_threads_user_id_' . rand(100000, 999999);
    }
    
    /**
     * API呼び出しシミュレーション
     */
    private function simulateAPICall($params) {
        // ダミー実装：85%の確率で成功
        $random = rand(1, 100);
        
        writeLog('INFO', 'Threads API呼び出しシミュレーション', [
            'text_length' => mb_strlen($params['text']),
            'media_type' => $params['media_type'],
            'has_image' => !empty($params['image_url']),
            'success_rate' => $random <= 85 ? 'success' : 'failure'
        ]);
        
        // 基本的な検証
        if (empty($params['text'])) {
            return false;
        }
        
        if (mb_strlen($params['text']) > 500) {
            return false;
        }
        
        return $random <= 85; // 85%成功率
    }
    
    /**
     * 投稿プレビュー生成
     */
    public function generatePreview($post_data) {
        $threads_post_data = $this->preparePostData($post_data);
        
        // コミュニティ適合性スコア計算
        $community_score = $this->calculateCommunityScore($threads_post_data);
        
        return [
            'media_type' => 'threads',
            'platform_name' => 'Threads',
            'content' => $threads_post_data['text'],
            'character_count' => mb_strlen($threads_post_data['text']),
            'character_limit' => 500,
            'community_score' => $community_score,
            'warnings' => $this->getPreviewWarnings($threads_post_data),
            'preview_html' => $this->generatePreviewHTML($threads_post_data)
        ];
    }
    
    /**
     * コミュニティ適合性スコア計算
     */
    private function calculateCommunityScore($threads_post_data) {
        $score = 0;
        $text = $threads_post_data['text'];
        
        // カジュアルな表現
        $casual_words = ['みんな', 'ちょっと', 'なんか', '〜って', '〜だよね'];
        foreach ($casual_words as $word) {
            if (strpos($text, $word) !== false) {
                $score += 10;
                break;
            }
        }
        
        // 質問・参加促進
        if (preg_match('/[？?]|どう思う|教えて|話そう/', $text)) {
            $score += 25;
        }
        
        // 適切な文字数（50-300文字が理想）
        $length = mb_strlen($text);
        if ($length >= 50 && $length <= 300) {
            $score += 20;
        } elseif ($length >= 30 && $length < 400) {
            $score += 10;
        }
        
        // ハッシュタグ使用（適度）
        preg_match_all('/#[a-zA-Z0-9_\p{L}]+/u', $text, $hashtag_matches);
        $hashtag_count = count($hashtag_matches[0]);
        if ($hashtag_count >= 1 && $hashtag_count <= 3) {
            $score += 15;
        }
        
        // 絵文字使用
        if (preg_match('/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{1F1E0}-\x{1F1FF}]/u', $text)) {
            $score += 10;
        }
        
        // パーソナルな内容
        $personal_words = ['私', '僕', '自分', '体験', '感じ', '思う'];
        foreach ($personal_words as $word) {
            if (strpos($text, $word) !== false) {
                $score += 10;
                break;
            }
        }
        
        // 最大100点に正規化
        return min($score, 100);
    }
    
    /**
     * プレビュー警告生成
     */
    private function getPreviewWarnings($threads_post_data) {
        $warnings = [];
        $text = $threads_post_data['text'];
        $length = mb_strlen($text);
        
        if ($length > 500) {
            $warnings[] = "文字数が制限を超えています（{$length}/500文字）";
        } elseif ($length > 450) {
            $warnings[] = "文字数が制限に近づいています（{$length}/500文字）";
        }
        
        if ($length < 30) {
            $warnings[] = "投稿が短すぎます。コミュニティとの対話を促すため30文字以上を推奨します。";
        }
        
        // フォーマルすぎる表現チェック
        $formal_words = ['お客様', '弊社', 'ご利用', 'ご確認', '当社'];
        $has_formal = false;
        foreach ($formal_words as $word) {
            if (strpos($text, $word) !== false) {
                $has_formal = true;
                break;
            }
        }
        
        if ($has_formal) {
            $warnings[] = "よりカジュアルな表現にするとThreadsコミュニティに適合します。";
        }
        
        // 質問・参加促進チェック
        if (!preg_match('/[？?]|どう思う|教えて|話そう/', $text)) {
            $warnings[] = "質問や意見を求める内容を含めるとコミュニティの参加が促進されます。";
        }
        
        // ハッシュタグチェック
        preg_match_all('/#[a-zA-Z0-9_\p{L}]+/u', $text, $hashtag_matches);
        $hashtag_count = count($hashtag_matches[0]);
        
        if ($hashtag_count > 5) {
            $warnings[] = "ハッシュタグが多すぎます（{$hashtag_count}個）。1-3個に抑えることを推奨します。";
        } elseif ($hashtag_count === 0) {
            $warnings[] = "ハッシュタグを追加すると発見されやすくなります。";
        }
        
        return $warnings;
    }
    
    /**
     * プレビューHTML生成
     */
    private function generatePreviewHTML($threads_post_data) {
        $text = htmlspecialchars($threads_post_data['text']);
        
        // ハッシュタグのハイライト
        $text = preg_replace(
            '/#([a-zA-Z0-9_\p{L}]+)/u',
            '<span class="hashtag">#$1</span>',
            $text
        );
        
        // メンションのハイライト
        $text = preg_replace(
            '/@([a-zA-Z0-9_]+)/',
            '<span class="mention">@$1</span>',
            $text
        );
        
        // URLのハイライト
        $text = preg_replace(
            '/(https?:\/\/[^\s]+)/',
            '<span class="url">$1</span>',
            $text
        );
        
        // 改行をHTMLに変換
        $text = nl2br($text);
        
        $html = '<div class="threads-preview">';
        $html .= '<div class="threads-content">' . $text . '</div>';
        
        if (!empty($threads_post_data['image_url'])) {
            $html .= '<div class="threads-image">🖼️ 画像が添付されます</div>';
        }
        
        if (!empty($threads_post_data['link_attachment'])) {
            $html .= '<div class="threads-link">🔗 ' . htmlspecialchars($threads_post_data['link_attachment']['url']) . '</div>';
        }
        
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * 投稿可能性チェック
     */
    public function canPost($user_id) {
        try {
            // 認証情報チェック
            $credentials = $this->mediaCredential->getByUserAndType($user_id, 'threads');
            if (!$credentials || !$credentials['is_active']) {
                return [
                    'can_post' => false,
                    'reason' => 'Threads の認証情報が設定されていないか、無効になっています'
                ];
            }
            
            // 必要な認証項目チェック
            $required_fields = ['app_id', 'app_secret', 'access_token'];
            foreach ($required_fields as $field) {
                if (empty($credentials['credentials'][$field])) {
                    return [
                        'can_post' => false,
                        'reason' => "Threads の認証情報に{$field}が設定されていません"
                    ];
                }
            }
            
            return [
                'can_post' => true,
                'reason' => 'Threads への投稿が可能です'
            ];
            
        } catch (Exception $e) {
            return [
                'can_post' => false,
                'reason' => 'Threads 設定確認エラー: ' . $e->getMessage()
            ];
        }
    }
}
?>
