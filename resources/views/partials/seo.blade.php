{{-- Kerak: $path ('' = bosh sahifa), $page, $cyrillic --}}
@php
  $base = rtrim(config('app.url'), '/');
  $latinUrl = $base.'/'.$path;
  $cyrillicUrl = $base.rtrim('/kr/'.$path, '/');
  $url = $cyrillic ? $cyrillicUrl : $latinUrl;
  $home = $cyrillic ? $base.'/kr' : $base.'/';
  $image = $base.'/img/og.jpg';
  $free = ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'UZS'];
  $org = ['@type' => 'Organization', '@id' => $base.'/#organization', 'name' => 'Shajara', 'url' => $base.'/'];
  $graph = [];

  if ($path === '') {
      $graph[] = $org + [
          'alternateName' => ['Şajara', 'Шажара', 'şajara.uz'],
          'logo' => $base.'/img/icon-512.png',
          'sameAs' => [config('content.telegram')],
      ];
      $graph[] = ['@type' => 'WebSite', '@id' => $base.'/#website', 'name' => 'Shajara', 'alternateName' => 'şajara.uz', 'url' => $base.'/', 'publisher' => ['@id' => $org['@id']]];
      $graph[] = [
          '@type' => 'WebApplication',
          'name' => 'Shajara',
          'description' => $page['description'],
          'url' => $url,
          'image' => $image,
          'applicationCategory' => 'LifestyleApplication',
          'operatingSystem' => 'Any',
          'inLanguage' => 'uz',
          'offers' => $free,
          'publisher' => ['@id' => $org['@id']],
      ];
  } else {
      $graph[] = [
          '@type' => $page['type'],
          'headline' => $page['title'],
          'description' => $page['description'],
          'image' => $image,
          'datePublished' => $page['published'],
          'dateModified' => $page['updated'],
          'inLanguage' => 'uz',
          'mainEntityOfPage' => $url,
          'author' => $org,
          'publisher' => $org,
      ];
      $graph[] = [
          '@type' => 'BreadcrumbList',
          'itemListElement' => [
              ['@type' => 'ListItem', 'position' => 1, 'name' => 'Shajara', 'item' => $home],
              ['@type' => 'ListItem', 'position' => 2, 'name' => $page['nav'], 'item' => $url],
          ],
      ];
  }
  $graph[] = [
      '@type' => 'FAQPage',
      'mainEntity' => array_map(fn ($f) => [
          '@type' => 'Question', 'name' => $f['q'],
          'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
      ], $page['faq']),
  ];
@endphp
<title>{{ $page['title'] }}</title>
<meta name="description" content="{{ $page['description'] }}">
<link rel="canonical" href="{{ $url }}">
<link rel="alternate" hreflang="uz" href="{{ $latinUrl }}">
<link rel="alternate" hreflang="uz-Cyrl" href="{{ $cyrillicUrl }}">
<link rel="alternate" hreflang="x-default" href="{{ $latinUrl }}">
<meta name="robots" content="index, follow, max-snippet:-1, max-image-preview:large">
<meta property="og:type" content="{{ ($page['type'] ?? '') === 'Article' ? 'article' : 'website' }}">
<meta property="og:site_name" content="Shajara">
<meta property="og:title" content="{{ $page['title'] }}">
<meta property="og:description" content="{{ $page['description'] }}">
<meta property="og:url" content="{{ $url }}">
<meta property="og:image" content="{{ $image }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" type="image/svg+xml" href="/img/icon.svg">
<link rel="icon" type="image/png" sizes="192x192" href="/img/icon-192.png">
<link rel="apple-touch-icon" href="/img/icon-180.png">
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
