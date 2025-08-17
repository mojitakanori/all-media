<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../MediaCredential.php';

/**
 * Google Business Profile 投稿クラス
 */
class GBPPoster {
    private $mediaCredential;
    
    public function __construct() {
        $this->mediaCredential = new MediaCredential();
    }
    
    /**
     * GBP投稿作成
     */
    public function createPost($user_id, $post_data) {
        try {
            // 認証情報取得
            $credentials = $this->mediaCredential->getByUserAndType($user_id, 'gbp');
            if (!$credentials) {
                throw new Exception('Google Business Profile の認証情報が設定されていません');
            }
            
            // 投稿内容の準備
            $gbp_post_data = $this->preparePostData($post_data);
            
            // 文字数制限チェック
            if (mb_strlen($gbp_post_data['summary']) > 1500) {
                throw new Exception('投稿内容が1500文字を超えています');
            }
            
            // Google Business Profile API投稿実行
            $result = $this->postToGBP($credentials['credentials'], $gbp_post_data);
            
            writeLog('INFO', 'GBP投稿作成完了', [
                'user_id' => $user_id,
                'summary_length' => mb_strlen($gbp_post_data['summary']),
                'post_type' => $gbp_post_data['topicType'],
                'success' => $result['success']
            ]);
            
            return $result;
            
        } catch (Exception $e) {
            writeLog('ERROR', 'GBP投稿作成エラー: ' . $e->getMessage(), [
                'user_id' => $user_id,
                'post_data' => $post_data
            ]);
            
            return [
                'success' => false,
                'message' => $e->getMessage(),
                'media_type' => 'gbp'
            ];
        }
    }
    
    /**
     * GBP投稿データ準備
     */
    private function preparePostData($post_data) {
        $summary = $post_data['content'];
        
        // ビジネス向けの内容に調整
        $enhanced_summary = $this->enhanceForBusiness($summary);
        
        // CTA（コールトゥアクション）の追加
        $enhanced_summary = $this->addCallToAction($enhanced_summary);
        
        // 文字数調整
        if (mb_strlen($enhanced_summary) > 1500) {
            $enhanced_summary = mb_substr($enhanced_summary, 0, 1497) . '...';
        }
        
        // 投稿タイプの決定
        $topic_type = $this->determineTopicType($enhanced_summary, $post_data);
        
        $gbp_post_data = [
            'summary' => $enhanced_summary,
            'topicType' => $topic_type,
            'languageCode' => 'ja-JP',
            'media' => []
        ];
        
        // 画像がある場合の処理
        if (!empty($post_data['images'])) {
            $gbp_post_data['media'] = $this->processImages($post_data['images']);
        }
        
        // イベント関連の情報
        if ($topic_type === 'EVENT' && !empty($post_data['event_info'])) {
            $gbp_post_data['event'] = $this->processEventInfo($post_data['event_info']);
        }
        
        // 商品関連の情報
        if ($topic_type === 'PRODUCT' && !empty($post_data['product_info'])) {
            $gbp_post_data['product'] = $this->processProductInfo($post_data['product_info']);
        }
        
        return $gbp_post_data;
    }
    
    /**
     * ビジネス向け内容強化
     */
    private function enhanceForBusiness($summary) {
        // ビジネス用語の調整
        $business_enhancements = [
            'お客様' => 'お客様',
            '皆さん' => 'お客様',
            'みなさん' => 'お客様',
            '私たち' => '当店',
            '我々' => '当店',
            'おすすめ' => 'ご提案',
            '新しい' => '新サービス',
            '便利' => '快適',
            '安い' => 'お得'
        ];
        
        foreach ($business_enhancements as $original => $enhanced) {
            $summary = str_replace($original, $enhanced, $summary);
        }
        
        return $summary;
    }
    
    /**
     * コールトゥアクション追加
     */
    private function addCallToAction($summary) {
        $cta_phrases = [
            "\n\n📞 お気軽にお問い合わせください",
            "\n\n🏪 ご来店をお待ちしております",
            "\n\n📍 詳細は店舗までお尋ねください",
            "\n\n⏰ 営業時間内にお越しください",
            "\n\n💬 お問い合わせはお電話またはメッセージで"
        ];
        
        // ランダムに選択（確率50%）
        if (rand(1, 100) <= 50) {
            $cta = $cta_phrases[array_rand($cta_phrases)];
            $summary .= $cta;
        }
        
        return $summary;
    }
    
    /**
     * 投稿タイプ決定
     */
    private function determineTopicType($summary, $post_data) {
        // キーワードベースでタイプを決定
        $event_keywords = ['イベント', 'セール', 'キャンペーン', '開催', '限定', '期間'];
        $product_keywords = ['商品', '新商品', '製品', 'メニュー', '新メニュー', 'サービス'];
        $offer_keywords = ['割引', '特価', '無料', 'プレゼント', 'お得', 'キャンペーン'];
        
        foreach ($event_keywords as $keyword) {
            if (strpos($summary, $keyword) !== false) {
                return 'EVENT';
            }
        }
        
        foreach ($offer_keywords as $keyword) {
            if (strpos($summary, $keyword) !== false) {
                return 'OFFER';
            }
        }
        
        foreach ($product_keywords as $keyword) {
            if (strpos($summary, $keyword) !== false) {
                return 'PRODUCT';
            }
        }
        
        // デフォルトは STANDARD
        return 'STANDARD';
    }
    
    /**
     * 画像処理
     */
    private function processImages($images) {
        $media_items = [];
        
        // TODO: Google Business Profile API 画像アップロード実装
        // 現在はプレースホルダー
        foreach ($images as $image_path) {
            writeLog('INFO', 'GBP画像アップロード（未実装）', ['image_path' => $image_path]);
            // $media_items[] = ['googleUrl' => 'https://example.com/uploaded_image.jpg'];
        }
        
        return $media_items;
    }
    
    /**
     * イベント情報処理
     */
    private function processEventInfo($event_info) {
        return [
            'title' => $event_info['title'] ?? 'イベント',
            'schedule' => [
                'startDate' => $event_info['start_date'] ?? date('Y-m-d'),
                'endDate' => $event_info['end_date'] ?? date('Y-m-d'),
                'startTime' => $event_info['start_time'] ?? '10:00',
                'endTime' => $event_info['end_time'] ?? '18:00'
            ]
        ];
    }
    
    /**
     * 商品情報処理
     */
    private function processProductInfo($product_info) {
        return [
            'productName' => $product_info['name'] ?? '商品',
            'category' => $product_info['category'] ?? 'その他',
            'price' => $product_info['price'] ?? null,
            'currency' => 'JPY'
        ];
    }
    
    /**
     * Google Business Profile API投稿実行
     */
    private function postToGBP($credentials, $gbp_post_data) {
        try {
            // サービスアカウント認証情報
            $service_account_data = json_decode($credentials['service_account_json'], true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('サービスアカウントJSONが正しくありません');
            }
            
            $business_account_id = $credentials['business_account_id'] ?? null;
            $location_id = $credentials['location_id'] ?? null;
            
            // ロケーションIDの自動取得
            if (empty($location_id)) {
                $location_id = $this->getLocationId($service_account_data, $business_account_id);
                if (!$location_id) {
                    throw new Exception('ロケーションIDを取得できませんでした');
                }
            }
            
            // Google Business Profile API エンドポイント
            $api_url = "https://mybusinessposts.googleapis.com/v4/accounts/{$business_account_id}/locations/{$location_id}/localPosts";
            
            // リクエストデータ
            $request_data = [
                'summary' => $gbp_post_data['summary'],
                'topicType' => $gbp_post_data['topicType'],
                'languageCode' => $gbp_post_data['languageCode']
            ];
            
            // メディアデータ追加
            if (!empty($gbp_post_data['media'])) {
                $request_data['media'] = $gbp_post_data['media'];
            }
            
            // イベントデータ追加
            if (!empty($gbp_post_data['event'])) {
                $request_data['event'] = $gbp_post_data['event'];
            }
            
            // 商品データ追加
            if (!empty($gbp_post_data['product'])) {
                $request_data['product'] = $gbp_post_data['product'];
            }
            
            // TODO: 実際のGoogle Business Profile API呼び出し
            // JWT認証、アクセストークン取得、API呼び出しの実装
            // 現在はダミー応答
            $success = $this->simulateAPICall($request_data);
            
            if ($success) {
                $post_id = 'gbp_' . time() . '_' . rand(1000, 9999);
                $post_url = "https://business.google.com/posts/l/{$location_id}";
                
                return [
                    'success' => true,
                    'message' => 'Google Business Profile に投稿しました',
                    'post_url' => $post_url,
                    'post_id' => $post_id,
                    'media_type' => 'gbp'
                ];
            } else {
                throw new Exception('Google Business Profile API投稿に失敗しました');
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Google Business Profile API エラー: ' . $e->getMessage(),
                'media_type' => 'gbp'
            ];
        }
    }
    
    /**
     * ロケーションID取得
     */
    private function getLocationId($service_account_data, $business_account_id) {
        // TODO: Google Business Profile API でロケーション一覧を取得
        // 現在はダミー実装
        writeLog('INFO', 'GBPロケーション ID取得（未実装）');
        return 'dummy_location_id_' . rand(100000, 999999);
    }
    
    /**
     * API呼び出しシミュレーション
     */
    private function simulateAPICall($request_data) {
        // ダミー実装：75%の確率で成功
        $random = rand(1, 100);
        
        writeLog('INFO', 'GBP API呼び出しシミュレーション', [
            'summary_length' => mb_strlen($request_data['summary']),
            'topic_type' => $request_data['topicType'],
            'has_media' => !empty($request_data['media']),
            'success_rate' => $random <= 75 ? 'success' : 'failure'
        ]);
        
        // 基本的な検証
        if (empty($request_data['summary'])) {
            return false;
        }
        
        if (mb_strlen($request_data['summary']) > 1500) {
            return false;
        }
        
        return $random <= 75; // 75%成功率
    }
    
    /**
     * 投稿プレビュー生成
     */
    public function generatePreview($post_data) {
        $gbp_post_data = $this->preparePostData($post_data);
        
        return [
            'media_type' => 'gbp',
            'platform_name' => 'Google Business Profile',
            'content' => $gbp_post_data['summary'],
            'topic_type' => $gbp_post_data['topicType'],
            'character_count' => mb_strlen($gbp_post_data['summary']),
            'character_limit' => 1500,
            'language_code' => $gbp_post_data['languageCode'],
            'warnings' => $this->getPreviewWarnings($gbp_post_data),
            'preview_html' => $this->generatePreviewHTML($gbp_post_data)
        ];
    }
    
    /**
     * プレビュー警告生成
     */
    private function getPreviewWarnings($gbp_post_data) {
        $warnings = [];
        $summary = $gbp_post_data['summary'];
        $length = mb_strlen($summary);
        
        if ($length > 1500) {
            $warnings[] = "文字数が制限を超えています（{$length}/1500文字）";
        } elseif ($length > 1400) {
            $warnings[] = "文字数が制限に近づいています（{$length}/1500文字）";
        }
        
        if ($length < 100) {
            $warnings[] = "投稿が短すぎます。詳細な情報を追加することを推奨します。";
        }
        
        // CTA（コールトゥアクション）チェック
        $cta_keywords = ['お問い合わせ', 'ご来店', '営業時間', '電話', '詳細'];
        $has_cta = false;
        foreach ($cta_keywords as $keyword) {
            if (strpos($summary, $keyword) !== false) {
                $has_cta = true;
                break;
            }
        }
        
        if (!$has_cta) {
            $warnings[] = "お問い合わせやご来店を促す文言を追加すると効果的です。";
        }
        
        // ビジネス情報チェック
        $business_keywords = ['当店', '営業', 'サービス', '店舗'];
        $has_business_info = false;
        foreach ($business_keywords as $keyword) {
            if (strpos($summary, $keyword) !== false) {
                $has_business_info = true;
                break;
            }
        }
        
        if (!$has_business_info) {
            $warnings[] = "ビジネス情報を含めるとより効果的です。";
        }
        
        return $warnings;
    }
    
    /**
     * プレビューHTML生成
     */
    private function generatePreviewHTML($gbp_post_data) {
        $summary = htmlspecialchars($gbp_post_data['summary']);
        
        // 改行をHTMLに変換
        $summary = nl2br($summary);
        
        // 電話番号のハイライト
        $summary = preg_replace(
            '/(\d{2,4}-\d{2,4}-\d{4})/',
            '<span class="phone">📞 $1</span>',
            $summary
        );
        
        $html = '<div class="gbp-preview">';
        $html .= '<div class="gbp-topic-type">投稿タイプ: ' . $this->getTopicTypeLabel($gbp_post_data['topicType']) . '</div>';
        $html .= '<div class="gbp-content">' . $summary . '</div>';
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * 投稿タイプラベル取得
     */
    private function getTopicTypeLabel($topic_type) {
        $labels = [
            'STANDARD' => '一般投稿',
            'EVENT' => 'イベント',
            'OFFER' => 'オファー・キャンペーン',
            'PRODUCT' => '商品・サービス'
        ];
        
        return $labels[$topic_type] ?? $topic_type;
    }
    
    /**
     * 投稿可能性チェック
     */
    public function canPost($user_id) {
        try {
            // 認証情報チェック
            $credentials = $this->mediaCredential->getByUserAndType($user_id, 'gbp');
            if (!$credentials || !$credentials['is_active']) {
                return [
                    'can_post' => false,
                    'reason' => 'Google Business Profile の認証情報が設定されていないか、無効になっています'
                ];
            }
            
            // 必要な認証項目チェック
            $required_fields = ['service_account_json'];
            foreach ($required_fields as $field) {
                if (empty($credentials['credentials'][$field])) {
                    return [
                        'can_post' => false,
                        'reason' => "Google Business Profile の認証情報に{$field}が設定されていません"
                    ];
                }
            }
            
            // JSON形式チェック
            $json_data = json_decode($credentials['credentials']['service_account_json'], true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return [
                    'can_post' => false,
                    'reason' => 'Google Business Profile のサービスアカウントJSONが正しい形式ではありません'
                ];
            }
            
            return [
                'can_post' => true,
                'reason' => 'Google Business Profile への投稿が可能です'
            ];
            
        } catch (Exception $e) {
            return [
                'can_post' => false,
                'reason' => 'Google Business Profile 設定確認エラー: ' . $e->getMessage()
            ];
        }
    }
}
?>
