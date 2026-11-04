<?php

namespace App\Services;

use App\Models\Person;
use App\Models\Tree;
use App\Models\TreeMember;
use App\Models\User;

/**
 * Moslikni topish: foydalanuvchi profiliga o'xshash, hali hech kimga
 * bog'lanmagan kartasi bor boshqa shajaralarni qidiradi.
 * Bu faqat taklif — qo'shilishni baribir daraxt egasi tasdiqlaydi.
 */
class Matcher
{
    /** Ism/familiyani taqqoslash uchun bitta shaklga keltiradi. */
    public static function norm(?string $s): string
    {
        $s = mb_strtolower(trim((string) $s), 'UTF-8');
        if ($s === '') {
            return '';
        }
        // Kirill → lotin
        $s = strtr($s, [
            'ш' => 'sh', 'ч' => 'ch', 'ў' => 'o', 'ғ' => 'g', 'х' => 'x', 'ҳ' => 'h',
            'қ' => 'q', 'ё' => 'yo', 'ю' => 'yu', 'я' => 'ya', 'ж' => 'j', 'й' => 'y',
            'ц' => 'ts', 'щ' => 'sh', 'ъ' => '', 'ь' => '',
            'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e',
            'з' => 'z', 'и' => 'i', 'к' => 'k', 'л' => 'l', 'м' => 'm', 'н' => 'n',
            'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u',
            'ф' => 'f', 'э' => 'e', 'ы' => 'i',
        ]);
        // Yangi lotin / diakritika → oddiy shakl
        $s = strtr($s, ['ş' => 'sh', 'ç' => 'ch', 'ö' => 'o', 'ğ' => 'g', 'ñ' => 'ng']);
        // Apostroflarning barcha ko'rinishlari olib tashlanadi (o' → o, g' → g)
        $s = str_replace(["'", '’', '‘', '`', 'ʻ', 'ʼ', '´'], '', $s);

        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    /** Familiya asosi: -ov/-ev/-ova/-eva tushiriladi (jumayev = jumaev = jumayeva). */
    public static function surnameBase(?string $s): string
    {
        $n = self::norm($s);
        $base = preg_replace('/(ova|eva|ov|ev)$/u', '', $n);
        if (mb_strlen($base) >= 3) {
            // "jumay" va "juma" bitta bo'lishi uchun oxirgi y ham tushadi
            $base = rtrim($base, 'y');
        }

        return mb_strlen($base) >= 3 ? $base : $n;
    }

    /** Satrning birinchi so'zi (normallashtirilgan). */
    private static function firstWord(string $norm): string
    {
        $i = mb_strpos($norm, ' ');

        return $i === false ? $norm : mb_substr($norm, 0, $i);
    }

    /**
     * GET /api/me/matches javobi uchun ro'yxat.
     * Hozirgi hajmda (yuzlab karta) hammasini yuklab PHP'da saralash yetarli;
     * o'sganda birinchi so'z bo'yicha indekslangan ustun kiritamiz.
     */
    public static function matchesFor(User $user): array
    {
        if (! $user->hasProfile()) {
            return [];
        }

        $pFirst = self::norm($user->profile_first_name);
        $pPatro = self::firstWord(self::norm($user->patronymic));
        $pSurBase = self::surnameBase($user->last_name);
        $pPlace = self::norm($user->birth_place);
        $pYear = $user->birth_year;

        $myTreeIds = TreeMember::where('user_id', $user->id)->pluck('tree_id')->all();
        $claimed = TreeMember::whereNotNull('person_id')->pluck('person_id')->flip();

        $persons = Person::when($myTreeIds, fn ($q) => $q->whereNotIn('tree_id', $myTreeIds))
            ->get(['id', 'tree_id', 'name', 'gender', 'birth_year', 'birth_place', 'father_id', 'mother_id']);
        $byId = $persons->keyBy('id');

        $bestPerTree = [];
        foreach ($persons as $p) {
            if ($p->gender !== $user->gender || isset($claimed[$p->id])) {
                continue;
            }
            $name = self::norm($p->name);
            if ($name === '' || self::firstWord($name) !== $pFirst) {
                continue; // majburiy shart: ismning birinchi so'zi mos kelishi kerak
            }

            $score = 0;
            if ($p->birth_year && $pYear) {
                if ($p->birth_year === $pYear) {
                    $score += 40;
                } elseif (abs($p->birth_year - $pYear) === 1) {
                    $score += 25;
                }
            } elseif (! $p->birth_year) {
                $score += 5;
            }

            $father = $p->father_id ? ($byId[$p->father_id] ?? null) : null;
            if ($father && $pPatro !== ''
                && self::firstWord(self::norm($father->name)) === $pPatro) {
                $score += 35;
            }

            // Familiya: kartaning o'zida (birinchi so'zdan keyingi so'zlar)
            // yoki otasining kartasida
            if ($pSurBase !== '' && self::surnameMatches($pSurBase, $p->name, $father?->name)) {
                $score += 20;
            }

            if ($pPlace !== '' && $p->birth_place) {
                $cp = self::norm($p->birth_place);
                if ($cp !== '' && (str_contains($cp, $pPlace) || str_contains($pPlace, $cp))) {
                    $score += 10;
                }
            }

            if ($score < 60) {
                continue;
            }
            if (! isset($bestPerTree[$p->tree_id]) || $score > $bestPerTree[$p->tree_id][0]) {
                $bestPerTree[$p->tree_id] = [$score, $p];
            }
        }

        if (! $bestPerTree) {
            return [];
        }

        uasort($bestPerTree, fn ($a, $b) => $b[0] <=> $a[0]);
        $bestPerTree = array_slice($bestPerTree, 0, 5, true);

        $trees = Tree::with('owner')->whereIn('id', array_keys($bestPerTree))->get()->keyBy('id');
        $counts = Person::selectRaw('tree_id, COUNT(*) c')
            ->whereIn('tree_id', array_keys($bestPerTree))
            ->groupBy('tree_id')->pluck('c', 'tree_id');

        $out = [];
        foreach ($bestPerTree as $treeId => [$score, $p]) {
            $tree = $trees[$treeId] ?? null;
            if (! $tree) {
                continue;
            }
            // Maxfiylik: faqat ega ismi, odamlar soni va mos kartaning o'zi qaytadi
            $out[] = [
                'tree_id' => $treeId,
                'owner_name' => $tree->owner?->displayName() ?? '—',
                'persons_count' => (int) ($counts[$treeId] ?? 0),
                'person' => [
                    'id' => 'p'.$p->id,
                    'name' => $p->name,
                    'by' => $p->birth_year,
                    'relation' => self::relationToRoot($tree, $p, $byId),
                ],
            ];
        }

        return $out;
    }

    private static function surnameMatches(string $base, ?string $cardName, ?string $fatherName): bool
    {
        foreach ([$cardName, $fatherName] as $i => $name) {
            if (! $name) {
                continue;
            }
            $words = explode(' ', self::norm($name));
            array_shift($words); // birinchi so'z — ism
            foreach ($words as $w) {
                if ($w !== '' && self::surnameBase($w) === $base) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Kartaning daraxt egasiga (ildiz kartaga) kimligi; aniqlab bo'lmasa null. */
    private static function relationToRoot(Tree $tree, Person $p, $byId): ?string
    {
        $root = $tree->root_person_id ? ($byId[$tree->root_person_id] ?? null) : null;
        if (! $root || $root->tree_id !== $p->tree_id || $root->id === $p->id) {
            return null;
        }
        $m = $p->gender === 'm';

        if ($p->father_id === $root->id || $p->mother_id === $root->id) {
            return $m ? "o'g'li" : 'qizi';
        }
        if ($root->father_id === $p->id) {
            return 'otasi';
        }
        if ($root->mother_id === $p->id) {
            return 'onasi';
        }
        if (($p->father_id && $p->father_id === $root->father_id)
            || ($p->mother_id && $p->mother_id === $root->mother_id)) {
            if ($p->birth_year && $root->birth_year && $p->birth_year !== $root->birth_year) {
                $older = $p->birth_year < $root->birth_year;
                return $m ? ($older ? 'akasi' : 'ukasi') : ($older ? 'opasi' : 'singlisi');
            }

            return $m ? 'aka-ukasi' : 'opa-singlisi';
        }
        // Nabira: ota/onasining ota/onasi — ildiz
        foreach ([$p->father_id, $p->mother_id] as $parId) {
            $par = $parId ? ($byId[$parId] ?? null) : null;
            if ($par && ($par->father_id === $root->id || $par->mother_id === $root->id)) {
                return 'nabirasi';
            }
        }

        return null;
    }
}
