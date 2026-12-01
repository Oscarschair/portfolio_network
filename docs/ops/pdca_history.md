# Portfolio Network 日次集客・SEO自己改善PDCA 運用台帳

本ドキュメントは、毎朝 `03:50 (Asia/Tokyo)` に実行される日次自動改善タスクの実施ログ、KPI推移、および今後の優先改善バックログを管理する正本台帳です。

---

## 📋 優先改善バックログ（次回以降の自動実行キュー）

- [x] **P1（登録CVR改善）**: マイページ「新規ポートフォリオの追加」時に、入力されたURLから `<title>`・`meta description`・OGP画像を自動取得して初期値セットする機能（30秒登録体験の実現） ※ 2026-12-02 完了
- [ ] **P2（認証率＆被リンク獲得改善）**: HTMLファイル配置だけでなく、サイト内 `<meta>` タグまたは「Portfolio Network 掲載認定バッジ（リンクタグ）」設置でも所有者認証が完了するマルチ認証方式の実装（STUDIO等のノーコード勢対応＋自然被リンク獲得）
- [x] **P3（SEOロングテール集客基盤）**: ブランドデザイン（Indigo/Violet・1200px幅・`layouts.app`・読了計測 `.column-article-end`）に100%統一された「ポートフォリオ活用コラム（`/columns`）」機能の構築と第1弾記事（Web/UIデザイナー向けポートフォリオ設計ガイド）公開 ※ 2026-12-02 完了
- [ ] **P4（職種別LP強化）**: 7職種ランディングページ（`/category/{slug}`）への `FAQPage` JSON-LD 構造化データおよび職種別チェックポイント解説セクションの追加
- [ ] **P5（SNSバイラル導線）**: ポートフォリオ認証・公開完了時にワンクリックでX（旧Twitter）へ動的OGPカード付き投稿ができるシェア促進バナーの実装
- [ ] **P6（需要側マッチング強化）**: プロフィール・作品カードへの「案件相談可」ステータス表示やスキルキーワードタグ絞り込み導線の拡充
- [ ] **継続（データドリブン改善）**: GA4（`site_search_submit` 0件キーワード・離脱箇所）および Search Console（高表示×低CTRクエリのタイトル/スニペット改善・新出クエリ対応コラム追加）の継続実施

---

## 📅 実施履歴ログ

### 2026-12-01（Day 1：計測基盤・テクニカルSEO・日次自動改善CRON初期構築）
- **実施前の実測KPI（直近90日ベースライン）**:
  - GA4 自然検索流入: 1セッション / 外部参照: 0セッション / 公開ポートフォリオ: 0件
  - Search Console: クリック 0件（`/sitemap.xml` 404未送信、全ページ `<title>PortfolioNetwork</title>` 重複状態）
  - GTM / GA4: 基本PVタグ1件のみ、カスタムディメンション 0件、カスタム指標 0件
- **実施内容**:
  1. **GA4・GTMイベント計測設計書の策定**: 共有ドライブ（`1fVXlLFa05DVt6AywZkxBlJ0FFvR2_kOC`）へ10シート構成設計書を作成し、`docs/domains/analytics.md` と同期。
  2. **GA4 Admin API 実装**: プロパティ名・ストリームURLを `https://portfolio-network.oscarchair.jp` へ正規化、保持期間14ヶ月化、キーイベント5種・カスタムディメンション20種・カスタム指標18種を一括登録。
  3. **GTM API 実装**: `GTM-MPJ85VB` に DLV変数22種・カスタムイベントトリガー17種・GA4イベントタグ17種＋設定タグを更新し本番公開。
  4. **Laravel SEO・計測基盤改修**:
     - POSTフォームだった職種ピルをクリーンGETルート `/category/{slug}`（7職種LP）へ刷新
     - `/sitemap.xml` および `/llms.txt` の新設、`robots.txt` 連携、Search Console へのサイトマップ送信
     - 全コントローラーへの動的 `<title>`・`meta description`・OGP画像・JSON-LD（`WebSite`, `CollectionPage`, `CreativeWork`, `Person`, `BreadcrumbList`）実装
     - 一覧カードの職種バッジ数値表示バグ修正、404 JSタグ除去、`filemtime()` アセットキャッシュ最適化
  5. **日次自動改善CRON構築**: 毎朝 `03:50 Asia/Tokyo` 稼働の自動化タスク、`scripts/analyze_growth_metrics.py`、`scripts/deploy_lolipop.py`（4大ヘルスチェック内蔵）を配備。

### 2026-12-02（Day 2：URL自動メタ取得による登録体験改善 ＆ コラム基盤 `/columns` 公開）
- **実施前の実測KPI（直近28日 `latest_growth_metrics.json`）**:
  - 公開コンテンツ数（sitemap実測）: `total_urls: 15`（`portfolios: 0`, `profiles: 1`, `categories: 7`, `columns: 0`）
  - GA4（28日）: Direct 10セッション / 10ユーザー / 11PV（自然検索 0 / サイト内検索 0 / 主要CVイベント 0）
  - Search Console: 8クエリ（会社名等・0クリック）、`sitemap.xml` エラー0・警告0
- **実施内容**:
  1. **P1（登録CVR改善）: URL自動メタ情報取得（`App\Libs\UrlMetaFetcher`）**:
     - マイページでのサイト追加時に、対象URLから `<title>` / `og:title`、`meta description` / `og:description`、`og:image` を SSRF対策付きで自動取得し、`portfolios` 初期値に保存したうえで直接 `/portfolio/mod/{id}` へ遷移する導線へ刷新。
     - 編集画面からも「URLからメタ情報を再取得」を実行できるようにし、`editportfolio.css` の文字コントラスト不整合も解消。
  2. **P3（SEOロングテール集客基盤）: ポートフォリオ活用コラム（`/columns`）構築 ＆ 第1弾記事公開**:
     - `ColumnRepository` / `ColumnController` / `columns.css` / `columns.index` / `columns.show` を `layouts.app`・1200px幅・Indigo/Violetテーマで構築。
     - 第1弾記事「Web・UIデザイナーのポートフォリオに載せるべき5つの構成と評価されるケーススタディの書き方」（`/columns/web-ui-designer-portfolio-structure-guide`）を公開し、GA4読了計測マーカー（`.column-article-end`）、`Article` + `BreadcrumbList` JSON-LD、関連職種LPリンク、無料登録CTAを設置。
     - `/sitemap.xml`・`/llms.txt`・フッター（PC/SP）・トップページ導線へ統合。
- **次回候補**:
  - **P2**: `<meta name="portfolio-authentication">` タグや認定バッジリンクによるマルチ所有者認証（ノーコード勢対応＋被リンク獲得）
  - **P4**: 7職種LP（`/category/{slug}`）への `FAQPage` 構造化データ＆職種別見どころ解説追加
