# [ADR-0008] Laravel 12系へのフレームワーク更新およびComposer依存ライブラリの脆弱性一括解消

- **ステータス (Status)**: Accepted
- **日付 (Date)**: 2026-12-15
- **意思決定者 (Deciders)**: Oscarschair
- **関連ドキュメント**: [deployment.md](file:///c:/Users/user/git/portfolio_network/docs/deployment.md)

---

## 1. コンテキストと問題提起 (Context and Problem Statement)
GitHub Dependabot および `composer audit` において、`laravel/framework`（v11.57.2）、`phpseclib/phpseclib`（3.0.49）、`symfony/yaml`（v7.4.6）、`nesbot/carbon`（3.15.1）、`guzzlehttp/guzzle` 等を含む計14パッケージ・109件のセキュリティアドバイザリが検出された。
特に `laravel/framework` の脆弱性修正バージョンは Laravel 12系（`>= 12.60.0` / `>= 12.77.0`）以降でのみ提供されており、従来の `"^11.0"` 制約のままでは根本的な脆弱性解消が不可能であった。また、本番ロリポップ共有サーバーの LiteSpeed Web 実行環境（PHP 8.3）との互換性を維持した状態で依存解決を固定する必要があった。

## 2. 検討した選択肢 (Considered Options)
- 選択肢 1: Laravel 11系のまま、個別更新可能なサブパッケージ（`nesbot/carbon` 等）のみ部分更新する。
- 選択肢 2: `laravel/framework` を `^12.0` へアップグレードし、`config.platform.php` で本番互換バージョン（PHP 8.4）を指定した上で全依存パッケージの脆弱性を一括解消する。

## 3. 決定内容 (Decision Outcome)
**選択肢 2** を採用する。

- `composer.json` の `laravel/framework` を `^12.0`（ロック版 `v12.77.0`）、`guzzlehttp/guzzle` を `^7.17.4`（ロック版 `7.18.0`）、開発依存の `phpunit/phpunit` を `^10.5 || ^11.5`、`barryvdh/laravel-debugbar` を `^3.11 || ^4.0` へ更新した。
- ローカル開発環境の PHP 8.5 実行時に本番 Web 実行環境（PHP 8.3）非互換のパッケージ（Symfony 8.x 等）が混入しないよう、`composer.json` の `config.platform.php` に `8.3.30` を明示設定した。
- あわせて PHP 8.5 以降の `PDO::MYSQL_ATTR_SSL_CA` 非推奨警告に対応するため、`config/database.php` を `PHP_VERSION_ID >= 80500` 分岐による後方互換記述へ更新した。

## 4. 影響と結果 (Consequences)
- **ポジティブな効果**:
  - `composer audit` の検出脆弱性が 109件 → **0件** となり、`laravel/framework`、`phpseclib/phpseclib`（4.0.4）、`symfony/yaml`（v8.1.14）、`nesbot/carbon`（3.15.2）、`guzzlehttp/*`、`league/commonmark` 等の既知脆弱性がすべて解消された。
  - 既存のルーティング定義およびアプリケーション構造を維持したまま Laravel 12 の継続的なセキュリティパッチ適用ラインに乗せることができた。
- **運用上の制約事項**:
  - 本番ロリポップサーバーへ反映する際は、`composer install --no-dev --optimize-autoloader`（または更新済み `vendor/` 同期）後に `php artisan config:clear` および `php artisan route:clear` を実行すること。
