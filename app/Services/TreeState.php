<?php

namespace App\Services;

use App\Models\JoinRequest;
use App\Models\Person;
use App\Models\SpouseLink;
use App\Models\Tree;
use App\Models\TreeMember;
use App\Models\User;

/**
 * Frontend kutadigan to'liq holat (state) javobini quradi.
 * Har bir yozuvdan keyin frontend shu to'liq holatni qayta oladi —
 * mijoz sodda qoladi, sinxronlashuv muammosi bo'lmaydi.
 */
class TreeState
{
    public static function forUser(User $user): array
    {
        $member = TreeMember::where('user_id', $user->id)->first();
        if (! $member) {
            return ['in_tree' => false];
        }

        return self::build($member);
    }

    public static function build(TreeMember $member): array
    {
        $tree = Tree::findOrFail($member->tree_id);
        $persons = Person::where('tree_id', $tree->id)->orderBy('id')->get();
        $links = SpouseLink::where('tree_id', $tree->id)->get();
        $claimed = TreeMember::where('tree_id', $tree->id)
            ->whereNotNull('person_id')->pluck('person_id')->all();
        $photos = \App\Models\PersonPhoto::where('tree_id', $tree->id)
            ->orderBy('id')->get()->groupBy('person_id');

        $spouses = [];
        foreach ($links as $l) {
            $spouses[$l->a_id][] = 'p'.$l->b_id;
            $spouses[$l->b_id][] = 'p'.$l->a_id;
        }

        $map = [];
        foreach ($persons as $p) {
            $map['p'.$p->id] = [
                'id' => 'p'.$p->id,
                'name' => $p->name,
                'g' => $p->gender,
                'by' => $p->birth_year,
                'dy' => $p->death_year,
                'alive' => $p->alive,
                'bio' => $p->bio,
                'birth_place' => $p->birth_place,
                'occupation' => $p->occupation,
                'photos' => ($photos[$p->id] ?? collect())
                    ->map(fn ($ph) => ['id' => $ph->id, 'url' => url('/storage/'.$ph->path)])
                    ->values(),
                'fatherId' => $p->father_id ? 'p'.$p->father_id : null,
                'motherId' => $p->mother_id ? 'p'.$p->mother_id : null,
                'spouseIds' => $spouses[$p->id] ?? [],
                'claimed' => in_array($p->id, $claimed),
            ];
        }

        $rootId = $tree->root_person_id && isset($map['p'.$tree->root_person_id])
            ? 'p'.$tree->root_person_id
            : (count($map) ? array_key_first($map) : null);

        $isOwner = $tree->owner_id === $member->user_id;
        $role = $isOwner ? 'owner' : ($member->role === 'editor' ? 'editor' : 'viewer');

        $inviteUrl = null;
        if ($isOwner && ($bot = config('services.telegram.bot_username'))) {
            $inviteUrl = 'https://t.me/'.$bot.'/'.config('services.telegram.app_short_name', 'shajara')
                .'?startapp='.$tree->invite_code;
        }

        $out = [
            'in_tree' => true,
            'role' => $role,
            'is_owner' => $isOwner, // eski klientlar uchun qoladi
            'state' => [
                'persons' => $map ?: new \stdClass,
                'root_id' => $rootId,
                'my_person_id' => $member->person_id ? 'p'.$member->person_id : null,
            ],
            // Taklif havolasi faqat egaga ko'rinadi
            'invite_url' => $inviteUrl,
            'invite_code' => $isOwner ? $tree->invite_code : null,
        ];

        // A'zolar ro'yxati va qo'shilish so'rovlari — faqat egaga
        if ($isOwner) {
            $all = TreeMember::where('tree_id', $tree->id)->get();
            $users = User::whereIn('id', $all->pluck('user_id'))->get()->keyBy('id');
            $out['members'] = $all->map(fn ($m) => [
                'id' => $m->id,
                'name' => isset($users[$m->user_id]) ? $users[$m->user_id]->displayName() : '—',
                'person_id' => $m->person_id ? 'p'.$m->person_id : null,
                'self' => $m->user_id === $member->user_id,
                'role' => $tree->owner_id === $m->user_id ? 'owner'
                    : ($m->role === 'editor' ? 'editor' : 'viewer'),
            ])->values();

            $pending = JoinRequest::with('user')
                ->where('tree_id', $tree->id)->where('status', 'pending')
                ->orderBy('id')->get();
            $out['join_requests'] = $pending->map(fn ($jr) => [
                'id' => $jr->id,
                'name' => $jr->user?->displayName() ?? '—',
                'profile' => $jr->user?->profileArray(),
                'person_id' => $jr->person_id ? 'p'.$jr->person_id : null,
            ])->values();
        } else {
            $out['members'] = [];
            $out['join_requests'] = [];
        }

        return $out;
    }
}
