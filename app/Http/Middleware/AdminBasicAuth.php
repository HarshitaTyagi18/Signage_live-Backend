<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminBasicAuth
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $username = config('signage.admin_username');
        $password = config('signage.admin_password');

        if (! is_string($password) || $password === '') {
            abort(503, 'ADMIN_PASSWORD must be configured.');
        }

        if (! hash_equals($username, (string) $request->getUser()) || ! hash_equals($password, (string) $request->getPassword())) {
            return response()->json(['error' => 'Unauthorized', 'message' => 'Invalid admin credentials'], 401, ['WWW-Authenticate' => 'Basic realm="Digital Signage Admin"']);
        }

        return $next($request);
    }
}
