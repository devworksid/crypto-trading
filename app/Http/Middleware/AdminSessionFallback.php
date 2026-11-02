<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\Store as SessionStore;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route-level auth for the chat attachment stream, which is rendered by BOTH
 * the user chat widget and the /admin chat pages. Those two pages authenticate
 * on separate session cookies — 'laravel-session' for regular users and the
 * 'admin-session' created by AuthenticatedSessionController::loginOnAdminSession()
 * for admins — but SwitchAdminSessionCookie only maps 'admin-session' onto
 * /admin/* paths. Without this fallback an audio request made from an admin
 * page would resolve the (empty) regular user session, bounce to /login, and
 * break playback.
 *
 * So: if the current session is already authenticated AND this browser holds
 * no admin-session cookie, proceed untouched (that's a regular user). When an
 * admin-session cookie exists, use it — an admin browser can also hold a
 * regular-user login on laravel-session (shared PC), and letting that weaker
 * identity win makes the admin side bounce with 403 for every attachment it
 * doesn't own. The swap mirrors loginOnAdminSession but is read-only (the
 * session already carries its login_web_* key).
 */
class AdminSessionFallback
{
    public function handle(Request $request, Closure $next): Response
    {
        $adminCookieId = $request->cookie('admin-session');

        if ($adminCookieId) {
            $adminSession = new SessionStore('admin_session', app('session')->driver()->getHandler());
            $adminSession->setId($adminCookieId);
            $adminSession->start();

            app()->instance('session.store', $adminSession);
            $request->setLaravelSession($adminSession);
            Auth::forgetGuards();
        }

        if (Auth::guard('web')->check()) {
            return $next($request);
        }

        return $request->expectsJson()
            ? abort(401)
            : redirect()->guest(route('login'));
    }
}