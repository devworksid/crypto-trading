<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Session\Store as SessionStore;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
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
     *
     * One shared /login page for both roles. An admin login is then
     * transparently placed on its own 'admin-session' cookie (separate from
     * the regular 'laravel-session') so a browser can hold an admin login
     * and a regular user login at once — logging into one no longer
     * overwrites the other.
     *
     * Credentials are checked with Auth::once() — which resolves the user
     * WITHOUT touching the session — rather than $request->authenticate()
     * (which calls Auth::attempt() straight into the current session).
     * That distinction matters because /login is reachable even while
     * already logged in as a regular user (see routes/auth.php): if an
     * admin's credentials were attempt()'d directly, they'd immediately
     * overwrite that existing 'laravel-session' the moment they're
     * verified — logging the regular user out — before this method even
     * gets to decide the login belongs on a separate cookie.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->ensureIsNotRateLimited();

        if (! Auth::guard('web')->once($request->only('email', 'password'))) {
            RateLimiter::hit($request->throttleKey());

            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        RateLimiter::clear($request->throttleKey());

        $user = Auth::guard('web')->user();

        if ($user->role === 'admin') {
            $this->loginOnAdminSession($user);

            return redirect()->intended(route('admin.dashboard', absolute: false));
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /**
     * Log the admin into a fresh, independent session persisted under the
     * 'admin-session' cookie — the regular 'laravel-session' (and whatever
     * regular user might already be logged into it) is never touched.
     */
    private function loginOnAdminSession($user): void
    {
        $adminSession = new SessionStore('admin_session', app('session')->driver()->getHandler());
        $adminSession->start();

        app()->instance('session.store', $adminSession);
        request()->setLaravelSession($adminSession);
        Auth::forgetGuards();

        Auth::guard('web')->login($user);

        // StartSession's own end-of-request save (SessionManager::driver()
        // ->save()) targets whichever store IT resolved and cached at the
        // start of the request — the regular 'laravel-session' one — not
        // this manually swapped-in session, so it has to be saved here
        // explicitly or the admin login is silently never persisted.
        $adminSession->save();

        Cookie::queue(cookie(
            'admin-session',
            $adminSession->getId(),
            config('session.lifetime'),
            config('session.path'),
            config('session.domain'),
            (bool) config('session.secure'),
            (bool) config('session.http_only', true),
            false,
            config('session.same_site', 'lax'),
        ));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $isAdmin = auth()->user()?->role === 'admin';
        
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // Clear admin session cookie if logging out as admin
        if ($isAdmin) {
            Cookie::queue(Cookie::forget('admin-session'));
        }

        return redirect()->route('landing');
    }
}
