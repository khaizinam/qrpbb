<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class AuthController extends Controller
{
    public const MAX_FAILED_LOGIN_ATTEMPTS = 3;

    public const LOGIN_IP_BLOCK_SECONDS = 3600; // 1 hour

    /**
     * Show the login form.
     */
    public function showLogin(Request $request): View
    {
        $remainingSeconds = $this->remainingBlockSeconds((string) $request->ip());

        return view('auth.login', [
            'blockedRemainingMinutes' => $remainingSeconds > 0
                ? max(1, (int) ceil($remainingSeconds / 60))
                : 0,
        ]);
    }

    /**
     * Authenticate an existing user by username and password, blocking IP for 1 hour after 3 failed attempts.
     */
    public function login(Request $request): RedirectResponse
    {
        $ip = (string) $request->ip();
        $remainingSeconds = $this->remainingBlockSeconds($ip);

        if ($remainingSeconds > 0) {
            $remainingMinutes = max(1, (int) ceil($remainingSeconds / 60));

            return redirect()->route('login')
                ->withErrors([
                    'username' => "IP của bạn đã bị khóa tạm thời do đăng nhập sai quá 3 lần. Vui lòng thử lại sau {$remainingMinutes} phút.",
                ])
                ->onlyInput('username');
        }

        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Vui lòng nhập tên đăng nhập.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ]);

        if (! Auth::attempt([
            'username' => trim($credentials['username']),
            'password' => $credentials['password'],
        ], $request->boolean('remember'))) {
            $attemptsKey = $this->loginAttemptsKey($ip);
            $attempts = (int) Cache::get($attemptsKey, 0) + 1;

            if ($attempts >= self::MAX_FAILED_LOGIN_ATTEMPTS) {
                Cache::put(
                    $this->loginBlockKey($ip),
                    now()->timestamp + self::LOGIN_IP_BLOCK_SECONDS,
                    self::LOGIN_IP_BLOCK_SECONDS,
                );
                Cache::forget($attemptsKey);

                return back()
                    ->withErrors([
                        'username' => 'Bạn đã đăng nhập sai quá 3 lần. IP của bạn đã bị khóa trong 60 phút.',
                    ])
                    ->onlyInput('username');
            }

            Cache::put($attemptsKey, $attempts, self::LOGIN_IP_BLOCK_SECONDS);
            $remainingAttempts = self::MAX_FAILED_LOGIN_ATTEMPTS - $attempts;

            return back()
                ->withErrors([
                    'username' => "Tên đăng nhập hoặc mật khẩu không chính xác. Còn {$remainingAttempts} lần thử trước khi IP bị khóa 1 giờ.",
                ])
                ->onlyInput('username');
        }

        if (Auth::user()?->isFrozen()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors([
                    'username' => 'Tài khoản của bạn đã bị đóng băng. Vui lòng liên hệ quản trị viên.',
                ])
                ->onlyInput('username');
        }

        Cache::forget($this->loginAttemptsKey($ip));
        Cache::forget($this->loginBlockKey($ip));

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Đăng nhập thành công!');
    }

    /**
     * Log the user out and invalidate the session.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Bạn đã đăng xuất thành công.');
    }

    protected function loginAttemptsKey(string $ip): string
    {
        return 'login_ip_attempts:' . $ip;
    }

    protected function loginBlockKey(string $ip): string
    {
        return 'login_ip_blocked:' . $ip;
    }

    protected function remainingBlockSeconds(string $ip): int
    {
        $blockKey = $this->loginBlockKey($ip);
        $blockedUntil = Cache::get($blockKey);

        if (! is_numeric($blockedUntil)) {
            return 0;
        }

        $remaining = (int) $blockedUntil - now()->timestamp;
        if ($remaining <= 0) {
            Cache::forget($blockKey);

            return 0;
        }

        return $remaining;
    }
}
