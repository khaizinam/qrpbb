<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserNotFrozen
{
    /**
     * Immediately log out and block any authenticated user whose account has been frozen.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isFrozen()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Tài khoản của bạn đã bị đóng băng. Vui lòng liên hệ quản trị viên.',
                ], 403);
            }

            return redirect()->route('login')
                ->with('error', 'Tài khoản của bạn đã bị đóng băng. Vui lòng liên hệ quản trị viên.');
        }

        return $next($request);
    }
}
