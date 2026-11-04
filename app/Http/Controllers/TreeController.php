<?php

namespace App\Http\Controllers;

use App\Models\JoinRequest;
use App\Models\Person;
use App\Models\SpouseLink;
use App\Models\Tree;
use App\Models\TreeMember;
use App\Services\Bot;
use App\Services\TreeState;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TreeController extends Controller
{
    /** GET /api/state — foydalanuvchining joriy holati. */
    public function state(Request $request)
    {
        return response()->json(TreeState::forUser($request->attributes->get('tgUser')));
    }

    /** POST /api/tree — yangi daraxt: asoschi o'z kartasi bilan boshlaydi. */
    public function store(Request $request)
    {
        $user = $request->attributes->get('tgUser');
        if (TreeMember::where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'Siz allaqachon bitta daraxtdasiz'], 409);
        }

        $data = $request->validate([
            'name' => 'required|string|max:60',
            'g' => 'required|in:m,f',
            'by' => 'nullable|integer|min:1850|max:'.date('Y'),
        ]);

        $member = DB::transaction(function () use ($user, $data) {
            $tree = Tree::create([
                'invite_code' => Tree::freshInviteCode(),
                'owner_id' => $user->id,
            ]);
            $person = Person::create([
                'tree_id' => $tree->id,
                'name' => $data['name'],
                'gender' => $data['g'],
                'birth_year' => $data['by'] ?? ($user->hasProfile() ? $user->birth_year : null),
                'birth_place' => $user->hasProfile() ? $user->birth_place : null,
                'alive' => true,
                'created_by' => $user->id,
            ]);
            $tree->update(['root_person_id' => $person->id]);

            // O'z daraxtini yaratgan odamning kutilayotgan so'rovlari bekor bo'ladi
            JoinRequest::where('user_id', $user->id)->where('status', 'pending')
                ->update(['status' => 'cancelled']);

            return TreeMember::create([
                'tree_id' => $tree->id,
                'user_id' => $user->id,
                'person_id' => $person->id, // asoschining kartasi — "siz"
                'role' => 'owner',
            ]);
        });

        return response()->json(TreeState::build($member), 201);
    }

    /** GET /api/invites/{code} — qo'shilishdan oldingi ko'rinish.
     *  v2: ?person= parametri endi e'tiborga olinmaydi (kartani ega belgilaydi). */
    public function invitePreview(Request $request, string $code)
    {
        $tree = Tree::where('invite_code', strtoupper($code))->first();
        if (! $tree) {
            return response()->json(['message' => 'Taklif havolasi topilmadi yoki eskirgan'], 404);
        }

        return response()->json([
            'owner_name' => $tree->owner?->displayName() ?? 'Oila',
            'persons_count' => Person::where('tree_id', $tree->id)->count(),
            'members_count' => TreeMember::where('tree_id', $tree->id)->count(),
        ]);
    }

    /** POST /api/tree/join — taklif kodi orqali qo'shilish.
     *  v2: qo'shilgan odam har doim VIEWER bo'ladi; person_id e'tiborga olinmaydi —
     *  kim kimligini keyin daraxt egasi belgilaydi. */
    public function join(Request $request)
    {
        $user = $request->attributes->get('tgUser');
        $data = $request->validate([
            'code' => 'required|string|max:16',
            'person_id' => 'nullable|string|max:16', // eski klientlar yuborishi mumkin — e'tiborsiz
        ]);

        $tree = Tree::where('invite_code', strtoupper($data['code']))->first();
        if (! $tree) {
            return response()->json(['message' => 'Taklif havolasi topilmadi yoki eskirgan'], 404);
        }

        $existing = TreeMember::where('user_id', $user->id)->first();
        if ($existing) {
            if ($existing->tree_id === $tree->id) {
                return response()->json(TreeState::build($existing));
            }

            return response()->json(['message' => 'Siz allaqachon boshqa daraxtdasiz'], 409);
        }

        $member = DB::transaction(function () use ($tree, $user) {
            JoinRequest::where('user_id', $user->id)->where('status', 'pending')
                ->update(['status' => 'cancelled']);

            return TreeMember::create([
                'tree_id' => $tree->id,
                'user_id' => $user->id,
                'role' => 'viewer',
            ]);
        });

        // Egaga xabar: yangi a'zoni daraxtda belgilashi kerak
        if ($tree->owner_id !== $user->id) {
            Bot::toUser($tree->owner,
                $user->displayName()." shajarangizga havola orqali qo'shildi. Uni daraxtda belgilang.",
                Bot::openButton());
        }

        return response()->json(TreeState::build($member), 201);
    }

    /** PATCH /api/tree/members/{id} — rol berish, kartaga bog'lash (faqat ega).
     *  Kelmagan maydon o'zgarmaydi.
     *  v2.1: huquq kartaga bog'liq — birinchi marta kartaga bog'langan a'zo
     *  editor bo'ladi, kartasi olingan a'zo viewer bo'ladi; kartasiz a'zoni
     *  editor qilib bo'lmaydi. */
    public function updateMember(Request $request, string $id)
    {
        $user = $request->attributes->get('tgUser');
        $member = TreeMember::where('user_id', $user->id)->first();
        if (! $member) {
            return response()->json(['message' => 'Siz daraxtda emassiz'], 422);
        }
        $tree = Tree::findOrFail($member->tree_id);
        if ($tree->owner_id !== $user->id) {
            return response()->json(['message' => "Faqat daraxt egasi a'zolarni boshqara oladi"], 403);
        }
        $target = TreeMember::where('tree_id', $tree->id)->where('id', (int) $id)->first();
        if (! $target) {
            return response()->json(['message' => "A'zo topilmadi"], 404);
        }

        $data = $request->validate([
            'role' => 'nullable|string|max:10',
            'person_id' => 'nullable|string|max:16',
            'clear_person' => 'nullable|boolean',
        ]);

        $targetIsOwner = $target->user_id === $tree->owner_id;

        $role = array_key_exists('role', $data) ? $data['role'] : null;
        if ($role !== null) {
            if (! in_array($role, ['editor', 'viewer'], true)) {
                return response()->json(['message' => "Bunday rol berib bo'lmaydi"], 422);
            }
            if ($targetIsOwner) {
                return response()->json(['message' => "Eganing rolini o'zgartirib bo'lmaydi"], 422);
            }
        }

        $hadCard = (bool) $target->person_id;
        $cardLinked = false;
        $cardCleared = false;
        $personName = null;

        if (! empty($data['clear_person'])) {
            if ($target->person_id) {
                $target->person_id = null;
                $cardCleared = true;
            }
        } elseif (! empty($data['person_id'])) {
            $pid = (int) ltrim($data['person_id'], 'p');
            $person = Person::where('tree_id', $tree->id)->find($pid);
            if (! $person) {
                return response()->json(['message' => 'Karta topilmadi'], 404);
            }
            $takenByOther = TreeMember::where('tree_id', $tree->id)
                ->where('person_id', $pid)->where('id', '!=', $target->id)->exists();
            if ($takenByOther) {
                return response()->json(['message' => "Bu karta boshqa a'zoga biriktirilgan"], 409);
            }
            if ((int) $target->person_id !== $pid) {
                $target->person_id = $pid;
                $cardLinked = true;
                $personName = $person->name;
            }
        }

        // Rol kelmagan bo'lsa ham qoida ishlaydi (mini app, eski klientlar):
        // birinchi karta -> editor, karta olindi -> viewer, ko'chirish -> o'zgarmaydi.
        if ($role === null && ! $targetIsOwner) {
            if ($cardCleared) {
                $role = 'viewer';
            } elseif ($cardLinked && ! $hadCard) {
                $role = 'editor';
            }
        }
        if ($role === 'editor' && ! $target->person_id) {
            return response()->json(['message' => 'Avval daraxtda kimligini belgilang'], 422);
        }

        $roleChanged = false;
        if ($role !== null && ! $targetIsOwner && $target->role !== $role) {
            $target->role = $role;
            $roleChanged = true;
        }

        $target->save();

        // Karta hodisasining xabari rol xabarini ham qoplaydi
        if (! $targetIsOwner && ($tUser = $target->user)) {
            if ($cardLinked) {
                $text = 'Siz shajarada «'.$personName.'» sifatida belgilandingiz.';
                if ($target->canEdit()) {
                    $text .= " Endi o'zingiz va qarindoshlaringiz haqidagi ma'lumotlarni to'ldirishingiz, yangi qarindoshlar qo'shishingiz mumkin.";
                }
                Bot::toUser($tUser, $text, Bot::openButton());
            } elseif ($cardCleared) {
                Bot::toUser($tUser,
                    "Shajaradagi kartangiz olib tashlandi. Hozircha shajarani faqat ko'ra olasiz.",
                    Bot::openButton());
            } elseif ($roleChanged) {
                Bot::toUser($tUser, $role === 'editor'
                    ? 'Endi siz shajarani tahrirlay olasiz.'
                    : "Endi siz shajarani faqat ko'ra olasiz.", Bot::openButton());
            }
        }

        return response()->json(TreeState::build($member));
    }

    /** DELETE /api/tree/members/{id} — a'zoni daraxtdan chiqarish (faqat ega).
     *  Kartasi daraxtda qoladi, lekin bo'shaydi; chiqarilgan odam daraxtni boshqa ko'rmaydi. */
    public function removeMember(Request $request, string $id)
    {
        $user = $request->attributes->get('tgUser');
        $member = TreeMember::where('user_id', $user->id)->first();
        if (! $member) {
            return response()->json(['message' => 'Siz daraxtda emassiz'], 422);
        }
        $tree = Tree::findOrFail($member->tree_id);
        if ($tree->owner_id !== $user->id) {
            return response()->json(['message' => 'Faqat daraxt egasi a\'zolarni chiqara oladi'], 403);
        }
        $target = TreeMember::where('tree_id', $tree->id)->where('id', (int) $id)->first();
        if (! $target) {
            return response()->json(['message' => 'A\'zo topilmadi'], 404);
        }
        if ($target->id === $member->id) {
            return response()->json(['message' => 'O\'zingizni chiqara olmaysiz'], 422);
        }

        $target->delete();

        return response()->json(TreeState::build($member));
    }

    /** POST /api/tree/leave — daraxtdan chiqish.
     *  Oddiy a'zo: a'zoligi o'chadi (kartasi daraxtda qoladi).
     *  Yolg'iz ega: butun daraxt o'chiriladi (boshqa daraxtga qo'shila olishi uchun).
     *  Boshqa a'zolari bor ega: chiqa olmaydi — avval ularni chiqarishi kerak. */
    public function leave(Request $request)
    {
        $user = $request->attributes->get('tgUser');
        $member = TreeMember::where('user_id', $user->id)->first();
        if (! $member) {
            return response()->json(['message' => 'Siz daraxtda emassiz'], 422);
        }
        $tree = Tree::findOrFail($member->tree_id);
        $others = TreeMember::where('tree_id', $tree->id)->where('id', '!=', $member->id)->count();

        if ($tree->owner_id === $user->id) {
            if ($others > 0) {
                return response()->json(['message' => "Siz daraxt egasisiz — avval boshqa a'zolarni chiqaring"], 422);
            }
            DB::transaction(function () use ($tree, $member) {
                $tree->update(['root_person_id' => null]);
                Person::where('tree_id', $tree->id)->update(['father_id' => null, 'mother_id' => null]);
                SpouseLink::where('tree_id', $tree->id)->delete();
                $member->delete();
                Person::where('tree_id', $tree->id)->delete();
                $tree->delete();
            });
        } else {
            $member->delete();
        }

        return response()->json(['in_tree' => false]);
    }

    /** POST /api/tree/rotate-code — yangi taklif kodi (eski havolalar o'ladi, faqat ega). */
    public function rotateCode(Request $request)
    {
        $user = $request->attributes->get('tgUser');
        $member = TreeMember::where('user_id', $user->id)->first();
        if (! $member) {
            return response()->json(['message' => 'Siz daraxtda emassiz'], 422);
        }
        $tree = Tree::findOrFail($member->tree_id);
        if ($tree->owner_id !== $user->id) {
            return response()->json(['message' => 'Faqat daraxt egasi havolani yangilay oladi'], 403);
        }

        $tree->update(['invite_code' => Tree::freshInviteCode()]);

        return response()->json(TreeState::build($member));
    }
}
