<?php

namespace App\Http\Controllers;

use App\Models\Community;
use App\Models\CommunityMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CommunityController extends Controller
{
    public function join(Request $request, Community $community): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $hasActiveMembership = ! empty($user->membership_summary);

        $status = match ($community->visibility) {
            'public' => 'active',
            'member_only' => $hasActiveMembership ? 'active' : 'pending',
            default => 'pending',
        };

        CommunityMember::updateOrCreate(
            ['community_id' => $community->id, 'core_user_id' => $user->core_user_id],
            ['role' => 'member', 'status' => $status, 'joined_at' => now()]
        );

        $msg = $status === 'active'
            ? "Selamat bergabung di {$community->name}!"
            : "Permintaan bergabung ke {$community->name} sedang menunggu persetujuan pengelola.";

        return back()->with('flash_success', $msg);
    }

    public function leave(Request $request, Community $community): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        CommunityMember::where('community_id', $community->id)
            ->where('core_user_id', $user->core_user_id)
            ->delete();

        return back()->with('flash_success', "Kamu telah keluar dari {$community->name}.");
    }
}
