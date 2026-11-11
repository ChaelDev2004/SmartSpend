<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = Auth::guard('sanctum')->user()
            ?? Auth::user()
            ?? $request->user();

        if (!$user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthenticated.',
                ], 401);
            }

            return redirect('/login');
        }

        $exactRoles = [];
        $expandableRoles = [];

        foreach ($roles as $role) {
            if (str_starts_with($role, 'exact:')) {
                $exactRoles[] = substr($role, 6);
                continue;
            }

            $expandableRoles[] = $role;
        }

        $allowedRoles = array_values(array_unique(array_merge(
            $expandableRoles ? \App\Models\User::expandRoles($expandableRoles) : [],
            $exactRoles
        )));

        $allowed = in_array($user->role, $allowedRoles, true);

        // Instructors may enter guest browse mode (session) for guest-gated routes.
        if (
            ! $allowed
            && in_array('guest', $allowedRoles, true)
            && $user->isInGuestMode()
        ) {
            if ($request->routeIs('*.franchise.*') || $request->routeIs('guest.franchise.*')) {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Franchise is not available in instructor guest mode.',
                    ], 403);
                }

                abort(403, 'Franchise is not available in instructor guest mode.');
            }

            $allowed = true;
        }

        if (! $allowed) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized access.',
                ], 403);
            }

            abort(403, 'Unauthorized access.');
        }

        // Ensure downstream code can use Auth::user()
        Auth::setUser($user);

        return $next($request);
    }
}
