# All Media Post System

マルチテナント型ソーシャルメディア自動投稿システム

## 概要

複数のクライアント（テナント）が利用可能なソーシャルメディア自動投稿システムです。X（旧Twitter）、WordPress、Facebook、Googleビジネスプロフィール、Threadsへの自動投稿に対応しています。

## 主な機能

- **マルチテナント対応**: 複数のクライアントが独立してシステムを利用
- **多媒体対応**: X、WordPress、Facebook、GBP、Threadsに対応
- **AI自動生成**: OpenAI GPTを使用した投稿コンテンツの自動生成
- **スケジュール投稿**: 曜日・時間帯を指定した自動投稿
- **テーマ管理**: 媒体ごとのテーマ設定と投稿内容のカスタマイズ
- **投稿履歴**: 全投稿の履歴管理と統計表示

## 技術構成

- **言語**: PHP 8.0+, JavaScript, HTML/CSS
- **データベース**: MySQL 8.0+
- **フロントエンド**: Bootstrap 5.3
- **外部API**: OpenAI GPT, X API, Facebook Graph API, WordPress REST API, Google Business Profile API

## セットアップ手順

### 1. 必要環境

- PHP 8.0 以上
- MySQL 8.0 以上
- Apache/Nginx（mod_rewriteが必要）
- Composer（将来的にライブラリ管理で使用）

### 2. ファイル配置

XAMPPの場合は `htdocs/all-media` にファイルを配置してください。

### 3. データベース作成

MySQLにデータベースを作成します：

```sql
CREATE DATABASE `all-media-post` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 4. 初期セットアップ

ブラウザで以下のURLにアクセスしてセットアップを実行：

```
http://localhost/all-media/setup.php
```

セットアップ画面で以下を設定：
- データベース接続情報
- 管理者ユーザー（オプション）

### 5. アクセス

セットアップ完了後、以下のURLでアクセス可能：

```
http://localhost/all-media/
```

## ディレクトリ構成

```
all-media/
├── config/             # 設定ファイル
│   ├── config.php      # アプリケーション設定
│   └── database.php    # データベース設定
├── classes/            # PHPクラス
│   ├── User.php        # ユーザー管理
│   └── Client.php      # クライアント管理
├── controllers/        # コントローラー
│   ├── AuthController.php
│   └── DashboardController.php
├── views/              # ビューファイル
│   ├── login.php
│   ├── register.php
│   ├── dashboard.php
│   └── error.php
├── database/           # データベース関連
│   └── schema.sql      # テーブル定義
├── logs/               # ログファイル（自動生成）
├── .htaccess           # Apache設定
├── index.php           # メインルーター
├── setup.php           # 初期セットアップ
└── README.md           # このファイル
```

## 使用方法

### 1. ユーザー登録・ログイン

- 新規ユーザー登録またはログイン
- 管理者が作成されている場合はその認証情報を使用

### 2. クライアント作成

- ダッシュボードからクライアント（テナント）を作成
- 複数のクライアントを管理可能

### 3. 媒体設定

各媒体の認証情報を設定：
- **X (Twitter)**: API Key, API Secret, Access Token, Access Token Secret
- **WordPress**: サイトURL, ユーザー名, アプリケーションパスワード
- **Facebook**: App ID, App Secret, Page Access Token
- **Google Business**: Service Account JSON
- **Threads**: Meta App ID, App Secret

### 4. テーマ設定

媒体ごとにテーマを設定：
- テーマ名
- ターゲット・目的
- キーワード
- 主語・文体
- 文字数制限

### 5. スケジュール設定

投稿スケジュールを設定：
- 曜日選択（複数可）
- 時間帯選択（複数可）
- タイムゾーン

### 6. 自動投稿開始

- cronジョブでシステムが自動実行
- 設定されたスケジュールに従って投稿

## API連携設定

### X (Twitter) API

1. [Twitter Developer Portal](https://developer.twitter.com/)でアプリを作成
2. API KeyとSecretを取得
3. Access TokenとAccess Token Secretを生成

### WordPress REST API

1. WordPressサイトでアプリケーションパスワードを生成
2. REST APIが有効であることを確認

### Facebook Graph API

1. [Facebook Developers](https://developers.facebook.com/)でアプリを作成
2. ページアクセストークンを取得

### Google Business Profile API

1. Google Cloud Consoleでプロジェクトを作成
2. Business Profile APIを有効化
3. サービスアカウントキーを生成

## セキュリティ設定

- CSRFトークンによるリクエスト検証
- セッションタイムアウト設定
- パスワードハッシュ化
- SQL インジェクション対策
- XSS対策

## ログ機能

- アプリケーションログ: `logs/app.log`
- ログレベル: DEBUG, INFO, WARN, ERROR
- ローテーション機能は別途設定が必要

## 今後の開発予定

- [ ] クライアント管理UI完成
- [ ] 媒体認証情報管理UI
- [ ] テーマ設定・編集機能
- [ ] スケジュール設定機能
- [ ] GPT連携による投稿生成
- [ ] 各媒体への投稿実行機能
- [ ] cronジョブによる自動実行
- [ ] 投稿履歴・統計機能
- [ ] 管理者機能（ユーザー管理等）

## トラブルシューティング

### データベース接続エラー

1. MySQL サービスが起動しているか確認
2. データベース名、ユーザー名、パスワードが正しいか確認
3. `config/database.php` の設定を確認

### 404エラー

1. `.htaccess` ファイルが正しく配置されているか確認
2. Apache の mod_rewrite が有効か確認
3. ファイルのパーミッションを確認

### セッションエラー

1. PHP のセッション設定を確認
2. セッションディレクトリの書き込み権限を確認

## ライセンス

MIT License

## サポート

技術的な問題や機能要望については、開発チームまでお問い合わせください。
