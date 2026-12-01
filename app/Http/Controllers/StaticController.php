<?php

namespace App\Http\Controllers;

class StaticController extends Controller
{
    public function guide()
    {
        $title = 'ご利用ガイド｜会員登録からポートフォリオ公開・認証までの手順';
        $meta_description = 'Portfolio Networkの無料会員登録、ログイン、プロフィール設定、自作ポートフォリオサイトの登録・所有者認証までの手順を画像付きで分かりやすく解説します。';
        return view('static.guide', compact('title', 'meta_description'));
    }

    public function terms()
    {
        $title = '利用規約';
        $meta_description = 'Portfolio Network（ポートフォリオ ネットワーク）のサービス利用規約です。';
        return view('static.terms', compact('title', 'meta_description'));
    }

    public function privacypolicy()
    {
        $title = 'プライバシーポリシー';
        $meta_description = 'Portfolio Network（ポートフォリオ ネットワーク）における個人情報の取り扱い・プライバシーポリシーについて定めています。';
        return view('static.privacypolicy', compact('title', 'meta_description'));
    }

    public function company()
    {
        $title = '運営について｜OSCARCHAIR.JP 運営事務局';
        $meta_description = 'クリエイター向けポートフォリオ共有・検索プラットフォーム「Portfolio Network」の運営情報ページです。';
        return view('static.company', compact('title', 'meta_description'));
    }
}
