<?php

namespace App\Http\Middleware;

use App\Models\HubMissionCompletion;
use App\Models\SiagaCheckin;
use App\Models\UserJourneyItem;
use App\Services\HubRbacService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();

        $xpTotal = 0;
        if ($user) {
            $journeyCount = Schema::hasTable('user_journey_items')
                ? UserJourneyItem::where('core_user_id', $user->core_user_id)->count()
                : 0;
            $missionCount = Schema::hasTable('hub_mission_completions')
                ? HubMissionCompletion::where('hub_user_id', $user->id)->count()
                : 0;
            $siagaCount = Schema::hasTable('siaga_checkins')
                ? SiagaCheckin::where('hub_user_id', $user->id)->count()
                : 0;
            $xpTotal = ($journeyCount * 50) + ($missionCount * 25) + ($siagaCount * 15);
        }

        $rbac = app(HubRbacService::class);
        $workspaceMode = $user ? $rbac->currentMode($user, $request) : 'user';
        $inUserMode = $workspaceMode === 'user';

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'core_user_id' => $user->core_user_id,
                    'yota_id' => $user->yota_id,
                    'full_name' => $user->full_name,
                    'email' => $user->email,
                    'avatar_url' => $user->avatar_url,
                    'role' => $user->isSuperAdmin()
                        ? 'super_admin'
                        : ($user->isAdmin() ? ($user->role ?: 'admin') : ($user->role ?? 'member')),
                    'workspace_mode' => $workspaceMode,
                    'can_switch_workspace' => $user->isAdmin() || $user->isSuperAdmin(),
                    'is_admin' => ! $inUserMode && $user->isAdmin(),
                    'is_super_admin' => ! $inUserMode && $user->isSuperAdmin(),
                    'allowed_folder_ids' => $inUserMode ? [] : $rbac->allowedFolderIds($user, $request),
                    'admin_permissions' => $user->isSuperAdmin()
                        ? ['overview', 'programs', 'people', 'experience', 'content', 'analytics', 'access', 'system']
                        : ($user->admin_permissions ?? ['overview', 'programs', 'people', 'content', 'analytics']),
                    'bio' => $user->bio,
                    'region' => $user->region,
                    'interests' => $user->interests ?? [],
                    'qr_token' => $user->qr_token,
                    'membership_summary' => $user->membership_summary ?? ['Anggota YOTA'],
                    'account_status' => $user->account_status,
                ] : null,
            ],
            'hubStats' => [
                'xp' => $xpTotal,
            ],
            'impersonation' => $request->session()->has('impersonator_user_id') ? [
                'active' => true,
                'impersonator_name' => $request->session()->get('impersonator_name', 'Super Admin'),
                'target_name' => $user?->full_name,
                'target_email' => $user?->email,
            ] : ['active' => false],
            'flash' => [
                'success' => fn () => $request->session()->get('flash_success'),
                'error' => fn () => $request->session()->get('flash_error'),
            ],
            'demoAuthEnabled' => app()->environment(['local', 'testing']),
        ];
    }
}
