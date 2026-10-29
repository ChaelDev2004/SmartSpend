<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class BlockDisabledRoles
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('sanctum')->user()
            ?? Auth::user()
            ?? $request->user();

        if ($user && $user->isLoginDisabled()) {
            if (method_exists($user, 'tokens')) {
                $user->tokens()->delete();
            }

            Auth::logout();

            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            $message = User::loginDisabledMessage();

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 403);
            }

            return redirect('/login')->withErrors(['email' => $message]);
        }

        return $next($request);
    }
}
