---
name: daily-growth-pdca
description: Portfolio Network (portfolio-network.oscarchair.jp) の日次自動集客・SEO・CVR改善PDCAプレイブック。GA4・GTM・Search Consoleの実測データに基づき、ブランド・UI一貫性を厳守しながら毎日1〜2件の改善・コンテンツ拡充・本番デプロイ・Git Pushを自律遂行する。
---

# 🚀 Portfolio Network 日次集客・SEO自己改善PDCAスキル

本スキルは、毎朝 `03:50 (Asia/Tokyo)` に起動するスケジュール自動化タスクが、データドリブンにサイトの集客力・登録率・送客力を継続進化させるための標準運用手順および絶対不変条件（Invariants）を定義します。

---

## 1. 🛡️ 絶対厳守ガードレール ＆ ブランド一貫性原則 (Brand & Design Consistency)

1. **ブランド思想とトーン＆マナーの一貫性**:
   - Portfolio Network の核は **「見つかる・伝わる・繋がる」の3つの柱** であり、クリエイター（UIデザイナー・Webデザイナー・CGクリエイター・イラストレーター・エンジニア・Webディレクター・コピーライター）と発注者・採用担当者を結ぶプロフェッショナルな共有基盤である。
   - 無関係な雑記・アフィリエイト風の煽り表現・AIメタ用語（`PDCA`・`ハルシネーション`・`ガードレール`・`プロンプト` 等）を公開ページや記事本文に絶対に含めないこと。
2. **UI/UX デザインシステムの完全統一**:
   - 新規画面や関連コラム（`/columns`・`/columns/{slug}` 等）を追加する際は、必ず共通レイアウト `resources/views/layouts/app.blade.php` を継承すること。
   - コンテンツ最大幅は `.OSCSS-section-inner`（`1200px`）、配色は **Indigo / Violet テーマ（主色 `#4F46E5`, 濃紺見出し `#0F172A`, 淡色背景 `#F8FAFC`, 境界線 `#E2E8F0`）** でサイト全体と100%調和させること。
   - **PC（1280px以上）および SP（375px〜414px）での横スクロール・文字重なり・見切れゼロ** を厳守すること。
3. **GA4・GTM イベント計測との完全連動**:
   - 計測仕様書 `docs/domains/analytics.md` に準拠し、新規CTAボタンには `data-track-cta="<識別名>"`、コラム記事末尾には `<div class="column-article-end" data-article-slug="..." data-article-category="..."></div>` を必ず設置し、GTM追加設定なしで自動的に読了・CTAクリックがGA4へ計測される状態を維持すること。
4. **1サイクル1〜2施策の原則 ＆ 安全運用**:
   - 1回の実行で欲張って大規模破壊的変更を行わず、**1〜2件の明確で検証可能な改善（機能改善1件、または高品質な専門コラム1記事追加＋内部リンク強化など）** に集中すること。
   - `browser` サブエージェント（GUI Chrome）および課金 Gemini API は一切使用しないこと。
   - PowerShell 5.1 環境のため、`&&` 連結ではなく個別コマンド実行または Python スクリプトを用いること。

---

## 2. 📊 毎朝の標準実行フロー (4-Step PDCA Cycle)

### Step 1: Check & Plan（実測テレメトリ収集 ＆ 施策決定）
1. `git status -sb` を確認する（万一、未コミットの作業途中ファイルが残っている場合は混ぜずに中断・記録する。クリーン時のみ `git pull origin main` を実行）。
2. `python scripts/analyze_growth_metrics.py --days 28` を実行し、`storage/logs/latest_growth_metrics.json` から以下を診断する：
   - **公開コンテンツ数**: 公開ポートフォリオ数・職種別LP・コラム記事数
   - **Search Console**: 表示回数が増えているがCTRが低いクエリ（順位1〜20位）、または未網羅の職種×ポートフォリオ関連クエリ
   - **GA4 ファネル・行動イベント**:
     - `hero_cta_click` → `auth_method_click` → `cv_signup_complete`（登録離脱箇所）
     - `cv_portfolio_add` → `portfolio_verify_attempt` → `cv_portfolio_verify_success`（所有者認証での離脱有無）
     - `site_search_submit` の `search_keyword` と `search_results_count`（0件ヒットになっている需要キーワード）
     - `column_article_complete_read` 読了率とCTA遷移率
3. `docs/ops/pdca_history.md` の「優先改善バックログ」および過去履歴を確認し、データ根拠と照らし合わせて **本日実施する1〜2項目** を決定する。

### Step 2: Do（実装 ＆ ドキュメント同期）
1. 決定した改善施策（UI/UX改善、登録・認証ハードル低減機能、構造化データ強化、または一貫した専門コラム `/columns` 記事追加等）を実装する。
   - 新規公開URL（例: `/columns` や個別記事URL）を追加した場合は、必ず `SitemapController.php` / `sitemap.blade.php` および `/llms.txt` にも自動反映されるように実装する。
2. プロジェクト憲章に従い、以下を同時更新する：
   - アーキテクチャ・仕様変更を伴う場合: `docs/adr/NNNN-*.md` ＆ `docs/domains/` ＆ `docs/README.md`
   - 毎回必須: `docs/ops/pdca_history.md` に本日の日付・実測KPIサマリー・実施内容・次回候補を追記する。

### Step 3: Verify（構文・ルーティング・整合性検証）
1. 変更した全 `.php` ファイルに対して構文エラーがないことを確認し、テンプレート内の未定義変数・リンク切れ・SP（375px）はみ出し要素がないか点検する。
2. 新たに GA4/GTM 定義自体を拡張した場合のみ `python scripts/generate_ga4_gtm_spec.py --ga4-configured --gtm-published` で Google Drive 設計書も同期する（通常のSEO・機能・コラム改善では既存の17イベント規格をそのまま活用する）。

### Step 4: Act（Git Commit & Push ➔ 本番デプロイ ➔ 4大ヘルスチェック ➔ GSC送信）
1. 今回変更・追加した対象ファイルのみを明示指定して `git add` し、わかりやすい日本語コミットメッセージで `git commit` ➔ `git push origin main` を実行する。
2. `python scripts/deploy_lolipop.py` を実行し、ロリポップ本番環境（`https://portfolio-network.oscarchair.jp`）への反映および **必須4大ヘルスチェック（Autoloader・Route・Cache Clear・HTTP 200疎通）** がすべて PASS することを確認する。
3. 新規URL追加・サイトマップ更新時は `python scripts/analyze_growth_metrics.py --days 7 --submit-sitemap` を実行し、Google Search Console へ最新 `sitemap.xml` を即時送信して終了する。

---

## 3. 🗺️ 優先改善テーマ指針（一貫性のある進化ロードマップ）

1. **登録・公開ハードルの劇的低減（コールドスタート突破）**:
   - URL入力時の外部サイト `<title>`・`meta description`・`og:image` 自動取得プレビュー機能（手入力の手間削減）
   - HTMLファイルアップロード認証に加え、`<meta name="portfolio-authentication">` タグ設置認証や「公式認定バッジ（被リンクHTMLタグ）設置による一発認証」の追加（STUDIO / Notion / WordPress 等の全クリエイター対応＋自然被リンク獲得ループ構築）
   - ポートフォリオ公開完了時のワンクリックX（旧Twitter）シェア誘導UI
2. **発注者・採用担当者向けの探索体験強化**:
   - クリエイタープロフィールへの「お仕事相談・案件受注ステータス（受注可 / 相談可）」バッジやスキルタグ表示
   - 職種別ページ（`/category/{slug}`）の情報充実化（各職種のポートフォリオの見どころ解説・FAQ構造化データ `FAQPage`）
3. **一貫性のある専門ナレッジコラム（`/columns`）の段階的構築・連載**:
   - ターゲット検索意図に直結する実践テーマのみを厳選（例：「Webデザイナーのポートフォリオに載せるべき構成とNG例」「UIデザイナーが採用・案件獲得で評価されるケーススタディの書き方」「独自ドメインでポートフォリオを公開するSEOメリット」等）
   - 全記事から必ず関連職種一覧（`/category/{slug}`）および無料クリエイター登録（`/register`）への一貫した内部リンクCTAボックスを設置する。
