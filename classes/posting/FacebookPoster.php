<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../MediaCredential.php';

/**
 * Facebook 投稿クラス
 */
class FacebookPoster {
    private $mediaCredential;
    
    public function __construct() {
        $this->mediaCredential = new MediaCredential();
    }
    
    /**
     * Facebook投稿作成
     */
    public function createPost($user_id, $post_data) {
        try {
            // 認証情報取得
            $credentials = $this->mediaCredential->getByUserAndType($user_id, 'facebook');
            if (!$credentials) {
                throw new Exception('Facebook の認証情報が設定されていません');
            }
            
            // 投稿内容の準備
            $fb_post_data = $this->preparePostData($post_data);
            
            // 文字数制限チェック
            if (mb_strlen($fb_post_data['message']) > 2000) {
                throw new Exception('投稿内容が2000文字を超えています');
            }
            
            // Facebook Graph API投稿実行
            $result = $this->postToFacebook($credentials['credentials'], $fb_post_data);
            
            writeLog('INFO', 'Facebook投稿作成完了', [
                'user_id' => $user_id,
                'message_length' => mb_strlen($fb_post_data['message']),
                'success' => $result['success']
            ]);
            
            return $result;
            
        } catch (Exception $e) {
            writeLog('ERROR', 'Facebook投稿作成エラー: ' . $e->getMessage(), [
                'user_id' => $user_id,
                'post_data' => $post_data
            ]);
            
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'media_type' => 'facebook'
            ];
        }
    }
    
    /**
     * Facebook投稿データ準備
     */
    private function preparePostData($post_data) {
        $message = $post_data['content'];
        
        // エンゲージメントを高める要素を追加
        $enhanced_message = $this->enhanceForEngagement($message);
        
        // 文字数調整
        if (mb_strlen($enhanced_message) > 2000) {
            $enhanced_message = mb_substr($enhanced_message, 0, 1997) . '...';
        }
        
        $fb_post_data = [
            'message' => $enhanced_message,
            'published' => true,
            'scheduled_publish_time' => null
        ];
        
        // 画像がある場合の処理
        if (!empty($post_data['images'])) {
            $fb_post_data['attached_media'] = $this->processImages($post_data['images']);
        }
        
        // リンクがある場合の処理
        if (!empty($post_data['link'])) {
            $fb_post_data['link'] = $post_data['link'];
        }
        
        return $fb_post_data;
    }
    
    /**
     * エンゲージメント向上のための内容調整
     */
    private function enhanceForEngagement($message) {
        // 質問形式の追加（エンゲージメント向上）
        $engagement_phrases = [
            "\n\n皆さんはどう思いますか？ 💭",
            "\n\nコメントでお聞かせください！ 📝",
            "\n\n👍 いいね！やシェアで応援してください",
            "\n\nあなたの体験も教えてくださいね 😊",
            "\n\n👇 コメント欄で議論しましょう！"
        ];
        
        // ランダムに選択（確率30%）
        if (rand(1, 100) <= 30) {
            $phrase = $engagement_phrases[array_rand($engagement_phrases)];
            $message .= $phrase;
        }
        
        // 絵文字の追加（視覚的魅力向上）
        $message = $this->addEmojis($message);
        
        return $message;
    }
    
    /**
     * 絵文字追加
     */
    private function addEmojis($message) {
        // キーワードベースの絵文字マッピング
        $emoji_mapping = [
            '情報' => '📊',
            'ニュース' => '📰',
            '重要' => '⚠️',
            '成功' => '🎉',
            '新しい' => '✨',
            '時間' => '⏰',
            'お知らせ' => '📢',
            '特別' => '🌟',
            '注意' => '⚠️',
            '質問' => '❓',
            '回答' => '💡',
            '学習' => '📚',
            '成長' => '📈',
            'チャンス' => '🚀'
        ];
        
        foreach ($emoji_mapping as $keyword => $emoji) {
            if (strpos($message, $keyword) !== false && strpos($message, $emoji) === false) {
                $message = str_replace($keyword, $keyword . $emoji, $message);
                break; // 1つまでに制限
            }
        }
        
        return $message;
    }
    
    /**
     * 画像処理
     */
    private function processImages($images) {
        $attached_media = [];
        
        // TODO: Facebook Graph API 画像アップロード実装
        // 現在はプレースホルダー
        foreach ($images as $image_path) {
            writeLog('INFO', 'Facebook画像アップロード（未実装）', ['image_path' => $image_path]);
            // $attached_media[] = ['media_fbid' => 'dummy_media_id'];
        }
        
        return $attached_media;
    }
    
    /**
     * Facebook Graph API投稿実行
     */
    private function postToFacebook($credentials, $fb_post_data) {
        try {
            $app_id = $credentials['app_id'];
            $app_secret = $credentials['app_secret'];
            $page_access_token = $credentials['page_access_token'];
            $page_id = $credentials['page_id'] ?? null;
            
            // ページIDの自動取得
            if (empty($page_id)) {
                $page_id = $this->getPageId($page_access_token);
                if (!$page_id) {
                    throw new Exception('ページIDを取得できませんでした');
                }
            }
            
            // Graph API エンドポイント
            $api_url = "https://graph.facebook.com/v18.0/{$page_id}/feed";
            
            // リクエストパラメータ
            $params = [
                'message' => $fb_post_data['message'],
                'published' => $fb_post_data['published'],
                'access_token' => $page_access_token
            ];
            
            // リンクがある場合
            if (!empty($fb_post_data['link'])) {
                $params['link'] = $fb_post_data['link'];
            }
            
            // 画像がある場合
            if (!empty($fb_post_data['attached_media'])) {
                $params['attached_media'] = json_encode($fb_post_data['attached_media']);
            }
            
            // TODO: 実際のGraph API呼び出し
            // 現在はダミー応答
            $success = $this->simulateAPICall($params);
            
            if ($success) {
                $post_id = $page_id . '_' . time() . '_' . rand(1000, 9999);
                $post_url = "https://www.facebook.com/{$post_id}";
                
                return [
                    'success' => true,
                    'message' => 'Facebook に投稿しました',
                    'post_url' => $post_url,
                    'post_id' => $post_id,
                    'media_type' => 'facebook'
                ];
            } else {
                throw new Exception('Facebook Graph API投稿に失敗しました');
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Facebook API エラー: ' . $e->getMessage(),
                'media_type' => 'facebook'
            ];
        }
    }
    
    /**
     * ページID取得
     */
    private function getPageId($page_access_token) {
        // TODO: Graph API でページ情報を取得
        // 現在はダミー実装
        writeLog('INFO', 'Facebookページ ID取得（未実装）');
        return 'dummy_page_id_' . rand(100000, 999999);
    }
    
    /**
     * API呼び出しシミュレーション
     */
    private function simulateAPICall($params) {
        // ダミー実装：80%の確率で成功
        $random = rand(1, 100);
        
        writeLog('INFO', 'Facebook API呼び出しシミュレーション', [
            'message_length' => mb_strlen($params['message']),
            'has_link' => !empty($params['link']),
            'success_rate' => $random <= 80 ? 'success' : 'failure'
        ]);
        
        // 基本的な検証
        if (empty($params['message'])) {
            return false;
        }
        
        if (mb_strlen($params['message']) > 2000) {
            return false;
        }
        
        return $random <= 80; // 80%成功率
    }
    
    /**
     * 投稿プレビュー生成
     */
    public function generatePreview($post_data) {
        $fb_post_data = $this->preparePostData($post_data);
        
        // エンゲージメント予測
        $engagement_score = $this->calculateEngagementScore($fb_post_data);
        
        return [
            'media_type' => 'facebook',
            'platform_name' => 'Facebook',
            'content' => $fb_post_data['message'],
            'character_count' => mb_strlen($fb_post_data['message']),
            'character_limit' => 2000,
            'engagement_score' => $engagement_score,
            'warnings' => $this->getPreviewWarnings($fb_post_data),
            'preview_html' => $this->generatePreviewHTML($fb_post_data)
        ];
    }
    
    /**
     * エンゲージメントスコア計算
     */
    private function calculateEngagementScore($fb_post_data) {
        $score = 0;
        $message = $fb_post_data['message'];
        
        // 質問が含まれている
        if (preg_match('/[？?]/', $message)) {
            $score += 20;
        }
        
        // 絵文字が含まれている
        if (preg_match('/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{1F1E0}-\x{1F1FF}]/u', $message)) {
            $score += 15;
        }
        
        // 適切な文字数（100-500文字が理想）
        $length = mb_strlen($message);
        if ($length >= 100 && $length <= 500) {
            $score += 25;
        } elseif ($length >= 50 && $length < 800) {
            $score += 15;
        }
        
        // ハッシュタグがある
        if (preg_match('/#[a-zA-Z0-9_\p{L}]+/u', $message)) {
            $score += 10;
        }
        
        // 行動を促す言葉
        $cta_keywords = ['コメント', 'シェア', 'いいね', '教え', '思い'];
        foreach ($cta_keywords as $keyword) {
            if (strpos($message, $keyword) !== false) {
                $score += 10;
                break;
            }
        }
        
        // 画像がある
        if (!empty($fb_post_data['attached_media'])) {
            $score += 15;
        }
        
        // 最大100点に正規化
        return min($score, 100);
    }
    
    /**
     * プレビュー警告生成
     */
    private function getPreviewWarnings($fb_post_data) {
        $warnings = [];
        $message = $fb_post_data['message'];
        $length = mb_strlen($message);
        
        if ($length > 2000) {
            $warnings[] = "文字数が制限を超えています（{$length}/2000文字）";
        } elseif ($length > 1800) {
            $warnings[] = "文字数が制限に近づいています（{$length}/2000文字）";
        }
        
        if ($length < 50) {
            $warnings[] = "投稿が短すぎます。エンゲージメントを高めるため50文字以上を推奨します。";
        }
        
        // 絵文字チェック
        if (!preg_match('/[\x{1F600}-\x{1F64F}\x{1F300}-\x{1F5FF}\x{1F680}-\x{1F6FF}\x{1F1E0}-\x{1F1FF}]/u', $message)) {
            $warnings[] = "絵文字を追加すると視覚的魅力が向上します。";
        }
        
        // エンゲージメント要素チェック
        if (!preg_match('/[？?]/', $message)) {
            $warnings[] = "質問を含めるとコメントが増える傾向があります。";
        }
        
        // ハッシュタグチェック
        preg_match_all('/#[a-zA-Z0-9_\p{L}]+/u', $message, $hashtag_matches);
        $hashtag_count = count($hashtag_matches[0]);
        
        if ($hashtag_count > 10) {
            $warnings[] = "ハッシュタグが多すぎます（{$hashtag_count}個）。3-5個に抑えることを推奨します。";
        } elseif ($hashtag_count === 0) {
            $warnings[] = "ハッシュタグを追加すると発見されやすくなります。";
        }
        
        return $warnings;
    }
    
    /**
     * プレビューHTML生成
     */
    private function generatePreviewHTML($fb_post_data) {
        $message = htmlspecialchars($fb_post_data['message']);
        
        // ハッシュタグのハイライト
        $message = preg_replace(
            '/#([a-zA-Z0-9_\p{L}]+)/u',
            '<span class="hashtag">#$1</span>',
            $message
        );
        
        // URLのハイライト
        $message = preg_replace(
            '/(https?:\/\/[^\s]+)/',
            '<span class="url">$1</span>',
            $message
        );
        
        // 改行をHTMLに変換
        $message = nl2br($message);
        
        $html = '<div class="facebook-preview">';
        $html .= '<div class="fb-post-content">' . $message . '</div>';
        
        if (!empty($fb_post_data['link'])) {
            $html .= '<div class="fb-link-preview">🔗 ' . htmlspecialchars($fb_post_data['link']) . '</div>';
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
            $credentials = $this->mediaCredential->getByUserAndType($user_id, 'facebook');
            if (!$credentials || !$credentials['is_active']) {
                return [
                    'can_post' => false,
                    'reason' => 'Facebook の認証情報が設定されていないか、無効になっています'
                ];
            }
            
            // 必要な認証項目チェック
            $required_fields = ['app_id', 'app_secret', 'page_access_token'];
            foreach ($required_fields as $field) {
                if (empty($credentials['credentials'][$field])) {
                    return [
                        'can_post' => false,
                        'reason' => "Facebook の認証情報に{$field}が設定されていません"
                    ];
                }
            }
            
            return [
                'can_post' => true,
                'reason' => 'Facebook への投稿が可能です'
            ];
            
        } catch (Exception $e) {
            return [
                'can_post' => false,
                'reason' => 'Facebook 設定確認エラー: ' . $e->getMessage()
            ];
        }
    }
}
?>
