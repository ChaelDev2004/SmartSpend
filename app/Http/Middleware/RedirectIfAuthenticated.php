<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RedirectIfAuthenticated
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @param  string|null  ...$guards
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next, ...$guards)
    {
        $guards = empty($guards) ? [null] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                return redirect()->to($this->redirectForRole(Auth::guard($guard)->user()->role ?? null));
            }
        }

        return $next($request);
    }

    protected function redirectForRole(?string $role): string
    {
        return match ($role) {
            'guest' => route('guest.dashboard'),
            'instructor_admin' => route('instructor.dashboard'),
            'cbma_student' => route('student.dashboard'),
            'sub_admin' => route('subadmin.franchise.dashboard'),
            'franchising_admin' => route('franchisingAdmin.dashboard'),
            'working' => route('working.dashboard'),
            'non_working' => route('nonWorking.dashboard'),
            'super_admin' => route('dashboard'),
            'admin' => route('admin.dashboard'),
            default => route('guest.dashboard'),
        };
    }
}
