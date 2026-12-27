{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
@php($base = rtrim(config('app.url'), '/'))
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($pages as $path => $page)
@php($urls = ['uz' => $base.'/'.$path, 'uz-Cyrl' => $base.rtrim('/kr/'.$path, '/')])
@foreach ($urls as $url)
  <url>
    <loc>{{ $url }}</loc>
    <lastmod>{{ $page['updated'] }}</lastmod>
@foreach ($urls as $lang => $alternate)
    <xhtml:link rel="alternate" hreflang="{{ $lang }}" href="{{ $alternate }}"/>
@endforeach
  </url>
@endforeach
@endforeach
</urlset>
