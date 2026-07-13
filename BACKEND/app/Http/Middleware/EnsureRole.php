<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        if (! in_array($request->user()->role, $roles, true)) {
            abort(403, 'Kamu tidak memiliki akses ke halaman ini.');
        }

        if (! $request->user()->isActive()) {
            auth()->logout();

            return redirect()->route('login')->withErrors([
                'login' => 'Akun belum aktif atau sedang dinonaktifkan.',
            ]);
        }

        return $next($request);
    }
}
