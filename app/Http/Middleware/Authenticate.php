<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
<<<<<<< HEAD
     * This is an API: never redirect to a login page.
     */
    protected function redirectTo(Request $request): ?string
    {
        return null;
=======
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        return $request->expectsJson() ? null : route('login');
>>>>>>> 59b1074178c87793b3bf27f128e7f444c2fa1225
    }
}
