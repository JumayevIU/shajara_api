<?php

namespace App\Support;

/**
 * O'zbek lotin → kirill. Kirillcha sahifalar alohida yozilmaydi: tayyor lotincha
 * HTML shu yerda o'giriladi, shunda ikki nusxa hech qachon farq qilib qolmaydi.
 */
class Cyrillic
{
    /** Harfma-harf o'girish xato beradigan o'zaklar (so'z boshidan solishtiriladi). */
    private const STEMS = [
        'telegram' => 'телеграм', 'arxiv' => 'архив',
        'yanvar' => 'январь', 'fevral' => 'февраль', 'aprel' => 'апрель', 'iyun' => 'июнь', 'iyul' => 'июль',
        'sentabr' => 'сентябрь', 'oktabr' => 'октябрь', 'noyabr' => 'ноябрь', 'dekabr' => 'декабрь',
    ];

    private const KEEP = ['PDF'];

    private const MAP = [
        "yo'" => 'йў', "o'" => 'ў', "g'" => 'ғ', 'sh' => 'ш', 'ch' => 'ч',
        'yo' => 'ё', 'yu' => 'ю', 'ya' => 'я', 'ye' => 'е',
        'a' => 'а', 'b' => 'б', 'd' => 'д', 'e' => 'е', 'f' => 'ф', 'g' => 'г', 'h' => 'ҳ', 'i' => 'и',
        'j' => 'ж', 'k' => 'к', 'l' => 'л', 'm' => 'м', 'n' => 'н', 'o' => 'о', 'p' => 'п', 'q' => 'қ',
        'r' => 'р', 's' => 'с', 't' => 'т', 'u' => 'у', 'v' => 'в', 'x' => 'х', 'y' => 'й', 'z' => 'з',
        'c' => 'с', 'w' => 'в', 'ç' => 'ч', 'ş' => 'ш', 'ö' => 'ў', 'ğ' => 'ғ', "'" => 'ъ',
    ];

    public static function text(string $text): string
    {
        $text = str_replace(['’', '‘', 'ʻ', 'ʼ', '`'], "'", $text);

        // Domenlar, @nomlar va URL'lar o'zgarmaydi; qolgan har bir so'z alohida o'giriladi
        return preg_replace_callback(
            "~https?://\S+|@\w+|\b[\w-]+\.(?:uz|com|org|me)\b|[\p{Latin}][\p{Latin}']*~u",
            fn ($m) => preg_match('~[.@/]~', $m[0]) ? $m[0] : self::word($m[0]),
            $text,
        );
    }

    private static function word(string $word): string
    {
        // Chet nomga qo'shilgan qo'shimcha: Android'da → Андроидда, Excel'da → Excel'да
        if (preg_match("/^(Telegram|Google|PDF)'?(\p{Latin}+)$/u", $word, $m)) {
            return in_array($m[1], self::KEEP, true)
                ? $m[1].(str_contains($word, "'") ? "'" : '').strtr($m[2], self::MAP)
                : self::word($m[1]).strtr($m[2], self::MAP);
        }
        if (in_array($word, self::KEEP, true) || preg_match('/^[IVX]+$/', $word)) {
            return $word;
        }

        $lower = mb_strtolower($word);
        foreach (self::STEMS as $latin => $cyrillic) {
            if (str_starts_with($lower, $latin)) {
                $rest = substr($lower, strlen($latin));
                // "dekabrda" → "декабрда": qo'shimcha oldidan yumshatish belgisi tushadi
                $stem = $rest !== '' ? preg_replace('/ь$/u', '', $cyrillic) : $cyrillic;

                return self::matchCase($word, $stem.strtr($rest, self::MAP));
            }
        }

        // So'z boshida va unlidan keyin "e" — "э"
        $lower = preg_replace("/(?<![a-zçşöğ'])e|(?<=[aeiou])e/u", 'э', $lower);

        return self::matchCase($word, strtr($lower, self::MAP));
    }

    private static function matchCase(string $source, string $result): string
    {
        $letters = str_replace("'", '', $source);
        if (mb_strlen($letters) > 1 && (mb_strtoupper($letters) === $letters || $letters === 'AQSh')) {
            return mb_strtoupper($result);
        }

        return mb_strtoupper(mb_substr($letters, 0, 1)) === mb_substr($letters, 0, 1)
            ? mb_strtoupper(mb_substr($result, 0, 1)).mb_substr($result, 1)
            : $result;
    }

    /**
     * Tayyor sahifani o'giradi: ko'rinadigan matn, meta tavsiflar, JSON-LD va
     * skriptlardagi T("...") satrlari. $paths — kirillcha nusxasi bor ichki yo'llar.
     */
    public static function html(string $html, array $paths): string
    {
        $parts = preg_split('~(<script\b.*?</script>|<style\b.*?</style>|<!--.*?-->|<[^>]+>)~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        $keep = 0;

        foreach ($parts as $i => $part) {
            if ($i % 2 === 0) {
                if (! $keep && trim($part) !== '') {
                    $parts[$i] = e(self::text(html_entity_decode($part, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
                }

                continue;
            }
            if (stripos($part, '<script') === 0) {
                $parts[$i] = self::script($part);

                continue;
            }
            // translate="no" bo'lgan <span> ichi o'zgarmaydi
            if (str_starts_with($part, '<span') && ($keep || str_contains($part, 'translate="no"'))) {
                $keep++;
            } elseif ($part === '</span>' && $keep) {
                $keep--;
            }
            $parts[$i] = self::tag($part, $paths);
        }

        return implode('', $parts);
    }

    private static function tag(string $tag, array $paths): string
    {
        $attributes = preg_match('/^<meta (?:name="(?:description|twitter:)|property="og:(?:title|description|site_name)")/', $tag)
            ? 'content' : 'aria-label|placeholder|alt';

        $tag = preg_replace_callback('/\b('.$attributes.')="([^"]*)"/', fn ($m) => $m[1].'="'
            .e(self::text(html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'))).'"', $tag);

        // data-lang havolalari (yozuvni almashtirish) o'z holicha qoladi
        return str_contains($tag, 'data-lang') ? $tag : preg_replace_callback(
            '~\bhref="/([^"#?]*)~',
            fn ($m) => in_array($m[1], $paths, true) ? 'href="/kr'.($m[1] === '' ? '' : '/'.$m[1]) : $m[0],
            $tag,
        );
    }

    private static function script(string $script): string
    {
        if (str_contains($script, 'application/ld+json')) {
            return preg_replace_callback('~(<script[^>]*>)(.*)(</script>)~s', function ($m) {
                $data = json_decode($m[2], true, flags: JSON_THROW_ON_ERROR);
                array_walk_recursive($data, function (&$value, $key) {
                    if (in_array($key, ['name', 'headline', 'description', 'text'], true)) {
                        $value = self::text($value);
                    } elseif ($key === 'inLanguage' && $value === 'uz') {
                        $value = 'uz-Cyrl';
                    }
                });

                return $m[1].json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG).$m[3];
            }, $script);
        }

        return preg_replace_callback(
            '/\bT\(("(?:[^"\\\\]|\\\\.)*")\)/',
            fn ($m) => 'T('.json_encode(self::text(json_decode($m[1])), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG).')',
            $script,
        );
    }
}
