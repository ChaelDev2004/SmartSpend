<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ClassRoom;
use App\Services\ClassChatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentClassController extends Controller
{
    public function join(Request $request)
    {
        $request->validate([
            'join_code' => 'required|exists:class_rooms,join_code'
        ]);

        $class = ClassRoom::where('join_code', $request->join_code)->first();

        // Prevent duplicate enrollment
      if (!$class->students()->wherePivot('student_id', Auth::id())->exists()) {
    $class->students()->attach(Auth::id());
    ClassChatService::addStudent($class, Auth::user());
}

        return redirect()->back()->with('success', 'Joined class successfully!');
    }

  public function list()
{
    // Fetch all classes the student has joined with eager loading
    $classes = Auth::user()->studentClasses()
        ->with(['instructor' => function($query) {
            $query->select('id', 'name', 'email');
        }, 'students' => function($query) {
            // Use table name to avoid ambiguity
            $query->select('users.id', 'users.name', 'users.email');
        }])
        ->withCount([
            'modules as modules_count' => fn ($query) => $query->visibleToStudents(),
            'students',
            'activities' => fn ($query) => $query->visibleToStudents(),
        ])
        ->get();

    // Pass to view
    return view('student.class.list', compact('classes'));
}

 public function classmates($classId)
{
    // Get the authenticated user
    $student = Auth::user();

    // Check if student is enrolled in this class
    $isEnrolled = $student->classes()->where('class_rooms.id', $classId)->exists();

    if (!$isEnrolled) {
        return redirect()->route('student.class.list')
            ->with('error', 'You are not enrolled in this class.');
    }

    // Get the class
    $class = ClassRoom::findOrFail($classId);

    // Build select columns - check if profile_image column exists
    $columns = ['users.id', 'users.name', 'users.email'];

    // Check if profile_image column exists in database
    if (\Schema::hasColumn('users', 'profile_image')) {
        $columns[] = 'users.profile_image';
    }

    // Get classmates (excluding current user)
    $classmates = $class->students()
        ->where('users.id', '!=', Auth::id())
        ->select($columns)
        ->orderBy('users.name')
        ->get();

    return view('student.class.classmates', compact('class', 'classmates'));
}
    public function showScanner()
    {
        return view('student.scan-qr');
    }

    // Handle QR code submission
public function joinViaQr(Request $request)
{
    $request->validate([
        'qr_code' => 'required|string',
    ]);

    $raw = trim($request->qr_code);

    // Accept full join URL or raw join code from scanners
    if (preg_match('#/student/join/qr/([A-Za-z0-9]+)#i', $raw, $matches)) {
        $raw = $matches[1];
    } elseif (preg_match('#join_code=([A-Za-z0-9]+)#i', $raw, $matches)) {
        $raw = $matches[1];
    }

    $class = ClassRoom::where('join_code', strtoupper($raw))->first();

    if (!$class) {
        return back()->with('error', 'Invalid QR code');
    }

    if (!$class->students()->where('users.id', auth()->id())->exists()) {
        $class->students()->attach(auth()->id());
        ClassChatService::addStudent($class, Auth::user());
    }

    return redirect()
        ->route('student.class.list')
        ->with('success', 'Joined class successfully');
}

public function joinFromQr($join_code)
{
    $join_code = strtoupper((string) $join_code);
    $user = Auth::user();

    // Guests: remember this join link, then send them to /login on THIS host.
    if (! $user) {
        session(['url.intended' => url('/student/join/qr/' . $join_code)]);
        session(['pending_class_join_code' => $join_code]);

        return redirect('/login')
            ->with('error', 'Please log in as a student to join a class.');
    }

    if ($user->role !== 'cbma_student') {
        return redirect('/login')
            ->with('error', 'Please log in as a student to join a class.');
    }

    $class = ClassRoom::where('join_code', $join_code)->first();

    if (! $class) {
        return redirect()
            ->route('student.class.list')
            ->with('error', 'Invalid QR code.');
    }

    if (! $class->students()->where('users.id', $user->id)->exists()) {
        $class->students()->attach($user->id);
        ClassChatService::addStudent($class, $user);
    }

    session()->forget('pending_class_join_code');

    return redirect()
        ->route('student.class.list')
        ->with('success', "You joined {$class->name}");
}

}
