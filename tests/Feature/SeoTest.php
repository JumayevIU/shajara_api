<?php

namespace Tests\Feature;

use App\Support\Cyrillic;
use Tests\TestCase;

class SeoTest extends TestCase
{
    /** @return string[] '' = bosh sahifa */
    private function paths(): array
    {
        return ['', ...array_keys(config('content.pages'))];
    }

    public function test_home_is_a_landing_page_but_app_links_still_open_the_app(): void
    {
        $this->get('/')->assertOk()->assertSee('Oilangiz shajarasini tuzing')
            ->assertSee("location.replace('/app' + location.search + location.hash)", false);

        foreach (['/app', '/app?startapp=ABC', '/?startapp=ABC', '/?admin_tree=1', '/?tgWebAppStartParam=ABC', '/?dev=1:Test'] as $url) {
            $response = $this->get($url)->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
            $this->assertStringEndsWith('app.html', $response->baseResponse->getFile()->getPathname(), $url);
        }
        $this->get('/admin')->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
        // Reklama belgilari ilovaga olib kirmaydi
        $this->get('/?utm_source=test')->assertOk()->assertSee('Oilangiz shajarasini tuzing');
    }

    public function test_every_page_has_complete_and_unique_seo_tags(): void
    {
        $base = rtrim(config('app.url'), '/');
        $titles = [];
        foreach ($this->paths() as $path) {
            foreach (["$base/$path", $base.rtrim("/kr/$path", '/')] as $url) {
                $html = $this->get($url)->assertOk()->getContent();
                $this->assertSame(1, substr_count($html, '<h1'), $url);
                $this->assertStringContainsString('<link rel="canonical" href="'.$url.'">', $html);
                $this->assertStringContainsString('hreflang="uz" href="'.$base.'/'.$path.'"', $html);
                $this->assertStringContainsString('hreflang="uz-Cyrl" href="'.$base.rtrim("/kr/$path", '/').'"', $html);

                preg_match('~<title>(.*?)</title>~', $html, $title);
                preg_match('~<meta name="description" content="(.*?)">~', $html, $description);
                $this->assertLessThanOrEqual(65, mb_strlen(html_entity_decode($title[1], ENT_QUOTES)), $url);
                $length = mb_strlen(html_entity_decode($description[1], ENT_QUOTES));
                $this->assertTrue($length >= 90 && $length <= 175, "$url: $length");
                $titles[] = $title[1];

                preg_match('~<script type="application/ld\+json">(.*?)</script>~s', $html, $m);
                $graph = collect(json_decode($m[1], true, flags: JSON_THROW_ON_ERROR)['@graph'])->keyBy('@type');
                // Sahifada ko'rinmaydigan savol-javob belgilanmaydi
                $text = html_entity_decode(strip_tags($html), ENT_QUOTES);
                foreach ($graph['FAQPage']['mainEntity'] as $item) {
                    $this->assertStringContainsString($item['name'], $text);
                    $this->assertStringContainsString($item['acceptedAnswer']['text'], $text);
                }
            }
        }
        $this->assertSame($titles, array_values(array_unique($titles)));
    }

    public function test_cyrillic_pages_have_no_latin_left(): void
    {
        foreach ($this->paths() as $path) {
            $html = $this->get(rtrim("/kr/$path", '/'))->getContent();
            $this->assertStringContainsString('<html lang="uz-Cyrl">', $html);
            $text = preg_replace('~<(script|style)\b.*?</\1>|<span translate="no">.*?</span>~s', '', $html);
            preg_match_all('/\p{Latin}{2,}/u', html_entity_decode(strip_tags($text)), $m);
            $this->assertSame([], array_values(array_diff(array_unique($m[0]), ['PDF', 'XVII', 'XVIII', 'XIX'])), $path);
        }
        $this->assertSame('Шажара, Телеграмда, жиян, ўғил, эвара, тоға', Cyrillic::text("Shajara, Telegram'da, jiyan, o'g'il, evara, tog'a"));
    }

    public function test_internal_links_work(): void
    {
        $seen = [];
        foreach ($this->paths() as $path) {
            foreach (["/$path", rtrim("/kr/$path", '/')] as $url) {
                preg_match_all('~(?:href|src)="(/[^"#?]*)~', $this->get($url)->getContent(), $m);
                $seen = [...$seen, ...$m[1]];
            }
        }
        foreach (array_unique($seen) as $href) {
            is_file(public_path($href))
                ? $this->addToAssertionCount(1)
                : $this->get($href)->assertOk();
        }
    }

    public function test_sitemap_and_robots(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk();
        $this->assertStringContainsString('application/xml', $response->headers->get('Content-Type'));
        $xml = simplexml_load_string($response->getContent());
        $this->assertCount(2 * count($this->paths()), $xml->url);
        foreach ($xml->url as $url) {
            $this->get((string) $url->loc)->assertOk();
        }
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: '.rtrim(config('app.url'), '/').'/sitemap.xml');
    }

    public function test_public_pages_are_cacheable_without_cookies_and_404_helps(): void
    {
        $response = $this->get('/');
        $this->assertStringContainsString('max-age=600', $response->headers->get('Cache-Control'));
        $this->assertSame([], $response->headers->getCookies());
        $this->get('/yoq')->assertNotFound()->assertSee('Bunday sahifa yo');
    }
}
