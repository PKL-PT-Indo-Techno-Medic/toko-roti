<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Auth\SessionGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Cookie;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $user = $request->user();
        if ($user->role === 'admin' && Route::has('admin.dashboard')) {
            return redirect()->intended(route('admin.dashboard', absolute: false));
        }

        if ($user->role === 'kasir' && Route::has('kasir.dashboard')) {
            return redirect()->intended(route('kasir.dashboard', absolute: false));
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $guard = Auth::guard('web');
        $user = $request->user();

        // 1. Catat ID sesi lama & nama cookie "Remember Me" sebelum sesi dihancurkan
        $oldSessionId = $request->session()->getId();
        $sessionCookieName = config('session.cookie');
        $recallerCookieName = $guard instanceof SessionGuard ? $guard->getRecallerName() : null;
        $cookiePath = config('session.path', '/');
        $cookieDomain = config('session.domain');

        // 2. Matikan token "Ingat Saya" langsung di database agar mustahil auto-login lagi
        if ($user) {
            $user->forceFill(['remember_token' => null])->save();
        }

        // 3. Logout standar Laravel + hancurkan sesi + buat ulang token CSRF
        if (method_exists($guard, 'logout')) {
            $guard->logout();
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // 4. Paksa browser menghapus seluruh cookie sesi & recaller + larang caching
        $response = redirect()
            ->route('login')
            ->with('status', 'Anda berhasil keluar dari akun.')
            ->withCookie(Cookie::forget($sessionCookieName, $cookiePath, $cookieDomain))
            ->withCookie(Cookie::forget($oldSessionId, $cookiePath, $cookieDomain))
            ->withCookie(Cookie::forget('XSRF-TOKEN', $cookiePath, $cookieDomain))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');

        if ($recallerCookieName !== null) {
            $response->withCookie(Cookie::forget($recallerCookieName, $cookiePath, $cookieDomain));
        }

        return $response;
    }
}
