@extends('layouts.instructor')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-10">

            <!-- Activity Header -->
            <div class="card mb-4 shadow-sm">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0">{{ $activity->title }}</h4>
                        <small>
                            <i class="bi bi-book me-1"></i>{{ $activity->classRoom->name ?? 'Class' }}
                        </small>
                    </div>
                    <div>
                        @if($activity->points)
                            <span class="badge bg-warning text-dark">{{ $activity->points }} points</span>
                        @endif
                    </div>
                </div>
            </div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Student Info & Submission Details -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="bi bi-person me-2"></i>Student Submission</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <strong>Student Name:</strong> {{ $submission->student->name ?? 'N/A' }} <br>
                        <strong>Email:</strong> {{ $submission->student->email ?? 'N/A' }} <br>
                        <strong>Status:</strong>
                        @php
                            $status = $submission->status ?? 'unknown';
                            $statusClasses = [
                                'draft'      => 'warning',
                                'submitted'  => 'primary',
                                'reviewing'  => 'info',
                                'graded'     => 'success',
                            ];
                        @endphp
                        <span class="badge bg-{{ $statusClasses[$status] ?? 'secondary' }}">
                            {{ ucfirst($status) }}
                        </span>
                        @if($submission->isLate($activity))
                            <span class="badge" style="background:#c2410c;">Late</span>
                        @endif
                    </div>

                    <div class="mb-3">
                        <strong>Submitted At:</strong>
                        {{ $submission->submitted_at
                            ? \Carbon\Carbon::parse($submission->submitted_at)->format('M d, Y h:i A')
                            : 'Not submitted yet' }}
                        @if($submission->isLate($activity))
                            <span class="text-danger fw-semibold ms-1">(Late submission)</span>
                        @endif
                    </div>

                    @if($submission->comment)
                        <div class="mb-3">
                            <strong>Student Answer / Comment:</strong>
                            <div class="p-3 bg-light rounded">
                                {!! nl2br(e($submission->comment)) !!}
                            </div>
                        </div>
                    @endif

                    @if($submission->file_path || $submission->image_path || (is_array($submission->attachments) && count($submission->attachments)))
                        <div class="mb-3">
                            <strong>Submission Files:</strong>
                            <div class="mt-2">
                                @include('instructor.activities.partials.file-viewer', ['activity' => $activity, 'submission' => $submission])
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Grading Section -->
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="bi bi-award me-2"></i>Grade Submission</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('instructor.activities.grade-submission.store', [
                            'activity'   => $activity->id,
                            'submission' => $submission->id
                        ]) }}"
                        method="POST">
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label for="score" class="form-label">
                                Score (max {{ $activity->maxPoints() }})
                            </label>
                            <input type="number"
                                   class="form-control @error('score') is-invalid @enderror"
                                   id="score"
                                   name="score"
                                   value="{{ old('score', $submission->score) }}"
                                   max="{{ $activity->maxPoints() }}"
                                   min="0"
                                   required>
                            @error('score')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="feedback" class="form-label">Instructor Feedback</label>
                            <textarea name="feedback"
                                      id="feedback"
                                      rows="4"
                                      class="form-control @error('feedback') is-invalid @enderror"
                            >{{ old('feedback', $submission->instructor_feedback) }}</textarea>
                            @error('feedback')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-check2-circle me-1"></i> Submit Grade
                        </button>
                        <a href="{{ route('instructor.activities.submissions', $activity->id) }}"
                           class="btn btn-secondary ms-2">
                            <i class="bi bi-arrow-left me-1"></i> Back
                        </a>
                    </form>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
