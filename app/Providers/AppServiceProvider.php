<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use App\Models\ClassRoom;
use App\Models\User;
use App\Services\StudentAlertService;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Keep generated asset/storage URLs on the real host the browser used.
        // Fixes broken images when APP_URL is still localhost after deploy.
        if (! $this->app->runningInConsole() && request()->getSchemeAndHttpHost()) {
            URL::forceRootUrl(request()->getSchemeAndHttpHost());
        }

        // Instructor layout data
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

        // Student alerts
        View::composer('layouts.student', function ($view) {
            $student = Auth::user();

            if (! $student instanceof User) {
                $view->with('forcedAlerts', []);

                return;
            }

            $alerts = app(StudentAlertService::class);
            $alerts->syncDeadlineReminders($student);

            $view->with(
                'forcedAlerts',
                $alerts->pullPendingAlerts($student)
            );
        });
    }
}
