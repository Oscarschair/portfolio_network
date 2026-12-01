# -*- coding: utf-8 -*-
"""
Portfolio Network - GA4 Admin API (properties/296400712) 自動設定スクリプト
- プロパティ表示名 & ストリームURLを portfolio-network.oscarchair.jp へ更新
- データ保持期間を 14ヶ月 (FOURTEEN_MONTHS) に更新
- 不要な初期キーイベント purchase を削除し、5種のキーイベントを登録
- カスタムディメンション(20種) & カスタム指標(18種)を一括登録し JSON エクスポート
"""

import json
import os
from google.oauth2.credentials import Credentials
from googleapiclient.discovery import build
from googleapiclient.errors import HttpError

TOKEN_GA4_EDIT = r"C:\Users\user\.gemini\token_analytics_edit.json"
PROPERTY_NAME = "properties/296400712"
STREAM_NAME = "properties/296400712/dataStreams/3095649760"
GA4_DIR = os.path.join(os.path.dirname(__file__), "..", "ga4")


def main():
    creds = Credentials.from_authorized_user_file(TOKEN_GA4_EDIT)
    admin = build("analyticsadmin", "v1beta", credentials=creds)

    # 1. プロパティ表示名の更新
    prop_updated = admin.properties().patch(
        name=PROPERTY_NAME,
        updateMask="displayName,currencyCode,timeZone",
        body={
            "displayName": "portfolio-network.oscarchair.jp",
            "currencyCode": "JPY",
            "timeZone": "Asia/Tokyo",
        },
    ).execute()
    print("Updated Property:", prop_updated.get("displayName"))

    # 2. データストリーム defaultUri の更新
    stream_updated = admin.properties().dataStreams().patch(
        name=STREAM_NAME,
        updateMask="displayName,webStreamData.defaultUri",
        body={
            "displayName": "Portfolio Network (portfolio-network.oscarchair.jp)",
            "webStreamData": {"defaultUri": "https://portfolio-network.oscarchair.jp"},
        },
    ).execute()
    print("Updated Stream URI:", stream_updated.get("webStreamData", {}).get("defaultUri"))

    # 3. データ保持期間を 14ヶ月 (FOURTEEN_MONTHS) へ更新
    try:
        dr = admin.properties().updateDataRetentionSettings(
            name=f"{PROPERTY_NAME}/dataRetentionSettings",
            updateMask="eventDataRetention,resetUserDataOnNewActivity",
            body={
                "eventDataRetention": "FOURTEEN_MONTHS",
                "resetUserDataOnNewActivity": True,
            },
        ).execute()
        print("Updated Data Retention:", dr.get("eventDataRetention"))
    except HttpError as e:
        print("Data Retention note:", e)

    # 4. キーイベントの整備 (不要な purchase を解除し 5種のKGI/KPIを登録)
    existing_ke = {
        ke["eventName"]: ke
        for ke in admin.properties().keyEvents().list(parent=PROPERTY_NAME).execute().get("keyEvents", [])
    }
    if "purchase" in existing_ke:
        try:
            admin.properties().keyEvents().delete(name=existing_ke["purchase"]["name"]).execute()
            print("Removed unused default keyEvent: purchase")
        except HttpError as e:
            print("Note on removing purchase keyEvent:", e)

    target_key_events = [
        "cv_signup_complete",
        "cv_portfolio_add",
        "cv_portfolio_verify_success",
        "cv_portfolio_outbound_click",
        "cv_contact_complete",
    ]
    for ev in target_key_events:
        if ev not in existing_ke:
            admin.properties().keyEvents().create(
                parent=PROPERTY_NAME,
                body={"eventName": ev, "countingMethod": "ONCE_PER_EVENT"},
            ).execute()
            print(f"Created Key Event: {ev}")
        else:
            print(f"Key Event already exists: {ev}")

    # 5. カスタムディメンション登録 (User: 1, Event: 19 = 計20種)
    existing_dims = {
        d["parameterName"]: d
        for d in admin.properties().customDimensions().list(parent=PROPERTY_NAME).execute().get("customDimensions", [])
    }

    dimensions_spec = [
        # (parameterName, displayName, description, scope)
        ("user_login_state", "ユーザーログイン状態", "訪問ユーザーのログイン状態 (logged_in / guest)", "USER"),
        ("auth_method", "認証方式", "会員登録・ログインに使用された認証方式 (google / email)", "EVENT"),
        ("auth_action_type", "認証アクション種別", "認証画面の種別 (login / register)", "EVENT"),
        ("portfolio_id", "ポートフォリオID", "対象の登録ポートフォリオID", "EVENT"),
        ("portfolio_title", "ポートフォリオタイトル", "対象の登録ポートフォリオ名", "EVENT"),
        ("portfolio_type_name", "職種カテゴリー名", "クリエイターの職種カテゴリー名 (UIデザイナー・Webデザイナー等)", "EVENT"),
        ("portfolio_domain", "登録サイトドメイン", "新規追加されたポートフォリオサイトのホスト名", "EVENT"),
        ("creator_id", "クリエイターID", "対象クリエイターのユーザーID", "EVENT"),
        ("outbound_url", "外部遷移先URL", "外部ポートフォリオサイトまたは外部リンクURL", "EVENT"),
        ("cta_button_text", "CTAボタン文言", "クリックされた主要CTAボタンのテキスト", "EVENT"),
        ("cta_destination_url", "CTA遷移先URL", "クリックされた主要CTAボタンのリンク先URL", "EVENT"),
        ("cta_location", "発生ページパス", "イベントが発生したページのURLパス", "EVENT"),
        ("card_list_section", "カード掲載枠", "ポートフォリオカードの掲載エリア (top_latest / search_results / creator_profile)", "EVENT"),
        ("search_keyword", "サイト内検索キーワード", "サイト内検索で入力された検索ワード", "EVENT"),
        ("share_platform", "SNSシェア媒体", "シェアボタンのSNS種別 (x_twitter / facebook)", "EVENT"),
        ("verify_step", "所有者認証ステップ", "所有者認証の操作・結果種別 (download_file / verify_failed)", "EVENT"),
        ("nav_item_text", "ナビゲーション項目名", "クリックされたヘッダー・フッターの項目名", "EVENT"),
        ("guide_topic_title", "ガイド展開項目名", "ご利用ガイドで展開されたアコーディオン見出し名", "EVENT"),
        ("article_slug", "コラム記事スラッグ", "関連コラム・ブログ記事のURLスラッグ", "EVENT"),
        ("article_category", "コラム記事カテゴリー", "関連コラム・ブログ記事のカテゴリー名", "EVENT"),
    ]

    for param, disp, desc, scope in dimensions_spec:
        if param not in existing_dims:
            admin.properties().customDimensions().create(
                parent=PROPERTY_NAME,
                body={
                    "parameterName": param,
                    "displayName": disp,
                    "description": desc,
                    "scope": scope,
                },
            ).execute()
            print(f"Created Custom Dimension [{scope}]: {param} ({disp})")
        else:
            print(f"Custom Dimension exists: {param}")

    # 6. カスタム指標登録 (Event: 18種)
    existing_metrics = {
        m["parameterName"]: m
        for m in admin.properties().customMetrics().list(parent=PROPERTY_NAME).execute().get("customMetrics", [])
    }

    metrics_spec = [
        ("cv_signup_count", "会員登録完了数", "クリエイター会員登録完了イベント数"),
        ("cv_portfolio_add_count", "ポートフォリオ追加数", "マイページからの新規ポートフォリオURL追加数"),
        ("cv_portfolio_verify_count", "所有者認証公開数", "所有者認証完了・一般公開化数"),
        ("cv_outbound_click_count", "外部サイト送客クリック数", "ポートフォリオ詳細からの外部サイト訪問クリック数"),
        ("cv_contact_count", "お問い合わせ完了数", "お問い合わせフォーム送信完了数"),
        ("cta_click_count", "主要CTAクリック数", "ヒーロー・バナー・空状態CTAのクリック数"),
        ("category_filter_click_count", "職種カテゴリー選択数", "職種カテゴリーピルのクリック数"),
        ("site_search_count", "サイト内検索回数", "サイト内検索の実行回数"),
        ("search_results_count", "サイト内検索ヒット件数", "検索実行時にヒットしたポートフォリオ件数"),
        ("portfolio_card_click_count", "作品カードクリック数", "一覧内のポートフォリオカードクリック数"),
        ("creator_profile_click_count", "クリエイター詳細回遊数", "作品詳細からクリエイタープロフィールへの遷移数"),
        ("social_share_click_count", "SNSシェアクリック数", "SNSシェアボタンのクリック数"),
        ("auth_attempt_count", "認証手段クリック数", "Google認証またはメール認証の試行回数"),
        ("verify_attempt_count", "所有者認証操作数", "認証ファイルDLまたは認証失敗の回数"),
        ("header_nav_click_count", "ヘッダーナビクリック数", "ヘッダー内リンク・検索・メニューのクリック数"),
        ("footer_nav_click_count", "フッターナビクリック数", "フッター内リンクのクリック数"),
        ("guide_open_count", "ガイド項目展開数", "ご利用ガイドのアコーディオン展開数"),
        ("article_complete_count", "コラム記事読了数", "関連コラム記事の末尾到達読了数"),
    ]

    for param, disp, desc in metrics_spec:
        if param not in existing_metrics:
            admin.properties().customMetrics().create(
                parent=PROPERTY_NAME,
                body={
                    "parameterName": param,
                    "displayName": disp,
                    "description": desc,
                    "scope": "EVENT",
                    "measurementUnit": "STANDARD",
                },
            ).execute()
            print(f"Created Custom Metric: {param} ({disp})")
        else:
            print(f"Custom Metric exists: {param}")

    # 7. 全定義をエクスポート保存
    os.makedirs(os.path.abspath(GA4_DIR), exist_ok=True)
    final_dims = admin.properties().customDimensions().list(parent=PROPERTY_NAME).execute().get("customDimensions", [])
    final_metrics = admin.properties().customMetrics().list(parent=PROPERTY_NAME).execute().get("customMetrics", [])
    final_ke = admin.properties().keyEvents().list(parent=PROPERTY_NAME).execute().get("keyEvents", [])

    with open(os.path.join(GA4_DIR, "custom_dimensions.json"), "w", encoding="utf-8") as f:
        json.dump(final_dims, f, ensure_ascii=False, indent=2)
    with open(os.path.join(GA4_DIR, "custom_metrics.json"), "w", encoding="utf-8") as f:
        json.dump(final_metrics, f, ensure_ascii=False, indent=2)
    with open(os.path.join(GA4_DIR, "custom_definitions_all.json"), "w", encoding="utf-8") as f:
        json.dump(
            {
                "property": PROPERTY_NAME,
                "measurement_id": "G-DEMR1QEM1M",
                "key_events": final_ke,
                "custom_dimensions": final_dims,
                "custom_metrics": final_metrics,
            },
            f,
            ensure_ascii=False,
            indent=2,
        )
    print(f"Exported GA4 definitions: dims={len(final_dims)}, metrics={len(final_metrics)}, key_events={len(final_ke)}")


if __name__ == "__main__":
    main()
