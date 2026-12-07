<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\ClassRoom;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Generates and surfaces the notifications a student must not miss:
 * newly posted activities and deadlines that are about to pass.
 */
class StudentAlertService
{
    /** Notification types that are forced into a pop-up alert. */
    public const ALERT_TYPES = ['new_activity', 'new_module', 'deadline_reminder', 'missing_submission'];

    private const SESSION_KEY = 'student.alerts.shown';
    private const REMINDER_WINDOW_HOURS = 24;
    private const SYNC_THROTTLE_MINUTES = 15;
    private const MAX_TRACKED_IDS = 50;

    /**
     * Create deadline reminders for activities due within the reminder window.
     * Throttled per student so it stays cheap on every page render.
     */
    public function syncDeadlineReminders(User $student): void
    {
        $throttleKey = "student-deadline-sync:{$student->id}";

        if (Cache::has($throttleKey)) {
            return;
        }

        Cache::put($throttleKey, true, now()->addMinutes(self::SYNC_THROTTLE_MINUTES));

        try {
            $dueActivities = $this->activitiesDueSoon($student);

            if ($dueActivities->isEmpty()) {
                return;
            }

            $alreadyReminded = $this->recentlyRemindedActivityIds($student);

            foreach ($dueActivities as $activity) {
                if (in_array($activity->id, $alreadyReminded, true)) {
                    continue;
                }

                $this->createDeadlineReminder($student, $activity);
            }
        } catch (\Throwable $e) {
            Log::error('Failed to sync student deadline reminders: ' . $e->getMessage(), [
                'student_id' => $student->id,
            ]);
        }
    }

    /**
     * Return unread alert-worthy notifications the student has not been
     * popped yet this session, and mark them as shown.
     *
     * @return array<int, array<string, string|null>>
     */
    public function pullPendingAlerts(User $student, int $limit = 3): array
    {
        try {
            $shown = (array) session(self::SESSION_KEY, []);

            $notifications = Notification::query()
                ->where('notifiable_type', User::class)
                ->where('notifiable_id', $student->id)
                ->whereIn('type', self::ALERT_TYPES)
                ->whereNull('read_at')
                ->when($shown, fn (Builder $query) => $query->whereNotIn('id', $shown))
                ->latest()
                ->limit($limit)
                ->get();

            if ($notifications->isEmpty()) {
                return [];
            }

            $tracked = array_merge($shown, $notifications->pluck('id')->all());
            session([self::SESSION_KEY => array_slice($tracked, -self::MAX_TRACKED_IDS)]);

            return $notifications
                ->sortBy('created_at')
                ->map(fn (Notification $notification) => $this->toAlertPayload($notification))
                ->values()
                ->all();
        } catch (\Throwable $e) {
            Log::error('Failed to pull student alerts: ' . $e->getMessage(), [
                'student_id' => $student->id,
            ]);

            return [];
        }
    }

    /**
     * Unsubmitted activities from enrolled classes due within the window.
     */
    private function activitiesDueSoon(User $student): Collection
    {
        $classIds = ClassRoom::whereHas(
            'students',
            fn (Builder $query) => $query->where('users.id', $student->id)
        )->pluck('id');

        if ($classIds->isEmpty()) {
            return collect();
        }

        return Activity::query()
            ->with('classRoom')
            ->visibleToStudents()
            ->whereIn('class_id', $classIds)
            ->whereNotNull('due_date')
            ->whereBetween('due_date', [now(), now()->addHours(self::REMINDER_WINDOW_HOURS)])
            ->whereDoesntHave('submissions', fn (Builder $query) => $query
                ->where('user_id', $student->id)
                ->whereIn('status', ['submitted', 'graded']))
            ->get()
            ->filter(fn (Activity $activity) => $activity->classRoom !== null);
    }

    /**
     * Activity ids the student was already reminded about in the last window.
     *
     * @return array<int, int>
     */
    private function recentlyRemindedActivityIds(User $student): array
    {
        return Notification::query()
            ->where('notifiable_type', User::class)
            ->where('notifiable_id', $student->id)
            ->where('type', 'deadline_reminder')
            ->where('created_at', '>=', now()->subHours(self::REMINDER_WINDOW_HOURS))
            ->pluck('data')
            ->map(fn ($data) => is_array($data) ? ($data['activity_id'] ?? null) : null)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    private function createDeadlineReminder(User $student, Activity $activity): void
    {
        $dueAt = $activity->due_date;
        $hoursLeft = max(1, (int) ceil(now()->floatDiffInHours($dueAt)));
        $timeFrame = $hoursLeft <= 1 ? '1 hour' : "{$hoursLeft} hours";

        $actionUrl = route('student.activities.show', [
            'class' => $activity->class_id,
            'activity' => $activity->id,
        ], false);

        $student->notify('deadline_reminder', [
            'title' => 'Deadline Approaching',
            'message' => '"' . $activity->title . '" in ' . $activity->classRoom->name
                . ' is due in ' . $timeFrame . ' (' . $dueAt->format('M d, g:i A') . ').',
            'activity_id' => $activity->id,
            'activity_title' => $activity->title,
            'class_id' => $activity->class_id,
            'class_name' => $activity->classRoom->name,
            'due_at' => $dueAt->toIso8601String(),
            'time_frame' => $timeFrame,
            'icon' => 'clock',
            'color' => 'warning',
            'action_url' => $actionUrl,
            'action_text' => 'Open Activity',
        ]);
    }

    /**
     * @return array<string, string|null>
     */
    private function toAlertPayload(Notification $notification): array
    {
        $data = $notification->data ?? [];

        return [
            'id' => $notification->id,
            'type' => $notification->type,
            'title' => $data['title'] ?? 'Notification',
            'message' => $data['message'] ?? '',
            'url' => $data['action_url'] ?? $data['link'] ?? null,
            'actionText' => $data['action_text'] ?? 'View',
            'swalIcon' => in_array($notification->type, ['deadline_reminder', 'missing_submission'], true)
                ? 'warning'
                : 'info',
        ];
    }

    /**
     * Activities for this instructor where enrolled students have not submitted.
     *
     * @return array{rows: Collection, missingStudentCount: int, missingSubmissionCount: int, activityCount: int}
     */
    public function missingSubmissionOverview(int $instructorId): array
    {
        $classes = ClassRoom::query()
            ->where('instructor_id', $instructorId)
            ->with('students')
            ->get()
            ->keyBy('id');

        if ($classes->isEmpty()) {
            return [
                'rows' => collect(),
                'missingStudentCount' => 0,
                'missingSubmissionCount' => 0,
                'activityCount' => 0,
            ];
        }

        $activities = Activity::query()
            ->visibleToStudents()
            ->whereIn('class_id', $classes->keys())
            ->with(['submissions:id,activity_id,user_id,status'])
            ->orderByRaw('CASE WHEN due_date IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_date')
            ->orderByDesc('created_at')
            ->get();

        $uniqueStudentIds = [];
        $rows = collect();

        foreach ($activities as $activity) {
            $class = $classes->get($activity->class_id);
            if (! $class) {
                continue;
            }

            $submittedIds = $activity->submissions
                ->whereIn('status', ['submitted', 'graded'])
                ->pluck('user_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->all();

            $missing = $class->students
                ->filter(fn (User $student) => ! in_array((int) $student->id, $submittedIds, true))
                ->values();

            if ($missing->isEmpty()) {
                continue;
            }

            foreach ($missing as $student) {
                $uniqueStudentIds[$student->id] = true;
            }

            $rows->push([
                'activity_id' => $activity->id,
                'title' => $activity->title,
                'class_id' => $class->id,
                'class_name' => $class->name,
                'due_date' => $activity->dueDateString(),
                'is_overdue' => $activity->isPastDue(),
                'enrolled_count' => $class->students->count(),
                'missing_count' => $missing->count(),
                'students' => $missing->map(fn (User $student) => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'email' => $student->email,
                ])->all(),
            ]);
        }

        return [
            'rows' => $rows,
            'missingStudentCount' => count($uniqueStudentIds),
            'missingSubmissionCount' => $rows->sum('missing_count'),
            'activityCount' => $rows->count(),
        ];
    }

    /**
     * Force a popup reminder to students who have not submitted this activity.
     */
    public function notifyMissingStudents(Activity $activity, User $instructor, ?int $studentId = null): int
    {
        $activity->loadMissing(['classRoom.students', 'submissions']);

        $class = $activity->classRoom;
        if (! $class || (int) $class->instructor_id !== (int) $instructor->id) {
            return 0;
        }

        $submittedIds = $activity->submissions
            ->whereIn('status', ['submitted', 'graded'])
            ->pluck('user_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->all();

        $targets = $class->students
            ->filter(function (User $student) use ($submittedIds, $studentId) {
                if (in_array((int) $student->id, $submittedIds, true)) {
                    return false;
                }

                return $studentId === null || (int) $student->id === $studentId;
            })
            ->values();

        foreach ($targets as $student) {
            $this->createMissingSubmissionReminder($student, $activity, $instructor);
        }

        return $targets->count();
    }

    public function notifyAllMissingForInstructor(User $instructor): int
    {
        $overview = $this->missingSubmissionOverview($instructor->id);
        $sent = 0;

        foreach ($overview['rows'] as $row) {
            $activity = Activity::with(['classRoom.students', 'submissions'])->find($row['activity_id']);
            if (! $activity) {
                continue;
            }

            $sent += $this->notifyMissingStudents($activity, $instructor);
        }

        return $sent;
    }

    private function createMissingSubmissionReminder(User $student, Activity $activity, User $instructor): void
    {
        $className = $activity->classRoom->name ?? 'your class';
        $dueLocal = $activity->dueDateLocal();
        $dueText = $dueLocal
            ? ($activity->isPastDue()
                ? 'was due ' . $dueLocal->format('M d, g:i A')
                : 'is due ' . $dueLocal->format('M d, g:i A'))
            : 'has no due date yet';

        $actionUrl = route('student.activities.show', [
            'class' => $activity->class_id,
            'activity' => $activity->id,
        ], false);

        $student->notify('missing_submission', [
            'title' => 'Please submit: ' . $activity->title,
            'message' => $instructor->name . ' is asking you to submit "' . $activity->title
                . '" in ' . $className . '. This activity ' . $dueText . '.',
            'activity_id' => $activity->id,
            'activity_title' => $activity->title,
            'class_id' => $activity->class_id,
            'class_name' => $className,
            'instructor_name' => $instructor->name,
            'due_at' => $activity->dueDatePayload()['due_at'],
            'icon' => 'clock',
            'color' => 'warning',
            'action_url' => $actionUrl,
            'action_text' => 'Submit now',
        ]);
    }
}
