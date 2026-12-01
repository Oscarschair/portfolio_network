<?php

namespace App\Http\Controllers;

use App\Libs\CommonLib;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class WelcomeController extends Controller
{
    protected $portfolioTypes;
    protected $portfolioColors;

    public function __construct()
    {
        $this->portfolioTypes = CommonLib::getPortfolioTypes();
        $this->portfolioColors = new Collection(['#06286d', '#066d63', '#6d1906', '#6d066a', '#086d06', '#c3710b']);
    }

    public function index()
    {
        $portfolios = DB::table('portfolios')
            ->whereNotNull('portfolios.verified_at')
            ->where('display_flag', '1')
            ->orderBy('portfolios.verified_at', 'desc')
            ->paginate(6);

        \Debugbar::addMessage($portfolios);

        $portfolioTypes = $this->portfolioTypes;
        $portfolioColors = $this->portfolioColors;
        $categories = CommonLib::PORTFOLIO_CATEGORIES;

        $title = 'クリエイターのポートフォリオ掲載・職種別検索プラットフォーム';
        $meta_description = 'UIデザイナー・Webデザイナー・エンジニア・イラストレーターなど、クリエイターが自作ポートフォリオサイトを無料掲載し、発注者や採用担当者と繋がるポートフォリオ共有・検索プラットフォームです。';
        $meta_image_path = asset('img/hero-visual.png');

        $json_ld = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => 'Portfolio Network（ポートフォリオ ネットワーク）',
                'url' => url('/'),
                'description' => $meta_description,
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => 'OSCARCHAIR.JP 運営事務局',
                    'url' => 'https://oscarchair.jp',
                ],
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => url('/search') . '?keyword={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ],
            ],
        ];

        return view('welcome', compact(
            'portfolios',
            'portfolioTypes',
            'portfolioColors',
            'categories',
            'title',
            'meta_description',
            'meta_image_path',
            'json_ld'
        ));
    }
}
