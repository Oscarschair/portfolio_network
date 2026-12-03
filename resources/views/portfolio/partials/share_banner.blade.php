<div class="verify-share-banner {{ !empty($isCelebration) ? 'is-celebration' : '' }}" @if(!empty($isCelebration)) role="region" aria-label="公開完了シェアバナー" @endif>
  <div class="verify-share-banner-head">
    <span class="verify-share-pill {{ empty($isCelebration) ? 'is-subtle' : '' }}">{{ $pillText }}</span>
    <p class="verify-share-lead">{{ $leadText }}</p>
  </div>
  <div class="ogp-share-preview">
    <div class="ogp-share-thumb">
      <img src="{{ $shareThumbUrl }}" alt="{{ $shareTitle }} OGPプレビュー">
    </div>
    <div class="ogp-share-meta">
      <span class="ogp-share-domain">{{ $shareHost }}</span>
      <strong class="ogp-share-title">{{ $shareTitle }}（{{ $creatorName }}）</strong>
      <span class="ogp-share-desc">{{ $shareDesc }}</span>
    </div>
  </div>
  <div class="verify-share-actions">
    <a href="{{ $xIntentUrl }}" target="_blank" rel="noopener noreferrer" class="btn-x-share js-social-share" data-share-platform="x_twitter" data-portfolio-id="{{ $portfolioId }}">
      <svg width="15" height="15" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"></path></svg>
      <span>{{ $xButtonLabel }}</span>
    </a>
    <button type="button" class="btn btn-secondary btn-sm js-copy-share-url" data-copy-text="{{ $shareUrl }}" data-portfolio-id="{{ $portfolioId }}">公開URLをコピー</button>
    <a href="{{ $shareUrl }}" class="btn btn-secondary btn-sm">公開ページを見る</a>
  </div>
</div>
