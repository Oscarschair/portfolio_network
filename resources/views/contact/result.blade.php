@extends('layouts.app')

@section('content')
@inject('dateLib', 'App\Libs\DateLib')
<link href="{{ asset('css/contact.css') }}?v={{ \App\Libs\CommonLib::assetVer('css/contact.css') }}" rel="stylesheet">
<div class="container">
<div class="justify-content-center">
  <div class="OSCSS-content-box">
    <div class="OSCSS-content-box-inner">
      <h1 class="animate-box-up" style="font-size: 1.5rem; font-weight: 700;">お問い合わせ送信完了</h1>
      <hr>
      <h2 style="font-size: 1.15rem; margin-bottom: 8px;">ありがとうございます。</h2>
      <p>お問い合わせ内容が送信されました。</p>
      <div style="margin-top: 20px;">
        <a href="{{ route('welcome') }}" class="btn btn-primary">トップページへ戻る</a>
      </div>
    </div>
  </div>
</div>
</div>
@endsection
