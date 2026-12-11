<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccessPassword
{
    /**
     * Require access password verification when the user enabled it in settings.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $setting = $user->setting;
        if (! $setting || ! $setting->require_access_password || empty($setting->access_password_hash)) {
            return $next($request);
        }

        if ($request->session()->get('access_password_verified_for') === $user->id) {
            return $next($request);
        }

        $request->session()->put('url.intended_access', $request->fullUrl());

        return redirect()->route('access.verify')
            ->with('error', 'Vui lòng nhập mật khẩu truy cập (Access Password) để tiếp tục.');
    }
}
