<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use App\Models\ClassRoom;
use App\Models\User;
use App\Services\StudentAlertService;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot()
    {
        // Bind only to the instructor layout (once), not every Blade partial via '*'
        View::composer('layouts.instructor', function ($view) {
            static $firstClass;

            if ($firstClass === null && Auth::check()) {
                $firstClass = ClassRoom::query()
                    ->where('instructor_id', Auth::id())
                    ->latest('id')
                    ->first() ?? false;
            }

            $resolved = ($firstClass === false) ? null : $firstClass;

            $view->with([
                'class' => $resolved,
                'firstClass' => $resolved,
            ]);
        });

        // Force upcoming-deadline and new-activity notifications in front of
        // the student whenever a student page is rendered.
        View::composer('layouts.student', function ($view) {
            $student = Auth::user();

            if (! $student instanceof User) {
                $view->with('forcedAlerts', []);

                return;
            }

            $alerts = app(StudentAlertService::class);
            $alerts->syncDeadlineReminders($student);

            $view->with('forcedAlerts', $alerts->pullPendingAlerts($student));
        });
    }
}

