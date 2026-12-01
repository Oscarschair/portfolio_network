@extends('layouts.app')

@section('content')
<link href="{{ asset('css/columns.css') }}?v={{ \App\Libs\CommonLib::assetVer('css/columns.css') }}" rel="stylesheet">

<div class="columns-page-wrapper">
  <div class="OSCSS-section-inner">

    <nav class="column-breadcrumb" aria-label="パンくずリスト">
      <a href="{{ url('/') }}">トップ</a>
      <span class="column-breadcrumb-sep">/</span>
      <span>ポートフォリオ活用コラム</span>
    </nav>

    <div class="columns-hero-box animate-box-up">
      <div class="columns-hero-pill">CREATOR KNOWLEDGE</div>
      <h1 class="columns-hero-title">ポートフォリオ活用コラム</h1>
      <p class="columns-hero-lead">
        「見つかる・伝わる・繋がる」を実現するための、ポートフォリオ設計・ケーススタディの書き方・公開後の露出強化ノウハウをお届けします。
      </p>
    </div>

    <div class="columns-grid">
      @foreach($articles as $article)
        <a href="{{ route('columns.show', ['slug' => $article['slug']]) }}" class="column-card animate-box-up">
          <div class="column-card-meta">
            <span class="column-cat-badge">{{ $article['category'] }}</span>
            <span class="column-meta-text">{{ $article['published_at'] }} ・ {{ $article['reading_time'] }}</span>
          </div>
          <h2 class="column-card-title">{{ $article['title'] }}</h2>
          <p class="column-card-summary">{{ $article['summary'] }}</p>
          <span class="column-card-readmore">
            記事を読む
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
          </span>
        </a>
      @endforeach
    </div>

    <div class="column-related-categories animate-box-up" style="border-top: 1px solid #E2E8F0; padding-top: 28px;">
      <h2 class="column-related-title">職種別の公開ポートフォリオを見る</h2>
      <div class="column-category-pills">
        @foreach($categories as $cat)
          <a href="{{ route('categoryPortfolio', ['slug' => $cat['slug']]) }}"
             class="category-pill-btn"
             data-portfolio-type="{{ $cat['name'] }}">
            {{ $cat['name'] }}
          </a>
        @endforeach
      </div>
    </div>

    <div class="column-cta-box animate-box-up">
      <div class="column-cta-text">
        <h3>あなたのポートフォリオサイトを無料で掲載しませんか？</h3>
        <p>URLを入力するだけでタイトル・紹介文・OGP画像を自動読み込み。あなたの作品を必要としている発注者・採用担当者へ届けましょう。</p>
      </div>
      <a href="{{ route('register') }}" class="column-cta-btn" data-track-cta="columns_index_register">
        無料で登録をはじめる
      </a>
    </div>

  </div>
</div>
@endsection
