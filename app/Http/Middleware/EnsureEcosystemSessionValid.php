<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class EnsureEcosystemSessionValid
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check()) {
            $sid = $request->session()->get('oidc_sid');
            $sub = $request->session()->get('oidc_sub');

            $revoked = ($sid && Cache::has("oidc_revoked_sid:{$sid}"))
                || ($sub && Cache::has("oidc_revoked_sub:{$sub}"));

            if ($revoked) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('hub.home')->with('flash_error', 'Sesi YOTA ID kamu telah berakhir. Silakan masuk kembali dengan Google.');
            }
        }

        return $next($request);
    }
}
