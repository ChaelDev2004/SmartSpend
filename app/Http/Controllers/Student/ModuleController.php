<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\ClassModule;
use App\Models\ClassRoom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ModuleController extends Controller
{
    public function index(Request $request)
    {
        $student = auth()->user();
        $studentId = $student->id;

        // All active classes this student is enrolled in.
        $classes = $student->classes()
            ->withCount(['modules as modules_count' => fn ($q) => $q->visibleToStudents()])
            ->orderBy('name')
            ->get();

        $selectedClass = null;
        $modules = collect();
        $selectedClassId = $request->input('class_room_id', $request->input('class_id'));
        $classIds = $classes->pluck('id');

        if ($selectedClassId) {
            $selectedClass = $classes->firstWhere('id', (int) $selectedClassId);

            if (! $selectedClass && $classIds->contains((int) $selectedClassId)) {
                $selectedClass = ClassRoom::find($selectedClassId);
            }

            if ($selectedClass && $classIds->contains((int) $selectedClass->id)) {
                $modules = ClassModule::where('class_id', $selectedClass->id)
                    ->visibleToStudents()
                    ->with('classRoom')
                    ->withExists(['views as viewed_by_me' => fn ($q) => $q->where('user_id', $studentId)])
                    ->latest()
                    ->get();
            }
        } elseif ($classIds->isNotEmpty()) {
            $modules = ClassModule::whereIn('class_id', $classIds)
                ->visibleToStudents()
                ->with('classRoom')
                ->withExists(['views as viewed_by_me' => fn ($q) => $q->where('user_id', $studentId)])
                ->latest()
                ->get();
        }

        return view('student.modules.index', compact(
            'classes',
            'selectedClass',
            'modules',
            'selectedClassId'
        ));
    }

    public function show($classId, ClassModule $module)
    {
        $studentId = auth()->id();
        $module->load('classRoom');

        if ((int) $module->class_id !== (int) $classId) {
            abort(404);
        }

        if (! $module->classRoom || ! $module->classRoom->hasStudent($studentId)) {
            return redirect()->route('student.modules.index')
                ->with('error', 'You are not enrolled in this class.');
        }

        if (! $module->isVisibleToStudents()) {
            return redirect()->route('student.modules.index')
                ->with('error', 'This module is not available for students.');
        }

        $module->recordView((int) $studentId);

        return view('student.modules.show', compact('module'));
    }

    public function downloadAttachment(ClassModule $module, string $attachmentId)
    {
        $studentId = auth()->id();
        $module->loadMissing('classRoom');

        if (! $module->classRoom || ! $module->classRoom->hasStudent($studentId)) {
            abort(403);
        }

        if (! $module->isVisibleToStudents()) {
            abort(403, 'This module is not available for students.');
        }

        $attachment = collect($module->attachments ?? [])->firstWhere('id', $attachmentId);
        abort_if(! $attachment || empty($attachment['path']), 404);

        $path = $attachment['path'];
        abort_if(! Storage::disk('public')->exists($path), 404);

        $inline = request()->boolean('inline');
        $name = $attachment['original_name'] ?? basename($path);

        return $inline
            ? response()->file(Storage::disk('public')->path($path), [
                'Content-Disposition' => 'inline; filename="'.$name.'"',
            ])
            : Storage::disk('public')->download($path, $name);
    }
}
