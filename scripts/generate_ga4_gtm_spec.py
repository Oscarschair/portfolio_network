# -*- coding: utf-8 -*-
"""
Portfolio Network (portfolio-network.oscarchair.jp)
GA4・GTMイベント計測設計書 生成 & Google Drive 共有ドライブ同期スクリプト

ルール準拠:
- マイドライブ使用禁止・共有ドライブ専用 (フォルダID: 1fVXlLFa05DVt6AywZkxBlJ0FFvR2_kOC)
- キーイベント(5種)と一般イベント(12種)の完全分離テーブル原則
- 客観的証跡なき「済」判定の禁止 (DebugView実機未検証分は「未」を正直に維持)
- ヘッダー濃色+白文字 / データ行白・淡色ゼブラ+黒文字 / 折り返し・上下中央揃え・最適列幅
"""

import argparse
import io
import os
import openpyxl
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
from openpyxl.utils import get_column_letter
from google.oauth2.credentials import Credentials
from googleapiclient.discovery import build
from googleapiclient.http import MediaIoBaseUpload

FOLDER_ID = "1fVXlLFa05DVt6AywZkxBlJ0FFvR2_kOC"
FILE_TITLE = "【Portfolio Network】GA4・GTMイベント計測設計書 (portfolio-network.oscarchair.jp)"
TOKEN_PATH = r"C:\Users\user\.gemini\token.json"
LOCAL_XLSX_PATH = os.path.join(os.path.dirname(__file__), "..", "ga4", "portfolio_network_ga4_gtm_spec.xlsx")

# スタイル定義
FONT_FAMILY = "メイリオ"
FONT_TITLE = Font(name=FONT_FAMILY, size=14, bold=True, color="1E3A8A")
FONT_SECTION = Font(name=FONT_FAMILY, size=11, bold=True, color="FFFFFF")
FONT_HEADER = Font(name=FONT_FAMILY, size=10, bold=True, color="FFFFFF")
FONT_CELL = Font(name=FONT_FAMILY, size=9.5, bold=False, color="0F172A")
FONT_CELL_BOLD = Font(name=FONT_FAMILY, size=9.5, bold=True, color="0F172A")

FILL_SECTION = PatternFill(start_color="1E3A8A", end_color="1E3A8A", fill_type="solid")
FILL_HEADER = PatternFill(start_color="1E293B", end_color="1E293B", fill_type="solid")
FILL_ROW_EVEN = PatternFill(start_color="FFFFFF", end_color="FFFFFF", fill_type="solid")
FILL_ROW_ODD = PatternFill(start_color="F8FAFC", end_color="F8FAFC", fill_type="solid")
FILL_BADGE_OK = PatternFill(start_color="DCFCE7", end_color="DCFCE7", fill_type="solid")
FILL_BADGE_PENDING = PatternFill(start_color="FEF9C3", end_color="FEF9C3", fill_type="solid")

THIN_SIDE = Side(border_style="thin", color="CBD5E1")
BORDER_GRID = Border(left=THIN_SIDE, right=THIN_SIDE, top=THIN_SIDE, bottom=THIN_SIDE)

ALIGN_LEFT = Alignment(horizontal="left", vertical="center", wrap_text=True)
ALIGN_CENTER = Alignment(horizontal="center", vertical="center", wrap_text=True)


def style_title(ws, row, text):
    ws.cell(row, 1, text).font = FONT_TITLE
    ws.row_dimensions[row].height = 28


def style_section_bar(ws, row, text, max_col):
    ws.merge_cells(start_row=row, start_column=1, end_row=row, end_column=max_col)
    for col in range(1, max_col + 1):
        c = ws.cell(row, col)
        c.fill = FILL_SECTION
        c.font = FONT_SECTION
        c.alignment = ALIGN_LEFT
    ws.cell(row, 1, text)
    ws.row_dimensions[row].height = 24


def write_table(ws, start_row, headers, rows, center_cols=None, bold_first_col=True):
    center_cols = center_cols or set()
    max_col = len(headers)
    # Header
    for idx, h in enumerate(headers, start=1):
        c = ws.cell(start_row, idx, h)
        c.font = FONT_HEADER
        c.fill = FILL_HEADER
        c.alignment = ALIGN_CENTER
        c.border = BORDER_GRID
    ws.row_dimensions[start_row].height = 26

    # Data rows
    for r_offset, row_vals in enumerate(rows, start=1):
        r_idx = start_row + r_offset
        fill = FILL_ROW_EVEN if r_offset % 2 == 1 else FILL_ROW_ODD
        max_lines = 1
        for c_idx, val in enumerate(row_vals, start=1):
            s_val = "" if val is None else str(val)
            max_lines = max(max_lines, s_val.count("\n") + 1, (len(s_val) // 36) + 1)
            cell = ws.cell(r_idx, c_idx, s_val)
            cell.font = FONT_CELL_BOLD if (bold_first_col and c_idx == 1 and s_val != "") else FONT_CELL
            cell.fill = fill
            if s_val in ("〇", "完了"):
                cell.fill = FILL_BADGE_OK
            elif s_val == "未":
                cell.fill = FILL_BADGE_PENDING
            cell.alignment = ALIGN_CENTER if c_idx in center_cols else ALIGN_LEFT
            cell.border = BORDER_GRID
        ws.row_dimensions[r_idx].height = max(22, min(110, max_lines * 15 + 6))
    return start_row + len(rows) + 2


def set_col_widths(ws, widths):
    for idx, w in enumerate(widths, start=1):
        ws.column_dimensions[get_column_letter(idx)].width = w
    ws.views.sheetView[0].showGridLines = True


def build_workbook(ga4_configured=False, gtm_published=False):
    wb = openpyxl.Workbook()
    ga4_flag = "〇" if ga4_configured else "未"
    impl_state = "完了（GA4登録＆GTM公開済）" if (ga4_configured and gtm_published) else "実装中"

    # =========================================================================
    # 1. 基本情報
    # =========================================================================
    ws1 = wb.active
    ws1.title = "基本情報"
    style_title(ws1, 1, "基本情報（Portfolio Network / portfolio-network.oscarchair.jp）")
    r = write_table(
        ws1, 3,
        ["項目", "内容", "備考"],
        [
            ["ウェブサイト名", "Portfolio Network（ポートフォリオ ネットワーク）", "クリエイターが自身のポートフォリオサイトを登録・公開し、クライアントや採用担当者と繋がる共有・検索プラットフォーム"],
            ["URL", "https://portfolio-network.oscarchair.jp/", "ロリポップ共有サーバー（LiteSpeed / Laravel 11 / PHP 8.4）上で稼働。管理画面（/admin/*）は一般計測対象外"],
            ["ウェブサイトの目的", "「見つかる・伝わる・繋がる」の3つの柱に基づき、①クリエイターの無料会員登録・ポートフォリオ登録・所有者認証公開（供給側KGI）を最大化し、②職種別・キーワード検索および関連コラム経由で訪れた発注者・採用担当者を各クリエイターのポートフォリオサイトへ送客（需要側KGI）する。", "日次自動改善CRON（03:50 Asia/Tokyo）によりGA4・Search Consoleデータを毎日分析し継続改善を実施"],
            ["ウェブサイトのターゲット", "【供給側】UIデザイナー、Webデザイナー、CGクリエイター、イラストレーター、エンジニア、Webディレクター、コピーライター等のクリエイター\n【需要側】Web制作・デザイン・開発パートナーを探す企業担当者、採用担当者、ディレクター", "7職種カテゴリー標準対応（GETクリーンURL /category/{slug} およびサイト内複合検索対応）"],
            ["計測対象範囲", "Webのみ（公開フロント全画面および会員マイページ：TOP・職種別一覧・検索結果・作品詳細・クリエイター詳細・関連コラム・認証画面・マイページ・固定ページ・お問い合わせ）", "アプリなし。管理画面（/admin/*）は計測対象外"],
            ["計測開始日・改定履歴", "2021年12月10日 GA4プロパティ作成 ／ 2026年12月1日 GA4・GTMイベント計測設計書 新規策定・全面刷新", "旧ドメイン（portfolio-network.jp）設定から現ドメイン（portfolio-network.oscarchair.jp）へ正規化、GTM（GTM-MPJ85VB）での全17イベント一元管理へ刷新"],
        ]
    )
    style_section_bar(ws1, r, "関連ツールの連携（標準テンプレート全項目網羅）", 4)
    write_table(
        ws1, r + 1,
        ["項目", "連携有無", "連携設定項目", "内容・アカウントID"],
        [
            ["BigQuery", "×", "プロジェクト番号", "-（未連携。将来的にクリエイター別送客ログの生データ分析が必要となった際に有効化検討）"],
            ["Display & Video 360", "×", "アカウントID", "-（利用なし）"],
            ["Firebase", "×", "プロジェクトID", "-（Web専用プラットフォームのため利用なし）"],
            ["Google Ads", "×", "カスタマーID", "-（未連携・現在はオーガニックSEOおよびSNS集客中心）"],
            ["Google Search Console", "〇（API連携済）", "プロパティURL", "ドメインプロパティ sc-domain:oscarchair.jp にて稼働・API連携済（sitemap.xml 自動送信対応。GA4管理画面のサービス間リンク接続も推奨）"],
            ["Google Tag Manager", "〇", "コンテナID", "GTM-MPJ85VB（Account: 6005511097 / Container: 55947469 ／ 全設定・イベントタグ一元配信）"],
            ["Looker Studio", "〇（設計完備）", "レポート設計", "カスタムディメンション×カスタム指標ペアリング設計済（「既存設定調査・レポート設計」シート参照）"],
            ["Search Ads 360", "×", "アカウントID", "-（利用なし）"],
            ["Google AdSense", "×", "パブリッシャーID", "-（ポートフォリオプラットフォームとしてのUI品質維持のため広告非掲載）"],
            ["Google Optimize", "×", "ステータス", "サービス終了（日次PDCAによる改善検証で代替）"],
            ["Google Surveys", "×", "アカウントID", "-（利用なし）"],
            ["Google Merchant Center", "×", "アカウントID", "-（EC物販なしのため利用なし）"],
        ],
        center_cols={2}
    )
    set_col_widths(ws1, [28, 18, 26, 68])

    # =========================================================================
    # 2. イベント・カスタム定義
    # =========================================================================
    ws2 = wb.create_sheet("イベント・カスタム定義")
    style_title(ws2, 1, "カスタムイベント・カスタム定義（実サイト portfolio-network.oscarchair.jp ソースコード・dataLayer完全準拠版）")

    ev_headers = [
        "イベント名", "説明", "トリガータイプ", "トリガー定義",
        "パラメータ", "値", "説明", "スコープ", "カスタムタイプ",
        "キーイベント", "GA4設定済", "GTMテスト", "GA4テスト"
    ]

    key_event_rows = [
        # 1. cv_signup_complete
        ["cv_signup_complete", "クリエイター会員登録完了（メール登録／Google OAuth新規登録完了時）【供給側 最重要KGI】", "カスタムイベント", "イベント名: cv_signup_complete\n（RegisterController / LoginController 新規ユーザー作成時のセッションフラッシュ dataLayer.push で厳密発火）", "auth_method", "{{DLV - auth_method}}", "会員登録に使用された認証方式（google / email）", "イベント", "カスタムディメンション", "〇", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "cv_signup_count", "1", "クリエイター会員登録完了数", "イベント", "カスタム指標", "〇", ga4_flag, "未", "未"],
        # 2. cv_portfolio_add
        ["cv_portfolio_add", "マイページからの新規ポートフォリオURL追加完了【供給側 作品登録KPI】", "カスタムイベント", "イベント名: cv_portfolio_add\n（MyProfileController@update addPortfolio 完了時の dataLayer.push で発火）", "portfolio_domain", "{{DLV - portfolio_domain}}", "追加されたポートフォリオサイトのホスト名（PII除外）", "イベント", "カスタムディメンション", "〇", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "cv_portfolio_add_count", "1", "新規ポートフォリオURL追加数", "イベント", "カスタム指標", "〇", ga4_flag, "未", "未"],
        # 3. cv_portfolio_verify_success
        ["cv_portfolio_verify_success", "ポートフォリオ所有者認証完了・一般公開化【供給側 公開達成KGI】", "カスタムイベント", "イベント名: cv_portfolio_verify_success\n（PortfolioController@editPortfolio authenticateNow HTTP 200 検証成功時の dataLayer.push で発火）", "portfolio_id", "{{DLV - portfolio_id}}", "公開認証されたポートフォリオID", "イベント", "カスタムディメンション", "〇", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "portfolio_type_name", "{{DLV - portfolio_type_name}}", "公開ポートフォリオの職種カテゴリー名", "イベント", "カスタムディメンション", "〇", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "cv_portfolio_verify_count", "1", "ポートフォリオ所有者認証・公開完了数", "イベント", "カスタム指標", "〇", ga4_flag, "未", "未"],
        # 4. cv_portfolio_outbound_click
        ["cv_portfolio_outbound_click", "ポートフォリオ詳細画面「サイトを訪問する」CTAおよび外部URLクリック【需要側 送客最重要KGI】", "カスタムイベント", "イベント名: cv_portfolio_outbound_click\n（/portfolio/{id} 内 form#clickPortfolio button.visit-site-cta または外部URLリンク押下時の common.js dataLayer.push）", "portfolio_id", "{{DLV - portfolio_id}}", "訪問クリックされたポートフォリオID", "イベント", "カスタムディメンション", "〇", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "portfolio_title", "{{DLV - portfolio_title}}", "訪問クリックされたポートフォリオタイトル", "イベント", "カスタムディメンション", "〇", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "portfolio_type_name", "{{DLV - portfolio_type_name}}", "訪問クリックされた作品の職種カテゴリー名", "イベント", "カスタムディメンション", "〇", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "outbound_url", "{{DLV - outbound_url}}", "送客先の外部ポートフォリオURL", "イベント", "カスタムディメンション", "〇", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "cv_outbound_click_count", "1", "外部ポートフォリオサイト送客クリック数", "イベント", "カスタム指標", "〇", ga4_flag, "未", "未"],
        # 5. cv_contact_complete
        ["cv_contact_complete", "お問い合わせフォーム送信完了（/contact/result 到達時）【運営・提携窓口KPI】", "カスタムイベント", "イベント名: cv_contact_complete\n（/contact/result サンクス画面表示時の dataLayer.push ※氏名・メール・本文等のPIIは一切取得しない）", "cta_location", "{{Page Path}}", "完了画面ページパス（/contact/result）", "イベント", "カスタムディメンション", "〇", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "cv_contact_count", "1", "お問い合わせ送信完了数", "イベント", "カスタム指標", "〇", ga4_flag, "未", "未"],
    ]

    style_section_bar(ws2, 3, "1. KPI対象イベント（キーイベント一覧：全5種 ※一般イベントと完全分離管理）", len(ev_headers))
    next_r = write_table(ws2, 4, ev_headers, key_event_rows, center_cols={8, 9, 10, 11, 12, 13})

    general_event_rows = [
        # 1. hero_cta_click
        ["hero_cta_click", "TOPヒーローCTA・空状態CTA・下部登録CTA・コラム内CTAボタンクリック", "カスタムイベント", "イベント名: hero_cta_click\n（対象DOM: .btn-hero-cta, .btn-hero-sub, .OSCSS-section-cta a, .empty-state-card a, [data-track-cta]）", "cta_button_text", "{{DLV - cta_button_text}}", "押下されたCTAボタンのテキスト", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "cta_destination_url", "{{DLV - cta_destination_url}}", "CTAボタンの遷移先URL", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "cta_location", "{{Page Path}}", "CTAが押下されたページパス", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "cta_click_count", "1", "主要CTAボタンクリック数", "イベント", "カスタム指標", "×", ga4_flag, "未", "未"],
        # 2. category_filter_click
        ["category_filter_click", "職種カテゴリーピル（UIデザイナー・Webデザイナー等）クリック", "カスタムイベント", "イベント名: category_filter_click\n（対象DOM: a.category-pill-btn および職種別リンク）", "portfolio_type_name", "{{DLV - portfolio_type_name}}", "選択された職種カテゴリー名", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "cta_location", "{{Page Path}}", "クリック発生ページパス", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "category_filter_click_count", "1", "職種カテゴリー選択クリック数", "イベント", "カスタム指標", "×", ga4_flag, "未", "未"],
        # 3. site_search_submit
        ["site_search_submit", "サイト内キーワード・職種検索の実行および検索結果表示（0件ヒット需要分析含む）", "カスタムイベント", "イベント名: site_search_submit\n（検索結果画面 /search・/category/* 表示時および検索フォーム送信時の dataLayer.push）", "search_keyword", "{{DLV - search_keyword}}", "入力された検索キーワード（未入力時は (all)）", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "portfolio_type_name", "{{DLV - portfolio_type_name}}", "絞り込み指定された職種名（未指定時は すべての職種）", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "search_results_count", "{{DLV - search_results_count}}", "該当した検索ヒット件数（0件キーワード特定用）", "イベント", "カスタム指標", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "site_search_count", "1", "サイト内検索実行回数", "イベント", "カスタム指標", "×", ga4_flag, "未", "未"],
        # 4. portfolio_card_click
        ["portfolio_card_click", "一覧内のポートフォリオカードクリック（TOP新着・検索結果・プロフィール一覧）", "カスタムイベント", "イベント名: portfolio_card_click\n（対象DOM: a.OSCSS-portfolio-card-link, a.search-card, .recent-portfolios-grid a.portfolio-card）", "card_list_section", "{{DLV - card_list_section}}", "カード掲載セクション（top_latest / search_results / creator_profile）", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "portfolio_id", "{{DLV - portfolio_id}}", "クリックされたポートフォリオID", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "portfolio_title", "{{DLV - portfolio_title}}", "クリックされたポートフォリオタイトル", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "portfolio_type_name", "{{DLV - portfolio_type_name}}", "クリックされた作品の職種名", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "portfolio_card_click_count", "1", "ポートフォリオカードクリック数", "イベント", "カスタム指標", "×", ga4_flag, "未", "未"],
        # 5. creator_profile_click
        ["creator_profile_click", "作品詳細ページからクリエイタープロフィール（/profile/{id}）への回遊クリック", "カスタムイベント", "イベント名: creator_profile_click\n（対象DOM: a.portfolio-author-box）", "creator_id", "{{DLV - creator_id}}", "遷移先クリエイターのユーザーID", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "portfolio_id", "{{DLV - portfolio_id}}", "遷移元ポートフォリオID", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "creator_profile_click_count", "1", "クリエイタープロフィール回遊クリック数", "イベント", "カスタム指標", "×", ga4_flag, "未", "未"],
        # 6. social_share_click
        ["social_share_click", "作品詳細ページ等のSNSシェアボタン（Xポスト等）クリック", "カスタムイベント", "イベント名: social_share_click\n（対象DOM: .portfolio-share-bar a）", "share_platform", "{{DLV - share_platform}}", "シェア先SNS媒体（x_twitter / facebook）", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "portfolio_id", "{{DLV - portfolio_id}}", "シェア対象のポートフォリオID", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "social_share_click_count", "1", "SNSシェアボタンクリック数", "イベント", "カスタム指標", "×", ga4_flag, "未", "未"],
        # 7. auth_method_click
        ["auth_method_click", "ログイン・会員登録画面での認証手段押下（Google OAuth vs メール認証開始）", "カスタムイベント", "イベント名: auth_method_click\n（対象DOM: a.btn-google, form#email-login-form, .auth-card form[action$=\"/register\"]）", "auth_method", "{{DLV - auth_method}}", "選択された認証方式（google / email）", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "auth_action_type", "{{DLV - auth_action_type}}", "認証アクション種別（login / register）", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "auth_attempt_count", "1", "ログイン・会員登録試行回数", "イベント", "カスタム指標", "×", ga4_flag, "未", "未"],
        # 8. portfolio_verify_attempt
        ["portfolio_verify_attempt", "マイページ編集画面での所有者認証ファイルDL・認証失敗ログ（登録離脱ボトルネック検知）", "カスタムイベント", "イベント名: portfolio_verify_attempt\n（#PortfolioModForm_downloadAuthentication 押下および authenticateNow 失敗時の dataLayer.push）", "verify_step", "{{DLV - verify_step}}", "認証操作ステップ（download_file / verify_now_submit / verify_failed）", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "portfolio_id", "{{DLV - portfolio_id}}", "対象ポートフォリオID", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "verify_attempt_count", "1", "所有者認証ステップ操作回数", "イベント", "カスタム指標", "×", ga4_flag, "未", "未"],
        # 9. header_nav_click
        ["header_nav_click", "ヘッダーロゴ・グローバルナビ・検索アイコン・SPハンバーガーメニュークリック", "カスタムイベント", "イベント名: header_nav_click\n（対象DOM: #header a.OSCSS-brand, #header .OSCSS-nav a, #header .hamburger）", "nav_item_text", "{{DLV - nav_item_text}}", "クリックされたヘッダー項目名（ロゴ / 検索 / ログイン / 会員登録 / マイページ / ハンバーガー）", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "cta_location", "{{Page Path}}", "クリック発生ページパス", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "header_nav_click_count", "1", "ヘッダーナビクリック数", "イベント", "カスタム指標", "×", ga4_flag, "未", "未"],
        # 10. footer_nav_click
        ["footer_nav_click", "フッターリンク（ガイド・運営・規約等）および親サイト OSCARCHAIR.JP リンククリック", "カスタムイベント", "イベント名: footer_nav_click\n（対象DOM: footer a）", "nav_item_text", "{{DLV - nav_item_text}}", "クリックされたフッター項目名", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "outbound_url", "{{DLV - outbound_url}}", "遷移先URL（oscarchair.jp 親サイト送客含む）", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "footer_nav_click_count", "1", "フッターリンククリック数", "イベント", "カスタム指標", "×", ga4_flag, "未", "未"],
        # 11. guide_accordion_open
        ["guide_accordion_open", "ご利用ガイド（/guide）のアコーディオン項目展開クリック", "カスタムイベント", "イベント名: guide_accordion_open\n（対象DOM: .guide-accordion-item label）", "guide_topic_title", "{{DLV - guide_topic_title}}", "展開されたガイド見出し名（1. 会員登録の方法 等）", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "guide_open_count", "1", "ご利用ガイド項目展開数", "イベント", "カスタム指標", "×", ga4_flag, "未", "未"],
        # 12. column_article_complete_read
        ["column_article_complete_read", "関連コラム・ポートフォリオノウハウ記事（/columns/*）の末尾到達読了【SEOコンテンツ評価用】", "カスタムイベント", "イベント名: column_article_complete_read\n（/columns/* 内の末尾 .column-article-end が1秒以上画面内50%表示された際に IntersectionObserver で発火）", "article_slug", "{{DLV - article_slug}}", "読了されたコラム記事のスラッグ", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "article_category", "{{DLV - article_category}}", "コラム記事のテーマ分類", "イベント", "カスタムディメンション", "×", ga4_flag, "未", "未"],
        ["", "", "（上記と同トリガー）", "（上記と同条件）", "article_complete_count", "1", "コラム記事読了到達数", "イベント", "カスタム指標", "×", ga4_flag, "未", "未"],
        # User Property
        ["（全ページ共通初期設定）", "GA4 Configuration Tag ユーザープロパティ付与（ログイン状態セグメント分析用）", "初期化 - All Pages", "全ページ初期 dataLayer 出力の user_login_state を Google Tag ユーザープロパティとして送信", "user_login_state", "{{DLV - user_login_state}}", "訪問ユーザーのログイン状態（logged_in / guest）", "ユーザー", "カスタムディメンション", "×", ga4_flag, "未", "未"],
    ]

    style_section_bar(ws2, next_r, "2. KPI対象外イベント（一般イベント・検索/回遊/登録ファネル行動ログ：全12種＋ユーザー属性1種）", len(ev_headers))
    write_table(ws2, next_r + 1, ev_headers, general_event_rows, center_cols={8, 9, 10, 11, 12, 13})
    set_col_widths(ws2, [26, 36, 18, 42, 26, 24, 34, 11, 18, 11, 11, 11, 11])

    # =========================================================================
    # 3. 基本項目
    # =========================================================================
    ws3 = wb.create_sheet("基本項目")
    style_title(ws3, 1, "GA4 プロパティ基本設定項目")
    write_table(
        ws3, 3,
        ["項目", "設定内容", "備考・根拠"],
        [
            ["データ取得範囲", "Webサイト：1件（Portfolio Network 本番環境）", "https://portfolio-network.oscarchair.jp/"],
            ["データ取得制限", "運営・開発IP除外、管理画面（/admin/*）非計測、フォームPII（メール・氏名・本文）完全遮断", "「データ取得制限」シート参照"],
            ["データ保持期間", "14ヶ月", "初期値2ヶ月から最大14ヶ月（FOURTEEN_MONTHS）へGA4 Admin APIにて設定統一"],
            ["基本属性設定", "業種：インターネット・通信 / クリエイタープラットフォーム、タイムゾーン：日本（Asia/Tokyo GMT+09:00）、通貨：日本円（JPY ¥）", "プロパティ表示名を旧 portfolio-network.jp から portfolio-network.oscarchair.jp へ更新済"],
            ["ユーザー判別方法", "ブレンディング（デバイスID・Googleシグナル）", "メールアドレスや氏名等の個人識別情報（PII）は一切送信しない"],
            ["指標定義設定", "セッションタイムアウト：30分、エンゲージメントセッション：10秒", "GA4標準推奨設定"],
        ]
    )
    set_col_widths(ws3, [26, 54, 62])

    # =========================================================================
    # 4. アカウント構成
    # =========================================================================
    ws4 = wb.create_sheet("アカウント構成")
    style_title(ws4, 1, "GA4・GTM・Search Console アカウント構成")
    write_table(
        ws4, 3,
        ["種別", "アカウント", "プロパティ / コンテナ", "ストリーム / 測定ID・備考"],
        [
            ["Google Analytics 4", "portfolio-network（accounts/214928503）", "portfolio-network.oscarchair.jp（properties/296400712）", "ポートフォリオネットワーク（Stream ID: 3095649760 / 測定ID: G-DEMR1QEM1M / URL: https://portfolio-network.oscarchair.jp）"],
            ["Google Tag Manager", "OSCARCHAIR / Portfolio Network（accounts/6005511097）", "portfolio-network.oscarchair.jp（containers/55947469 / GTM-MPJ85VB）", "layouts/app.blade.php にて全公開フロントページへ設置・一元配信"],
            ["Google Search Console", "OSCARCHAIR.JP ドメイン管理", "sc-domain:oscarchair.jp", "サービスアカウントAPI連携済・サイトマップ https://portfolio-network.oscarchair.jp/sitemap.xml 登録"],
        ]
    )
    set_col_widths(ws4, [24, 36, 42, 58])

    # =========================================================================
    # 5. データ取得範囲
    # =========================================================================
    ws5 = wb.create_sheet("データ取得範囲")
    style_title(ws5, 1, "データ取得範囲")
    write_table(
        ws5, 3,
        ["分類", "対象URL", "内容", "データストリーム測定ID"],
        [
            ["本番Webプラットフォーム", "https://portfolio-network.oscarchair.jp/", "TOP・職種別一覧（/category/*）・検索結果（/search）・ポートフォリオ詳細（/portfolio/*）・クリエイター詳細（/profile/*）・関連コラム（/columns/*）・認証・マイページ・固定ページ", "G-DEMR1QEM1M"],
            ["ローカル開発環境（Docker）", "http://localhost:8080/", "Docker開発・テスト環境（※GTM側の発火ホストまたは検証フィルタで本番データへのノイズ混入を防止）", "本番集計対象外"],
        ]
    )
    set_col_widths(ws5, [28, 38, 64, 24])

    # =========================================================================
    # 6. データ取得制限
    # =========================================================================
    ws6 = wb.create_sheet("データ取得制限")
    style_title(ws6, 1, "データ取得制限・プライバシー保護不変条件")
    write_table(
        ws6, 3,
        ["分類", "項目", "設定内容", "補足・セキュリティ不変条件"],
        [
            ["計測除外", "管理画面パス", "/admin/* 配下は一般フロントレイアウト（layouts/app.blade.php）非使用のためGTM非設置", "運営管理操作によるPV・イベント混入を100%遮断"],
            ["計測除外", "日次自動改善ヘルスチェック通信", "curl.exe 等によるサーバー死活監視・疎通確認（JavaScript非実行）はGTMが発火しないため自然に除外", "毎朝03:50の自動改善CRONによるPV水増しゼロを保証"],
            ["PII完全遮断", "会員登録・ログイン・お問い合わせ入力値", "メールアドレス（#email / #formInputEmail）、氏名（#formInputName / #UserName）、お問い合わせ本文（#formInputMessage）は dataLayer へ一切出力しない", "Google アナリティクス利用規約およびプライバシーポリシーの厳格遵守"],
            ["PII完全遮断", "マイページ非公開URL保護", "新規追加時の未認証ポートフォリオはドメイン名（host）のみを cv_portfolio_add で送信し、トークン文字列（first_token / second_token）は一切送信しない", "所有者認証トークンの漏洩防止"],
        ]
    )
    set_col_widths(ws6, [20, 32, 54, 48])

    # =========================================================================
    # 7. 参照元除外設定
    # =========================================================================
    ws7 = wb.create_sheet("参照元除外設定")
    style_title(ws7, 1, "参照元除外設定（セッション分断防止）")
    write_table(
        ws7, 3,
        ["項目", "除外ドメイン設定値", "補足・目的"],
        [
            ["自己参照除外（自社サブドメイン）", "portfolio-network.oscarchair.jp", "同一サイト内遷移やHTTP→HTTPSリダイレクト時の自己参照（Self-Referral）発生を防止"],
            ["Google OAuth 認証戻り除外", "accounts.google.com", "/login/google から Google 認証画面へ遷移し /login/google/callback へ戻った際、本来の流入元（Organic Search や SNS）が accounts.google.com に上書きされないよう除外推奨"],
            ["メインサイト（親ドメイン）の扱い", "oscarchair.jp（※除外しない）", "親サイト「OSCARCHAIR.JP（AIノート等）」からの内部送客・リファラル流入効果を正確に評価するため、参照元除外には含めない"],
        ]
    )
    set_col_widths(ws7, [32, 34, 72])

    # =========================================================================
    # 8. ページグルーピング
    # =========================================================================
    ws8 = wb.create_sheet("ページグルーピング")
    style_title(ws8, 1, "ページグルーピング（content_group 設計）")
    write_table(
        ws8, 3,
        ["分類（content_group）", "URLパターン・ルート条件", "対象画面・主要コンテンツ"],
        [
            ["top", "/（welcome ルート）", "トップページ（FVヒーロー検索・職種ピル一覧・新着の才能カード・3つの柱紹介・下部会員登録CTA）"],
            ["search_category", "/search, /category/*（search / categoryPortfolio ルート）", "職種別ランディングページ（UIデザイナー・Webデザイナー等7職種）およびキーワード絞り込み検索結果一覧"],
            ["portfolio_detail", "/portfolio/{id}（viewPortfolio / clickPortfolio ルート）", "ポートフォリオ詳細画面（作品プレビュー・Views/Clicks実績・「サイトを訪問する」外部送客CTA・クリエイター導線・SNSシェア）"],
            ["creator_profile", "/profile/{id}（viewProfile ルート）", "クリエイター公開プロフィール・登録公開作品一覧画面"],
            ["columns", "/columns, /columns/{slug}（関連コラム・ナレッジ記事）", "ポートフォリオ制作ノウハウ・職種別参考ガイド等のSEO集客コラム一覧および記事詳細（※ブランド一貫デザイン準拠）"],
            ["auth", "/login, /register, /password/*, /email/verify*", "会員登録・ログイン・Google OAuth・メール認証・パスワード再設定画面"],
            ["member_dashboard", "/myprofile, /portfolio/mod/{id}, /revoke_request", "ログイン後マイページ（プロフィール編集・新規ポートフォリオURL追加・所有者認証・公開ON/OFF切替）"],
            ["contact", "/contact, /contact/result", "お問い合わせ入力画面および送信完了サンクス画面"],
            ["guide_static", "/guide, /company, /terms, /privacypolicy", "ご利用ガイド（アコーディオン解説）・運営情報・利用規約・プライバシーポリシー"],
        ]
    )
    set_col_widths(ws8, [24, 42, 72])

    # =========================================================================
    # 9. オーディエンス設定
    # =========================================================================
    ws9 = wb.create_sheet("オーディエンス設定")
    style_title(ws9, 1, "GA4 推奨オーディエンス設定")
    write_table(
        ws9, 3,
        ["オーディエンス名", "オーディエンストリガー・条件", "有効期間", "活用目的・日次PDCAでの分析視点"],
        [
            ["会員登録完了クリエイター", "cv_signup_complete イベント発生", "90日", "新規登録クリエイター層。その後の cv_portfolio_add（作品追加）および cv_portfolio_verify_success（公開完了）への到達率を追跡"],
            ["作品追加済み・未認証離脱層（最重要改善対象）", "cv_portfolio_add 発生 かつ cv_portfolio_verify_success 未発生", "30日", "URL登録までは進んだが所有者認証で詰まって離脱したクリエイター層。認証UI簡略化の効果測定に使用"],
            ["公開達成アクティブクリエイター", "cv_portfolio_verify_success イベント発生", "180日", "実際にポートフォリオを公開完了したコアクリエイター層"],
            ["外部ポートフォリオ訪問クライアント層", "cv_portfolio_outbound_click イベント発生", "30日", "掲載クリエイターの外部サイトを実際に訪問した高関心クライアント・採用担当者セグメント"],
            ["職種・キーワード検索利用ユーザー", "site_search_submit または category_filter_click 発生", "30日", "具体的な職種やスキルでクリエイターを探している能動探索層"],
            ["コラム精読→サービス回遊層", "column_article_complete_read 発生", "30日", "SEOコラム記事を読了し、プラットフォーム本体へ回遊・登録するオーガニック見込み層"],
        ],
        center_cols={3}
    )
    set_col_widths(ws9, [34, 44, 14, 56])

    # =========================================================================
    # 10. 既存設定調査・レポート設計
    # =========================================================================
    ws10 = wb.create_sheet("既存設定調査・レポート設計")
    style_title(ws10, 1, "既存トラッキング・SEO実機調査 ＆ To-Be移行マッピング・Looker Studioレポート設計")

    style_section_bar(ws10, 3, "1. 既存GA4・GTM・実サイト調査で判明した課題 ＆ 新設計書（To-Be）改善マッピング", 6)
    r10 = write_table(
        ws10, 4,
        ["調査対象・領域", "現状の設定・実装内容 (As-Is)", "実機・API調査で判明した課題・リスク", "新設計書（To-Be）での対応イベント・設定マッピング", "対応優先度", "設定状態"],
        [
            ["GA4プロパティ・データストリームURL\n（properties/296400712）", "プロパティ表示名およびデータストリーム defaultUri が旧 https://portfolio-network.jp のまま放置。保持期間も初期値のまま", "現本番ドメイン portfolio-network.oscarchair.jp と管理情報が乖離し、保持期間2ヶ月で過去比較データが消滅する", "・GA4 Admin APIで表示名・defaultUriを https://portfolio-network.oscarchair.jp へ更新\n・データ保持期間を14ヶ月（FOURTEEN_MONTHS）へ拡張", "最優先（高）", impl_state],
            ["GA4カスタム定義・キーイベント", "カスタムディメンション 0件、カスタム指標 0件。キーイベントはEC用の purchase 1件のみ。GTMも基本PVタグ1個のみ", "会員登録・ポートフォリオ追加・所有者認証での離脱・外部サイト送客クリック・検索ワードが一切可視化できない", "・不要な purchase キーイベントを解除\n・キーイベント5種＋一般イベント12種＋カスタムディメンション20種＋カスタム指標18種をGA4/GTM APIで一括実装", "最優先（高）", impl_state],
            ["TOPページの職種選択フォーム\n（welcome.blade.php）", "「職種から探す」ピルボタンが <form method=\"post\"> で実装されており、さらに一覧バッジに職種名ではなく数値（0, 1）が出力されるバグあり", "Googlebotが職種別一覧を一切クロールできずインデックス0件。UI上も数値表示バグと click 計測欠落が発生", "・GETクリーンURL /category/{slug} へ刷新しインデックス解放\n・バッジ表示バグ修正＋category_filter_click イベント計測を実装", "最優先（高）", impl_state],
            ["全ページのメタタグ・sitemap.xml\n（Search Console連携）", "ほぼ全ページの <title> が PortfolioNetwork 固定。/sitemap.xml が404エラーで GSC へサイトマップ未送信", "直近90日の自然検索流入がわずか1セッション（クリック0件）に低迷", "・全コントローラーに動的 Title / Description / OGP / JSON-LD を実装\n・/sitemap.xml 正規化＆GSC APIでサイトマップ送信", "最優先（高）", impl_state],
            ["存在しないJS読み込みによる404\n（search.blade.php / contact）", "public/js/search.js および public/js/contact.js が存在しないのにテンプレート側で script 読込記述あり", "検索画面・お問い合わせ画面のたびにHTTP 404エラーが発生しコンソールエラー・クロール品質低下を招く", "・不要な404 scriptタグを除去し、共通計測・UI制御は public/js/common.js に統合（キャッシュも filemtime 化）", "中", impl_state],
        ],
        center_cols={5, 6}
    )

    style_section_bar(ws10, r10, "2. Looker Studio カスタムレポート設計マトリクス（ディメンション×指標 完全ペアリング表）", 6)
    write_table(
        ws10, r10 + 1,
        ["レポート名", "グラフ種別", "ディメンション", "指標（計算フィールド含む）", "フィルタ条件・分析目的", "区分"],
        [
            ["基本①：クリエイター獲得ファネル集計表", "通常の表", "auth_method, auth_action_type", "auth_attempt_count, cv_signup_count, 登録完了率（SUM(cv_signup_count)/SUM(auth_attempt_count)）", "Google認証 vs メール認証の利用比率と会員登録完了率を比較", "基本レポート"],
            ["基本②：作品追加＆所有者認証ボトルネック診断表", "通常の表", "portfolio_domain, verify_step", "cv_portfolio_add_count, verify_attempt_count, cv_portfolio_verify_count", "URL追加後に認証ステップ（ファイルDL・認証失敗）で離脱していないか監視", "基本レポート"],
            ["基本③：ポートフォリオ別・職種別 送客ランキング表", "通常の表", "portfolio_id, portfolio_title, portfolio_type_name, outbound_url", "portfolio_card_click_count, cv_outbound_click_count, 送客率（SUM(cv_outbound_click_count)/SUM(portfolio_card_click_count)）", "どの職種・作品がクライアントから最も閲覧・外部サイト訪問されているか評価", "基本レポート"],
            ["基本④：職種人気度＆サイト内検索キーワード需要表", "通常の表", "portfolio_type_name, search_keyword", "category_filter_click_count, site_search_count, search_results_count", "需要が高いのに登録作品数が0件・不足しているキーワードや職種を特定しコンテンツ拡充へ直結", "基本レポート"],
            ["基本⑤：主要CTAボタン誘導効率表", "通常の表", "cta_location, cta_button_text, cta_destination_url", "cta_click_count, アクティブ ユーザー数", "TOPヒーロー・下部CTA・コラム内CTAのどれが会員登録へ誘導できているか比較", "基本レポート"],
            ["基本⑥：ナビ・ガイド・SNSシェア・コラム読了一覧表", "通常の表", "nav_item_text, guide_topic_title, share_platform, article_slug", "header_nav_click_count, footer_nav_click_count, guide_open_count, social_share_click_count, article_complete_count, cv_contact_count", "ガイドの疑問箇所特定、SNS拡散状況、SEOコラムの読了率を一括モニタリング", "基本レポート"],
            ["応用①：画面分類（content_group）別 集客×回遊×CV横並び表", "通常の表", "コンテンツ グループ, user_login_state", "セッション, アクティブ ユーザー数, cta_click_count, portfolio_card_click_count, cv_signup_count, cv_outbound_click_count", "TOP・職種LP・作品詳細・SEOコラムそれぞれの集客力とCV貢献度を横並び評価", "応用レポート"],
            ["応用②：ランディングページ別 オーガニック集客×転換マトリクス", "通常の表", "ランディング ページ + クエリ文字列", "セッション, site_search_count, cv_signup_count, 会員登録率（SUM(cv_signup_count)/SUM(セッション)）, cv_outbound_click_count", "検索流入ページごとの直帰・検索回遊・登録CVRを日次PDCAで診断し改善対象ページを決定", "応用レポート"],
        ],
        center_cols={2, 6}
    )
    set_col_widths(ws10, [32, 16, 36, 44, 48, 18])

    return wb


def upload_to_shared_drive(local_path):
    creds = Credentials.from_authorized_user_file(TOKEN_PATH)
    drive = build("drive", "v3", credentials=creds)

    q = f"'{FOLDER_ID}' in parents and name = '{FILE_TITLE}' and trashed = false"
    existing = drive.files().list(
        q=q, supportsAllDrives=True, includeItemsFromAllDrives=True, fields="files(id,name,webViewLink)"
    ).execute().get("files", [])

    with open(local_path, "rb") as f:
        media = MediaIoBaseUpload(
            io.BytesIO(f.read()),
            mimetype="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
            resumable=False,
        )

    if existing:
        file_id = existing[0]["id"]
        updated = drive.files().update(
            fileId=file_id,
            media_body=media,
            supportsAllDrives=True,
            fields="id,name,webViewLink",
        ).execute()
        print(f"UPDATED Spreadsheet: {updated['name']} | ID={updated['id']} | URL={updated.get('webViewLink')}")
        return updated
    else:
        body = {
            "name": FILE_TITLE,
            "mimeType": "application/vnd.google-apps.spreadsheet",
            "parents": [FOLDER_ID],
        }
        created = drive.files().create(
            body=body,
            media_body=media,
            supportsAllDrives=True,
            fields="id,name,webViewLink",
        ).execute()
        print(f"CREATED Spreadsheet: {created['name']} | ID={created['id']} | URL={created.get('webViewLink')}")
        return created


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--ga4-configured", action="store_true", help="Mark GA4 custom definitions as configured")
    parser.add_argument("--gtm-published", action="store_true", help="Mark GTM container as published")
    args = parser.parse_args()

    os.makedirs(os.path.dirname(os.path.abspath(LOCAL_XLSX_PATH)), exist_ok=True)
    wb = build_workbook(ga4_configured=args.ga4_configured, gtm_published=args.gtm_published)
    wb.save(LOCAL_XLSX_PATH)
    print(f"Saved local workbook: {os.path.abspath(LOCAL_XLSX_PATH)}")
    upload_to_shared_drive(LOCAL_XLSX_PATH)


if __name__ == "__main__":
    main()
