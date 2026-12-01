<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class Admin
{
<<<<<<< HEAD
=======
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

<<<<<<< HEAD
        if (! $user || $user->type !== 'admin') {
            return response()->json(['status' => false, 'message' => 'You are not authorized', 'data' => []], 403);
        }

=======
        if ($user->type !== 'admin') {
            return response(['error' => true, 'message' => 'You are not authorized'], 403);
        }
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
        return $next($request);
    }
}
