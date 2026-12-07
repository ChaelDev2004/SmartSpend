<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ClassRoom;
use App\Models\ClassModule;
use App\Models\Activity;
use App\Models\ActivitySubmission;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class StudentDashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'role:cbma_student']);
    }

    public function index()
    {
        $student = Auth::user();
        $studentId = $student->id;

        // Get all classes the student is enrolled in
        $classes = $student->classes()->get();

        // Get all activities from enrolled classes
     $activities = Activity::whereIn('class_id', $classes->pluck('id'))
    ->visibleToStudents()
    ->with(['classRoom', 'submissions' => function($query) use ($studentId) {
        $query->where('user_id', $studentId);
    }])
    ->get();
        // Calculate statistics
        $stats = [
            'total_classes' => $classes->count(),
            'total_activities' => $activities->count(),
            'submitted_activities' => $activities->filter(function($activity) {
                return $activity->submissions->where('status', 'submitted')->isNotEmpty();
            })->count(),
            'pending_activities' => $activities->filter(function($activity) {
                $submission = $activity->submissions->first();
                return !$submission || $submission->status === 'draft';
            })->count(),
        ];

        // Prepare chart data
        $chartData = $this->prepareChartData($classes, $activities);

        $classIds = $classes->pluck('id');

        // Get recent activities
        $recentActivities = Activity::whereIn('class_id', $classIds)
            ->visibleToStudents()
            ->with(['classRoom', 'submissions' => function($query) use ($studentId) {
                $query->where('user_id', $studentId);
            }])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        $recentModules = ClassModule::whereIn('class_id', $classIds)
            ->visibleToStudents()
            ->with('classRoom')
            ->withExists(['views as viewed_by_me' => fn ($q) => $q->where('user_id', $studentId)])
            ->latest()
            ->limit(5)
            ->get();

        $stats['total_modules'] = ClassModule::whereIn('class_id', $classIds)->visibleToStudents()->count();
        $stats['unviewed_modules'] = ClassModule::whereIn('class_id', $classIds)
            ->visibleToStudents()
            ->whereDoesntHave('views', fn ($q) => $q->where('user_id', $studentId))
            ->count();

        return view('student.dashboard', compact(
            'student',
            'stats',
            'chartData',
            'recentActivities',
            'recentModules'
        ));
    }

    private function prepareChartData($classes, $activities)
    {
        // Class distribution - group activities by class
        $classLabels = [];
        $classCounts = [];

        foreach ($classes as $class) {
            $classLabels[] = $class->name;
            $classActivityCount = $activities->where('class_id', $class->id)->count();
            $classCounts[] = $classActivityCount;
        }

        // Activity status counts
        $submitted = $activities->filter(function($activity) {
            return $activity->submissions->where('status', 'submitted')->isNotEmpty();
        })->count();

        $pending = $activities->filter(function($activity) {
            $submission = $activity->submissions->first();
            return !$submission && $activity->due_date && $activity->due_date->isFuture();
        })->count();

        $draft = $activities->filter(function($activity) {
            $submission = $activity->submissions->first();
            return $submission && $submission->status === 'draft';
        })->count();

        $notStarted = $activities->filter(function($activity) {
            $submission = $activity->submissions->first();
            return !$submission && (!$activity->due_date || $activity->due_date->isFuture());
        })->count();

        // Timeline data (last 7 days)
        $timelineLabels = [];
        $timelineData = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $timelineLabels[] = $date->format('D');

            $count = ActivitySubmission::where('user_id', Auth::id())
                ->whereDate('submitted_at', $date->format('Y-m-d'))
                ->where('status', 'submitted')
                ->count();

            $timelineData[] = $count;
        }

        // Performance data by class (average scores)
        $performanceLabels = [];
        $performanceData = [];

        foreach ($classes as $class) {
            $performanceLabels[] = $class->name;

            // Get all graded submissions for this class
            $gradedSubmissions = ActivitySubmission::where('user_id', Auth::id())
                ->whereHas('activity', function($query) use ($class) {
                    $query->where('class_id', $class->id);
                })
                ->whereNotNull('score')
                ->with('activity')
                ->get();

            if ($gradedSubmissions->count() > 0) {
                $totalPercentage = 0;
                foreach ($gradedSubmissions as $submission) {
                    $maxPoints = $submission->activity->maxPoints();
                    $percentage = ($submission->score / $maxPoints) * 100;
                    $totalPercentage += $percentage;
                }
                $average = $totalPercentage / $gradedSubmissions->count();
                $performanceData[] = round($average, 1);
            } else {
                $performanceData[] = 0;
            }
        }

        return [
            'class_labels' => $classLabels,
            'class_counts' => $classCounts,
            'activity_status' => [$submitted, $pending, $draft, $notStarted],
            'timeline_labels' => $timelineLabels,
            'timeline_data' => $timelineData,
            'performance_labels' => $performanceLabels,
            'performance_data' => $performanceData
        ];
    }

    public function myClasses()
    {
        $classes = Auth::user()->classes()->with('instructor', 'students')->get();
        return view('student.class.list', compact('classes'));
    }
}
