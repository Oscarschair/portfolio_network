<?php

namespace App\Http\Controllers;

use App\Libs\ColumnRepository;
use App\Libs\CommonLib;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class SitemapController extends Controller
{
    public function sitemap()
    {
        $staticPages = [
            ['loc' => url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('columns.index'), 'priority' => '0.8', 'changefreq' => 'weekly'],
            ['loc' => route('search'), 'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => route('guide'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => route('company'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => route('contact'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => route('terms'), 'priority' => '0.3', 'changefreq' => 'yearly'],
            ['loc' => route('privacypolicy'), 'priority' => '0.3', 'changefreq' => 'yearly'],
        ];

        $categoryPages = [];
        foreach (CommonLib::PORTFOLIO_CATEGORIES as $cat) {
            $categoryPages[] = [
                'loc' => route('categoryPortfolio', ['slug' => $cat['slug']]),
                'priority' => '0.9',
                'changefreq' => 'weekly',
            ];
        }

        $columnPages = [];
        foreach (ColumnRepository::all() as $article) {
            $columnPages[] = [
                'loc' => route('columns.show', ['slug' => $article['slug']]),
                'lastmod' => $article['updated_at'] ?? $article['published_at'],
                'priority' => '0.8',
                'changefreq' => 'monthly',
            ];
        }

        $portfolios = DB::table('portfolios')
            ->whereNotNull('portfolios.verified_at')
            ->where('display_flag', '1')
            ->orderBy('updated_at', 'desc')
            ->get();

        $users = DB::table('users')
            ->whereNotNull('users.email_verified_at')
            ->whereNull('users.revoked_at')
            ->orderBy('updated_at', 'desc')
            ->get();

        $latestPortfolioDate = $portfolios->first()
            ? Carbon::parse($portfolios->first()->updated_at ?? $portfolios->first()->verified_at)->toDateString()
            : '2026-12-01';

        return response()
            ->view('sitemap', compact('staticPages', 'categoryPages', 'columnPages', 'portfolios', 'users', 'latestPortfolioDate'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    /**
     * AI検索エンジン（LLMO / AIO）向け /llms.txt 配信
     */
    public function llmsTxt()
    {
        $lines = [
            '# Portfolio Network (ポートフォリオ ネットワーク)',
            '',
            '> クリエイターが自身の独自ドメイン・自作ポートフォリオサイトを登録・所有者認証し、クライアントや採用担当者と直接繋がるポートフォリオ共有・検索プラットフォーム。',
            '',
            '- URL: ' . url('/'),
            '- 運営: OSCARCHAIR.JP 運営事務局 (https://oscarchair.jp)',
            '',
            '## 主要カテゴリー（職種別ポートフォリオ一覧）',
        ];

        foreach (CommonLib::PORTFOLIO_CATEGORIES as $cat) {
            $lines[] = '- [' . $cat['name'] . '](' . route('categoryPortfolio', ['slug' => $cat['slug']]) . '): ' . $cat['description'];
        }

        $lines[] = '';
        $lines[] = '## ポートフォリオ活用コラム';
        $lines[] = '- [コラム一覧](' . route('columns.index') . '): ポートフォリオ設計・ケーススタディ・露出強化ノウハウ';
        foreach (ColumnRepository::all() as $article) {
            $lines[] = '- [' . $article['title'] . '](' . route('columns.show', ['slug' => $article['slug']]) . '): ' . $article['summary'];
        }

        $lines[] = '';
        $lines[] = '## ご利用案内・主要ページ';
        $lines[] = '- [ご利用ガイド](' . route('guide') . '): 無料会員登録・ポートフォリオ登録・所有者認証の手順';
        $lines[] = '- [クリエイター検索](' . route('search') . '): キーワード・職種別の横断検索';
        $lines[] = '- [運営について](' . route('company') . ')';
        $lines[] = '- [お問い合わせ](' . route('contact') . ')';

        return response(implode("\n", $lines) . "\n", 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
