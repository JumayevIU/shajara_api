<?php

namespace App\Http\Controllers;

use App\Models\JoinRequest;
use App\Models\Tree;
use App\Models\TreeMember;
use App\Services\JoinRequests;
use App\Services\Matcher;
use App\Services\TreeState;
use Illuminate\Http\Request;

/** Mavjud shajaraga qo'shilish so'rovlari (API v2). */
class JoinRequestController extends Controller
{
    /** POST /api/join-requests — moslik topilgan shajaraga so'rov yuborish. */
    public function store(Request $request)
    {
        $user = $request->attributes->get('tgUser');
        $data = $request->validate([
            'tree_id' => 'required|integer',
            'person_id' => 'nullable|string|max:16',
        ]);

        if (! $user->hasProfile()) {
            return response()->json(['message' => 'Avval profilni to\'ldiring'], 409);
        }
        if (TreeMember::where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'Siz allaqachon shajaradasiz'], 409);
        }
        if (JoinRequest::where('user_id', $user->id)->where('status', 'pending')->exists()) {
            return response()->json(['message' => "Sizda kutilayotgan so'rov bor — avval uni bekor qiling"], 409);
        }

        // Server qayta tekshiradi: faqat matches'da qaytgan kartani so'rash mumkin
        $match = collect(Matcher::matchesFor($user))->firstWhere('tree_id', (int) $data['tree_id']);
        if (! $match) {
            return response()->json(['message' => 'Bu shajara bilan moslik topilmadi'], 409);
        }
        if (! empty($data['person_id']) && $data['person_id'] !== $match['person']['id']) {
            return response()->json(['message' => 'Bu kartani so\'rab bo\'lmaydi'], 409);
        }

        $jr = JoinRequest::create([
            'tree_id' => (int) $data['tree_id'],
            'user_id' => $user->id,
            'person_id' => (int) ltrim($match['person']['id'], 'p'),
            'status' => 'pending',
        ]);

        JoinRequests::notifyOwner($jr);

        return response()->json(MeController::payload($user), 201);
    }

    /** DELETE /api/join-requests/{id} — so'rovchi o'zi bekor qiladi. */
    public function destroy(Request $request, string $id)
    {
        $user = $request->attributes->get('tgUser');
        $jr = JoinRequest::where('user_id', $user->id)->where('status', 'pending')->find((int) $id);
        if (! $jr) {
            return response()->json(['message' => "So'rov topilmadi"], 404);
        }

        $jr->update(['status' => 'cancelled']);

        return response()->json(MeController::payload($user));
    }

    /** POST /api/join-requests/{id}/approve — faqat daraxt egasi. */
    public function approve(Request $request, string $id)
    {
        [$owner, $member, $jr, $err] = $this->ownerAndRequest($request, $id);
        if ($err) {
            return $err;
        }

        $data = $request->validate([
            'person_id' => 'nullable|string|max:16',
            'role' => 'nullable|in:viewer,editor',
        ]);
        $personId = ! empty($data['person_id']) ? (int) ltrim($data['person_id'], 'p') : null;

        // v2.1: rol kelmasa servis o'zi hal qiladi — karta bilan editor, kartasiz viewer
        [$ok, $msg, $code] = JoinRequests::approve($jr, $personId, $data['role'] ?? null, $owner);
        if (! $ok) {
            return response()->json(['message' => $msg], $code);
        }

        return response()->json(TreeState::build($member));
    }

    /** POST /api/join-requests/{id}/reject — faqat daraxt egasi. */
    public function reject(Request $request, string $id)
    {
        [$owner, $member, $jr, $err] = $this->ownerAndRequest($request, $id);
        if ($err) {
            return $err;
        }

        [$ok, $msg, $code] = JoinRequests::reject($jr, $owner);
        if (! $ok) {
            return response()->json(['message' => $msg], $code);
        }

        return response()->json(TreeState::build($member));
    }

    private function ownerAndRequest(Request $request, string $id): array
    {
        $user = $request->attributes->get('tgUser');
        $jr = JoinRequest::find((int) $id);
        if (! $jr) {
            return [null, null, null, response()->json(['message' => "So'rov topilmadi"], 404)];
        }
        $tree = Tree::find($jr->tree_id);
        $member = TreeMember::where('user_id', $user->id)->where('tree_id', $jr->tree_id)->first();
        if (! $tree || $tree->owner_id !== $user->id || ! $member) {
            return [null, null, null, response()->json(['message' => "Faqat daraxt egasi so'rovlarni ko'rib chiqadi"], 403)];
        }

        return [$user, $member, $jr, null];
    }
}
