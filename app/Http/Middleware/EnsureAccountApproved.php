<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountApproved
{
    /**
     * Blokir akun yang belum disetujui admin, arahkan ke halaman menunggu.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ($user->isAdmin() || $user->isApproved())) {
            return $next($request);
        }

        return redirect()->route('pending');
    }
}
