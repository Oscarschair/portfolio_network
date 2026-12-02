<?php

namespace App\Http\Controllers;

use App\Libs\CommonLib;
use App\Libs\PortfolioVerifier;
use App\Libs\UrlMetaFetcher;
use Debugbar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PortfolioController extends Controller
{
    protected $portfolioTypes;

    public function __construct()
    {
        $this->portfolioTypes = CommonLib::getPortfolioTypes();
    }

    public function editPortfolio(Request $request, $id)
    {
        $user = Auth::user();

        $portfolio = DB::table('portfolios')
            ->where('id', $id)
            ->first();

        if (!$portfolio) {
            abort(404);
        }

        if ((int) $portfolio->user_id !== (int) $user->id) {
            abort(403);
        }

        \Debugbar::addMessage($id);
        $ga4_inline_event = null;
        $meta_refresh_notice = null;
        $verify_success_notice = null;

        if ($request['updateMethod'] == 'iconupload') {
            if ($portfolio->icon_path != null) {
                @unlink(public_path('portfolioimages/' . $portfolio->icon_path));
            }
            $tmpString = Str::random(16) . '.png';
            $portfolio->icon_path = $tmpString;
            DB::table('portfolios')
                ->where('id', $id)
                ->update(['icon_path' => $tmpString]);
            $request->file('file')->move(public_path('portfolioimages'), $tmpString);
        } elseif ($request['updateMethod'] == 'editTitle') {
            DB::table('portfolios')
                ->where('id', $id)
                ->update(['title' => $request['title']]);
        } elseif ($request['updateMethod'] == 'editDescription') {
            DB::table('portfolios')
                ->where('id', $id)
                ->update(['description' => $request['description']]);
        } elseif ($request['updateMethod'] == 'editType') {
            DB::table('portfolios')
                ->where('id', $id)
                ->update(['type' => $request['type']]);
        } elseif ($request['updateMethod'] == 'refreshMeta') {
            $meta = UrlMetaFetcher::fetch((string) $portfolio->url);
            $updates = [];
            $fetchedParts = [];

            if ($meta['title'] !== null) {
                $updates['title'] = $meta['title'];
                $fetchedParts[] = 'タイトル';
            }
            if ($meta['description'] !== null) {
                $updates['description'] = $meta['description'];
                $fetchedParts[] = '詳細内容';
            }
            if ($meta['saved_icon_path'] !== null) {
                if ($portfolio->icon_path != null) {
                    @unlink(public_path('portfolioimages/' . $portfolio->icon_path));
                }
                $updates['icon_path'] = $meta['saved_icon_path'];
                $fetchedParts[] = 'OGPサムネイル';
            }

            if (!empty($updates)) {
                DB::table('portfolios')->where('id', $id)->update($updates);
                $meta_refresh_notice = '登録URLから ' . implode('・', $fetchedParts) . ' を取得して反映しました。';
            } else {
                $meta_refresh_notice = 'メタ情報の自動取得に失敗したか、取得可能なOGP情報が見つかりませんでした。手動でご入力ください。';
            }
        } elseif ($request['updateMethod'] == 'switchDisplay') {
            $tmpflag = ($request['displaySwitcher'] == "on") ? "1" : "0";
            DB::table('portfolios')
                ->where('id', $id)
                ->update(['display_flag' => $tmpflag]);
        } elseif ($request['updateMethod'] == 'downloadAuthentication') {
            $first_token = $portfolio->first_token;
            $second_token = $portfolio->second_token;
            $tmpHTML = "<!DOCTYPE html><html lang=\"ja\"><head><meta charset=\"UTF-8\"><meta name=\"portfolio-authentication\" content=\"" . $second_token . "\"></head><body></body></html>";
            $tmpFilename = $first_token . ".html";

            return response()->streamDownload(function () use ($tmpHTML) {
                echo $tmpHTML;
            }, $tmpFilename);
        } elseif ($request['updateMethod'] == 'authenticateNow') {
            $verifyRes = PortfolioVerifier::verify($portfolio);

            if ($verifyRes['ok']) {
                DB::table('portfolios')
                    ->where('id', $id)
                    ->update([
                        'verified_at' => DB::raw('NOW()'),
                        'display_flag' => '1',
                        'failed_message' => null,
                        'failed_at' => null,
                    ]);
                $verify_success_notice = $verifyRes['message'];
                $ga4_inline_event = [
                    'event' => 'cv_portfolio_verify_success',
                    'portfolio_id' => (string) $id,
                    'portfolio_type_name' => CommonLib::getTypeName($portfolio->type),
                    'cv_portfolio_verify_count' => 1,
                ];
            } else {
                DB::table('portfolios')
                    ->where('id', $id)
                    ->update([
                        'failed_message' => $verifyRes['message'],
                        'failed_at' => DB::raw('NOW()'),
                    ]);
                $ga4_inline_event = [
                    'event' => 'portfolio_verify_attempt',
                    'verify_step' => 'verify_failed',
                    'portfolio_id' => (string) $id,
                    'verify_attempt_count' => 1,
                ];
            }
        }

        DB::table('portfolios')
            ->where('id', $id)
            ->update(['updated_at' => DB::raw('NOW()')]);

        $portfolio = DB::table('portfolios')
            ->where('id', $id)
            ->first();

        return $this->renderPortfolioEdit($user, $portfolio, $ga4_inline_event, $meta_refresh_notice, $verify_success_notice);
    }

    public function clickPortfolio(Request $request, $id)
    {
        $urlClicked = $request['urlClicked'];

        DB::table('portfolios')->where('id', $id)->increment('view');
        DB::table('portfolios')->where('id', $id)->increment('click');

        return $this->renderPortfolioDetail($id, $urlClicked);
    }

    public function viewPortfolio($id)
    {
        DB::table('portfolios')->where('id', $id)->increment('view');

        return $this->renderPortfolioDetail($id, null);
    }

    protected function renderPortfolioDetail($id, $urlClicked = null)
    {
        $portfolio = DB::table('portfolios')
            ->where('id', $id)
            ->first();

        if (!$portfolio) {
            abort(404);
        }

        $user = DB::table('users')
            ->where('id', $portfolio->user_id)
            ->first();

        if (!$user) {
            abort(404);
        }

        $portfolioTypes = $this->portfolioTypes;
        $typeName = CommonLib::getTypeName($portfolio->type, 'Webサイト');
        $portfolioTitle = $portfolio->title ?: ($user->name . 'のポートフォリオ');

        $title = "{$portfolioTitle}（{$user->name}）｜{$typeName}のポートフォリオ";
        $meta_description = $portfolio->description
            ? Str::limit(preg_replace('/\s+/u', ' ', trim($portfolio->description)), 130)
            : "{$user->name}（{$typeName}）の登録ポートフォリオ「{$portfolioTitle}」の詳細ページです。実績とWebサイトを確認できます。";

        $meta_image_path = $portfolio->icon_path
            ? asset('portfolioimages/' . $portfolio->icon_path)
            : asset('img/hero-visual.png');

        $json_ld = [];
        if ($portfolio->display_flag && $portfolio->verified_at) {
            $categorySlug = CommonLib::getCategorySlug($portfolio->type);
            $json_ld = [
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => [
                        ['@type' => 'ListItem', 'position' => 1, 'name' => 'トップ', 'item' => url('/')],
                        ['@type' => 'ListItem', 'position' => 2, 'name' => $typeName . '一覧', 'item' => route('categoryPortfolio', ['slug' => $categorySlug])],
                        ['@type' => 'ListItem', 'position' => 3, 'name' => $portfolioTitle, 'item' => route('viewPortfolio', ['id' => $portfolio->id])],
                    ],
                ],
                [
                    '@context' => 'https://schema.org',
                    '@type' => 'CreativeWork',
                    'name' => $portfolioTitle,
                    'description' => $meta_description,
                    'url' => route('viewPortfolio', ['id' => $portfolio->id]),
                    'image' => $meta_image_path,
                    'genre' => $typeName,
                    'author' => [
                        '@type' => 'Person',
                        'name' => $user->name,
                        'url' => route('viewProfile', ['id' => $user->id]),
                    ],
                ],
            ];
        }

        return view('portfolio.view', compact(
            'title',
            'meta_description',
            'meta_image_path',
            'json_ld',
            'user',
            'portfolio',
            'portfolioTypes',
            'urlClicked'
        ));
    }

    public function viewEditPortfolio($id)
    {
        $user = Auth::user();

        $portfolio = DB::table('portfolios')
            ->where('id', $id)
            ->first();

        if (!$portfolio) {
            abort(404);
        }

        return $this->renderPortfolioEdit($user, $portfolio);
    }

    protected function renderPortfolioEdit(
        $user,
        $portfolio,
        $ga4_inline_event = null,
        $meta_refresh_notice = null,
        $verify_success_notice = null
    ) {
        $portfolioTypes = $this->portfolioTypes;
        $title = 'ポートフォリオ編集・所有者認証';
        $metaTagSnippet = PortfolioVerifier::buildMetaTagSnippet((string) ($portfolio->second_token ?? ''));
        $badgeHtmlSnippet = PortfolioVerifier::buildBadgeHtmlSnippet((int) $portfolio->id);

        return view('portfolio.edit', compact(
            'user',
            'portfolio',
            'portfolioTypes',
            'title',
            'ga4_inline_event',
            'meta_refresh_notice',
            'verify_success_notice',
            'metaTagSnippet',
            'badgeHtmlSnippet'
        ));
    }
}
