<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RedirectIfGuestRole
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if ($user && $user->role === 'guest') {
            return redirect()->route('welcome')->with('message', 'Your role has not been assigned yet.');
        }

        return $next($request);
    }
}
