# ADR-0003: GA4・GTM全イベント計測基盤・テクニカルSEO刷新および日次自動改善CRONの導入

- **ステータス**: 承認済 (Accepted)
- **日付**: 2026-12-01
- **関連仕様書**: [docs/domains/analytics.md](file:///c:/Users/user/git/portfolio_network/docs/domains/analytics.md), [docs/ops/pdca_history.md](file:///c:/Users/user/git/portfolio_network/docs/ops/pdca_history.md)

---

## 1. 背景・課題 (Context)

本番稼働中の `portfolio-network.oscarchair.jp` において、直近90日間の自然検索流入が1セッション（GSCクリック0件）に留まっていた。調査の結果、以下の複合要因が判明した：

1. **テクニカルSEOの遮断**: 職種別導線が `<form method="post">` のためクローラーが巡回不能、ほぼ全ページの `<title>` が `PortfolioNetwork` 固定、`/sitemap.xml` が404で Search Console 未送信、アセットに毎秒変わる `?v={{ time() }}` が付与されていた。
2. **計測の欠如**: GTM（`GTM-MPJ85VB`）に基本PVタグ1件しかなく、GA4（`properties/296400712`）にカスタム定義・固有キーイベントが0件のため、会員登録・ポートフォリオ追加・所有者認証・外部送客のどこにボトルネックがあるか定量評価できなかった。
3. **継続改善サイクルの不在**: データを見ながら機能・SEO・コンテンツを毎日少しずつ改善してデプロイする自動化基盤が存在しなかった。

---

## 2. 意思決定 (Decision)

1. **クリーンURLと構造化SEOの全面導入**:
   - 7職種それぞれに静的GETランディングページ `/category/{slug}` を新設し、動的メタタグ・OGP・JSON-LD・`/sitemap.xml`・`/llms.txt` を標準実装する。
2. **dataLayer 主導の GA4・GTM 一元計測アーキテクチャ**:
   - キーイベント5種と一般イベント12種を分離設計し、Laravel サーバーサイド完了フラッシュ（`ga4_event`）と `public/js/common.js` のイベント委譲で `window.dataLayer` へ統一送出する。
   - GTM API v2 および GA4 Admin API を用いて全タグ・トリガー・変数・カスタム定義（20ディメンション・18指標）をコード管理下で自動構築する。
3. **毎朝 03:50 (Asia/Tokyo) の日次自動改善CRON運用**:
   - `scripts/analyze_growth_metrics.py` で GA4 Data API と Search Console API の実測値を統合取得し、ブランド・UI一貫性（`layouts.app` / Indigo-Violet 1200pxグリッド）を守りながら毎日1〜2件の改善・コミット・Push・ロリポップ自動デプロイ（`scripts/deploy_lolipop.py` 4大ヘルスチェック付）を実行する。

---

## 3. 帰結・影響 (Consequences)

- **メリット**:
  - 職種別キーワードおよび今後の `/columns` ナレッジ記事の検索インデックス獲得が可能になる。
  - 供給側（クリエイター登録〜認証公開）と需要側（検索〜外部ポートフォリオ送客）の両ファネルがGA4・Looker Studio・日次CRONから完全に可視化される。
- **制約・不変条件**:
  - 個人情報（メールアドレス・氏名・問い合わせ本文）は `dataLayer` に一切含めない。
  - 今後の機能・コラム拡張時も既存の `content_group` およびイベント命名体系を一貫して継承する。
