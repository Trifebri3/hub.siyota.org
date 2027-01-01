<?php

namespace App\Services;

use App\Models\HubUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HubRbacService
{
    public const SESSION_MODE_KEY = 'hub_workspace_mode';

    public function currentMode(HubUser $user, ?Request $request = null): string
    {
        $req = $request ?? request();
        $mode = $req?->session()?->get(self::SESSION_MODE_KEY);

        if ($mode === 'user') {
            return 'user';
        }

        if ($mode === 'super_admin' && $this->isSuperAdminRole($user)) {
            return 'super_admin';
        }

        if ($mode === 'admin' && $this->isAdminRole($user)) {
            return 'admin';
        }

        if ($this->isSuperAdminRole($user)) {
            return 'super_admin';
        }

        if ($this->isAdminRole($user)) {
            return 'admin';
        }

        return 'user';
    }

    public function isInUserMode(HubUser $user, ?Request $request = null): bool
    {
        return $this->currentMode($user, $request) === 'user';
    }

    public function isSuperAdminRole(HubUser $user): bool
    {
        return in_array(strtolower((string) $user->role), ['super_admin', 'executive_director'], true);
    }

    public function isAdminRole(HubUser $user): bool
    {
        return $this->isSuperAdminRole($user)
            || in_array(strtolower((string) $user->role), ['admin', 'staff', 'program_admin'], true);
    }

    /**
     * Server-side RBAC check with workspace-mode isolation & folder scope.
     */
    public function can(HubUser $user, string $permission, ?string $folderId = null, ?Request $request = null): bool
    {
        if ($this->isInUserMode($user, $request)) {
            return false;
        }

        if ($this->isSuperAdminRole($user)) {
            return true;
        }

        if (! $this->isAdminRole($user)) {
            return false;
        }

        if (! Schema::hasTable('folder_role_assignments')) {
            return true;
        }

        $query = DB::table('folder_role_assignments')->where('hub_user_id', $user->id);
        if ($folderId !== null) {
            $query->where('program_folder_id', $folderId);
        }

        $assignments = $query->get();
        if ($assignments->isEmpty()) {
            // Backward compatibility for legacy admins without explicit folder rows yet
            return $folderId === null;
        }

        foreach ($assignments as $assignment) {
            $perms = json_decode((string) $assignment->permissions_json, true) ?? [];
            if (in_array('*', $perms, true) || in_array($permission, $perms, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    public function allowedFolderIds(HubUser $user, ?Request $request = null): array
    {
        if ($this->isInUserMode($user, $request)) {
            return [];
        }

        if ($this->isSuperAdminRole($user) && Schema::hasTable('program_folders')) {
            return DB::table('program_folders')->pluck('id')->all();
        }

        if (! Schema::hasTable('folder_role_assignments')) {
            return [];
        }

        return DB::table('folder_role_assignments')
            ->where('hub_user_id', $user->id)
            ->pluck('program_folder_id')
            ->all();
    }
}
