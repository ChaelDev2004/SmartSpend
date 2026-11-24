<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ExpenseTrackerAccess
{
    const ALLOWED_ROLES = [
        'cbma_student',
        'instructor_admin',
        'instructor',
        'super_admin',
        'guest',
        'working',
        'non_working',
        'business',
        'sub_admin',
        'admin',
        'secretary',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if (!in_array($user->role, self::ALLOWED_ROLES)) {
            return response()->json([
                'success' => false,
                'message' => 'Your role does not have access to the expense tracker.',
                'role'    => $user->role,
            ], 403);
        }

        return $next($request);
    }
}
