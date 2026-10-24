<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Models\ActivitySubmission;
use App\Models\ClassRoom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GradesController extends Controller
{
    /**
     * One page: all graded (and submitted) work for students in the instructor's classes.
     */
    public function index(Request $request)
    {
        $instructorId = Auth::id();

        $classes = ClassRoom::where('instructor_id', $instructorId)
            ->orderBy('name')
            ->get(['id', 'name']);

        $classIds = $classes->pluck('id');

        $query = ActivitySubmission::query()
            ->with([
                'user:id,name,email,profile_image',
                'activity:id,title,points,class_id',
                'activity.classRoom:id,name',
            ])
            ->whereHas('activity', function ($q) use ($classIds) {
                $q->whereIn('class_id', $classIds);
            })
            ->whereIn('status', ['graded', 'submitted', 'reviewing']);

        if ($request->filled('class_id')) {
            $classId = (int) $request->class_id;
            $query->whereHas('activity', fn ($q) => $q->where('class_id', $classId));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })->orWhereHas('activity', function ($aq) use ($search) {
                    $aq->where('title', 'like', "%{$search}%");
                });
            });
        }

        $submissions = $query
            ->orderByRaw("CASE WHEN status = 'graded' THEN 1 ELSE 0 END")
            ->latest('graded_at')
            ->latest('submitted_at')
            ->paginate(40)
            ->withQueryString();

        $statsQuery = ActivitySubmission::query()
            ->whereHas('activity', fn ($q) => $q->whereIn('class_id', $classIds));

        if ($request->filled('class_id')) {
            $statsQuery->whereHas('activity', fn ($q) => $q->where('class_id', (int) $request->class_id));
        }

        $gradedForAvg = (clone $statsQuery)
            ->where('status', 'graded')
            ->whereNotNull('score')
            ->with('activity:id,points')
            ->get();

        $avgPct = $gradedForAvg->isEmpty()
            ? 0.0
            : $gradedForAvg->avg(fn ($s) => ($s->score / $s->activity->maxPoints()) * 100);

        $stats = [
            'graded' => (clone $statsQuery)->where('status', 'graded')->count(),
            'pending' => (clone $statsQuery)->whereIn('status', ['submitted', 'reviewing'])->count(),
            'students' => (clone $statsQuery)->where('status', 'graded')->distinct()->count('user_id'),
            'avg_score' => round((float) $avgPct, 1),
        ];

        return view('instructor.grades.index', compact('submissions', 'classes', 'stats'));
    }
}
