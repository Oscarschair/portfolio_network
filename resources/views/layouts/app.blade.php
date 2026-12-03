@inject('CommonLib', 'App\Libs\CommonLib')
@php
    $CommonLib->get_info();
    $resolvedContentGroup = $content_group ?? \App\Libs\CommonLib::resolveContentGroup();
    $userLoginState = Auth::check() ? 'logged_in' : 'guest';
    $flashedGa4Event = session('ga4_event');
    $appName = config('app.name', 'Portfolio Network');
    $fullTitle = isset($title) ? ($title . ' | ' . $appName) : ($appName . '｜クリエイターのポートフォリオ掲載・職種別検索プラットフォーム');
    $resolvedDescription = $meta_description ?? 'チャンスは準備された心に降り立つ。UIデザイナー・Webデザイナー・エンジニア等のクリエイターが自作ポートフォリオサイトを公開・共有できるプラットフォーム。';
    $resolvedImage = $meta_image_path ?? asset('img/hero-visual.png');
    $resolvedCanonical = $canonical_url ?? url()->current();
@endphp
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    @if (Request::is('/'))
    <head prefix="og: http://ogp.me/ns# fb: http://ogp.me/ns/fb# website: http://ogp.me/ns/website#">
    <meta property="og:type" content="website" />
    @else
    <head prefix="og: http://ogp.me/ns# fb: http://ogp.me/ns/fb# article: http://ogp.me/ns/article#">
    <meta property="og:type" content="article" />
    @endif

    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="shortcut icon" href="{{ asset('/favicon.ico') }}">
    <link rel="canonical" href="{{ $resolvedCanonical }}">

    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $resolvedDescription }}">
    @isset($meta_keywords)
    <meta name="keywords" content="{{ $meta_keywords }}">
    @else
    <meta name="keywords" content="ポートフォリオ,クリエイター,UIデザイナー,Webデザイナー,イラストレーター,エンジニア,CGクリエイター,Webディレクター,コピーライター,Portfolio Network">
    @endisset

    <meta property="og:url" content="{{ $resolvedCanonical }}" />
    <meta property="og:title" content="{{ $fullTitle }}" />
    <meta property="og:description" content="{{ $resolvedDescription }}" />
    <meta property="og:site_name" content="Portfolio Network" />
    <meta property="og:image" content="{{ $resolvedImage }}" />

    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:site" content="@ChairOscar" />
    <meta name="twitter:title" content="{{ $fullTitle }}" />
    <meta name="twitter:description" content="{{ $resolvedDescription }}" />
    <meta name="twitter:image" content="{{ $resolvedImage }}" />

    @if(!empty($json_ld))
        @foreach($json_ld as $schemaItem)
    <script type="application/ld+json">{!! json_encode($schemaItem, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
        @endforeach
    @endif

    <!-- Data Layer Initialization (Before GTM) -->
    <script>
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({
        'content_group': @json($resolvedContentGroup),
        'user_login_state': @json($userLoginState)
    });
    @if(!empty($flashedGa4Event))
    window.dataLayer.push(@json($flashedGa4Event));
    @endif
    @if(!empty($ga4_inline_event))
    window.dataLayer.push(@json($ga4_inline_event));
    @endif
    </script>

    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
    new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
    j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
    'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
    })(window,document,'script','dataLayer','GTM-MPJ85VB');</script>
    <!-- End Google Tag Manager -->

    <!-- Fonts: Inter & Outfit -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@500;700;800&family=Noto+Sans+JP:wght@400;700&display=swap" rel="stylesheet">

    <!-- Styles -->
    <link href="{{ asset('css/bootstrap.css') }}?v={{ \App\Libs\CommonLib::assetVer('css/bootstrap.css') }}" rel="stylesheet">
    <link href="{{ asset('css/animate.css') }}?v={{ \App\Libs\CommonLib::assetVer('css/animate.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}?v={{ \App\Libs\CommonLib::assetVer('css/style.css') }}" type="text/css">
    <link href="{{ asset('css/header.css') }}?v={{ \App\Libs\CommonLib::assetVer('css/header.css') }}" rel="stylesheet">

    <!-- Scripts -->
    <script src="{{ asset('js/jquery.min.js') }}?v={{ \App\Libs\CommonLib::assetVer('js/jquery.min.js') }}"></script>
    <script src="{{ asset('js/jquery.waypoints.min.js') }}?v={{ \App\Libs\CommonLib::assetVer('js/jquery.waypoints.min.js') }}"></script>
    <script src="{{ asset('js/common.js') }}?v={{ \App\Libs\CommonLib::assetVer('js/common.js') }}" defer></script>
    <script src="{{ asset('js/header.js') }}?v={{ \App\Libs\CommonLib::assetVer('js/header.js') }}" defer></script>
</head>
<body>
    <!-- Google Tag Manager (noscript) -->
    <noscript><iframe src="https://www.googletagmanager.com/ns.html?id=GTM-MPJ85VB"
    height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    <!-- End Google Tag Manager (noscript) -->

    <div id="wrapper">
        <div id="OSCSS-canvas"></div>
        <header id="header">
            <div id="header-block">
                <a class="OSCSS-brand" href="{{ url('/') }}" data-nav-label="ロゴ">
                    <img id="logo" src="{{ asset('/img/logo.png') }}" width="140" height="40" alt="Portfolio Network（ポートフォリオ ネットワーク）">
                </a>

                <nav class="header-nav">
                    <div class="header-nav-content">
                        <div class="OSCSS-nav">
                            <a id="OSCSS-nav-search" role="button" tabindex="0" data-nav-label="検索開閉"><img src="/img/search.png" alt="ポートフォリオを検索" width="40" height="40"></a>
                            @guest
                                <a class="OSCSS-nav-item" href="{{ route('login') }}" data-nav-label="ログイン">ログイン</a>
                                <a class="OSCSS-nav-item" href="{{ route('register') }}" data-nav-label="会員登録">会員登録</a>
                            @else
                                <a class="OSCSS-nav-item" href="{{ route('myprofile') }}" data-nav-label="マイページ">マイページ</a>
                                <a class="OSCSS-nav-item" href="{{ route('logout') }}" data-nav-label="ログアウト" onclick="event.preventDefault();document.getElementById('logout-form').submit();">ログアウト</a>
                                <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                                    @csrf
                                </form>
                            @endguest
                        </div>
                    </div>
                </nav>

                <div class="hamburger" data-nav-label="ハンバーガーメニュー">
                    <span></span>
                    <span></span>
                    <span></span>
                </div>
            </div>

            <div id="OSCSS-searcher">
                <form action="{{ route('search') }}" id="GlobalSearcher" method="get">
                    <input name="keyword" class="c-text-input" type="text" id="headerKeyword" placeholder="職種・キーワードを入力してEnter" autocomplete="off">
                    <input style="display:none;" type="submit" value="検索">
                </form>
            </div>
        </header>

        <main>
            @yield('content')
        </main>

        <footer>
            <div class="container">
                <nav class="pc-only">
                    <ul>
                        <li><a class="OSCSS-footer-item" href="{{ route('columns.index') }}">活用コラム</a></li>
                        <li><a class="OSCSS-footer-item" href="{{ route('guide') }}">ご利用ガイド</a></li>
                        <li><a class="OSCSS-footer-item" href="{{ route('contact') }}">お問い合わせ</a></li>
                        <li><a class="OSCSS-footer-item" href="{{ route('company') }}">運営について</a></li>
                        <li><a class="OSCSS-footer-item" href="{{ route('terms') }}">利用規約</a></li>
                        <li><a class="OSCSS-footer-item" href="{{ route('privacypolicy') }}">プライバシーポリシー</a></li>
                    </ul>
                </nav>
                <nav class="sp-only">
                    <ul>
                        <li><a class="OSCSS-footer-item" href="{{ route('columns.index') }}">活用コラム</a></li>
                        <li><a class="OSCSS-footer-item" href="{{ route('guide') }}">ご利用ガイド</a></li>
                        <li><a class="OSCSS-footer-item" href="{{ route('contact') }}">お問い合わせ</a></li>
                        <li><a class="OSCSS-footer-item" href="{{ route('company') }}">運営について</a></li>
                        <li><a class="OSCSS-footer-item" href="{{ route('terms') }}">利用規約</a></li>
                        <li><a class="OSCSS-footer-item" href="{{ route('privacypolicy') }}">プライバシーポリシー</a></li>
                    </ul>
                </nav>
                <div class="OSCSS-footer-rights">&copy; {{ date('Y') }} <a href="https://oscarchair.jp" target="_blank" rel="noopener noreferrer">OSCARCHAIR.JP</a> ALL RIGHTS RESERVED.</div>
            </div>
        </footer>
    </div>
</body>
</html>
