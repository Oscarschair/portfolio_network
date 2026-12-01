<?php

namespace App\Libs;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class CommonLib
{
    public static $common_profile_path = "";
    public static $common_nickname = "";
    public static $common_notification_cnt = "";
    public static $notifications = [];

    /**
     * 職種マスター定義（インデックス・名称・URLスラッグ・SEOリード文）
     */
    public const PORTFOLIO_CATEGORIES = [
        0 => [
            'name' => 'UIデザイナー',
            'slug' => 'ui-designer',
            'description' => 'アプリUI設計・デザインシステム・プロトタイピングを手掛けるUIデザイナーのポートフォリオ・制作実績一覧です。',
        ],
        1 => [
            'name' => 'Webデザイナー',
            'slug' => 'web-designer',
            'description' => 'コーポレートサイト・LP制作・レスポンシブデザインを手掛けるWebデザイナーのポートフォリオ・作品集一覧です。',
        ],
        2 => [
            'name' => 'CGクリエーター',
            'slug' => 'cg-creator',
            'description' => '3DCGモデリング・VFX・モーショングラフィックスを手掛けるCGクリエイターのポートフォリオ・作品一覧です。',
        ],
        3 => [
            'name' => 'イラストレーター',
            'slug' => 'illustrator',
            'description' => 'キャラクターデザイン・広告イラスト・装画を手掛けるイラストレーターのポートフォリオ・作品集一覧です。',
        ],
        4 => [
            'name' => 'エンジニア',
            'slug' => 'engineer',
            'description' => 'フロントエンド・バックエンド・Webサービス開発を手掛けるエンジニアのポートフォリオ・開発実績一覧です。',
        ],
        5 => [
            'name' => 'Webディレクター',
            'slug' => 'web-director',
            'description' => '企画立案・情報設計・プロジェクト推進を手掛けるWebディレクターのポートフォリオ・実績一覧です。',
        ],
        6 => [
            'name' => 'コピーライター',
            'slug' => 'copywriter',
            'description' => 'キャッチコピー・ブランドメッセージ・取材ライティングを手掛けるコピーライターのポートフォリオ・実績一覧です。',
        ],
    ];

    public static function getPortfolioTypes(): Collection
    {
        return new Collection(array_column(self::PORTFOLIO_CATEGORIES, 'name'));
    }

    public static function getCategoryBySlug(string $slug): ?array
    {
        foreach (self::PORTFOLIO_CATEGORIES as $index => $cat) {
            if ($cat['slug'] === $slug) {
                return array_merge($cat, ['index' => $index]);
            }
        }
        return null;
    }

    public static function getTypeName($typeIndex, string $fallback = 'クリエイター'): string
    {
        if ($typeIndex !== null && isset(self::PORTFOLIO_CATEGORIES[(int) $typeIndex])) {
            return self::PORTFOLIO_CATEGORIES[(int) $typeIndex]['name'];
        }
        return $fallback;
    }

    public static function getCategorySlug($typeIndex): string
    {
        if ($typeIndex !== null && isset(self::PORTFOLIO_CATEGORIES[(int) $typeIndex])) {
            return self::PORTFOLIO_CATEGORIES[(int) $typeIndex]['slug'];
        }
        return 'web-designer';
    }

    /**
     * 静的アセットの最終更新時刻に基づくキャッシュバスティング値を返す
     */
    public static function assetVer(string $relativePath): int
    {
        $fullPath = public_path(ltrim($relativePath, '/'));
        if (is_file($fullPath)) {
            return (int) filemtime($fullPath);
        }
        return 1;
    }

    /**
     * 現在のリクエストパスから GA4 content_group を判定する
     */
    public static function resolveContentGroup(): string
    {
        $path = trim(request()->path(), '/');
        if ($path === '') {
            return 'top';
        }
        if ($path === 'search' || str_starts_with($path, 'category/')) {
            return 'search_category';
        }
        if (str_starts_with($path, 'portfolio/mod/')) {
            return 'member_dashboard';
        }
        if (str_starts_with($path, 'portfolio/')) {
            return 'portfolio_detail';
        }
        if (str_starts_with($path, 'profile/')) {
            return 'creator_profile';
        }
        if ($path === 'columns' || str_starts_with($path, 'columns/')) {
            return 'columns';
        }
        if (in_array($path, ['myprofile', 'revoke_request'], true)) {
            return 'member_dashboard';
        }
        if (str_starts_with($path, 'contact')) {
            return 'contact';
        }
        if (in_array($path, ['login', 'register'], true) || str_starts_with($path, 'password/') || str_starts_with($path, 'email/')) {
            return 'auth';
        }
        return 'guide_static';
    }

    // 全画面の表示時の共通情報を取得
    public static function get_info()
    {
        if (Auth::check()) {
            // 共通認証処理フック予約
        }
    }
}
