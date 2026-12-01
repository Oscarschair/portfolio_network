# -*- coding: utf-8 -*-
"""
Portfolio Network - GTM Container (GTM-MPJ85VB) API v2 自動構築 & 本番公開スクリプト
Account: 6005511097 / Container: 55947469 (GTM-MPJ85VB)
"""

import json
import os
import time
from google.oauth2.credentials import Credentials
from googleapiclient.discovery import build
from googleapiclient.errors import HttpError

TOKEN_GTM = r"C:\Users\user\.gemini\token_gtm.json"
CONTAINER_PATH = "accounts/6005511097/containers/55947469"
MEASUREMENT_ID = "G-DEMR1QEM1M"
EXPORT_PATH = os.path.join(os.path.dirname(__file__), "..", "ga4", "gtm_published_summary.json")

# GTM API クォータ対策 (約25 requests/min 制限のため 2.7秒間隔 + 429リトライ)
SLEEP_SEC = 2.7


def api_call(req):
    for attempt in range(5):
        try:
            res = req.execute()
            time.sleep(SLEEP_SEC)
            return res
        except HttpError as e:
            if e.resp.status == 429:
                wait = 25 * (attempt + 1)
                print(f"[429 Rate Limit] Sleeping {wait}s before retry...")
                time.sleep(wait)
            else:
                raise
    raise RuntimeError("Exceeded max retries on GTM API")


def dlv_spec(var_name, dl_key):
    return {
        "name": var_name,
        "type": "v",
        "parameter": [
            {"type": "integer", "key": "dataLayerVersion", "value": "2"},
            {"type": "boolean", "key": "setDefaultValue", "value": "false"},
            {"type": "template", "key": "name", "value": dl_key},
        ],
    }


def custom_event_trigger_spec(trigger_name, event_name):
    return {
        "name": trigger_name,
        "type": "customEvent",
        "customEventFilter": [
            {
                "type": "equals",
                "parameter": [
                    {"type": "template", "key": "arg0", "value": "{{_event}}"},
                    {"type": "template", "key": "arg1", "value": event_name},
                ],
            }
        ],
    }


def gaawe_tag_spec(tag_name, event_name, trigger_id, params_map):
    table_list = []
    for k, v in params_map.items():
        table_list.append(
            {
                "type": "map",
                "map": [
                    {"type": "template", "key": "parameter", "value": k},
                    {"type": "template", "key": "parameterValue", "value": str(v)},
                ],
            }
        )
    table_list.append(
        {
            "type": "map",
            "map": [
                {"type": "template", "key": "parameter", "value": "debug_mode"},
                {"type": "template", "key": "parameterValue", "value": "{{CJS - debug_mode}}"},
            ],
        }
    )
    return {
        "name": tag_name,
        "type": "gaawe",
        "parameter": [
            {"type": "template", "key": "measurementIdOverride", "value": "{{Const - GA4 Measurement ID}}"},
            {"type": "template", "key": "eventName", "value": event_name},
            {"type": "list", "key": "eventSettingsTable", "list": table_list},
        ],
        "firingTriggerId": [str(trigger_id)],
        "tagFiringOption": "oncePerEvent",
    }


def main():
    creds = Credentials.from_authorized_user_file(TOKEN_GTM)
    gtm = build("tagmanager", "v2", credentials=creds)

    workspaces = api_call(gtm.accounts().containers().workspaces().list(parent=CONTAINER_PATH)).get("workspace", [])
    wpath = workspaces[0]["path"]
    print(f"Using Workspace: {wpath}")

    # 既存一覧取得
    existing_vars = {
        v["name"]: v
        for v in api_call(gtm.accounts().containers().workspaces().variables().list(parent=wpath)).get("variable", [])
    }
    existing_triggers = {
        t["name"]: t
        for t in api_call(gtm.accounts().containers().workspaces().triggers().list(parent=wpath)).get("trigger", [])
    }
    existing_tags = {
        t["name"]: t
        for t in api_call(gtm.accounts().containers().workspaces().tags().list(parent=wpath)).get("tag", [])
    }

    # 1. 定数・CJS・Data Layer 変数の作成
    variables_to_ensure = [
        {
            "name": "Const - GA4 Measurement ID",
            "type": "c",
            "parameter": [{"type": "template", "key": "value", "value": MEASUREMENT_ID}],
        },
        {
            "name": "CJS - debug_mode",
            "type": "jsm",
            "parameter": [
                {
                    "type": "template",
                    "key": "javascript",
                    "value": (
                        "function() {\n"
                        "  var h = window.location.hostname || '';\n"
                        "  var s = window.location.search || '';\n"
                        "  if (h === 'localhost' || h === '127.0.0.1' || s.indexOf('debug_mode=1') !== -1 || s.indexOf('gtm_debug') !== -1) {\n"
                        "    return true;\n"
                        "  }\n"
                        "  return undefined;\n"
                        "}"
                    ),
                }
            ],
        },
    ]

    dlv_keys = [
        "content_group",
        "user_login_state",
        "auth_method",
        "auth_action_type",
        "portfolio_id",
        "portfolio_title",
        "portfolio_type_name",
        "portfolio_domain",
        "creator_id",
        "outbound_url",
        "cta_button_text",
        "cta_destination_url",
        "cta_location",
        "card_list_section",
        "search_keyword",
        "search_results_count",
        "share_platform",
        "verify_step",
        "nav_item_text",
        "guide_topic_title",
        "article_slug",
        "article_category",
    ]
    for k in dlv_keys:
        variables_to_ensure.append(dlv_spec(f"DLV - {k}", k))

    for vbody in variables_to_ensure:
        vname = vbody["name"]
        if vname in existing_vars:
            vid = existing_vars[vname]["variableId"]
            api_call(gtm.accounts().containers().workspaces().variables().update(path=f"{wpath}/variables/{vid}", body=vbody))
            print(f"Updated Variable: {vname}")
        else:
            api_call(gtm.accounts().containers().workspaces().variables().create(parent=wpath, body=vbody))
            print(f"Created Variable: {vname}")

    # 2. トリガー作成 (17 Custom Events)
    events_config = [
        # Key Events (5)
        ("cv_signup_complete", {"auth_method": "{{DLV - auth_method}}", "cv_signup_count": "1"}),
        ("cv_portfolio_add", {"portfolio_domain": "{{DLV - portfolio_domain}}", "cv_portfolio_add_count": "1"}),
        ("cv_portfolio_verify_success", {"portfolio_id": "{{DLV - portfolio_id}}", "portfolio_type_name": "{{DLV - portfolio_type_name}}", "cv_portfolio_verify_count": "1"}),
        ("cv_portfolio_outbound_click", {"portfolio_id": "{{DLV - portfolio_id}}", "portfolio_title": "{{DLV - portfolio_title}}", "portfolio_type_name": "{{DLV - portfolio_type_name}}", "outbound_url": "{{DLV - outbound_url}}", "cv_outbound_click_count": "1"}),
        ("cv_contact_complete", {"cta_location": "{{Page Path}}", "cv_contact_count": "1"}),
        # General Events (12)
        ("hero_cta_click", {"cta_button_text": "{{DLV - cta_button_text}}", "cta_destination_url": "{{DLV - cta_destination_url}}", "cta_location": "{{Page Path}}", "cta_click_count": "1"}),
        ("category_filter_click", {"portfolio_type_name": "{{DLV - portfolio_type_name}}", "cta_location": "{{Page Path}}", "category_filter_click_count": "1"}),
        ("site_search_submit", {"search_keyword": "{{DLV - search_keyword}}", "portfolio_type_name": "{{DLV - portfolio_type_name}}", "search_results_count": "{{DLV - search_results_count}}", "site_search_count": "1"}),
        ("portfolio_card_click", {"card_list_section": "{{DLV - card_list_section}}", "portfolio_id": "{{DLV - portfolio_id}}", "portfolio_title": "{{DLV - portfolio_title}}", "portfolio_type_name": "{{DLV - portfolio_type_name}}", "portfolio_card_click_count": "1"}),
        ("creator_profile_click", {"creator_id": "{{DLV - creator_id}}", "portfolio_id": "{{DLV - portfolio_id}}", "creator_profile_click_count": "1"}),
        ("social_share_click", {"share_platform": "{{DLV - share_platform}}", "portfolio_id": "{{DLV - portfolio_id}}", "social_share_click_count": "1"}),
        ("auth_method_click", {"auth_method": "{{DLV - auth_method}}", "auth_action_type": "{{DLV - auth_action_type}}", "auth_attempt_count": "1"}),
        ("portfolio_verify_attempt", {"verify_step": "{{DLV - verify_step}}", "portfolio_id": "{{DLV - portfolio_id}}", "verify_attempt_count": "1"}),
        ("header_nav_click", {"nav_item_text": "{{DLV - nav_item_text}}", "cta_location": "{{Page Path}}", "header_nav_click_count": "1"}),
        ("footer_nav_click", {"nav_item_text": "{{DLV - nav_item_text}}", "outbound_url": "{{DLV - outbound_url}}", "footer_nav_click_count": "1"}),
        ("guide_accordion_open", {"guide_topic_title": "{{DLV - guide_topic_title}}", "guide_open_count": "1"}),
        ("column_article_complete_read", {"article_slug": "{{DLV - article_slug}}", "article_category": "{{DLV - article_category}}", "article_complete_count": "1"}),
    ]

    trigger_id_map = {}
    for ev_name, _ in events_config:
        tname = f"Custom Event - {ev_name}"
        tbody = custom_event_trigger_spec(tname, ev_name)
        if tname in existing_triggers:
            tid = existing_triggers[tname]["triggerId"]
            res = api_call(gtm.accounts().containers().workspaces().triggers().update(path=f"{wpath}/triggers/{tid}", body=tbody))
            trigger_id_map[ev_name] = res["triggerId"]
            print(f"Updated Trigger: {tname} (ID={tid})")
        else:
            res = api_call(gtm.accounts().containers().workspaces().triggers().create(parent=wpath, body=tbody))
            trigger_id_map[ev_name] = res["triggerId"]
            print(f"Created Trigger: {tname} (ID={res['triggerId']})")

    # 3. 既存 Google Tag (GA4) を標準命名 "GA4 - Configuration Tag" + content_group / user_login_state 設定へ更新
    config_tag_body = {
        "name": "GA4 - Configuration Tag",
        "type": "googtag",
        "parameter": [
            {"type": "template", "key": "tagId", "value": MEASUREMENT_ID},
            {
                "type": "list",
                "key": "configSettingsTable",
                "list": [
                    {
                        "type": "map",
                        "map": [
                            {"type": "template", "key": "parameter", "value": "send_page_view"},
                            {"type": "template", "key": "parameterValue", "value": "true"},
                        ],
                    },
                    {
                        "type": "map",
                        "map": [
                            {"type": "template", "key": "parameter", "value": "content_group"},
                            {"type": "template", "key": "parameterValue", "value": "{{DLV - content_group}}"},
                        ],
                    },
                    {
                        "type": "map",
                        "map": [
                            {"type": "template", "key": "parameter", "value": "user_login_state"},
                            {"type": "template", "key": "parameterValue", "value": "{{DLV - user_login_state}}"},
                        ],
                    },
                    {
                        "type": "map",
                        "map": [
                            {"type": "template", "key": "parameter", "value": "debug_mode"},
                            {"type": "template", "key": "parameterValue", "value": "{{CJS - debug_mode}}"},
                        ],
                    },
                ],
            },
        ],
        "firingTriggerId": ["2147479553"],  # All Pages Built-in Trigger
        "tagFiringOption": "oncePerEvent",
    }

    if "GA4" in existing_tags:
        tid = existing_tags["GA4"]["tagId"]
        api_call(gtm.accounts().containers().workspaces().tags().update(path=f"{wpath}/tags/{tid}", body=config_tag_body))
        print(f"Updated Base Tag GA4 -> GA4 - Configuration Tag (ID={tid})")
    elif "GA4 - Configuration Tag" in existing_tags:
        tid = existing_tags["GA4 - Configuration Tag"]["tagId"]
        api_call(gtm.accounts().containers().workspaces().tags().update(path=f"{wpath}/tags/{tid}", body=config_tag_body))
        print(f"Updated GA4 - Configuration Tag (ID={tid})")
    else:
        api_call(gtm.accounts().containers().workspaces().tags().create(parent=wpath, body=config_tag_body))
        print("Created GA4 - Configuration Tag")

    # 4. 全17種の GA4 Event タグ作成
    for ev_name, params_map in events_config:
        tag_name = f"GA4 - Event - {ev_name}"
        tbody = gaawe_tag_spec(tag_name, ev_name, trigger_id_map[ev_name], params_map)
        if tag_name in existing_tags:
            tid = existing_tags[tag_name]["tagId"]
            api_call(gtm.accounts().containers().workspaces().tags().update(path=f"{wpath}/tags/{tid}", body=tbody))
            print(f"Updated Tag: {tag_name}")
        else:
            api_call(gtm.accounts().containers().workspaces().tags().create(parent=wpath, body=tbody))
            print(f"Created Tag: {tag_name}")

    # 5. コンテナバージョン作成 & 本番公開 (Publish)
    ver_res = api_call(
        gtm.accounts()
        .containers()
        .workspaces()
        .create_version(
            path=wpath,
            body={
                "name": "v3 - Portfolio Network GA4/GTM 全17イベント・カスタム定義実装",
                "notes": "GA4・GTMイベント計測設計書に基づき、キーイベント5種・一般イベント12種・DLV変数22種・content_groupを一括設定し本番公開。",
            },
        )
    )
    cv = ver_res.get("containerVersion", {})
    cv_path = cv.get("path")
    cv_id = cv.get("containerVersionId")
    print(f"Created Container Version: ID={cv_id} Path={cv_path}")

    pub_res = api_call(gtm.accounts().containers().versions().publish(path=cv_path))
    print(f"Published GTM Container Version: {pub_res.get('containerVersion', {}).get('containerVersionId')}")

    os.makedirs(os.path.dirname(os.path.abspath(EXPORT_PATH)), exist_ok=True)
    summary = {
        "container_id": "GTM-MPJ85VB",
        "container_path": CONTAINER_PATH,
        "published_version_id": cv_id,
        "variables_count": len(cv.get("variable", [])),
        "triggers_count": len(cv.get("trigger", [])),
        "tags_count": len(cv.get("tag", [])),
    }
    with open(EXPORT_PATH, "w", encoding="utf-8") as f:
        json.dump(summary, f, ensure_ascii=False, indent=2)
    print("Saved GTM summary:", summary)


if __name__ == "__main__":
    main()
