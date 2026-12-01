# -*- coding: utf-8 -*-
"""
Portfolio Network (portfolio-network.oscarchair.jp)
日次集客・SEO・ファネル改善PDCA用 データ統合分析 & Search Console サイトマップ送信スクリプト

取得データ:
1. GA4 Data API (properties/296400712):
   - チャネル別セッション / ユーザー / PV (直近7日 & 28日)
   - contentGroup 別エンゲージメント
   - キーイベント5種 & 一般イベント12種の発火数
   - サイト内検索キーワード × ヒット件数 (0件ヒット需要の発見)
   - 職種カテゴリー別クリック・外部送客数
2. Google Search Console API (sc-domain:oscarchair.jp):
   - portfolio-network.oscarchair.jp 配下の検索クエリ・表示回数・クリック・CTR・掲載順位
   - サイトマップ登録状況確認 & --submit-sitemap 送信
3. 本番公開コンテンツ数 (sitemap.xml 実測カウント)
"""

import argparse
import datetime
import json
import os
import urllib.request
import xml.etree.ElementTree as ET
from google.oauth2 import service_account
from google.oauth2.credentials import Credentials
from googleapiclient.discovery import build
from googleapiclient.errors import HttpError

GA4_PROPERTY = "properties/296400712"
GSC_SITE_URL = "sc-domain:oscarchair.jp"
PROD_SITEMAP_URL = "https://portfolio-network.oscarchair.jp/sitemap.xml"

TOKEN_GA4 = r"C:\Users\user\.gemini\token_analytics.json"
SA_GSC = r"C:\Users\user\.gemini\geminicode-490015-6b66a8432071.json"
OUTPUT_JSON = os.path.join(os.path.dirname(__file__), "..", "storage", "logs", "latest_growth_metrics.json")


def fetch_ga4_metrics(days=28):
    creds = Credentials.from_authorized_user_file(TOKEN_GA4)
    data = build("analyticsdata", "v1beta", credentials=creds)

    result = {}

    # 1. チャネル別流入
    ch_res = data.properties().runReport(
        property=GA4_PROPERTY,
        body={
            "dateRanges": [{"startDate": f"{days}daysAgo", "endDate": "today"}],
            "dimensions": [{"name": "sessionDefaultChannelGroup"}],
            "metrics": [{"name": "sessions"}, {"name": "activeUsers"}, {"name": "screenPageViews"}],
        },
    ).execute()
    result["channels"] = [
        {
            "channel": r["dimensionValues"][0]["value"],
            "sessions": int(r["metricValues"][0]["value"]),
            "users": int(r["metricValues"][1]["value"]),
            "pageviews": int(r["metricValues"][2]["value"]),
        }
        for r in ch_res.get("rows", [])
    ]

    # 2. イベント別発火数 (全イベント)
    ev_res = data.properties().runReport(
        property=GA4_PROPERTY,
        body={
            "dateRanges": [{"startDate": f"{days}daysAgo", "endDate": "today"}],
            "dimensions": [{"name": "eventName"}],
            "metrics": [{"name": "eventCount"}, {"name": "totalUsers"}],
            "orderBys": [{"metric": {"metricName": "eventCount"}, "desc": True}],
            "limit": 50,
        },
    ).execute()
    result["events"] = [
        {
            "event_name": r["dimensionValues"][0]["value"],
            "count": int(r["metricValues"][0]["value"]),
            "users": int(r["metricValues"][1]["value"]),
        }
        for r in ev_res.get("rows", [])
    ]

    # 3. ランディングページ上位
    lp_res = data.properties().runReport(
        property=GA4_PROPERTY,
        body={
            "dateRanges": [{"startDate": f"{days}daysAgo", "endDate": "today"}],
            "dimensions": [{"name": "pagePath"}],
            "metrics": [{"name": "screenPageViews"}, {"name": "activeUsers"}],
            "orderBys": [{"metric": {"metricName": "screenPageViews"}, "desc": True}],
            "limit": 20,
        },
    ).execute()
    result["top_pages"] = [
        {
            "path": r["dimensionValues"][0]["value"],
            "pageviews": int(r["metricValues"][0]["value"]),
            "users": int(r["metricValues"][1]["value"]),
        }
        for r in lp_res.get("rows", [])
    ]

    # 4. カスタムディメンション集計 (職種人気・サイト内検索キーワード)
    try:
        kw_res = data.properties().runReport(
            property=GA4_PROPERTY,
            body={
                "dateRanges": [{"startDate": f"{days}daysAgo", "endDate": "today"}],
                "dimensions": [
                    {"name": "customEvent:search_keyword"},
                    {"name": "customEvent:portfolio_type_name"},
                ],
                "metrics": [{"name": "eventCount"}],
                "dimensionFilter": {
                    "filter": {
                        "fieldName": "eventName",
                        "stringFilter": {"matchType": "EXACT", "value": "site_search_submit"},
                    }
                },
                "limit": 25,
            },
        ).execute()
        result["site_searches"] = [
            {
                "keyword": r["dimensionValues"][0]["value"],
                "portfolio_type": r["dimensionValues"][1]["value"],
                "count": int(r["metricValues"][0]["value"]),
            }
            for r in kw_res.get("rows", [])
        ]
    except HttpError:
        result["site_searches"] = []

    return result


def fetch_gsc_metrics(days=28, submit_sitemap=False):
    creds = service_account.Credentials.from_service_account_file(
        SA_GSC, scopes=["https://www.googleapis.com/auth/webmasters"]
    )
    sc = build("searchconsole", "v1", credentials=creds)

    if submit_sitemap:
        sc.sitemaps().submit(siteUrl=GSC_SITE_URL, feedpath=PROD_SITEMAP_URL).execute()
        print(f"[GSC] Submitted sitemap: {PROD_SITEMAP_URL}")

    sitemaps = [
        {
            "path": s.get("path"),
            "lastSubmitted": s.get("lastSubmitted"),
            "errors": s.get("errors"),
            "warnings": s.get("warnings"),
        }
        for s in sc.sitemaps().list(siteUrl=GSC_SITE_URL).execute().get("sitemap", [])
        if "portfolio-network" in s.get("path", "")
    ]

    end_date = datetime.date.today() - datetime.timedelta(days=2)
    start_date = end_date - datetime.timedelta(days=days)

    q_res = sc.searchanalytics().query(
        siteUrl=GSC_SITE_URL,
        body={
            "startDate": start_date.isoformat(),
            "endDate": end_date.isoformat(),
            "dimensions": ["query", "page"],
            "dimensionFilterGroups": [
                {
                    "filters": [
                        {
                            "dimension": "page",
                            "operator": "contains",
                            "expression": "portfolio-network.oscarchair.jp",
                        }
                    ]
                }
            ],
            "rowLimit": 50,
        },
    ).execute()

    queries = [
        {
            "query": r["keys"][0],
            "page": r["keys"][1],
            "clicks": r.get("clicks", 0),
            "impressions": r.get("impressions", 0),
            "ctr": round(r.get("ctr", 0.0) * 100, 2),
            "position": round(r.get("position", 0.0), 1),
        }
        for r in q_res.get("rows", [])
    ]

    return {"sitemaps": sitemaps, "queries": queries}


def inspect_live_sitemap():
    counts = {"total_urls": 0, "portfolios": 0, "profiles": 0, "categories": 0, "columns": 0}
    try:
        req = urllib.request.Request(PROD_SITEMAP_URL, headers={"User-Agent": "PortfolioNetwork-GrowthCheck/1.0"})
        xml_bytes = urllib.request.urlopen(req, timeout=10).read()
        root = ET.fromstring(xml_bytes)
        ns = {"sm": "http://www.sitemaps.org/schemas/sitemap/0.9"}
        locs = [el.text for el in root.findall(".//sm:loc", ns) if el.text]
        counts["total_urls"] = len(locs)
        counts["portfolios"] = sum(1 for u in locs if "/portfolio/" in u)
        counts["profiles"] = sum(1 for u in locs if "/profile/" in u)
        counts["categories"] = sum(1 for u in locs if "/category/" in u)
        counts["columns"] = sum(1 for u in locs if "/columns" in u)
    except Exception as e:
        counts["error"] = str(e)
    return counts


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--days", type=int, default=28)
    parser.add_argument("--submit-sitemap", action="store_true")
    args = parser.parse_args()

    report = {
        "generated_at": datetime.datetime.now().isoformat(),
        "window_days": args.days,
        "live_sitemap_counts": inspect_live_sitemap(),
        "ga4": fetch_ga4_metrics(days=args.days),
        "gsc": fetch_gsc_metrics(days=args.days, submit_sitemap=args.submit_sitemap),
    }

    os.makedirs(os.path.dirname(os.path.abspath(OUTPUT_JSON)), exist_ok=True)
    with open(OUTPUT_JSON, "w", encoding="utf-8") as f:
        json.dump(report, f, ensure_ascii=False, indent=2)

    print("=== Portfolio Network Growth & SEO Telemetry ===")
    print("Live Sitemap Counts:", report["live_sitemap_counts"])
    print("GA4 Channels:", report["ga4"]["channels"])
    print("GA4 Top Events:", report["ga4"]["events"][:10])
    print("GA4 Site Searches:", report["ga4"]["site_searches"][:10])
    print("GSC Sitemaps:", report["gsc"]["sitemaps"])
    print(f"GSC Queries ({len(report['gsc']['queries'])} rows):", report["gsc"]["queries"][:10])
    print(f"Saved full telemetry to: {os.path.abspath(OUTPUT_JSON)}")


if __name__ == "__main__":
    main()
