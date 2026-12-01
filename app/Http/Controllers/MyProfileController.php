<?php

namespace App\Http\Controllers;

use App\Libs\CommonLib;
use App\Libs\UrlMetaFetcher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MyProfileController extends Controller
{
    protected $portfolioTypes;

    public function __construct()
    {
        $this->portfolioTypes = CommonLib::getPortfolioTypes();
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        $ga4_inline_event = null;

        $portfolios = DB::table('portfolios')
            ->where('user_id', $user->id)
            ->get();

        if ($request['updateMethod'] == 'editName') {
            $user->name = $request['name'];
            $user->save();
        } elseif ($request['updateMethod'] == 'editDescription') {
            $user->description = $request['description'];
            $user->save();
        } elseif ($request['updateMethod'] == 'iconupload') {
            if ($user->icon_path != null) {
                @unlink(public_path('userimages/' . $user->icon_path));
            }
            $tmpString = Str::random(16) . '.png';
            $user->icon_path = $tmpString;
            $user->save();
            $request->file('file')->move(public_path('userimages'), $tmpString);
        } elseif ($request['updateMethod'] == 'deletePortfolio') {
            DB::table('portfolios')
                ->where('id', '=', $request['portfolioID'])
                ->where('user_id', '=', $user->id)
                ->delete();
            $portfolios = DB::table('portfolios')
                ->where('user_id', $user->id)
                ->get();
        } elseif ($request['updateMethod'] == 'addPortfolio') {
            $newUrl = trim((string) $request['newURL']);
            if (!filter_var($newUrl, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $newUrl) || strlen($newUrl) > 255) {
                return redirect()->route('myprofile')->with('portfolio_add_error', '有効な http:// または https:// から始まるURLを入力してください。');
            }

            $meta = UrlMetaFetcher::fetch($newUrl);

            $newPortfolioId = DB::table('portfolios')->insertGetId([
                'user_id' => $user->id,
                'url' => $newUrl,
                'title' => $meta['title'],
                'description' => $meta['description'],
                'icon_path' => $meta['saved_icon_path'],
                'first_token' => Str::random(20),
                'second_token' => Str::random(20),
                'created_at' => DB::raw('NOW()'),
                'updated_at' => DB::raw('NOW()'),
            ]);

            $ga4_inline_event = [
                'event' => 'cv_portfolio_add',
                'portfolio_domain' => parse_url($newUrl, PHP_URL_HOST) ?: 'unknown',
                'cv_portfolio_add_count' => 1,
            ];

            $fetchedParts = [];
            if ($meta['title'] !== null) {
                $fetchedParts[] = 'タイトル';
            }
            if ($meta['description'] !== null) {
                $fetchedParts[] = '紹介文';
            }
            if ($meta['saved_icon_path'] !== null) {
                $fetchedParts[] = 'OGPサムネイル';
            }

            $notice = !empty($fetchedParts)
                ? 'サイトを登録し、' . implode('・', $fetchedParts) . 'を自動取得しました。内容と職種を確認し、所有者認証を完了してください。'
                : 'サイトを登録しました。タイトル・詳細内容・職種を入力し、所有者認証を完了してください。';

            return redirect()
                ->route('viewEditPortfolio', ['id' => $newPortfolioId])
                ->with('ga4_event', $ga4_inline_event)
                ->with('portfolio_add_notice', $notice);
        }

        $portfolioTypes = $this->portfolioTypes;
        $title = 'マイページ・ポートフォリオ管理';

        return view('myprofile', compact('user', 'portfolios', 'portfolioTypes', 'title', 'ga4_inline_event'));
    }

    public function revoke_request()
    {
        $title = '退会申請';
        return view('auth.revoke', compact('title'));
    }

    public function revoke_consent(Request $request)
    {
        $user = Auth::user();

        $user->revoked_at = DB::raw('NOW()');
        $user->name = '退会済';
        $user->email = '退会済' . Str::random(4);
        $user->password = '';
        $user->save();

        $portfolios = DB::table('portfolios')
            ->where('user_id', $user->id)
            ->get();

        if (count($portfolios) > 0) {
            foreach ($portfolios as $portfolio) {
                DB::table('portfolios')->where('id', '=', $portfolio->id)->delete();
            }
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        $title = '退会完了';
        return view('auth.revoke_consent', compact('title'));
    }

    public function myprofile()
    {
        $user = Auth::user();

        $portfolios = DB::table('portfolios')
            ->where('user_id', $user->id)
            ->get();

        $portfolioTypes = $this->portfolioTypes;
        $title = 'マイページ・ポートフォリオ管理';

        return view('myprofile', compact('user', 'portfolios', 'portfolioTypes', 'title'));
    }
}
