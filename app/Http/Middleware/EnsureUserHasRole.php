<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Hanya izinkan user dengan peran tertentu, contoh: `role:admin`.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        if ($request->user()?->role !== UserRole::from($role)) {
            abort(Response::HTTP_FORBIDDEN, 'Anda tidak punya akses ke halaman ini.');
        }

        return $next($request);
    }
}
