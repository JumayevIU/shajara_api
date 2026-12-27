@extends('content.layout')
@section('main')
<article>
  <h1>{{ $page['title'] }}</h1>
  @yield('content')
  @include('partials.faq')
  <aside class="cta">
    <h2>Oila daraxtini telefonda tuzing</h2>
    <p>Qarindoshlarni birma-bir qo'shasiz, havola yuborasiz va butun oila bitta shajarani birga to'ldiradi. Bepul, Telegram ichida ochiladi.</p>
    <a class="btn" href="{{ config('content.telegram') }}">Telegram'da ochish</a>
    <a class="btn ghost" href="/app" rel="nofollow">Brauzerda sinab ko'rish</a>
  </aside>
  <h2>Yana o'qing</h2>
  <ul>
    @foreach (config('content.pages') as $link => $item)
      @if ($link !== $path)<li><a href="/{{ $link }}">{{ $item['title'] }}</a></li>@endif
    @endforeach
  </ul>
  <p class="note">Yangilangan: <time datetime="{{ $page['updated'] }}">{{ date('d.m.Y', strtotime($page['updated'])) }}</time></p>
</article>
@endsection
