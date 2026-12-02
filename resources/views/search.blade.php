@extends('layouts.app')

@section('content')
@inject('dateLib', 'App\Libs\DateLib')
<link href="{{ asset('css/search.css') }}?v={{ \App\Libs\CommonLib::assetVer('css/search.css') }}" rel="stylesheet">

<div class="search-page-wrapper">
  <div class="OSCSS-section-inner">

    <!-- SEO Heading & Category Intro -->
    <div class="search-seo-header animate-box-up" style="margin-bottom: 20px;">
      <h1 style="font-size: 1.5rem; font-weight: 800; color: #0f172a; margin-bottom: 6px;">
        {{ $heading ?? '公開ポートフォリオ・クリエイター検索一覧' }}
      </h1>
      @if(!empty($category_intro))
        <p style="font-size: 0.92rem; color: #475569; margin-bottom: 12px; line-height: 1.6;">
          {{ $category_intro }}
        </p>
      @endif
      <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px;">
        <a href="{{ route('search') }}"
           class="category-pill-btn"
           style="display: inline-block; padding: 5px 12px; font-size: 12.5px; font-weight: 600; border-radius: 9999px; text-decoration: none; border: 1px solid {{ ($type ?? 999) == 999 ? '#4f46e5' : '#e2e8f0' }}; background: {{ ($type ?? 999) == 999 ? '#eef2ff' : '#ffffff' }}; color: {{ ($type ?? 999) == 999 ? '#4f46e5' : '#475569' }};"
           data-portfolio-type="すべての職種">
          すべて
        </a>
        @foreach(\App\Libs\CommonLib::PORTFOLIO_CATEGORIES as $idx => $cat)
          <a href="{{ route('categoryPortfolio', ['slug' => $cat['slug']]) }}"
             class="category-pill-btn"
             style="display: inline-block; padding: 5px 12px; font-size: 12.5px; font-weight: 600; border-radius: 9999px; text-decoration: none; border: 1px solid {{ (isset($type) && (int)$type === $idx) ? '#4f46e5' : '#e2e8f0' }}; background: {{ (isset($type) && (int)$type === $idx) ? '#eef2ff' : '#ffffff' }}; color: {{ (isset($type) && (int)$type === $idx) ? '#4f46e5' : '#475569' }};"
             data-portfolio-type="{{ $cat['name'] }}">
            {{ $cat['name'] }}
          </a>
        @endforeach
      </div>
    </div>

    <!-- Search Filter Box -->
    <div class="search-filter-box animate-box-up">
      <form action="{{ route('search') }}" id="searcher" method="get" class="search-filter-form">
        <div class="search-input-wrapper">
          <svg class="search-input-icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
          <input name="keyword" type="text" id="keyword" value="{{ $keyword ?? '' }}" placeholder="キーワードで検索（スキル、クリエイター名など）" autocomplete="off">
        </div>

        <div class="search-select-wrapper">
          <select name="type" id="portfolioType">
            <option value="999">すべての職種</option>
            @if(isset($portfolioTypes))
              @for($i = 0; $i < count($portfolioTypes); $i++)
                <option value="{{ $i }}" {{ (isset($type) && (int)$type !== 999 && (int)$i === (int)$type) ? 'selected' : '' }}>{{ $portfolioTypes[$i] }}</option>
              @endfor
            @endif
          </select>
        </div>

        <button type="submit" class="btn-search-submit">絞り込み検索</button>
      </form>
    </div>

    <!-- Results Header -->
    <div class="search-results-header animate-box-up">
      <h2 class="search-results-count">
        検索結果: <span>{{ $portfolios->total() }}</span> 件
      </h2>
    </div>

    <!-- Card Grid -->
    @if($portfolios->count() > 0)
      <div class="search-card-grid">
        @foreach($portfolios as $portfolio)
          @php
            $cardTypeName = \App\Libs\CommonLib::getTypeName($portfolio->type, 'クリエイター');
            $cardTitle = $portfolio->title ?: '名称未設定';
          @endphp
          <a href="{{ route('viewPortfolio', ['id' => $portfolio->id]) }}"
             class="search-card animate-box-up"
             data-card-section="search_results"
             data-portfolio-id="{{ $portfolio->id }}"
             data-portfolio-title="{{ $cardTitle }}"
             data-portfolio-type="{{ $cardTypeName }}">
            <div class="search-card-thumb">
              @if ($portfolio->icon_path == null)
                <img src="{{ asset('img/defaultPortfolioIcon.png') }}" alt="{{ $cardTitle }}（{{ $cardTypeName }}）" loading="lazy"/>
              @else
                <img src="{{ asset('portfolioimages/'.$portfolio->icon_path) }}" alt="{{ $cardTitle }}（{{ $cardTypeName }}）" loading="lazy"/>
              @endif
            </div>
            <div class="search-card-body">
              <span class="search-card-type">{{ $cardTypeName }}</span>
              <h3 class="search-card-title">{{ $cardTitle }}</h3>
              @if($portfolio->description)
                <p class="search-card-desc">{{ Str::limit($portfolio->description, 70) }}</p>
              @endif
            </div>
          </a>
        @endforeach
      </div>

      <!-- Pagination -->
      <div class="search-pagination animate-box-up">
        {{ $portfolios->appends(['keyword' => $keyword ?? '', 'type' => $type ?? 999])->onEachSide(1)->links('pagination.pc') }}
      </div>
    @else
      <div class="search-empty-state animate-box-up">
        <div class="search-empty-icon">🔍</div>
        <p>現在この条件で公開中のポートフォリオはまだ登録されていません。<br>あなたのポートフォリオサイトを最初の作品として無料掲載してみませんか？</p>
        <div style="margin-top: 16px;">
          <a href="{{ route('register') }}" class="btn btn-primary" data-track-cta="search_empty_register" style="border-radius: 9999px; padding: 10px 24px; font-weight: 600;">無料でポートフォリオを掲載する</a>
        </div>
      </div>
    @endif

    @if(!empty($category_guide))
      <!-- 職種別ポートフォリオ見どころ・制作ポイント -->
      <section class="category-guide-section animate-box-up" aria-label="{{ $category_name ?? '職種' }}のポートフォリオ解説">
        <div class="category-guide-header">
          <span class="category-guide-eyebrow">CREATOR &amp; CLIENT GUIDE</span>
          <h2 class="category-guide-title">{{ $category_name ?? 'クリエイター' }}のポートフォリオで見るべき・伝えるべき3つのポイント</h2>
          <p class="category-guide-lead">{{ $category_guide['audience_note'] }}</p>
        </div>

        <div class="category-checkpoints-grid">
          @foreach($category_guide['checkpoints'] as $idx => $cp)
            <article class="category-checkpoint-card">
              <span class="category-checkpoint-num">0{{ $idx + 1 }}</span>
              <h3 class="category-checkpoint-title">{{ $cp['title'] }}</h3>
              <p class="category-checkpoint-body">{{ $cp['body'] }}</p>
            </article>
          @endforeach
        </div>

        @if(!empty($category_guide['faqs']))
          <div class="category-faq-block">
            <h2 class="category-faq-title">{{ $category_name ?? 'クリエイター' }}のポートフォリオに関するよくある質問（FAQ）</h2>
            <div class="category-faq-list">
              @foreach($category_guide['faqs'] as $faqIdx => $faq)
                <details class="category-faq-item" {{ $faqIdx === 0 ? 'open' : '' }}>
                  <summary class="category-faq-question">
                    <span>Q. {{ $faq['q'] }}</span>
                    <span class="category-faq-toggle" aria-hidden="true">+</span>
                  </summary>
                  <div class="category-faq-answer">
                    <p>{{ $faq['a'] }}</p>
                  </div>
                </details>
              @endforeach
            </div>
          </div>
        @endif

        @if(!empty($related_columns))
          <div class="category-related-columns">
            <h3 class="category-related-title">あわせて読みたい関連コラム</h3>
            <div class="category-related-list">
              @foreach($related_columns as $relCol)
                <a href="{{ route('columns.show', ['slug' => $relCol['slug']]) }}" class="category-related-card">
                  <span class="category-related-cat">{{ $relCol['category'] }}</span>
                  <span class="category-related-name">{{ $relCol['title'] }}</span>
                  <span class="category-related-arrow">記事を読む →</span>
                </a>
              @endforeach
            </div>
          </div>
        @endif

        <div class="category-bottom-cta">
          <div class="category-bottom-cta-text">
            <h3>{{ $category_name ?? 'クリエイター' }}としてポートフォリオを公開しませんか？</h3>
            <p>独自サイトやノーコードサイトのURLを入力するだけでOGP情報を自動取得。metaタグ・認定バッジ・HTMLファイルのいずれかで数分で認証公開できます。</p>
          </div>
          <div class="category-bottom-cta-actions">
            @guest
              <a href="{{ route('register') }}" class="btn-category-cta-primary" data-track-cta="category_guide_register">無料で掲載をはじめる</a>
            @else
              <a href="{{ route('myprofile') }}" class="btn-category-cta-primary" data-track-cta="category_guide_myprofile">マイページから登録する</a>
            @endguest
            <a href="{{ route('columns.index') }}" class="btn-category-cta-secondary">活用コラムを見る</a>
          </div>
        </div>
      </section>
    @endif

  </div>
</div>
@endsection
