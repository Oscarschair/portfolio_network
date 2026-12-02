# GA4・GTM イベント計測仕様書 & Looker Studio レポート設計 (Analytics Domain Specification)

本ドキュメントは、**Portfolio Network**（`https://portfolio-network.oscarchair.jp`）における Google Analytics 4（GA4）および Google Tag Manager（GTM）のイベント計測体系、カスタム定義（ディメンション・指標）、および日次自動改善PDCA・Looker Studioレポートでの活用仕様を定義します。

- **Google Drive 正本設計書フォルダ**: `https://drive.google.com/drive/folders/1fVXlLFa05DVt6AywZkxBlJ0FFvR2_kOC`
- **GA4 プロパティ**: `properties/296400712`（測定ID: `G-DEMR1QEM1M`）
- **GTM コンテナ**: `GTM-MPJ85VB`（`accounts/6005511097/containers/55947469`）
- **Search Console**: `sc-domain:oscarchair.jp`

---

## 1. 計測設計の背景と「なぜ（Why）」・不変条件 (Invariants)

1. **両面市場（Two-Sided Platform）のファネル完全可視化**
   Portfolio Network は「クリエイターによるポートフォリオ登録・認証公開（供給側）」と「クライアント・採用担当者による検索・作品閲覧・外部ポートフォリオ訪問（需要側）」の2軸で成り立つため、双方のKGI・マイクロCVを漏れなく計測する。
2. **キーイベントと一般イベントの厳格分離**
   KPI評価のノイズを防ぐため、真の成果である **5種のキーイベント** と、UI/UXボトルネック特定用の **12種の一般イベント** を明確に分離管理する。
3. **ディメンション × 指標の完全ペアリング原則**
   Looker Studio および日次自動改善スクリプト（`scripts/analyze_growth_metrics.py`）で単純集計・率計算が即座に行えるよう、各イベントには専用のカウント指標（`*_count = 1`）と属性ディメンションをセットで送信する。
4. **PII（個人情報）送信の絶対遮断 ＆ 一貫性維持**
   メールアドレス・氏名入力値・お問い合わせ本文は `dataLayer` および GA4 に一切送信しない。また今後 `/columns`（関連コラム・ブログ）等の機能拡張を行う際も、共通の `content_group` および `column_article_complete_read` / `hero_cta_click` 規格を一貫して継承する。

---

## 2. キーイベント一覧（KPI対象：全5種）

| イベント名 | 計測目的・発火タイミング | GTMトリガー名 | 主要パラメータ（ディメンション / 指標） |
| :--- | :--- | :--- | :--- |
| `cv_signup_complete` | **クリエイター会員登録完了**（メール登録 / Google OAuth新規登録完了時）【供給側 最重要KGI】 | `Custom Event - cv_signup_complete` | `auth_method` (CD), `cv_signup_count` (CM=1) |
| `cv_portfolio_add` | **新規ポートフォリオURL追加完了**（マイページ追加成功時）【供給側 登録KPI】 | `Custom Event - cv_portfolio_add` | `portfolio_domain` (CD), `cv_portfolio_add_count` (CM=1) |
| `cv_portfolio_verify_success` | **所有者認証完了・一般公開化**（認証成功で公開対象になった時点）【供給側 公開KGI】 | `Custom Event - cv_portfolio_verify_success` | `portfolio_id` (CD), `portfolio_type_name` (CD), `cv_portfolio_verify_count` (CM=1) |
| `cv_portfolio_outbound_click` | **登録ポートフォリオ外部サイト訪問クリック**（「サイトを訪問する」CTA / URL押下）【需要側 送客最重要KGI】 | `Custom Event - cv_portfolio_outbound_click` | `portfolio_id` (CD), `portfolio_title` (CD), `portfolio_type_name` (CD), `outbound_url` (CD), `cv_outbound_click_count` (CM=1) |
| `cv_contact_complete` | **お問い合わせ送信完了**（`/contact/result` 到達時）【運営窓口KPI】 | `Custom Event - cv_contact_complete` | `cta_location` (CD), `cv_contact_count` (CM=1) |

---

## 3. 一般イベント一覧（行動・UI/UX・回遊ログ：全12種）

| イベント名 | 計測目的・対象UI | GTMトリガー名 | 主要パラメータ（ディメンション / 指標） |
| :--- | :--- | :--- | :--- |
| `hero_cta_click` | TOPヒーローCTA・空状態CTA・下部CTAボタン押下 | `Custom Event - hero_cta_click` | `cta_button_text` (CD), `cta_destination_url` (CD), `cta_location` (CD), `cta_click_count` (CM=1) |
| `category_filter_click` | 職種カテゴリーピル・職種絞り込み選択クリック | `Custom Event - category_filter_click` | `portfolio_type_name` (CD), `cta_location` (CD), `category_filter_click_count` (CM=1) |
| `site_search_submit` | サイト内キーワード・職種検索実行（0件ヒット分析含む） | `Custom Event - site_search_submit` | `search_keyword` (CD), `portfolio_type_name` (CD), `search_results_count` (CM), `site_search_count` (CM=1) |
| `portfolio_card_click` | TOP新着・検索結果・プロフィール内の作品カードクリック | `Custom Event - portfolio_card_click` | `card_list_section` (CD), `portfolio_id` (CD), `portfolio_title` (CD), `portfolio_type_name` (CD), `portfolio_card_click_count` (CM=1) |
| `creator_profile_click` | 作品詳細ページからクリエイター詳細（`/profile/{id}`）への回遊 | `Custom Event - creator_profile_click` | `creator_id` (CD), `portfolio_id` (CD), `creator_profile_click_count` (CM=1) |
| `social_share_click` | 作品詳細ページのSNSシェアボタン（Xポスト等）クリック | `Custom Event - social_share_click` | `share_platform` (CD), `portfolio_id` (CD), `social_share_click_count` (CM=1) |
| `auth_method_click` | ログイン・登録画面での認証手段選択（Google vs メール） | `Custom Event - auth_method_click` | `auth_method` (CD), `auth_action_type` (CD), `auth_attempt_count` (CM=1) |
| `portfolio_verify_attempt` | 認証ファイルDL・認証失敗ログ（登録離脱ボトルネック検知） | `Custom Event - portfolio_verify_attempt` | `verify_step` (CD), `portfolio_id` (CD), `verify_attempt_count` (CM=1) |
| `header_nav_click` | ヘッダーロゴ・ナビ・検索開閉・ハンバーガーメニュー押下 | `Custom Event - header_nav_click` | `nav_item_text` (CD), `cta_location` (CD), `header_nav_click_count` (CM=1) |
| `footer_nav_click` | フッターリンク・親サイト `OSCARCHAIR.JP` リンク押下 | `Custom Event - footer_nav_click` | `nav_item_text` (CD), `outbound_url` (CD), `footer_nav_click_count` (CM=1) |
| `guide_accordion_open` | ご利用ガイド（`/guide`）のアコーディオン項目展開 | `Custom Event - guide_accordion_open` | `guide_topic_title` (CD), `guide_open_count` (CM=1) |
| `column_article_complete_read` | 関連コラム・ナレッジ記事（`/columns/*`）末尾読了到達 | `Custom Event - column_article_complete_read` | `article_slug` (CD), `article_category` (CD), `article_complete_count` (CM=1) |

---

## 4. カスタム定義一覧（GA4 Admin API 管理対象）

### 4.1 カスタムディメンション（全18項目）
- **ユーザースコープ（1項目）**:
  - `user_login_state`（ログイン状態: `logged_in` / `guest`）
- **イベントスコープ（17項目）**:
  - `auth_method`（認証方式: `google` / `email`）
  - `auth_action_type`（認証画面種別: `login` / `register`）
  - `portfolio_id`（ポートフォリオID）
  - `portfolio_title`（ポートフォリオタイトル）
  - `portfolio_type_name`（職種カテゴリー名: `UIデザイナー`, `Webデザイナー` 等）
  - `portfolio_domain`（登録ポートフォリオドメイン）
  - `creator_id`（クリエイターユーザーID）
  - `outbound_url`（外部遷移先URL）
  - `cta_button_text`（CTAボタン文言）
  - `cta_destination_url`（CTA遷移先URL）
  - `cta_location`（イベント発生ページパス）
  - `card_list_section`（カード掲載枠: `top_latest` / `search_results` / `creator_profile`）
  - `search_keyword`（サイト内検索キーワード）
  - `share_platform`（SNSシェア媒体: `x_twitter` / `facebook`）
  - `verify_step`（所有者認証ステップ: `download_file` / `copy_meta_tag` / `copy_badge_link` / `verify_failed`）
  - `nav_item_text`（ヘッダー・フッター項目名）
  - `guide_topic_title`（ガイド展開項目名 / 記事スラッグ共用時 `article_slug`, `article_category` も登録）
  （※ `article_slug`, `article_category` を含め全19イベントディメンション＋1ユーザーディメンション＝計20項目、GA4標準上限50枠に対して十分な余裕あり）

### 4.2 カスタム指標（全18項目 / 測定単位: `STANDARD`）
1. `cv_signup_count`（会員登録完了数）
2. `cv_portfolio_add_count`（ポートフォリオ追加数）
3. `cv_portfolio_verify_count`（所有者認証・公開完了数）
4. `cv_outbound_click_count`（外部ポートフォリオ送客クリック数）
5. `cv_contact_count`（お問い合わせ完了数）
6. `cta_click_count`（主要CTAクリック数）
7. `category_filter_click_count`（職種カテゴリー選択数）
8. `site_search_count`（サイト内検索実行数）
9. `search_results_count`（サイト内検索ヒット件数）
10. `portfolio_card_click_count`（ポートフォリオカードクリック数）
11. `creator_profile_click_count`（クリエイタープロフィール回遊数）
12. `social_share_click_count`（SNSシェアクリック数）
13. `auth_attempt_count`（ログイン・登録試行クリック数）
14. `verify_attempt_count`（所有者認証操作数）
15. `header_nav_click_count`（ヘッダーナビクリック数）
16. `footer_nav_click_count`（フッターナビクリック数）
17. `guide_open_count`（ガイド項目展開数）
18. `article_complete_count`（コラム記事読了数）

---

## 5. Looker Studio カスタムレポート設定カンペ（基本表 ＆ 応用マトリクス）

ピボットテーブルではなく**「通常の表（テーブル）」で指標を横並びにする標準方式**で設計しています。

### 基本レポート（全カスタム定義ペアリング網羅）
1. **基本①：クリエイター獲得ファネル集計表（供給側KGI）**
   - ディメンション: `auth_method`
   - 指標: `auth_attempt_count`, `cv_signup_count`, `登録完了率（SUM(cv_signup_count) / SUM(auth_attempt_count)）`
2. **基本②：ポートフォリオ登録・認証ボトルネック診断表**
   - ディメンション: `portfolio_domain`, `verify_step`
   - 指標: `cv_portfolio_add_count`, `verify_attempt_count`, `cv_portfolio_verify_count`
3. **基本③：ポートフォリオ別・職種別 クライアント送客ランキング表（需要側KGI）**
   - ディメンション: `portfolio_id`, `portfolio_title`, `portfolio_type_name`, `outbound_url`
   - 指標: `portfolio_card_click_count`, `cv_outbound_click_count`, `送客遷移率（SUM(cv_outbound_click_count) / SUM(portfolio_card_click_count)）`
4. **基本④：職種カテゴリー＆サイト内検索キーワード需要表（新コンテンツ企画発掘用）**
   - ディメンション: `portfolio_type_name`, `search_keyword`
   - 指標: `category_filter_click_count`, `site_search_count`, `search_results_count`（平均）
5. **基本⑤：TOP・主要CTAボタン誘導効率表**
   - ディメンション: `cta_location`, `cta_button_text`, `cta_destination_url`
   - 指標: `cta_click_count`, `アクティブ ユーザー数`
6. **基本⑥：ヘッダー・フッター・ガイド・SNSシェア・コラム読了一覧表**
   - ディメンション: `nav_item_text` / `guide_topic_title` / `share_platform` / `article_slug`
   - 指標: `header_nav_click_count`, `footer_nav_click_count`, `guide_open_count`, `social_share_click_count`, `article_complete_count`

### 応用レポート（横並び比較マトリクス）
- **応用①：コンテンツグループ（`content_group`）別 集客×回遊×CV貢献マトリクス**
  - ディメンション: `コンテンツ グループ`
  - 指標: `セッション`, `アクティブ ユーザー数`, `cta_click_count`, `portfolio_card_click_count`, `cv_signup_count`, `cv_outbound_click_count`
- **応用②：ランディングページ別 オーガニック集客×登録・送客転換マトリクス**
  - ディメンション: `ランディング ページ + クエリ文字列`
  - 指標: `セッション`, `site_search_count`, `cv_signup_count`, `会員登録率（SUM(cv_signup_count)/SUM(セッション)）`, `cv_outbound_click_count`
