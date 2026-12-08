<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use App\Models\ClassRoom;
use App\Models\MailSetting;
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
        // Keep generated URLs on the real host the browser used.
        // Fixes login/join redirects when APP_URL is still http://127.0.0.1:8000.
        if (! $this->app->runningInConsole()) {
            $root = request()->getSchemeAndHttpHost();
            if ($root) {
                URL::forceRootUrl($root);
                if (request()->isSecure() || str_starts_with($root, 'https://')) {
                    URL::forceScheme('https');
                }
            }
        }

        try {
            MailSetting::applyToConfig();
        } catch (\Throwable $e) {
            // Table may not exist yet during migrate.
        }

        // Fallback when the scheduler isn't running: open started semesters on the first request of the day.
        if (! $this->app->runningInConsole()) {
            try {
                \App\Models\AcademicSemester::activateDueOncePerDay();
            } catch (\Throwable $e) {
                // Column may not exist yet before migrate.
            }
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
