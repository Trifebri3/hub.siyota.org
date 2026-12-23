<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'core_user_id' => $user->core_user_id,
                    'yota_id' => $user->yota_id,
                    'full_name' => $user->full_name,
                    'email' => $user->email,
                    'bio' => $user->bio,
                    'region' => $user->region,
                    'interests' => $user->interests ?? [],
                    'qr_token' => $user->qr_token,
                    'membership_summary' => $user->membership_summary ?? ['Anggota YOTA'],
                    'account_status' => $user->account_status,
                ] : null,
            ],
            'flash' => [
                'success' => fn () => $request->session()->get('flash_success'),
                'error' => fn () => $request->session()->get('flash_error'),
            ],
            'demoAuthEnabled' => app()->environment(['local', 'testing']),
        ];
    }
}
