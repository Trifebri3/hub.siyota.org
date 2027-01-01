<?php

namespace App\Http\Middleware;

use App\Services\HubRbacService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHubPermission
{
    public function __construct(private readonly HubRbacService $rbac)
    {
    }

    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('hub.login');
        }

        $folderId = $request->route('folder')?->id
            ?? $request->input('program_folder_id')
            ?? null;

        if (! $this->rbac->can($user, $permission, is_string($folderId) ? $folderId : null, $request)) {
            abort(403, 'Akses ditolak: Anda tidak memiliki izin pada modul atau mode workspace ini.');
        }

        return $next($request);
    }
}
