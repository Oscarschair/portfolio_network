# ADR-0006: 認証・公開完了時の動的OGP付きXシェア促進バナーとエンジニア向け専門コラムの拡充

- **ステータス**: 承認済 (Accepted)
- **日付**: 2026-12-04
- **関連仕様書**: [docs/domains/analytics.md](file:///c:/Users/user/git/portfolio_network/docs/domains/analytics.md), [docs/ops/pdca_history.md](file:///c:/Users/user/git/portfolio_network/docs/ops/pdca_history.md)

---

## 1. 背景・課題 (Context)

直近28日間の実測データ（`latest_growth_metrics.json`）より、公開ポートフォリオ数は `0件`、自然検索・SNS参照流入ともに未発生であり、登録完了したクリエイターが自身のSNSネットワークへ作品を拡散する導線と、エンジニア等の未網羅職種をターゲットにした検索流入コンテンツの拡充が必要となっていた。

1. **公開完了時のバイラルシェア体験の弱さ**: 認証完了直後（`/portfolio/mod/{id}`）の通知が1行テキストに留まっており、動的OGPカードがどう見えるかを確認したうえでワンクリックでX（旧Twitter）に投稿できる促進導線が不足していた。
2. **未網羅職種向けの専門コラム不足**: `ColumnRepository` が1記事のみ（Web・UIデザイナー向け）であり、`engineer` や `cg-creator` 等の職種別LP（`/category/{slug}`）に関連コラムが表示されていなかった。

---

## 2. 意思決定 (Decision)

1. **P5（SNSバイラル導線）: 動的OGPプレビュー付きXシェア促進バナーの実装**:
   - `resources/views/layouts/app.blade.php` に `twitter:title`・`twitter:description`・`twitter:image` を明示出力し、ポートフォリオ詳細ページ（`/portfolio/{id}`）の動的OGP表示信頼性を強化する。
   - `resources/views/portfolio/edit.blade.php` および `public/css/editportfolio.css` に、認証完了直後の祝福バナー（`.verify-share-banner.is-celebration`）および公開中ポートフォリオ向けの動的OGPカードプレビュー（`.ogp-share-preview`）、職種名入りワンクリックXシェアボタン（`js-social-share`）、公開URLコピーボタン（`js-copy-share-url`）を実装する。
   - `public/js/common.js` に共通クリップボードコピー補助関数 `copyTextToClipboard` を切り出し、URLコピー時にも GA4 `social_share_click`（`share_platform: 'copy_url'`）を計測する。
2. **専門コラム第2弾の公開 ＆ コラム間回遊導線の実装**:
   - `app/Libs/ColumnRepository.php` に第2弾記事 `engineer-portfolio-architecture-and-launch-guide`（エンジニア向けポートフォリオ構成・GitHub Pages/Vercel公開・認証ガイド）を追加し、`engineer`・`web-designer`・`cg-creator` 各職種LPと相互連携する。
   - `resources/views/columns/show.blade.php` に「あわせて読みたい他のコラム（`$otherArticles`）」枠を追加し、`/sitemap.xml` および `/llms.txt` へ自動反映する。

---

## 3. 帰結・影響 (Consequences)

- **メリット**:
  - クリエイターが所有者認証を完了した瞬間に、OGPカードの見た目を確認しながらXへの拡散やURLコピーを迷わず実行でき、自然な外部参照流入（Referral）の起点が生まれる。
  - `/columns` が2記事体制となり、`engineer`・`cg-creator`・`web-designer` の各職種LPにも関連コラムが表示され、ロングテール検索の網羅性が向上する。
- **制約・不変条件**:
  - SNSシェア導線および新規コラムCTAは既存の GA4 イベント規格（`social_share_click`, `column_article_complete_read`, `hero_cta_click`）をそのまま維持すること。
  - PC（1280px以上）およびSP（375px）において横スクロールやボタン見切れを発生させないこと。
