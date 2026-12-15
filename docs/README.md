# Portfolio Network プロジェクトドキュメント (Docs Portal)

本ディレクトリは、**Portfolio Network**（クリエイター向けポートフォリオプラットフォーム）の設計仕様、サーバー配置構成、アーキテクチャ意思決定記録（ADR）、および運用手順を管理する正本ドキュメント領域です。

---

## 📜 プロジェクト開発・ドキュメント運用憲章 (Project Charter)

1. **第 1 条: 正本はコード (Code is Single Source of Truth)**
   ソースコード（`app/`, `resources/`, `routes/`）および DB スキーマ（`database/migrations/`）が常に一次情報（正本）である。コードとドキュメントに不整合が生じた場合は、実行コードを絶対正とする。
2. **第 2 条: ドキュメントは「なぜ」と「不変条件」に特化する (Document the "Why" and Invariants)**
   ドキュメントにはコード単体では表現しきれない「ビジネスの背景（なぜその設計を選んだか）」「設計思想」「セキュリティ制約」「用語の定義」「不変条件」に特化して記述する。
3. **第 3 条: PR 同梱の同時更新 ＆ 日本語記述 (Definition of Done & Japanese PR)**
   機能追加・修正時には、対応する仕様書および ADR の更新を PR マージの必須条件 (Definition of Done) とする。
4. **第 4 条: アーキテクチャ変更の ADR 記録義務 (Mandatory ADR Trail)**
   技術スタックの選定・変更、データモデルの改編、セキュリティ方針の変更などの重要な意思決定は、必ず `docs/adr/NNNN-<title>.md` として標準フォーマットで記録を残す。

---

## 📚 ドキュメント構成一覧

| ドキュメント | 概要 | リンク |
| :--- | :--- | :--- |
| **デプロイ・サーバー配置仕様書** | ロリポップ本番環境の配置構造、LiteSpeed/mod_rewrite ルーティング、404 回避原則、デプロイフロー | [deployment.md](file:///c:/Users/user/git/portfolio_network/docs/deployment.md) |
| **GA4・GTMイベント計測仕様書** | キーイベント5種・一般イベント12種・カスタム定義（20 CD / 18 CM）・Looker Studio設計 | [domains/analytics.md](file:///c:/Users/user/git/portfolio_network/docs/domains/analytics.md) |
| **日次集客・SEO改善PDCA台帳** | 毎朝03:50自動改善CRONの優先バックログおよび日次実施履歴・KPI記録 | [ops/pdca_history.md](file:///c:/Users/user/git/portfolio_network/docs/ops/pdca_history.md) |
| **ADR-0001** | ロリポップサーバー配置構造およびルーティング制御 | [adr/0001-server-placement-and-routing.md](file:///c:/Users/user/git/portfolio_network/docs/adr/0001-server-placement-and-routing.md) |
| **ADR-0002** | 未使用の Laravel Mix スキャフォールディング削除と静的アセット管理 | [adr/0002-remove-unused-laravel-mix-scaffolding.md](file:///c:/Users/user/git/portfolio_network/docs/adr/0002-remove-unused-laravel-mix-scaffolding.md) |
| **ADR-0003** | GA4・GTM全イベント計測基盤・テクニカルSEO刷新および日次自動改善CRONの導入 | [adr/0003-ga4-gtm-seo-daily-pdca-foundation.md](file:///c:/Users/user/git/portfolio_network/docs/adr/0003-ga4-gtm-seo-daily-pdca-foundation.md) |
| **ADR-0004** | URL自動メタ情報取得による30秒登録導線とポートフォリオ活用コラム（/columns）基盤の導入 | [adr/0004-url-meta-auto-fetch-and-columns-hub.md](file:///c:/Users/user/git/portfolio_network/docs/adr/0004-url-meta-auto-fetch-and-columns-hub.md) |
| **ADR-0005** | マルチ所有者認証（metaタグ・認定バッジ・HTMLファイル）と7職種LPのFAQPage構造化データ拡充 | [adr/0005-multi-verification-and-category-lp-faq.md](file:///c:/Users/user/git/portfolio_network/docs/adr/0005-multi-verification-and-category-lp-faq.md) |
| **ADR-0006** | 公開完了時のOGP付きXシェア促進バナーとエンジニア向け活用コラム第2弾の導入 | [adr/0006-viral-x-share-banner-and-engineer-column.md](file:///c:/Users/user/git/portfolio_network/docs/adr/0006-viral-x-share-banner-and-engineer-column.md) |
| **ADR-0008** | Laravel 12系へのフレームワーク更新およびComposer依存ライブラリの脆弱性一括解消 | [adr/0008-upgrade-laravel-12-and-security-dependencies.md](file:///c:/Users/user/git/portfolio_network/docs/adr/0008-upgrade-laravel-12-and-security-dependencies.md) |
