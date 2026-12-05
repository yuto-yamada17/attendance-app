# 勤怠確認アプリ

## 環境構築

### 1. Laravelプロジェクトの作成

以下のDockerコマンドを実行し、Laravel 10.xを指定してプロジェクトを作成します。

```bash
docker run --rm \
  -u "$(id -u):$(id -g)" \
  -v "$(pwd):/var/www/html" -w /var/www/html \
  -e COMPOSER_CACHE_DIR=/tmp/composer_cache \
  laravelsail/php82-composer:latest \
  composer create-project laravel/laravel:^10.0 attendance-app

cd attendance-app
```

### 2. Laravel Sailの導入

MySQLとMailpitを指定してLaravel Sailをインストールします。

```bash
docker run --rm -u "$(id -u):$(id -g)" \
  -v "$(pwd):/var/www/html" -w /var/www/html \
  laravelsail/php82-composer:latest \
  php artisan sail:install --with=mysql,mailpit
```

※ Apple Silicon（M1/M2/M3/M4等）の場合は、compose.yamlのmysqlに `platform: 'linux/amd64'` を追加します。

### 3. phpMyAdminの追加

compose.yamlを開き、mysqlサービスの後に以下の設定を追加します。

```yaml
    phpmyadmin:
        image: 'phpmyadmin:latest'
        ports:
            - '${FORWARD_PHPMYADMIN_PORT:-8080}:80'
        environment:
            PMA_HOST: mysql
            PMA_USER: '${DB_USERNAME}'
            PMA_PASSWORD: '${DB_PASSWORD}'
        networks:
            - sail
        depends_on:
            - mysql
```

### 4. .envの設定

.envファイルを開き、データベースとメールの接続情報を以下のように設定します。

```env
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
```

### 5. 提供Bladeファイルの移入

以下のリポジトリからbasicブランチをクローンします。

```bash
git clone -b basic https://github.com/coachtech-prepared-file/Preparedblade-mockcase-Attendance.git
```

クローンしたフォルダ内の以下のファイルを、自分のLaravelプロジェクトにコピーします。

- `resources/` を自分のプロジェクトの `resources/` に上書きコピー
- `public/images/` を自分のプロジェクトの `public/images/` にコピー

コピーが完了したら、クローンしたフォルダを削除します。

※ 応用機能の実装開始時には、advancedブランチをクローンし、同様にresources/を再移入します。

### 6. フロントエンド（Vite）の設定

vite.config.jsを以下の内容に置き換えます。

```javascript
import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/js/app.js',
                'resources/css/sanitize.css',
                'resources/css/common.css',
                'resources/css/auth/verify-email.css',
                'resources/css/user/register.css',
                'resources/css/user/user-login.css',
                'resources/css/user/attendance-register.css',
                'resources/css/user/user-attendance-list.css',
                'resources/css/user/user-detail.css',
                'resources/css/user/user-application-list.css',
                'resources/css/admin/admin-login.css',
                'resources/css/admin/admin-attendance-list.css',
                'resources/css/admin/admin-detail.css',
                'resources/css/admin/admin-application-list.css',
                'resources/css/admin/admin-application-detail.css',
                'resources/css/admin/staff-list.css',
                'resources/css/admin/staff-attendance-list.css',
                'resources/css/reports/index.css',
            ],
            refresh: true,
        }),
    ],
});
```

※ `resources/css/reports/index.css` は応用機能（マイ勤怠レポート）用です。基本機能のみを実装する場合は、この行を除いてください。

### 7. アプリケーションの起動・初期化

Dockerコンテナを起動します。

```bash
./vendor/bin/sail up -d
```

アプリケーションキーを生成します。

```bash
./vendor/bin/sail artisan key:generate
```

マイグレーションとシーディングを実行します。

```bash
./vendor/bin/sail artisan migrate --seed
```

npmパッケージをインストールします。

```bash
./vendor/bin/sail npm install
```

Viteを起動します。

```bash
./vendor/bin/sail npm run dev
```

※ 指定技術スタック外のパッケージは追加しないこと。日本語化は `lang/` 配下にメッセージファイルを手動配置して対応します。

### 8. アプリケーションへのアクセス

- アプリケーション：http://localhost
- phpMyAdmin：http://localhost:8080
- Mailpit：http://localhost:8025

## 使用技術（実行環境）

| 項目 | 技術 |
|---|---|
| OS | Ubuntu（WSL2） |
| 言語 | PHP 8.5 |
| フレームワーク | Laravel 10.50.5 |
| データベース | MySQL 8.4 |
| Webサーバー | Laravel Sail（Docker） |
| フロントエンド | HTML / CSS / JavaScript |
| ビルドツール | Vite |
| データベース管理 | phpMyAdmin |
| メール確認 | Mailpit |

## ER図

![ER図](ER図の画像ファイル名.png)

## URL

| サービス | URL |
|---|---|
| 開発環境 | http://localhost/ |
| phpMyAdmin | http://localhost:8080/ |
| Mailpit | http://localhost:8025/ |