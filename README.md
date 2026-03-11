# Reservation Management System

PHP 8 で動作する予約管理システムのサンプル実装です。工務店などの外部ユーザーからの予約受付と、管理者による進行管理を想定しています。

## Stack

- PHP 8+
- MySQL / MariaDB
- PHPMailer
- PHPUnit

## Setup

1. `.env.example` を `.env` にコピーして値を設定します。
2. Composer 依存関係をインストールします。
3. `database/migrate.php` を CLI で実行してテーブルを作成します。
4. 必要な場合のみ `database/seed.php` を CLI で実行します。

## Security Notes

- `.env` はコミット対象に含めない前提です。
- `database/migrate.php` と `database/seed.php` は CLI 実行専用です。
- 公開前にワンオフ移行スクリプトや運用メモは除外しています。

## Notes

- レイアウトや文言の一部は既存サイト統合を前提にした構成です。
- 本リポジトリは公開向けに資格情報や補助スクリプトを整理した状態です。
