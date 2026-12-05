@extends('layouts.secretary')

@section('title', $instructor->name)
@section('heading', $instructor->name)
@section('subheading', 'Account, classes, and activities')

@section('content')
@include('secretary.partials.ui')

@if (session('success'))
    <div class="sec-alert">{{ session('success') }}</div>
@endif

<p><a class="sec-link" href="{{ route('secretary.instructors.index') }}">All instructors</a></p>

<div class="sec-split">
    <section class="sec-panel" aria-labelledby="account-heading">
        <h2 id="account-heading">Account</h2>
        <p class="sec-muted">
                Today:
            @if ($presentToday)
                <span class="sec-badge ok">Logged today{{ $presentToday->time ? ' '.\Carbon\Carbon::parse($presentToday->time)->format('g:i A') : '' }}</span>
            @else
                <span class="sec-badge wait">Not logged</span>
            @endif
        </p>
        <form method="POST" action="{{ route('secretary.instructors.update', $instructor) }}" class="sec-form">
            @csrf
            @method('PUT')
            @php
                $storedName = $instructor->getRawOriginal('name') ?? $instructor->name;
                $nameParts = \App\Support\PersonName::parse($storedName);
            @endphp
            <div class="sec-grid">
                <div class="sec-field">
                    <label for="first_name">First name</label>
                    <input id="first_name" name="first_name" value="{{ old('first_name', $nameParts['first_name']) }}" required placeholder="Juan" autocomplete="given-name">
                    @error('first_name') <span class="sec-error">{{ $message }}</span> @enderror
                </div>
                <div class="sec-field">
                    <label for="middle_name">Middle name</label>
                    <input id="middle_name" name="middle_name" value="{{ old('middle_name', $nameParts['middle_name']) }}" placeholder="Santos (optional)" autocomplete="additional-name">
                    @error('middle_name') <span class="sec-error">{{ $message }}</span> @enderror
                </div>
                <div class="sec-field">
                    <label for="last_name">Last name</label>
                    <input id="last_name" name="last_name" value="{{ old('last_name', $nameParts['last_name']) }}" required placeholder="Dela Cruz" autocomplete="family-name">
                    @error('last_name') <span class="sec-error">{{ $message }}</span> @enderror
                </div>
                <div class="sec-field">
                    <label for="extension_name">Extension</label>
                    <input id="extension_name" name="extension_name" value="{{ old('extension_name', $nameParts['extension_name']) }}" placeholder="Jr / Sr / III (optional)" maxlength="20">
                    @error('extension_name') <span class="sec-error">{{ $message }}</span> @enderror
                </div>
            </div>
            @if(\App\Support\PersonName::looksLikeEmail($storedName))
                <span class="sec-error">Current name looked like an email. Enter the instructor’s real name parts (not Gmail).</span>
            @endif
            <div class="sec-field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $instructor->email) }}" required>
                @error('email') <span class="sec-error">{{ $message }}</span> @enderror
            </div>
            <div class="sec-field">
                <label for="phone">Phone</label>
                <input id="phone" name="phone" type="tel" inputmode="numeric" pattern="[0-9]{11}" maxlength="11" minlength="11" value="{{ old('phone', $instructor->phone) }}" required placeholder="11 digits only" autocomplete="tel">
                @error('phone') <span class="sec-error">{{ $message }}</span> @enderror
            </div>
            <label>
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $instructor->is_active) ? 'checked' : '' }} style="width:auto;">
                Account is active
            </label>
            <button type="submit">Save account</button>
        </form>
    </section>

    <section class="sec-panel" aria-labelledby="class-heading">
        <h2 id="class-heading">Classes</h2>
        <form method="POST" action="{{ route('secretary.instructors.classes.store', $instructor) }}" class="sec-form">
            @csrf
            <div class="sec-grid">
                <div class="sec-field">
                    <label for="class-name">Class name</label>
                    <input id="class-name" name="class_name" value="{{ old('class_name') }}" required>
                </div>
                <div class="sec-field">
                    <label for="subject">Subject</label>
                    <input id="subject" name="subject" value="{{ old('subject') }}">
                </div>
                <div class="sec-field">
                    <label for="schedule">Schedule</label>
                    <input id="schedule" name="schedule" value="{{ old('schedule') }}" placeholder="Mon 9:00 AM">
                </div>
                <div class="sec-field">
                    <label for="room">Room</label>
                    <input id="room" name="room" value="{{ old('room') }}">
                </div>
                <div class="sec-field">
                    <label for="academic_year_id">Academic year</label>
                    <select id="academic_year_id" name="academic_year_id" required>
                        <option value="">Select year</option>
                        @foreach(($academicYears ?? collect()) as $year)
                            <option value="{{ $year->id }}" @selected((string) old('academic_year_id') === (string) $year->id)>{{ $year->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sec-field">
                    <label for="academic_semester_id">Semester</label>
                    <select id="academic_semester_id" name="academic_semester_id" required disabled>
                        <option value="">Select semester</option>
                    </select>
                </div>
            </div>
            @error('class_name') <span class="sec-error">{{ $message }}</span> @enderror
            @error('academic_year_id') <span class="sec-error">{{ $message }}</span> @enderror
            @error('academic_semester_id') <span class="sec-error">{{ $message }}</span> @enderror
            @if(($academicYears ?? collect())->isEmpty())
                <p class="sec-muted">No active academic year yet. Ask the Dean to create one first.</p>
            @endif
            <button type="submit" @disabled(($academicYears ?? collect())->isEmpty())>Add class</button>
        </form>
        @php
            $yearSemesterMap = collect($academicYears ?? [])->mapWithKeys(fn ($year) => [
                $year->id => $year->semesters->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values(),
            ]);
        @endphp
        <script>
        (function () {
            const yearSelect = document.getElementById('academic_year_id');
            const semesterSelect = document.getElementById('academic_semester_id');
            if (!yearSelect || !semesterSelect) return;
            const map = @json($yearSemesterMap);
            const oldSemester = @json(old('academic_semester_id'));
            function refresh() {
                const list = map[yearSelect.value] || [];
                semesterSelect.innerHTML = '<option value="">Select semester</option>';
                list.forEach((sem) => {
                    const opt = document.createElement('option');
                    opt.value = sem.id;
                    opt.textContent = sem.name;
                    if (oldSemester && String(oldSemester) === String(sem.id)) opt.selected = true;
                    semesterSelect.appendChild(opt);
                });
                semesterSelect.disabled = list.length === 0;
            }
            yearSelect.addEventListener('change', refresh);
            refresh();
        })();
        </script>
        <table class="sec-table">
            <thead>
                <tr>
                    <th scope="col">Class</th>
                    <th scope="col">Students</th>
                    <th scope="col">Activities</th>
                    <th scope="col">Join code</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($classes as $class)
                    <tr>
                        <td>
                            <strong>{{ $class->name }}</strong><br>
                            <span class="sec-muted">{{ $class->subject ?: 'No subject' }} · {{ $class->schedule ?: 'No schedule' }}</span>
                        </td>
                        <td>{{ $class->students_count }}</td>
                        <td>{{ $class->activities_count }}</td>
                        <td>{{ $class->join_code }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="sec-muted">No classes yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </section>
</div>

<section class="sec-panel" aria-labelledby="activity-heading">
    <h2 id="activity-heading">Activities</h2>
    @if ($classes->isEmpty())
        <p class="sec-muted">Add a class before creating an activity.</p>
    @else
        <form method="POST" action="{{ route('secretary.instructors.activities.store', $instructor) }}" class="sec-form">
            @csrf
            <div class="sec-grid">
                <div class="sec-field">
                    <label for="class_id">Class</label>
                    <select id="class_id" name="class_id" required>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" {{ (string) old('class_id') === (string) $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="sec-field">
                    <label for="title">Title</label>
                    <input id="title" name="title" value="{{ old('title') }}" required>
                </div>
                <div class="sec-field">
                    <label for="due_date">Due date & time</label>
                    <input id="due_date" type="datetime-local" name="due_date" value="{{ old('due_date') }}">
                </div>
                <div class="sec-field">
                    <label for="points">Points</label>
                    <input id="points" type="number" name="points" min="1" max="1000" value="{{ old('points', 100) }}">
                </div>
                <div class="sec-field is-wide">
                    <label for="description">Instructions</label>
                    <textarea id="description" name="description" rows="3">{{ old('description') }}</textarea>
                </div>
            </div>
            <button type="submit">Add activity</button>
        </form>
    @endif

    <table class="sec-table">
        <thead>
            <tr>
                <th scope="col">Activity</th>
                <th scope="col">Class</th>
                <th scope="col">Due</th>
                <th scope="col">Submissions</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($activities as $activity)
                <tr>
                    <td><a class="sec-link" href="{{ route('secretary.instructors.activities.show', [$instructor, $activity]) }}">{{ $activity->title }}</a></td>
                    <td>{{ $activity->classRoom->name ?? 'Class' }}</td>
                    <td>{{ $activity->due_date ? $activity->due_date->format('M j, Y') : 'No due date' }}</td>
                    <td>{{ $activity->submissions_count }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="sec-muted">No activities yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</section>

<script>
(function () {
    const phone = document.getElementById('phone');
    if (!phone) return;
    phone.addEventListener('input', function () {
        this.value = this.value.replace(/\D/g, '').slice(0, 11);
    });
    phone.addEventListener('keypress', function (e) {
        if (!/[0-9]/.test(e.key)) e.preventDefault();
    });
    phone.addEventListener('paste', function (e) {
        e.preventDefault();
        const text = (e.clipboardData || window.clipboardData).getData('text') || '';
        this.value = text.replace(/\D/g, '').slice(0, 11);
    });
})();
</script>
@endsection
