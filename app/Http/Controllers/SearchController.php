<?php

namespace App\Http\Controllers;

use App\Libs\CategoryGuideRepository;
use App\Libs\ColumnRepository;
use App\Libs\CommonLib;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SearchController extends Controller
{
    protected $portfolioTypes;
    protected $portfolioColors;

    public function __construct()
    {
        $this->portfolioTypes = CommonLib::getPortfolioTypes();
        $this->portfolioColors = new Collection(['#06286d', '#066d63', '#6d1906', '#6d066a', '#086d06', '#c3710b']);
    }

    /**
     * 職種別クリーンURL (/category/{slug}) ランディングページ
     */
    public function category(string $slug)
    {
        $category = CommonLib::getCategoryBySlug($slug);
        if ($category === null) {
            abort(404);
        }

        $type = $category['index'];
        $keyword = '';

        $portfolios = DB::table('portfolios')
            ->whereNotNull('portfolios.verified_at')
            ->where('display_flag', '1')
            ->where('type', $type)
            ->orderBy('portfolios.verified_at', 'desc')
            ->paginate(8);

        $portfolioTypes = $this->portfolioTypes;
        $portfolioColors = $this->portfolioColors;
        $categories = CommonLib::PORTFOLIO_CATEGORIES;

        $heading = $category['name'] . 'のポートフォリオ・制作実績一覧';
        $category_intro = $category['description'];
        $title = $heading;
        $meta_description = $category['description'] . 'Portfolio Networkで実力派' . $category['name'] . 'の作品サイトを探せます。';
        $canonical_url = route('categoryPortfolio', ['slug' => $slug]);

        $ga4_inline_event = [
            'event' => 'site_search_submit',
            'search_keyword' => '(category_lp)',
            'portfolio_type_name' => $category['name'],
            'search_results_count' => (int) $portfolios->total(),
            'site_search_count' => 1,
        ];

        $category_guide = CategoryGuideRepository::findBySlug($slug);
        $related_columns = ColumnRepository::findByCategorySlug($slug);
        $category_name = $category['name'];
        $category_slug = $slug;

        $json_ld = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'トップ', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $heading, 'item' => $canonical_url],
                ],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => $heading,
                'description' => $meta_description,
                'url' => $canonical_url,
            ],
        ];

        if ($category_guide && !empty($category_guide['faqs'])) {
            $faqEntities = [];
            foreach ($category_guide['faqs'] as $faq) {
                $faqEntities[] = [
                    '@type' => 'Question',
                    'name' => $faq['q'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $faq['a'],
                    ],
                ];
            }
            $json_ld[] = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => $faqEntities,
            ];
        }

        return view('search', compact(
            'portfolios',
            'portfolioTypes',
            'portfolioColors',
            'categories',
            'type',
            'keyword',
            'heading',
            'category_intro',
            'category_guide',
            'related_columns',
            'category_name',
            'category_slug',
            'title',
            'meta_description',
            'canonical_url',
            'ga4_inline_event',
            'json_ld'
        ));
    }

    public function search(Request $request)
    {
        $keyword = trim((string) ($request->input('keyword', '')));
        $rawType = $request->input('type', null);

        $isAllTypes = ($rawType === null || $rawType === '' || (string) $rawType === '999');

        $query = DB::table('portfolios')
            ->whereNotNull('portfolios.verified_at')
            ->where('display_flag', '1');

        if (!$isAllTypes) {
            $type = (int) $rawType;
            $query->where('type', $type);
            $typeName = CommonLib::getTypeName($type, 'すべての職種');
        } else {
            $type = 999;
            $typeName = 'すべての職種';
        }

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('description', 'like', '%' . $keyword . '%')
                  ->orWhere('title', 'like', '%' . $keyword . '%');
            });
        }

        $portfolios = $query->orderBy('portfolios.verified_at', 'desc')->paginate(8);
        \Debugbar::addMessage($portfolios);

        $portfolioTypes = $this->portfolioTypes;
        $portfolioColors = $this->portfolioColors;
        $categories = CommonLib::PORTFOLIO_CATEGORIES;

        if ($keyword !== '' && !$isAllTypes) {
            $heading = "「{$keyword}」× {$typeName} のポートフォリオ検索結果";
        } elseif ($keyword !== '') {
            $heading = "「{$keyword}」のポートフォリオ検索結果";
        } elseif (!$isAllTypes) {
            $heading = "{$typeName}のポートフォリオ・制作実績一覧";
        } else {
            $heading = '公開ポートフォリオ・クリエイター検索一覧';
        }

        $category_intro = !$isAllTypes && isset(CommonLib::PORTFOLIO_CATEGORIES[$type])
            ? CommonLib::PORTFOLIO_CATEGORIES[$type]['description']
            : '登録クリエイターのポートフォリオサイトを職種・スキル・キーワードから検索できます。';

        $title = $heading;
        $meta_description = $heading . '（該当 ' . $portfolios->total() . ' 件）。' . $category_intro;

        $ga4_inline_event = [
            'event' => 'site_search_submit',
            'search_keyword' => $keyword !== '' ? $keyword : '(all)',
            'portfolio_type_name' => $typeName,
            'search_results_count' => (int) $portfolios->total(),
            'site_search_count' => 1,
        ];

        return view('search', compact(
            'portfolios',
            'portfolioTypes',
            'portfolioColors',
            'categories',
            'type',
            'keyword',
            'heading',
            'category_intro',
            'title',
            'meta_description',
            'ga4_inline_event'
        ));
    }
}
