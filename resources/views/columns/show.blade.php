@extends('layouts.app')

@section('content')
<link href="{{ asset('css/columns.css') }}?v={{ \App\Libs\CommonLib::assetVer('css/columns.css') }}" rel="stylesheet">

<div class="columns-page-wrapper">
  <div class="OSCSS-section-inner">
    <div class="column-article-shell">

      <nav class="column-breadcrumb" aria-label="パンくずリスト">
        <a href="{{ url('/') }}">トップ</a>
        <span class="column-breadcrumb-sep">/</span>
        <a href="{{ route('columns.index') }}">ポートフォリオ活用コラム</a>
        <span class="column-breadcrumb-sep">/</span>
        <span>{{ $article['category'] }}</span>
      </nav>

      <article class="column-article-card animate-box-up">
        <header class="column-article-header">
          <div class="column-card-meta">
            <span class="column-cat-badge">{{ $article['category'] }}</span>
            <span class="column-meta-text">公開日: {{ $article['published_at'] }}</span>
            <span class="column-meta-text">読了目安: {{ $article['reading_time'] }}</span>
          </div>
          <h1 class="column-article-title">{{ $article['title'] }}</h1>
        </header>

        <p class="column-article-lead">{{ $article['lead'] }}</p>

        <nav class="column-toc" aria-label="目次">
          <div class="column-toc-title">この記事の目次</div>
          <ol>
            @foreach($article['sections'] as $sec)
              <li><a href="#{{ $sec['id'] }}">{{ $sec['heading'] }}</a></li>
            @endforeach
          </ol>
        </nav>

        @foreach($article['sections'] as $sec)
          <section id="{{ $sec['id'] }}" class="column-section">
            <h2>{{ $sec['heading'] }}</h2>

            @foreach($sec['paragraphs'] ?? [] as $para)
              <p>{{ $para }}</p>
            @endforeach

            @if(!empty($sec['subblocks']))
              @foreach($sec['subblocks'] as $sub)
                <div class="column-subblock">
                  <h3>{{ $sub['subheading'] }}</h3>
                  <p>{{ $sub['body'] }}</p>
                </div>
              @endforeach
            @endif

            @if(!empty($sec['checklist']))
              <div class="column-checklist-box">
                @if(!empty($sec['checklist_title']))
                  <div class="column-checklist-title">{{ $sec['checklist_title'] }}</div>
                @endif
                <ul>
                  @foreach($sec['checklist'] as $item)
                    <li>{{ $item }}</li>
                  @endforeach
                </ul>
              </div>
            @endif

            @if(!empty($sec['comparison']))
              <div class="column-comparison-grid">
                <div class="column-compare-card is-bad">
                  <div class="column-compare-label">✕ {{ $sec['comparison']['bad_title'] }}</div>
                  <p>{{ $sec['comparison']['bad_text'] }}</p>
                </div>
                <div class="column-compare-card is-good">
                  <div class="column-compare-label">◯ {{ $sec['comparison']['good_title'] }}</div>
                  <p>{{ $sec['comparison']['good_text'] }}</p>
                </div>
              </div>
            @endif
          </section>
        @endforeach

        <!-- 記事末尾のGA4読了計測マーカー -->
        <div class="column-article-end"
             data-article-slug="{{ $article['slug'] }}"
             data-article-category="{{ $article['category_slug'] }}"></div>

        @if(!empty($relatedCategories))
          <div class="column-related-categories">
            <h2 class="column-related-title">関連する職種カテゴリーからポートフォリオを探す</h2>
            <div class="column-category-pills">
              @foreach($relatedCategories as $cat)
                <a href="{{ route('categoryPortfolio', ['slug' => $cat['slug']]) }}"
                   class="category-pill-btn"
                   data-portfolio-type="{{ $cat['name'] }}">
                  {{ $cat['name'] }}の一覧を見る
                </a>
              @endforeach
            </div>
          </div>
        @endif

        @if(!empty($otherArticles))
          <div class="column-other-articles">
            <h2 class="column-related-title">あわせて読みたい他のコラム</h2>
            <div class="column-other-list">
              @foreach($otherArticles as $other)
                <a href="{{ route('columns.show', ['slug' => $other['slug']]) }}" class="column-other-card">
                  <div class="column-other-meta">
                    <span class="column-cat-badge">{{ $other['category'] }}</span>
                    <span class="column-meta-text">{{ $other['reading_time'] }}</span>
                  </div>
                  <div class="column-other-name">{{ $other['title'] }}</div>
                </a>
              @endforeach
            </div>
          </div>
        @endif

        <div class="column-cta-box">
          <div class="column-cta-text">
            <h3>あなたのポートフォリオを今すぐ公開しよう</h3>
            <p>無料登録後、サイトURLを入力するだけでタイトル・紹介文・OGP画像を自動取得。独自ドメインや自作Webサイトの魅力を最大限に届けられます。</p>
          </div>
          <a href="{{ route('register') }}" class="column-cta-btn" data-track-cta="column_article_register">
            無料でポートフォリオを登録
          </a>
        </div>
      </article>

    </div>
  </div>
</div>
@endsection
