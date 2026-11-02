<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gives /admin/* requests their own session cookie ('admin-session',
 * separate from the regular 'laravel-session') so a browser can hold an
 * admin login and a regular user login at the same time — logging into one
 * no longer overwrites the other's session, which previously caused
 * whichever tab lost its session to get a 403 from RoleMiddleware.
 *
 * Must run before StartSession (prepended to the 'web' group in
 * bootstrap/app.php) since it only works by changing which cookie name
 * StartSession reads/writes for this request — nothing else about auth,
 * guards, or routes needs to change.
 */
class SwitchAdminSessionCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('admin') || $request->is('admin/*')) {
            config(['session.cookie' => 'admin-session']);
        }

        return $next($request);
    }
}
