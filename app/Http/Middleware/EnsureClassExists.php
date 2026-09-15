<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\ClassRoom;

class EnsureClassExists
{
    public function handle(Request $request, Closure $next)
    {
        $classId = $request->route('class');

        if ($classId) {
            $class = ClassRoom::find($classId);

            if (!$class) {
                abort(404, 'Class not found');
            }

            // Share the class with all views
            view()->share('class', $class);
        }

        return $next($request);
    }
}
