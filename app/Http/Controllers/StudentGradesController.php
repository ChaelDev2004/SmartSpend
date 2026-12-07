<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ClassRoom;
use App\Models\Activity;

class StudentGradesController extends Controller
{
    public function index(Request $request)
{
    $studentId = auth()->id();

    $classes = ClassRoom::whereHas('students', fn($q) => $q->where('users.id', $studentId))
        ->with(['activities' => function($q) use ($studentId) {
            $q->visibleToStudents()
                ->with(['submissions' => fn($q) => $q->where('user_id', $studentId)]);
        }])
        ->get();

    return view('student.grades.index', compact('classes'));
}
}
