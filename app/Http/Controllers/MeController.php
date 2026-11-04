<?php

namespace App\Http\Controllers;

use App\Models\JoinRequest;
use App\Models\Tree;
use App\Models\User;
use App\Services\Matcher;
use Illuminate\Http\Request;

/** Foydalanuvchi profili va moslik qidiruvi (API v2). */
class MeController extends Controller
{
    /** GET /api/me — profil va kutilayotgan so'rov. */
    public function show(Request $request)
    {
        return response()->json(self::payload($request->attributes->get('tgUser')));
    }

    /** PUT /api/me — profilni saqlash. Body: profil obyekti (yoki {"profile": {...}}). */
    public function update(Request $request)
    {
        $user = $request->attributes->get('tgUser');
        $in = $request->input('profile') ?? $request->all();
        if (! is_array($in)) {
            return response()->json(['message' => "Profil ma'lumotlari noto'g'ri"], 422);
        }

        // Qo'lda tekshiramiz — xato javobi {"message","field"} shaklida bo'lishi kerak
        $texts = [
            'first_name' => 'Ismni kiriting',
            'last_name' => 'Familiyani kiriting',
            'patronymic' => "Otasining ismini kiriting",
        ];
        $clean = [];
        foreach ($texts as $field => $msg) {
            $v = trim((string) ($in[$field] ?? ''));
            if ($v === '' || mb_strlen($v) > 100) {
                return response()->json(['message' => $msg, 'field' => $field], 422);
            }
            $clean[$field] = $v;
        }
        $g = $in['g'] ?? $in['gender'] ?? null;
        if (! in_array($g, ['m', 'f'], true)) {
            return response()->json(['message' => 'Jinsni tanlang', 'field' => 'g'], 422);
        }
        $by = $in['by'] ?? $in['birth_year'] ?? null;
        if (! is_numeric($by) || (int) $by < 1000 || (int) $by > 2100) {
            return response()->json(['message' => "Tug'ilgan yilni to'g'ri kiriting", 'field' => 'by'], 422);
        }
        $place = trim((string) ($in['birth_place'] ?? ''));
        if (mb_strlen($place) > 150) {
            return response()->json(['message' => "Tug'ilgan joy juda uzun", 'field' => 'birth_place'], 422);
        }

        $user->update([
            'profile_first_name' => $clean['first_name'],
            'last_name' => $clean['last_name'],
            'patronymic' => $clean['patronymic'],
            'gender' => $g,
            'birth_year' => (int) $by,
            'birth_place' => $place !== '' ? $place : null,
            'profile_filled_at' => $user->profile_filled_at ?? now(),
        ]);

        return response()->json(self::payload($user->refresh()));
    }

    /** GET /api/me/matches — profilga o'xshash kartasi bor shajaralar. */
    public function matches(Request $request)
    {
        $user = $request->attributes->get('tgUser');
        if (! $user->hasProfile()) {
            return response()->json(['message' => 'Avval profilni to\'ldiring'], 409);
        }

        return response()->json(['matches' => Matcher::matchesFor($user)]);
    }

    /** GET /api/me javobi — boshqa endpointlar ham shu shaklni qaytaradi. */
    public static function payload(User $user): array
    {
        $pending = null;
        $jr = JoinRequest::where('user_id', $user->id)->where('status', 'pending')->first();
        if ($jr) {
            $tree = Tree::with('owner')->find($jr->tree_id);
            $pending = ['id' => $jr->id, 'owner_name' => $tree?->owner?->displayName() ?? '—'];
        }

        return [
            'profile' => $user->profileArray(),
            'pending_request' => $pending,
        ];
    }
}
