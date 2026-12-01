# ADR-0004: URL自動メタ情報取得による30秒登録導線とポートフォリオ活用コラム（/columns）基盤の導入

- **ステータス**: 承認済 (Accepted)
- **日付**: 2026-12-02
- **関連仕様書**: [docs/domains/analytics.md](file:///c:/Users/user/git/portfolio_network/docs/domains/analytics.md), [docs/ops/pdca_history.md](file:///c:/Users/user/git/portfolio_network/docs/ops/pdca_history.md)

---

## 1. 背景・課題 (Context)

実測データ（直近28日）より、以下の2つの課題が明らかになっていた：

1. **供給側（登録〜公開）のハードル**: マイページで新規ポートフォリオURLを追加した際、タイトル・詳細説明・サムネイル画像がすべて空の状態で登録され、ユーザーが毎回手入力で埋める必要があった。
2. **自然検索流入（SEOロングテール）の不在**: サイトマップ公開ページはトップ・検索・職種LPのみで、ポートフォリオ制作や構成に悩むクリエイター向けのナレッジ記事（`/columns`）が未整備だった。

---

## 2. 意思決定 (Decision)

1. **SSRF対策済み外部メタ情報自動取得（`App\Libs\UrlMetaFetcher`）の導入**:
   - マイページでポートフォリオURLを追加した際、対象URLの `<title>` / `og:title`、`meta description` / `og:description`、`og:image` を自動取得し初期値として保存したうえで、編集・所有者認証画面（`/portfolio/mod/{id}`）へシームレスに遷移させる。
   - プライベートIP・ループバック・予約IPレンジの解決拒否、リダイレクト先の再検証（最大3ホップ）、512KB HTML上限・2MB画像上限・`getimagesizefromstring()` による画像種別検証を必須とし、SSRFおよび不正ファイル保存を遮断する。
   - 編集画面からも「URLからメタ情報を再取得」を実行可能とし、`editportfolio.css` の文字コントラスト不整合も合わせて修正する。
2. **ポートフォリオ活用コラム（`/columns`・`/columns/{slug}`）の構築**:
   - `App\Libs\ColumnRepository` と `ColumnController` を新設し、共通レイアウト `layouts.app`・`.OSCSS-section-inner`（1200px幅）・Indigo/Violet 配色・`BreadcrumbList` + `Article` JSON-LD・読了計測マーカー `.column-article-end`・職種別LPおよび無料登録CTAへの内部リンクを統一実装する。
   - `/sitemap.xml` および `/llms.txt`、フッター・トップページ導線へ自動統合する。

---

## 3. 帰結・影響 (Consequences)

- **メリット**:
  - クリエイターの登録入力工数が大幅に削減され、所有者認証画面へ迷わず進めるようになる。
  - `/columns` 記事の公開により、Google Search Console へのインデックス対象とGA4 `column_article_complete_read` 計測が有効化される。
- **制約・不変条件**:
  - `UrlMetaFetcher` は常にパブリックIP検証とサイズ・タイムアウト上限を維持すること。
  - 新規追加するすべてのコラム記事は `ColumnRepository` で一元管理し、読了マーカー `.column-article-end` と関連職種・登録CTA導線を必須とする。
