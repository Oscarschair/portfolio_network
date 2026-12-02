# ADR-0005: マルチ所有者認証（metaタグ・認定バッジ・HTMLファイル）と7職種LPのFAQPage構造化データ拡充

- **ステータス**: 承認済 (Accepted)
- **日付**: 2026-12-03
- **関連仕様書**: [docs/domains/analytics.md](file:///c:/Users/user/git/portfolio_network/docs/domains/analytics.md), [docs/ops/pdca_history.md](file:///c:/Users/user/git/portfolio_network/docs/ops/pdca_history.md)

---

## 1. 背景・課題 (Context)

実測データ（直近28日）より、公開ポートフォリオ数が `0件` に留まっており、以下の2点が成長ボトルネックとなっていた：

1. **所有者認証方式の制約**: 従来は「HTMLファイルをWebサーバー直下にアップロードして `@get_headers` で HTTP 200 を確認する」単一方式のみであり、STUDIO / Notion / Wix / WordPress 等のサーバーへ直接ファイルを配置しづらい制作環境のクリエイターが公開完了まで到達できない課題があった。また `@get_headers` は SSRF 防御やトークン照合が不十分だった。
2. **職種別ランディングページ（`/category/{slug}`）の情報密度不足**: 7職種クリーンURLを整備済みであるものの、公開ポートフォリオが少ない初期段階では検索エンジン・訪問者双方にとって職種別の評価観点やFAQ情報が不足していた。

---

## 2. 意思決定 (Decision)

1. **SSRF対策済みマルチ所有者認証（`App\Libs\PortfolioVerifier`）の導入**:
   - `UrlMetaFetcher::fetchRawHtml()` を共通HTTP取得基盤として利用し、パブリックIP検証・リダイレクト制限・サイズ上限を継承したうえで、以下の **3方式** のいずれかを満たせば自動認証完了とする：
     - **方式1（`<meta>` タグ認証）**: 対象URLの `<head>` 内にある `<meta name="portfolio-authentication" content="{second_token}">` を `DOMXPath` + `hash_equals` で照合。
     - **方式2（認定バッジリンク認証）**: 対象URL内に当サービスのポートフォリオ詳細ページ（`/portfolio/{id}`）への `<a href>` が設置されていることを検証（ノーコード対応＋自然な被リンク獲得）。
     - **方式3（HTMLファイル配置認証）**: `{url}/{first_token}.html` およびルート直下 `{origin}/{first_token}.html` の本文に `{second_token}` が含まれることを検証（ソフト404誤認を防止）。
   - `resources/views/portfolio/edit.blade.php` にワンクリックコピー機能と公開後Xシェア導線を追加し、`resources/views/static/guide.blade.php` も同期する。
2. **7職種ランディングページへの解説・FAQPage JSON-LD 拡充（`App\Libs\CategoryGuideRepository`）**:
   - 7職種すべてに対し「見るべき・伝えるべき3つのポイント」「よくある質問（FAQ 3問）」「関連コラム」「無料登録CTA」を定義し、`SearchController::category` で `FAQPage` JSON-LD スキーマと合わせて配信する。

---

## 3. 帰結・影響 (Consequences)

- **メリット**:
  - ノーコード／SaaS型ポートフォリオ制作環境でも数分で所有者認証・一般公開が可能になり、公開作品数の増加と自然な被リンク獲得が期待できる。
  - 全7職種LPが検索意図を満たす専門コンテンツと `FAQPage` 構造化データを備え、自然検索からの露出・登録転換率が向上する。
- **制約・不変条件**:
  - 外部URLアクセスを伴う認証処理は必ず `UrlMetaFetcher::fetchRawHtml()` を経由し、直接 `get_headers()` や `file_get_contents()` を使用しないこと。
  - `FAQPage` JSON-LD の質問・回答内容はページ上に表示される本文と100%一致させること。
