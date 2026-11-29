<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Jika belum login atau role tidak sesuai dengan yang diizinkan
        if (!$user || !in_array($user->role, $roles, true)) {
            abort(403, 'Anda tidak memiliki izin.');
        }

        return $next($request);
    }
}
