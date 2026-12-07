<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Models\ClassRoom;
use App\Models\ClassModule;
use App\Models\Activity;
use App\Models\ActivitySubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use App\Http\Resources\ClassRoomResource;
use App\Http\Resources\ActivityResource;
use App\Http\Resources\SubmissionResource;

class DashboardController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth:sanctum', 'role:cbma_student']);
    }

    /**
     * Get student dashboard data
     */
    public function index(): JsonResponse
    {
        $student = Auth::user();
        $studentId = $student->id;

        // Get all classes the student is enrolled in
        $classes = $student->studentClasses()->get();

        // Get all activities from enrolled classes
        $activities = Activity::whereIn('class_id', $classes->pluck('id'))
            ->visibleToStudents()
            ->with(['classRoom', 'submissions' => function($query) use ($studentId) {
                $query->where('user_id', $studentId);
            }])
            ->get();

        $classIds = $classes->pluck('id');
        $modulesQuery = ClassModule::whereIn('class_id', $classIds)->visibleToStudents();

        // Calculate statistics
        $stats = [
            'total_classes' => $classes->count(),
            'total_modules' => (clone $modulesQuery)->count(),
            'unviewed_modules' => (clone $modulesQuery)
                ->whereDoesntHave('views', fn ($q) => $q->where('user_id', $studentId))
                ->count(),
            'total_activities' => $activities->count(),
            'submitted_activities' => $activities->filter(function($activity) {
                return $activity->submissions->where('status', 'submitted')->isNotEmpty();
            })->count(),
            'pending_activities' => $activities->filter(function($activity) {
                $submission = $activity->submissions->first();
                return !$submission || $submission->status === 'draft';
            })->count(),
            'overdue_activities' => $activities->filter(function($activity) {
                $submission = $activity->submissions->first();
                return !$submission && $activity->isPastDue();
            })->count(),
            'graded_activities' => $activities->filter(function($activity) {
                $submission = $activity->submissions->first();
                return $submission && $submission->status === 'graded';
            })->count(),
            'average_score' => $this->calculateAverageScore($activities),
        ];

        // Prepare chart data
        $chartData = $this->prepareChartData($classes, $activities);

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
            ->with('classRoom:id,name')
            ->withExists(['views as viewed_by_me' => fn ($q) => $q->where('user_id', $studentId)])
            ->latest()
            ->limit(5)
            ->get()
            ->map(function (ClassModule $module) {
                $attachments = collect($module->attachments ?? [])->map(function ($file) use ($module) {
                    $downloadUrl = isset($file['id'])
                        ? url("/api/student/modules/{$module->id}/attachments/{$file['id']}/download")
                        : null;

                    return \App\Support\FilePreview::attachmentWithAccess((array) $file, $downloadUrl);
                })->values();

                return [
                    'id' => $module->id,
                    'class_id' => $module->class_id,
                    'class_name' => $module->classRoom->name ?? null,
                    'title' => $module->title,
                    'viewed_by_me' => (bool) $module->viewed_by_me,
                    'attachments_count' => $attachments->count(),
                    'attachments' => $attachments,
                    'has_attachments' => $attachments->isNotEmpty(),
                    'created_at' => optional($module->created_at)?->toIso8601String(),
                ];
            });

        // Get upcoming deadlines (next 7 days)
        $upcomingDeadlines = Activity::whereIn('class_id', $classIds)
            ->visibleToStudents()
            ->whereDoesntHave('submissions', function($query) use ($studentId) {
                $query->where('user_id', $studentId)
                      ->whereIn('status', ['submitted', 'graded']);
            })
            ->whereNotNull('due_date')
            ->where('due_date', '>=', Carbon::now())
            ->where('due_date', '<=', Carbon::now()->addDays(7))
            ->orderBy('due_date')
            ->with('classRoom')
            ->get();

        $nextDeadline = Activity::whereIn('class_id', $classIds)
            ->visibleToStudents()
            ->whereDoesntHave('submissions', function($query) use ($studentId) {
                $query->where('user_id', $studentId)
                      ->whereIn('status', ['submitted', 'graded']);
            })
            ->whereNotNull('due_date')
            ->where('due_date', '>=', Carbon::now())
            ->orderBy('due_date')
            ->first();
        $nextDue = $nextDeadline?->dueDatePayload();

        return response()->json([
            'success' => true,
            'data' => [
                'student' => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'email' => $student->email,
                    'profile_image' => $student->profile_image ? asset('storage/' . $student->profile_image) : null,
                    'student_id' => $student->student_id,
                ],
                'statistics' => $stats,
                'chart_data' => $chartData,
                'recent_modules' => $recentModules,
                'recent_activities' => ActivityResource::collection($recentActivities),
                'upcoming_deadlines' => ActivityResource::collection($upcomingDeadlines),
                'pending_due_date' => $nextDue['due_date'] ?? null,
                'pending_due_date_display' => $nextDue['due_date_display'] ?? null,
                'has_pending_due_date' => (bool) ($nextDue['has_due_date'] ?? false),
                'classes' => ClassRoomResource::collection($classes),
                'current_time' => Carbon::now()->toDateTimeString(),
                'timezone' => config('app.timezone'),
                'server_time_iso' => Carbon::now()->toIso8601String(),
            ]
        ]);
    }

    /**
     * Get student statistics only
     */
    public function statistics(): JsonResponse
    {
        $student = Auth::user();
        $studentId = $student->id;

        $classes = $student->studentClasses()->get();
        $activities = Activity::whereIn('class_id', $classes->pluck('id'))
            ->visibleToStudents()
            ->with(['submissions' => function($query) use ($studentId) {
                $query->where('user_id', $studentId);
            }])
            ->get();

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
            'overdue_activities' => $activities->filter(function($activity) {
                $submission = $activity->submissions->first();
                return !$submission && $activity->isPastDue();
            })->count(),
            'graded_activities' => $activities->filter(function($activity) {
                $submission = $activity->submissions->first();
                return $submission && $submission->status === 'graded';
            })->count(),
            'average_score' => $this->calculateAverageScore($activities),
            'completion_rate' => $activities->count() > 0
                ? round(($activities->filter(function($activity) {
                    return $activity->submissions->where('status', 'submitted')->isNotEmpty();
                  })->count() / $activities->count()) * 100, 1)
                : 0,
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get upcoming deadlines
     */
    public function upcomingDeadlines(): JsonResponse
    {
        $student = Auth::user();
        $studentId = $student->id;

       $classes = $student->studentClasses()->pluck('class_rooms.id');

        $deadlines = Activity::whereIn('class_id', $classes)
            ->visibleToStudents()
            ->whereDoesntHave('submissions', function($query) use ($studentId) {
                $query->where('user_id', $studentId)
                      ->whereIn('status', ['submitted', 'graded']);
            })
            ->whereNotNull('due_date')
            ->where('due_date', '>=', Carbon::now())
            ->orderBy('due_date')
            ->with('classRoom')
            ->get()
            ->map(function($activity) {
                $due = $activity->dueDatePayload();

                return [
                    'id' => $activity->id,
                    'title' => $activity->title,
                    'class_name' => $activity->classRoom->name,
                    'class_id' => $activity->classRoom->id,
                    'due_date' => $due['due_date'],
                    'due_at' => $due['due_at'],
                    'due_date_display' => $due['due_date_display'],
                    'has_due_date' => $due['has_due_date'],
                    'timezone' => $due['timezone'],
                    'is_past_due' => $due['is_past_due'],
                    'server_time' => $due['server_time'],
                    'server_time_iso' => $due['server_time_iso'],
                    'display_status' => $activity->studentOpenStatus(),
                    'status_label' => $activity->studentOpenStatus(),
                    'due_in_days' => $activity->dueDateLocal()
                        ? Carbon::now(config('app.timezone', 'Asia/Manila'))->diffInDays($activity->dueDateLocal(), false)
                        : null,
                    'due_in_hours' => $activity->dueDateLocal()
                        ? Carbon::now(config('app.timezone', 'Asia/Manila'))->diffInHours($activity->dueDateLocal(), false)
                        : null,
                    'status' => 'pending',
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $deadlines
        ]);
    }

    /**
     * Get recent grades
     */
    public function recentGrades(): JsonResponse
    {
        $student = Auth::user();
        $studentId = $student->id;

        $submissions = ActivitySubmission::where('user_id', $studentId)
            ->whereNotNull('score')
            ->where('status', 'graded')
            ->with(['activity' => function($query) {
                $query->with('classRoom');
            }])
            ->orderBy('graded_at', 'desc')
            ->limit(10)
            ->get()
            ->map(function($submission) {
                $maxPoints = $submission->activity->maxPoints();
                $percentage = ($submission->score / $maxPoints) * 100;

                return [
                    'id' => $submission->id,
                    'activity_id' => $submission->activity_id,
                    'activity_title' => $submission->activity->title,
                    'class_name' => $submission->activity->classRoom->name,
                    'class_id' => $submission->activity->classRoom->id,
                    'score' => $submission->score,
                    'max_points' => $maxPoints,
                    'percentage' => round($percentage, 1),
                    'grade' => $this->getLetterGrade($percentage),
                    'feedback' => $submission->instructor_feedback,
                    'graded_at' => $submission->graded_at?->format('Y-m-d H:i:s'),
                ];
            });

        return response()->json([
            'success' => true,
            'data' => $submissions
        ]);
    }

    /**
     * Get weekly activity timeline
     */
    public function weeklyTimeline(): JsonResponse
    {
        $studentId = Auth::id();
        $timelineLabels = [];
        $timelineData = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $timelineLabels[] = $date->format('D');

            $count = ActivitySubmission::where('user_id', $studentId)
                ->whereDate('submitted_at', $date->format('Y-m-d'))
                ->where('status', 'submitted')
                ->count();

            $timelineData[] = $count;
        }

        return response()->json([
            'success' => true,
            'data' => [
                'labels' => $timelineLabels,
                'data' => $timelineData,
            ]
        ]);
    }

    /**
     * Calculate average score across all graded activities
     */
    private function calculateAverageScore($activities): ?float
    {
        $gradedSubmissions = [];

        foreach ($activities as $activity) {
            $submission = $activity->submissions->first();
            if ($submission && $submission->score !== null) {
                $maxPoints = $activity->maxPoints();
                $percentage = ($submission->score / $maxPoints) * 100;
                $gradedSubmissions[] = $percentage;
            }
        }

        if (empty($gradedSubmissions)) {
            return null;
        }

        return round(array_sum($gradedSubmissions) / count($gradedSubmissions), 1);
    }

    /**
     * Get letter grade from percentage
     */
    private function getLetterGrade($percentage): string
    {
        if ($percentage >= 97) return 'A+';
        if ($percentage >= 93) return 'A';
        if ($percentage >= 90) return 'A-';
        if ($percentage >= 87) return 'B+';
        if ($percentage >= 83) return 'B';
        if ($percentage >= 80) return 'B-';
        if ($percentage >= 77) return 'C+';
        if ($percentage >= 73) return 'C';
        if ($percentage >= 70) return 'C-';
        if ($percentage >= 67) return 'D+';
        if ($percentage >= 63) return 'D';
        if ($percentage >= 60) return 'D-';
        return 'F';
    }

    /**
     * Prepare chart data for dashboard
     */
    private function prepareChartData($classes, $activities)
    {
        $studentId = Auth::id();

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
            return !$submission && ! $activity->isPastDue();
        })->count();

        $draft = $activities->filter(function($activity) {
            $submission = $activity->submissions->first();
            return $submission && $submission->status === 'draft';
        })->count();

        $overdue = $activities->filter(function($activity) {
            $submission = $activity->submissions->first();
            return !$submission && $activity->isPastDue();
        })->count();

        $graded = $activities->filter(function($activity) {
            $submission = $activity->submissions->first();
            return $submission && $submission->status === 'graded';
        })->count();

        // Timeline data (last 7 days)
        $timelineLabels = [];
        $timelineData = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $timelineLabels[] = $date->format('D');

            $count = ActivitySubmission::where('user_id', $studentId)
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
            $gradedSubmissions = ActivitySubmission::where('user_id', $studentId)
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
            'class_distribution' => [
                'labels' => $classLabels,
                'data' => $classCounts,
            ],
            'activity_status' => [
                'labels' => ['Submitted', 'Pending', 'Draft', 'Overdue', 'Graded'],
                'data' => [$submitted, $pending, $draft, $overdue, $graded],
                'colors' => ['#10b981', '#f59e0b', '#6b7280', '#ef4444', '#3b82f6'],
            ],
            'weekly_timeline' => [
                'labels' => $timelineLabels,
                'data' => $timelineData,
            ],
            'performance_by_class' => [
                'labels' => $performanceLabels,
                'data' => $performanceData,
            ],
        ];
    }
}
