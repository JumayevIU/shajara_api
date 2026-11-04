<?php

namespace App\Services;

use App\Models\JoinRequest;
use App\Models\Person;
use App\Models\Tree;
use App\Models\TreeMember;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Qo'shilish so'rovini qabul qilish / rad etish — API endpoint ham,
 * botdagi inline tugmalar ham shu bitta mantiqdan foydalanadi.
 * Natija: [bool ok, ?string xatoMatni, int httpKod].
 */
class JoinRequests
{
    public static function approve(JoinRequest $jr, ?int $personId, ?string $role, User $decider): array
    {
        if ($jr->status !== 'pending') {
            return [false, "So'rov allaqachon ko'rib chiqilgan", 409];
        }

        // So'rovchi shu orada boshqa shajaraga kirgan bo'lsa — so'rov bekor bo'ladi
        if (TreeMember::where('user_id', $jr->user_id)->exists()) {
            $jr->update(['status' => 'cancelled', 'decided_by' => $decider->id, 'decided_at' => now()]);

            return [false, "So'rovchi allaqachon boshqa shajaraga qo'shilgan", 409];
        }

        $person = null;
        if ($personId) {
            $person = Person::where('tree_id', $jr->tree_id)->find($personId);
            if (! $person) {
                return [false, 'Karta topilmadi', 404];
            }
            if (TreeMember::where('tree_id', $jr->tree_id)->where('person_id', $personId)->exists()) {
                return [false, "Bu karta boshqa a'zoga biriktirilgan", 409];
            }
        }

        // v2.1: rol kelmasa — karta bilan editor, kartasiz viewer
        $role = $role ?? ($personId ? 'editor' : 'viewer');
        if ($role === 'editor' && ! $personId) {
            return [false, 'Avval daraxtda kimligini belgilang', 422];
        }

        DB::transaction(function () use ($jr, $personId, $role, $decider) {
            TreeMember::create([
                'tree_id' => $jr->tree_id,
                'user_id' => $jr->user_id,
                'person_id' => $personId,
                'role' => $role,
            ]);
            $jr->update(['status' => 'approved', 'decided_by' => $decider->id, 'decided_at' => now()]);
            // Shu foydalanuvchining boshqa kutilayotgan so'rovlari (bo'lsa) bekor bo'ladi
            JoinRequest::where('user_id', $jr->user_id)->where('status', 'pending')
                ->update(['status' => 'cancelled']);
        });

        $text = $decider->displayName()." sizni shajaraga qo'shdi.";
        if ($person) {
            $text .= ' Siz «'.$person->name.'» sifatida belgilandingiz.';
            if ($role === 'editor') {
                $text .= " Endi o'zingiz va qarindoshlaringiz haqidagi ma'lumotlarni to'ldirishingiz, yangi qarindoshlar qo'shishingiz mumkin.";
            }
        }
        Bot::toUser($jr->user, $text, Bot::openButton());

        return [true, null, 200];
    }

    public static function reject(JoinRequest $jr, User $decider): array
    {
        if ($jr->status !== 'pending') {
            return [false, "So'rov allaqachon ko'rib chiqilgan", 409];
        }

        $jr->update(['status' => 'rejected', 'decided_by' => $decider->id, 'decided_at' => now()]);

        Bot::toUser($jr->user,
            $decider->displayName()." so'rovingizni rad etdi. O'z shajarangizni yaratishingiz mumkin.");

        return [true, null, 200];
    }

    /** Egaga yangi so'rov haqida bot xabari (inline tugmalar bilan). */
    public static function notifyOwner(JoinRequest $jr): void
    {
        $tree = Tree::with('owner')->find($jr->tree_id);
        $requester = $jr->user;
        if (! $tree?->owner || ! $requester) {
            return;
        }

        $bits = array_filter([$requester->birth_year, $requester->birth_place]);
        $text = $requester->displayName()
            .($bits ? ' ('.implode(', ', $bits).')' : '')
            ." shajarangizga qo'shilmoqchi.";
        if ($jr->person_id && ($p = Person::find($jr->person_id))) {
            $text .= " U o'zini «".$p->name."» kartasi deb hisoblaydi.";
        }

        Bot::toUser($tree->owner, $text, [
            [
                ['text' => '✅ Qabul qilish', 'callback_data' => 'jr_ok:'.$jr->id],
                ['text' => '❌ Rad etish', 'callback_data' => 'jr_no:'.$jr->id],
            ],
            [['text' => '🌳 Ochish', 'url' => Bot::appUrl()]],
        ]);
    }
}
