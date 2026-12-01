@extends('layouts.app')

@section('content')
@inject('dateLib', 'App\Libs\DateLib')
<link href="{{ asset('css/welcome.css') }}?v={{ \App\Libs\CommonLib::assetVer('css/welcome.css') }}" rel="stylesheet">
<script src="{{ asset('js/welcome.js') }}?v={{ \App\Libs\CommonLib::assetVer('js/welcome.js') }}" defer></script>

<div class="OSCSS-main-container">
  <!-- Hero Section -->
  <section class="OSCSS-section-hero">
    <div class="OSCSS-hero-overlay"></div>
    <div class="OSCSS-hero-floating-elements">
      <div class="glow-orb orb-1"></div>
      <div class="glow-orb orb-2"></div>
    </div>

    <div class="OSCSS-section-hero-content animate-box-up">
      <div class="hero-badge-pill">
        <span class="badge-dot"></span>
        <span>クリエイターのためのポートフォリオ共有基盤</span>
      </div>

      <h1 class="OSCSS-hero-title">
        あなたの才能を、埋もれさせない。<br>
        <span class="text-gradient">ポートフォリオ</span>で世界と繋がろう。
      </h1>

      <p class="OSCSS-hero-subtitle">
        SNSのタイムラインで流されてしまうには、あなたの作品は惜しすぎる。<br>
        独自ドメインや自作HPを登録し、プロとしての信頼と実績を届けましょう。
      </p>

      <div class="hero-cta-group">
        <a class="btn-modern-primary btn-hero-cta" href="{{ route('register') }}" data-track-cta="hero_register">
          今すぐポートフォリオを登録（無料）
        </a>
        <a class="btn-modern-secondary btn-hero-sub" href="#categories" data-track-cta="hero_discover">
          クリエイターを探す
        </a>
      </div>

      <!-- Quick Search Bar inside Hero -->
      <div class="hero-search-box">
        <form action="{{ route('search') }}" method="get">
          <div class="hero-search-inner">
            <svg class="search-icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="11" cy="11" r="8"></circle>
              <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input name="keyword" type="text" placeholder="職種・スキル・クリエイター名で検索..." autocomplete="off">
            <button type="submit" class="btn-hero-search">検索</button>
          </div>
        </form>
      </div>
    </div>
  </section>

  <!-- Category Pills Section (Crawlable Clean GET Links) -->
  <section id="categories" class="OSCSS-section-categories">
    <div class="OSCSS-section-inner">
      <div class="category-pills-wrapper">
        <span class="category-label">職種から探す:</span>
        <div class="category-pills">
          @foreach(\App\Libs\CommonLib::PORTFOLIO_CATEGORIES as $index => $cat)
            <a href="{{ route('categoryPortfolio', ['slug' => $cat['slug']]) }}"
               class="category-pill-btn"
               data-portfolio-type="{{ $cat['name'] }}">
              {{ $cat['name'] }}
            </a>
          @endforeach
        </div>
      </div>
    </div>
  </section>

  <!-- Latest Portfolios Section -->
  <section class="OSCSS-section-latest">
    <div class="OSCSS-section-inner">
      <div class="OSCSS-section-header">
        <div class="header-tag">
          <span class="pulse-dot"></span>
          <span>DISCOVER TALENTS</span>
        </div>
        <h2 class="OSCSS-section-title">新着の才能</h2>
        <p class="section-subtitle">世界中のクライアントへ発信中の最新ポートフォリオ</p>
      </div>

      <div class="OSCSS-section-latest-list-wrapper">
        @if(count($portfolios) > 0)
          <div class="OSCSS-section-latest-list">
            @foreach($portfolios as $portfolio)
            @php
              $cardTypeName = \App\Libs\CommonLib::getTypeName($portfolio->type, 'クリエイター');
              $cardTitle = $portfolio->title ?: '名称未設定';
            @endphp
            <a href="{{ route('viewPortfolio', ['id' => $portfolio->id]) }}"
               class="OSCSS-portfolio-card-link"
               data-card-section="top_latest"
               data-portfolio-id="{{ $portfolio->id }}"
               data-portfolio-title="{{ $cardTitle }}"
               data-portfolio-type="{{ $cardTypeName }}">
              <div class="OSCSS-section-latest-col">
                <div class="OSCSS-section-latest-col-pic">
                  @if ($portfolio->icon_path == null)
                    <img class="OSCSS-section-latest-col-pic-img" src="{{ asset('img/defaultPortfolioIcon.png') }}" alt="{{ $cardTitle }}（{{ $cardTypeName }}）" loading="lazy"/>
                  @else
                    <img class="OSCSS-section-latest-col-pic-img" src="{{ asset('portfolioimages/'.$portfolio->icon_path) }}" alt="{{ $cardTitle }}（{{ $cardTypeName }}）" loading="lazy"/>
                  @endif
                </div>
                <div class="portfolio-card-info">
                  <span class="portfolio-type-badge">{{ $cardTypeName }}</span>
                  <h3 class="portfolio-card-title">{{ $cardTitle }}</h3>
                  @if($portfolio->description)
                    <p class="portfolio-card-desc">{{ Str::limit($portfolio->description, 60) }}</p>
                  @endif
                </div>
              </div>
            </a>
            @endforeach
          </div>
        @else
          <div class="empty-state-card">
            <p>現在新着ポートフォリオを募集中です。最初のクリエイターとしてあなたのサイトを掲載しましょう！</p>
            <a href="{{ route('register') }}" class="btn-modern-primary" data-track-cta="empty_state_register" style="margin-top: 16px;">ポートフォリオを登録する</a>
          </div>
        @endif
      </div>
    </div>
  </section>

  <!-- 3 Pillars Section -->
  <section class="OSCSS-section-description">
    <div class="OSCSS-section-inner">
      <div class="OSCSS-section-header">
        <div class="header-tag">
          <span>OUR STRATEGY</span>
        </div>
        <h2 class="OSCSS-section-title">「売り出す」を具体化する3つの柱</h2>
        <p class="section-subtitle">単なるリンク集ではない、成果に直結するポートフォリオ活用</p>
      </div>

      <div class="OSCSS-columns-wrapper">
        <div class="OSCSS-columns">
          <div class="OSCSS-columns-col pillar-card">
            <div class="pillar-icon-box icon-search">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
            </div>
            <div class="OSCSS-columns-col-title">
              <h3>「見つかる」プラットフォーム</h3>
            </div>
            <div class="OSCSS-columns-col-desc">
              <p>職種・スキル別に最適化された検索構造により、クライアントや採用担当者が求めるピンポイントな才能として見つけ出されます。</p>
            </div>
          </div>

          <div class="OSCSS-columns-col pillar-card">
            <div class="pillar-icon-box icon-presentation">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h20M4 3v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V3M10 9l5 3-5 3V9z"></path></svg>
            </div>
            <div class="OSCSS-columns-col-title">
              <h3>「伝わる」ポートフォリオ</h3>
            </div>
            <div class="OSCSS-columns-col-desc">
              <p>SNSでは流れてしまう制作背景やデザイン思想、スキルスタックを自分のWebサイトで体系的に証明。プロとしての信頼を獲得します。</p>
            </div>
          </div>

          <div class="OSCSS-columns-col pillar-card">
            <div class="pillar-icon-box icon-connection">
              <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
            </div>
            <div class="OSCSS-columns-col-title">
              <h3>「繋がる」チャンス</h3>
            </div>
            <div class="OSCSS-columns-col-desc">
              <p>あなたの自作HPが24時間365日働く営業拠点となり、直契約の案件獲得や新規コラボレーションの窓口として機能します。</p>
            </div>
          </div>
        </div>

        <!-- Featured Column Teaser -->
        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 18px; padding: 26px 28px; margin-bottom: 32px; display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap;">
          <div style="flex: 1; min-width: 240px;">
            <span style="display: inline-block; padding: 3px 10px; border-radius: 9999px; background: #EEF2FF; color: #4F46E5; font-size: 12px; font-weight: 700; margin-bottom: 8px;">ポートフォリオ活用コラム</span>
            <h3 style="font-size: 1.15rem; font-weight: 800; color: #0F172A; margin: 0 0 6px;">
              <a href="{{ route('columns.show', ['slug' => 'web-ui-designer-portfolio-structure-guide']) }}" style="color: #0F172A; text-decoration: none;">Web・UIデザイナーのポートフォリオに載せるべき5つの構成とケーススタディの書き方</a>
            </h3>
            <p style="font-size: 14px; color: #475569; margin: 0; line-height: 1.6;">採用担当者やクライアントに選ばれる構成設計と実績の伝え方を分かりやすく解説しています。</p>
          </div>
          <a href="{{ route('columns.index') }}" class="btn-modern-secondary" style="white-space: nowrap;">コラム一覧を見る</a>
        </div>

        <div class="OSCSS-cta-banner">
          <div class="cta-banner-content">
            <h3>あなたの作品と才能を、今すぐ登録しませんか？</h3>
            <p>わずか1分で登録完了。所有者認証を通じて、本物の信頼をクリエイティブに。</p>
          </div>
          <a class="btn-modern-primary btn-cta-banner" href="{{ route('register') }}" data-track-cta="bottom_banner_register">無料アカウントを作成する</a>
        </div>
      </div>
    </div>
  </section>
</div>
@endsection
