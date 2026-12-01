<?php

namespace App\Http\Controllers;

use App\Libs\CommonLib;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    protected $portfolioTypes;

    public function __construct()
    {
        $this->portfolioTypes = CommonLib::getPortfolioTypes();
    }

    public function viewProfile($id)
    {
        $user = DB::table('users')
            ->where('id', $id)
            ->whereNull('revoked_at')
            ->first();

        if (!$user) {
            abort(404);
        }

        $portfolios = DB::table('portfolios')
            ->where('user_id', $id)
            ->get();

        $portfolioTypes = $this->portfolioTypes;

        $title = "{$user->name}のプロフィール・公開ポートフォリオ一覧";
        $meta_description = $user->description
            ? Str::limit(preg_replace('/\s+/u', ' ', trim($user->description)), 130)
            : "クリエイター「{$user->name}」のプロフィールと登録ポートフォリオサイト一覧ページです。";
        $meta_image_path = $user->icon_path
            ? asset('userimages/' . $user->icon_path)
            : asset('img/hero-visual.png');

        $json_ld = [
            [
                '@context' => 'https://schema.org',
                '@type' => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => 'トップ', 'item' => url('/')],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $user->name, 'item' => route('viewProfile', ['id' => $user->id])],
                ],
            ],
            [
                '@context' => 'https://schema.org',
                '@type' => 'Person',
                'name' => $user->name,
                'description' => $meta_description,
                'url' => route('viewProfile', ['id' => $user->id]),
                'image' => $meta_image_path,
            ],
        ];

        return view('profile.view', compact(
            'user',
            'portfolios',
            'portfolioTypes',
            'title',
            'meta_description',
            'meta_image_path',
            'json_ld'
        ));
    }
}
