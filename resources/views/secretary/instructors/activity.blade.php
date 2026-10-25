@extends('layouts.secretary')

@section('title', $activity->title)
@section('heading', $activity->title)
@section('subheading', $instructor->name.' · '.($activity->classRoom->name ?? 'Class'))

@section('content')
@include('secretary.partials.ui')

@if (session('success'))
    <div class="sec-alert">{{ session('success') }}</div>
@endif

<p><a class="sec-link" href="{{ route('secretary.instructors.show', $instructor) }}">Back to {{ $instructor->name }}</a></p>

<section class="sec-panel" aria-labelledby="edit-activity">
    <h2 id="edit-activity">Activity</h2>
    <form method="POST" action="{{ route('secretary.instructors.activities.update', [$instructor, $activity]) }}" class="sec-form">
        @csrf
        @method('PUT')
        <div class="sec-grid">
            <div class="sec-field">
                <label for="class_id">Class</label>
                <select id="class_id" name="class_id" required>
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" {{ (string) old('class_id', $activity->class_id) === (string) $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sec-field">
                <label for="title">Title</label>
                <input id="title" name="title" value="{{ old('title', $activity->title) }}" required>
            </div>
            <div class="sec-field">
                <label for="due_date">Due date</label>
                <input id="due_date" type="date" name="due_date" value="{{ old('due_date', optional($activity->due_date)->format('Y-m-d')) }}">
            </div>
            <div class="sec-field">
                <label for="points">Points</label>
                <input id="points" type="number" name="points" min="1" max="1000" value="{{ old('points', $activity->points ?: 100) }}">
            </div>
            <div class="sec-field is-wide">
                <label for="description">Instructions</label>
                <textarea id="description" name="description" rows="4">{{ old('description', $activity->description) }}</textarea>
            </div>
        </div>
        <button type="submit">Save activity</button>
    </form>
</section>

<section class="sec-panel" style="overflow:auto;" aria-labelledby="submissions-heading">
    <h2 id="submissions-heading">Student submissions</h2>
    <table class="sec-table">
        <thead>
            <tr>
                <th scope="col">Student</th>
                <th scope="col">Status</th>
                <th scope="col">Score</th>
                <th scope="col">Submitted</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($submissions as $submission)
                <tr>
                    <td>
                        <strong>{{ $submission->student->name ?? 'Student' }}</strong><br>
                        <span class="sec-muted">{{ $submission->student->email ?? '' }}</span>
                    </td>
                    <td><span class="sec-badge {{ $submission->status === 'graded' ? 'ok' : 'wait' }}">{{ ucfirst($submission->status ?: 'submitted') }}</span></td>
                    <td>{{ $submission->score !== null ? $submission->score : '—' }}</td>
                    <td>{{ $submission->submitted_at ? $submission->submitted_at->format('M j, Y g:i A') : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="sec-muted">No submissions yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</section>
@endsection
