<?php

namespace App\Http\Controllers;

use App\Libs\ColumnRepository;
use App\Libs\CommonLib;

class ColumnController extends Controller
{
    public function index()
    {
        $articles = ColumnRepository::all();
        $categories = CommonLib::PORTFOLIO_CATEGORIES;

        $title = 'ポートフォリオ活用コラム｜クリエイターの実践ナレッジ';
        $meta_description = 'Webデザイナー・UIデザイナー・エンジニアなどクリエイター向けのポートフォリオ構成術、ケーススタディの書き方、案件獲得・転職に活かす公開ノウハウを分かりやすく解説します。';
        $meta_keywords = 'ポートフォリオ 作り方,ポートフォリオ 構成,クリエイター ポートフォリオ コラム,Portfolio Network';
        $canonical_url = route('columns.index');

        $json_ld = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'トップ', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'ポートフォリオ活用コラム', 'item' => $canonical_url],
                ],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'CollectionPage',
                'name' => $title,
                'description' => $meta_description,
                'url' => $canonical_url,
            ],
        ];

        return view('columns.index', compact(
            'articles',
            'categories',
            'title',
            'meta_description',
            'meta_keywords',
            'canonical_url',
            'json_ld'
        ));
    }

    public function show(string $slug)
    {
        $article = ColumnRepository::findBySlug($slug);
        if ($article === null) {
            abort(404);
        }

        $relatedCategories = ColumnRepository::relatedCategories($article);
        $otherArticles = array_values(array_filter(
            ColumnRepository::all(),
            fn (array $item) => $item['slug'] !== $slug
        ));

        $title = $article['title'];
        $meta_description = $article['summary'];
        $meta_keywords = $article['meta_keywords'] ?? 'ポートフォリオ,クリエイター,Portfolio Network';
        $canonical_url = route('columns.show', ['slug' => $article['slug']]);
        $meta_image_path = asset('img/hero-visual.png');

        $json_ld = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'トップ', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => 'ポートフォリオ活用コラム', 'item' => route('columns.index')],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => $article['title'], 'item' => $canonical_url],
                ],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => $article['title'],
                'description' => $article['summary'],
                'image' => $meta_image_path,
                'datePublished' => $article['published_at'],
                'dateModified' => $article['updated_at'],
                'mainEntityOfPage' => [
                    '@type' => 'WebPage',
                    '@id' => $canonical_url,
                ],
                'author' => [
                    '@type' => 'Organization',
                    'name' => 'Portfolio Network 編集部',
                    'url' => url('/'),
                ],
                'publisher' => [
                    '@type' => 'Organization',
                    'name' => 'OSCARCHAIR.JP 運営事務局',
                    'url' => 'https://oscarchair.jp',
                ],
            ],
        ];

        return view('columns.show', compact(
            'article',
            'relatedCategories',
            'otherArticles',
            'title',
            'meta_description',
            'meta_keywords',
            'canonical_url',
            'meta_image_path',
            'json_ld'
        ));
    }
}
