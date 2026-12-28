<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTwoFactorVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            if (! $user->google2fa_enabled) {
                return redirect()->route('2fa.setup');
            }

            if ($request->session()->get('2fa_verified') !== true) {
                return redirect()->route('2fa.verify');
            }
        }

        return $next($request);
    }
}
