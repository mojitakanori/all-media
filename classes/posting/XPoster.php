<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../MediaCredential.php';

/**
 * X (Twitter) 投稿クラス
 */
class XPoster {
    private $mediaCredential;
    
    public function __construct() {
        $this->mediaCredential = new MediaCredential();
    }
    
    /**
     * X投稿作成
     */
    public function createPost($user_id, $post_data) {
        try {
            // 認証情報取得
            $credentials = $this->mediaCredential->getByUserAndType($user_id, 'x');
            if (!$credentials) {
                throw new Exception('X の認証情報が設定されていません');
            }
            
            // 投稿内容の準備
            $tweet_data = $this->prepareTweetData($post_data);
            
            // 文字数制限チェック
            if (mb_strlen($tweet_data['text']) > 280) {
                throw new Exception('投稿内容が280文字を超えています');
            }
            
            // X API投稿実行
            $result = $this->postToX($credentials['credentials'], $tweet_data);
            
            writeLog('INFO', 'X投稿作成完了', [
                'user_id' => $user_id,
                'text_length' => mb_strlen($tweet_data['text']),
                'success' => $result['success']
            ]);
            
            return $result;
            
        } catch (Exception $e) {
            writeLog('ERROR', 'X投稿作成エラー: ' . $e->getMessage(), [
                'user_id' => $user_id,
                'post_data' => $post_data
            ]);
            
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'media_type' => 'x'
            ];
        }
    }
    
    /**
     * ツイートデータ準備
     */
    private function prepareTweetData($post_data) {
        $text = $post_data['content'];
        
        // 文字数調整
        if (mb_strlen($text) > 280) {
            $text = mb_substr($text, 0, 277) . '...';
        }
        
        // ハッシュタグの処理
        $text = $this->processHashtags($text);
        
        // メンションの処理（@記号のエスケープなど）
        $text = $this->processMentions($text);
        
        $tweet_data = [
            'text' => $text
        ];
        
        // 画像がある場合の処理
        if (!empty($post_data['images'])) {
            $tweet_data['media_ids'] = $this->processImages($post_data['images']);
        }
        
        return $tweet_data;
    }
    
    /**
     * ハッシュタグ処理
     */
    private function processHashtags($text) {
        // ハッシュタグの正規化
        $text = preg_replace('/#+([a-zA-Z0-9_\p{L}]+)/u', '#$1', $text);
        
        // 重複するハッシュタグを削除
        preg_match_all('/#[a-zA-Z0-9_\p{L}]+/u', $text, $matches);
        if (!empty($matches[0])) {
            $unique_hashtags = array_unique($matches[0]);
            if (count($matches[0]) !== count($unique_hashtags)) {
                foreach ($matches[0] as $index => $hashtag) {
                    if (!in_array($hashtag, $unique_hashtags)) {
                        $text = str_replace($hashtag, '', $text);
                    }
                }
            }
        }
        
        return $text;
    }
    
    /**
     * メンション処理
     */
    private function processMentions($text) {
        // @記号のエスケープ処理
        $text = preg_replace('/@([a-zA-Z0-9_]+)/', '@$1', $text);
        return $text;
    }
    
    /**
     * 画像処理
     */
    private function processImages($images) {
        $media_ids = [];
        
        // TODO: 画像アップロード実装
        // 現在はプレースホルダー
        foreach ($images as $image_path) {
            writeLog('INFO', 'X画像アップロード（未実装）', ['image_path' => $image_path]);
        }
        
        return $media_ids;
    }
    
    /**
     * X API投稿実行
     */
    private function postToX($credentials, $tweet_data) {
        try {
            // TODO: 実際のX API v2実装
            // 現在はダミー応答
            
            // OAuth 1.0a認証の準備
            $api_key = $credentials['api_key'];
            $api_secret = $credentials['api_secret'];
            $access_token = $credentials['access_token'];
            $access_token_secret = $credentials['access_token_secret'];
            
            // リクエストパラメータ
            $url = 'https://api.twitter.com/2/tweets';
            $method = 'POST';
            
            // OAuth署名生成（簡略化）
            $oauth_params = [
                'oauth_consumer_key' => $api_key,
                'oauth_token' => $access_token,
                'oauth_nonce' => bin2hex(random_bytes(16)),
                'oauth_timestamp' => time(),
                'oauth_signature_method' => 'HMAC-SHA1',
                'oauth_version' => '1.0'
            ];
            
            // 実際のAPI呼び出しは省略し、ダミーレスポンスを返す
            $success = $this->simulateAPICall($tweet_data);
            
            if ($success) {
                $tweet_id = 'dummy_' . time() . '_' . rand(1000, 9999);
                return [
                    'success' => true,
                    'message' => 'X に投稿しました',
                    'post_url' => "https://twitter.com/user/status/{$tweet_id}",
                    'post_id' => $tweet_id,
                    'media_type' => 'x'
                ];
            } else {
                throw new Exception('X API投稿に失敗しました');
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'X API エラー: ' . $e->getMessage(),
                'media_type' => 'x'
            ];
        }
    }
    
    /**
     * API呼び出しシミュレーション
     */
    private function simulateAPICall($tweet_data) {
        // ダミー実装：90%の確率で成功
        $random = rand(1, 100);
        
        writeLog('INFO', 'X API呼び出しシミュレーション', [
            'text' => $tweet_data['text'],
            'text_length' => mb_strlen($tweet_data['text']),
            'success_rate' => $random <= 90 ? 'success' : 'failure'
        ]);
        
        // 基本的な検証
        if (empty($tweet_data['text'])) {
            return false;
        }
        
        if (mb_strlen($tweet_data['text']) > 280) {
            return false;
        }
        
        return $random <= 90; // 90%成功率
    }
    
    /**
     * 投稿プレビュー生成
     */
    public function generatePreview($post_data) {
        $tweet_data = $this->prepareTweetData($post_data);
        
        return [
            'media_type' => 'x',
            'platform_name' => 'X (Twitter)',
            'content' => $tweet_data['text'],
            'character_count' => mb_strlen($tweet_data['text']),
            'character_limit' => 280,
            'warnings' => $this->getPreviewWarnings($tweet_data),
            'preview_html' => $this->generatePreviewHTML($tweet_data)
        ];
    }
    
    /**
     * プレビュー警告生成
     */
    private function getPreviewWarnings($tweet_data) {
        $warnings = [];
        
        $text_length = mb_strlen($tweet_data['text']);
        
        if ($text_length > 280) {
            $warnings[] = "文字数が制限を超えています（{$text_length}/280文字）";
        } elseif ($text_length > 260) {
            $warnings[] = "文字数が制限に近づいています（{$text_length}/280文字）";
        }
        
        // ハッシュタグの数をチェック
        preg_match_all('/#[a-zA-Z0-9_\p{L}]+/u', $tweet_data['text'], $hashtag_matches);
        $hashtag_count = count($hashtag_matches[0]);
        
        if ($hashtag_count > 5) {
            $warnings[] = "ハッシュタグが多すぎます（{$hashtag_count}個）。2-3個に抑えることを推奨します。";
        }
        
        // URLの検出
        if (preg_match('/https?:\/\/[^\s]+/', $tweet_data['text'])) {
            $warnings[] = "URLは自動的に短縮されます（t.co形式）";
        }
        
        return $warnings;
    }
    
    /**
     * プレビューHTML生成
     */
    private function generatePreviewHTML($tweet_data) {
        $text = htmlspecialchars($tweet_data['text']);
        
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
        
        return $text;
    }
    
    /**
     * 投稿可能性チェック
     */
    public function canPost($user_id) {
        try {
            // 認証情報チェック
            $credentials = $this->mediaCredential->getByUserAndType($user_id, 'x');
            if (!$credentials || !$credentials['is_active']) {
                return [
                    'can_post' => false,
                    'reason' => 'X の認証情報が設定されていないか、無効になっています'
                ];
            }
            
            // 必要な認証項目チェック
            $required_fields = ['api_key', 'api_secret', 'access_token', 'access_token_secret'];
            foreach ($required_fields as $field) {
                if (empty($credentials['credentials'][$field])) {
                    return [
                        'can_post' => false,
                        'reason' => "X の認証情報に{$field}が設定されていません"
                    ];
                }
            }
            
            return [
                'can_post' => true,
                'reason' => 'X への投稿が可能です'
            ];
            
        } catch (Exception $e) {
            return [
                'can_post' => false,
                'reason' => 'X 設定確認エラー: ' . $e->getMessage()
            ];
        }
    }
}
?>
