<!doctype html>
@php($cyrillic ??= false)
<html lang="{{ $cyrillic ? 'uz-Cyrl' : 'uz' }}">
<head>
  <meta charset="utf-8">
  @if ($path === '')
  {{-- Telegram'dagi tugma shu manzilni #tgWebApp... bilan ochadi: darrov ilovaga o'tamiz --}}
  <script>if (location.hash.indexOf('tgWebApp') > -1) location.replace('/app' + location.search + location.hash);</script>
  @endif
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#20684c">
  @include('partials.seo')
  @include('partials.fonts')
  <link rel="stylesheet" href="/css/site.css?v={{ substr(md5_file(public_path('css/site.css')), 0, 8) }}">
</head>
<body>
  <header class="wrap top">
    <a href="/" class="brand"><img src="/img/icon.svg" alt="" width="34" height="34"> Shajara</a>
    <nav>
      <a href="/shajara-tuzish">Qo'llanma</a>
      <a href="{{ $cyrillic ? '/'.$path : rtrim('/kr/'.$path, '/') }}" data-lang hreflang="{{ $cyrillic ? 'uz' : 'uz-Cyrl' }}"><span translate="no">{{ $cyrillic ? 'Lotincha' : 'Кириллча' }}</span></a>
    </nav>
  </header>
  <main class="wrap">
    @yield('main')
  </main>
  <footer class="wrap">
    <nav>
      @foreach (config('content.pages') as $link => $item)
        <a href="/{{ $link }}">{{ $item['nav'] }}</a>
      @endforeach
    </nav>
    <p>Shajara — oila daraxtini birga tuzish uchun bepul ilova.</p>
  </footer>
  <script>const T = s => s;</script>
  @stack('scripts')
</body>
</html>
