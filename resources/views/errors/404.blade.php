<!doctype html>
<html lang="uz">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Sahifa topilmadi — Shajara</title>
  <link rel="icon" type="image/svg+xml" href="/img/icon.svg">
  <link rel="stylesheet" href="/css/site.css">
</head>
<body>
  <main class="wrap">
    <h1>Bunday sahifa yo'q</h1>
    <p>Manzil noto'g'ri yozilgan yoki sahifa ko'chirilgan bo'lishi mumkin. Mana shu yerdan davom eting:</p>
    <ul>
      <li><a href="/">Bosh sahifa</a></li>
      @foreach (config('content.pages') as $link => $item)
        <li><a href="/{{ $link }}">{{ $item['nav'] }}</a></li>
      @endforeach
    </ul>
  </main>
</body>
</html>
