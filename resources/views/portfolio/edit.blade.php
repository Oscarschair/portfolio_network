@extends('layouts.app')

@section('content')
@inject('dateLib', 'App\Libs\DateLib')
<link href="{{ asset('css/editportfolio.css') }}?v={{ \App\Libs\CommonLib::assetVer('css/editportfolio.css') }}" rel="stylesheet">
<script src="{{ asset('js/filechecker.js') }}?v={{ \App\Libs\CommonLib::assetVer('js/filechecker.js') }}" defer></script>

<div class="container">
    <div class="justify-content-center">
      @if ($portfolio->user_id == $user->id)
      <div class="edit-portfolio-card animate-box-up">
        <h2 class="edit-section-title" style="color: #0F172A;">
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#4F46E5" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
          ポートフォリオ編集・認証
        </h2>

        @php
          $topNotice = session('portfolio_add_notice') ?? ($meta_refresh_notice ?? ($verify_success_notice ?? null));
          $isVerifySuccessNotice = !empty($verify_success_notice) && !session('portfolio_add_notice') && empty($meta_refresh_notice);
          $shareUrl = route('viewPortfolio', ['id' => $portfolio->id]);
          $shareTitle = $portfolio->title ?: ($user->name . 'のポートフォリオ');
          $shareTypeName = \App\Libs\CommonLib::getTypeName($portfolio->type, 'クリエイター');
          $shareDesc = $portfolio->description
            ? \Illuminate\Support\Str::limit(preg_replace('/\s+/u', ' ', trim($portfolio->description)), 85)
            : "{$user->name}（{$shareTypeName}）の登録ポートフォリオ「{$shareTitle}」の詳細ページです。";
          $shareThumbUrl = $portfolio->icon_path
            ? asset('portfolioimages/' . $portfolio->icon_path)
            : asset('img/hero-visual.png');
          $shareHost = parse_url($shareUrl, PHP_URL_HOST) ?: 'portfolio-network.oscarchair.jp';
          $xShareText = "Portfolio Networkに「{$shareTitle}」（{$shareTypeName}）を公開しました！制作実績やプロフィールを掲載しています。";
          $xIntentUrl = 'https://twitter.com/intent/tweet?text=' . rawurlencode($xShareText) . '&url=' . rawurlencode($shareUrl) . '&hashtags=PortfolioNetwork,ポートフォリオ';
        @endphp
        @if($isVerifySuccessNotice)
          @include('portfolio.partials.share_banner', [
            'isCelebration' => true,
            'pillText' => '所有者認証・公開完了',
            'leadText' => $verify_success_notice . ' X（旧Twitter）で公開をシェアして、発注者や採用担当者に作品を届けましょう。',
            'xButtonLabel' => 'Xで公開をワンクリックシェア',
            'shareThumbUrl' => $shareThumbUrl,
            'shareTitle' => $shareTitle,
            'shareHost' => $shareHost,
            'creatorName' => $user->name,
            'shareDesc' => $shareDesc,
            'xIntentUrl' => $xIntentUrl,
            'shareUrl' => $shareUrl,
            'portfolioId' => $portfolio->id,
          ])
        @elseif($topNotice)
          <div style="background: #EEF2FF; border: 1px solid #C7D2FE; color: #1E1B4B; padding: 12px 16px; border-radius: 12px; font-size: 0.92rem; line-height: 1.6; margin-bottom: 20px; font-weight: 500;">
            {{ $topNotice }}
          </div>
        @endif

        <div class="edit-form-grid">
          
          <!-- サムネイル画像 -->
          <div class="edit-field-item">
            <div class="edit-field-label">サムネイル画像</div>
            <div class="edit-field-content">
              <div class="edit-icon-preview">
                @if ($portfolio->icon_path == null)
                  <img src="{{ asset('img/defaultPortfolioIcon.png') }}" alt="サムネイル"/>
                @else
                  <img src="{{ asset('portfolioimages/'.$portfolio->icon_path) }}" alt="サムネイル"/>
                @endif
              </div>
              <form action="{{ route('editPortfolio', ['id' => $portfolio->id])}}" id="PortfolioModForm_icon" method="post" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="updateMethod" value="iconupload">
                <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                  <input type="file" id="file" name="file" class="form-control" style="max-width: 320px;" required accept="image/jpeg, image/png">
                  <button name="submit" class="btn btn-primary btn-sm" type="submit">アップロード</button>
                </div>
              </form>
            </div>
          </div>

          <!-- URL -->
          <div class="edit-field-item">
            <div class="edit-field-label">URL</div>
            <div class="edit-field-content">
              <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
                <a href="{{$portfolio->url}}" target="_blank" rel="noopener noreferrer" style="color: var(--color-primary, #4f46e5); text-decoration: underline; word-break: break-all; font-weight: 500;">
                  {{$portfolio->url}}
                </a>
                <form action="{{ route('editPortfolio', ['id' => $portfolio->id])}}" id="PortfolioModForm_refreshMeta" method="post" style="margin: 0;">
                  @csrf
                  <input type="hidden" name="updateMethod" value="refreshMeta">
                  <button type="submit" class="btn btn-secondary btn-sm" style="white-space: nowrap;">URLからメタ情報を再取得</button>
                </form>
              </div>
            </div>
          </div>

          <!-- タイトル -->
          <div class="edit-field-item">
            <div class="edit-field-label">タイトル</div>
            <div class="edit-field-content">
              <form action="{{ route('editPortfolio', ['id' => $portfolio->id])}}" id="PortfolioModForm_title" method="post">
                @csrf
                <input type="hidden" name="updateMethod" value="editTitle">
                <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                  <input name="title" value="{{$portfolio->title}}" class="form-control" style="flex: 1; min-width: 240px;" type="text" id="portfolioTitle" required placeholder="タイトルを入力" maxlength="100">
                  <button name="submit" class="btn btn-primary btn-sm" type="submit">タイトル変更</button>
                </div>
              </form>
            </div>
          </div>

          <!-- 詳細内容 -->
          <div class="edit-field-item">
            <div class="edit-field-label">詳細内容</div>
            <div class="edit-field-content">
              <form action="{{ route('editPortfolio', ['id' => $portfolio->id])}}" id="PortfolioModForm_description" method="post">
                @csrf
                <input type="hidden" name="updateMethod" value="editDescription">
                <textarea rows="4" name="description" class="form-control" id="portfolioDescription" required placeholder="ポートフォリオのコンセプトや担当範囲などを入力" maxlength="5000">{{$portfolio->description}}</textarea>
                <div style="margin-top: 8px;">
                  <button name="submit" class="btn btn-primary btn-sm" type="submit">詳細内容を変更</button>
                </div>
              </form>
            </div>
          </div>

          <!-- 職種・タイプ -->
          <div class="edit-field-item">
            <div class="edit-field-label">職種・タイプ</div>
            <div class="edit-field-content">
              <form action="{{ route('editPortfolio', ['id' => $portfolio->id])}}" id="PortfolioModForm_type" method="post">
                @csrf
                <input type="hidden" name="updateMethod" value="editType">
                <div style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                  <select name="type" id="portfolioType" class="form-control" style="max-width: 260px;">
                    @for($i = 0; $i < count($portfolioTypes); $i++)
                      <option value="{{$i}}" {{ $i == $portfolio->type ? 'selected' : '' }}>{{$portfolioTypes[$i]}}</option>
                    @endfor
                  </select>
                  <button name="submit" class="btn btn-primary btn-sm" type="submit">タイプを変更</button>
                </div>
              </form>
            </div>
          </div>

          <!-- 所有者認証 -->
          <div class="edit-field-item">
            <div class="edit-field-label">所有者認証</div>
            <div class="edit-field-content">
              @if ($portfolio->verified_at == null)
                @if ($portfolio->failed_at != null)
                  <span class="status-badge failed">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
                    認証失敗: {{$portfolio->failed_message}}
                  </span>
                @else
                  <span class="status-badge unverified">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                    未認証（所有権の確認が必要です）
                  </span>
                @endif

                <div class="auth-info-card">
                  <p style="margin-bottom: 6px; font-weight: 700; color: #0F172A;">いずれか1つの方法で所有権を確認し、下の「今すぐ認証する」を押してください</p>
                  <p style="margin-bottom: 14px; font-size: 0.85rem; color: #475569;">STUDIO・WordPress・Wix・GitHub Pages 等、ファイルを直接置けないサービスでも「方法1」または「方法2」で数分で認証できます。</p>

                  <div class="auth-methods-list">
                    <!-- 方法1: metaタグ -->
                    <div class="auth-method-box">
                      <div class="auth-method-header">
                        <span class="auth-method-badge recommended">おすすめ</span>
                        <strong>方法1：&lt;meta&gt; タグをサイトの &lt;head&gt; 内に設置</strong>
                      </div>
                      <p class="auth-method-desc">サイトのカスタムコード（&lt;head&gt;内）に以下のタグを貼り付けて公開してください。</p>
                      <div class="auth-code-row">
                        <code id="metaTagSnippetCode" class="auth-code-block">{{ $metaTagSnippet }}</code>
                        <button type="button" class="btn btn-secondary btn-sm js-copy-code" data-copy-target="#metaTagSnippetCode" data-verify-step="copy_meta_tag" data-portfolio-id="{{ $portfolio->id }}">コピー</button>
                      </div>
                    </div>

                    <!-- 方法2: 認定バッジリンク -->
                    <div class="auth-method-box">
                      <div class="auth-method-header">
                        <span class="auth-method-badge">ノーコード対応</span>
                        <strong>方法2：認定リンクバッジをページ内に設置</strong>
                      </div>
                      <p class="auth-method-desc">フッターやプロフィール欄などに以下のリンクまたはHTMLコードを設置してください（このポートフォリオ詳細ページへのリンクであればテキストリンクでも認証可能です）。</p>
                      <div class="auth-badge-preview">
                        <span class="auth-badge-preview-label">表示イメージ：</span>
                        {!! $badgeHtmlSnippet !!}
                      </div>
                      <div class="auth-code-row">
                        <code id="badgeHtmlSnippetCode" class="auth-code-block">{{ $badgeHtmlSnippet }}</code>
                        <button type="button" class="btn btn-secondary btn-sm js-copy-code" data-copy-target="#badgeHtmlSnippetCode" data-verify-step="copy_badge_link" data-portfolio-id="{{ $portfolio->id }}">コピー</button>
                      </div>
                    </div>

                    <!-- 方法3: HTMLファイル配置 -->
                    <div class="auth-method-box">
                      <div class="auth-method-header">
                        <span class="auth-method-badge">独自サーバー向け</span>
                        <strong>方法3：認証用HTMLファイルをアップロード</strong>
                      </div>
                      <p class="auth-method-desc">ダウンロードした <code>{{ $portfolio->first_token }}.html</code> をサイトのルートディレクトリへ配置してください。</p>
                      <form action="{{ route('editPortfolio', ['id' => $portfolio->id])}}" id="PortfolioModForm_downloadAuthentication" method="post" style="margin-top: 8px;">
                        @csrf
                        <input type="hidden" name="updateMethod" value="downloadAuthentication">
                        <button name="submit" class="btn btn-secondary btn-sm" type="submit">認証用ファイルをダウンロード</button>
                      </form>
                    </div>
                  </div>
                </div>

                <div class="btn-group-row">
                  <form action="{{ route('editPortfolio', ['id' => $portfolio->id])}}" id="PortfolioModForm_authenticateNow" method="post">
                    @csrf
                    <input type="hidden" name="updateMethod" value="authenticateNow">
                    <button name="submit" class="btn btn-primary" type="submit">今すぐ認証して公開する</button>
                  </form>
                </div>
              @else
                <div class="verified-status-row">
                  <span class="status-badge verified">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    認証完了 ({{$portfolio->verified_at}})
                  </span>
                  @if(!$isVerifySuccessNotice && $portfolio->display_flag)
                    @include('portfolio.partials.share_banner', [
                      'isCelebration' => false,
                      'pillText' => 'SNS拡散・OGPカードプレビュー',
                      'leadText' => '以下のOGPカード付きで公開ページをX（旧Twitter）に投稿できます。',
                      'xButtonLabel' => 'Xで公開をシェアする',
                      'shareThumbUrl' => $shareThumbUrl,
                      'shareTitle' => $shareTitle,
                      'shareHost' => $shareHost,
                      'creatorName' => $user->name,
                      'shareDesc' => $shareDesc,
                      'xIntentUrl' => $xIntentUrl,
                      'shareUrl' => $shareUrl,
                      'portfolioId' => $portfolio->id,
                    ])
                  @else
                    <div class="verified-actions-row">
                      <a href="{{ $shareUrl }}" class="btn btn-secondary btn-sm">公開ページを見る</a>
                      <button type="button" class="btn btn-secondary btn-sm js-copy-share-url" data-copy-text="{{ $shareUrl }}" data-portfolio-id="{{ $portfolio->id }}">公開URLをコピー</button>
                      <a href="{{ $xIntentUrl }}" target="_blank" rel="noopener noreferrer" class="btn-x-share js-social-share" data-share-platform="x_twitter" data-portfolio-id="{{ $portfolio->id }}">
                        <svg width="14" height="14" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"></path></svg>
                        <span>Xで公開をシェアする</span>
                      </a>
                    </div>
                  @endif
                </div>
              @endif
            </div>
          </div>

          <!-- 公開設定 -->
          @if ($portfolio->verified_at != null)
          <div class="edit-field-item">
            <div class="edit-field-label">公開設定</div>
            <div class="edit-field-content">
              <form action="{{ route('editPortfolio', ['id' => $portfolio->id])}}" id="PortfolioModForm_switchDisplay" method="POST">
                @csrf
                <input type="hidden" name="updateMethod" value="switchDisplay">
                <div class="toggle-switch-wrapper">
                  <label class="toggle-switch">
                    <input type="checkbox" id="displaySwitcher" name="displaySwitcher" onchange="document.getElementById('PortfolioModForm_switchDisplay').submit();" {{ $portfolio->display_flag ? 'checked' : '' }}>
                    <span class="slider"></span>
                  </label>
                  <span style="font-size: 0.95rem; font-weight: 600; color: {{ $portfolio->display_flag ? '#0F172A' : '#64748B' }};">
                    {{ $portfolio->display_flag ? '公開中（全体に表示されています）' : '非公開（マイページのみ）' }}
                  </span>
                </div>
              </form>
            </div>
          </div>
          @endif

        </div>
      </div>
      @else
      <div class="edit-portfolio-card" style="text-align: center; padding: 60px 20px;">
        <div style="font-size: 2.5rem; margin-bottom: 16px;">🚫</div>
        <h3 style="color: #0F172A; margin-bottom: 8px;">権限がありません</h3>
        <p style="color: var(--text-muted, #94a3b8);">このポートフォリオを編集する権限がありません。適切なアカウントでログインしてください。</p>
        <div style="margin-top: 24px;">
          <a href="{{ route('logout') }}" onclick="event.preventDefault();document.getElementById('logout-form').submit();" class="btn btn-secondary">別のアカウントでログイン</a>
          <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
            @csrf
          </form>
        </div>
      </div>
      @endif
    </div>
</div>
@endsection
