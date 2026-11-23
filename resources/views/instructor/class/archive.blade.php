@extends('layouts.instructor')

@section('title', 'Archived Classes')
@section('subtitle', 'Restore archived classes when you need them again.')

@section('content')
<style>
@import url('https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600;9..144,700&family=Manrope:wght@400;500;600;700;800&display=swap');

.cl {
    font-family: 'Manrope', sans-serif;
    color: var(--ink);
    max-width: 1120px;
    margin: 0 auto;
}

.cl-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 22px;
}

.cl-kicker {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: .12em;
    text-transform: uppercase;
    color: var(--accent);
    margin-bottom: 8px;
}

.cl-head h1 {
    font-family: 'Fraunces', serif;
    font-size: clamp(1.7rem, 2.6vw, 2.2rem);
    letter-spacing: -.02em;
    margin: 0 0 6px;
}

.cl-head p {
    margin: 0;
    color: var(--muted);
    max-width: 46ch;
    line-height: 1.5;
}

.cl-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border-radius: 12px;
    padding: 12px 18px;
    font-size: .9rem;
    font-weight: 700;
    border: 1px solid transparent;
    text-decoration: none;
    cursor: pointer;
}

.cl-btn-primary {
    background: var(--accent);
    color: #fff;
}

.cl-btn-primary:hover { background: var(--accent-2); color: #fff; }

.cl-btn-ghost {
    background: var(--surface);
    border: 1px solid var(--line);
    color: var(--ink);
}

.cl-alert {
    border-radius: 14px;
    padding: 12px 16px;
    margin-bottom: 18px;
    font-size: .9rem;
    font-weight: 700;
    background: var(--ok-soft);
    color: var(--ok);
    border: 1px solid rgba(5,150,105,.18);
}

.cl-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 16px;
}

.cl-card {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 18px;
    padding: 18px;
    box-shadow: var(--shadow);
}

.cl-card h3 {
    margin: 0 0 6px;
    font-size: 1.1rem;
}

.cl-meta {
    color: var(--muted);
    font-size: .85rem;
    margin-bottom: 10px;
}

.cl-semester {
    display: grid;
    gap: 6px;
    margin-bottom: 14px;
    padding: 12px 14px;
    border-radius: 14px;
    background: var(--surface-2, #f8fafc);
    border: 1px solid var(--line);
}

.cl-semester-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    align-items: baseline;
    font-size: .82rem;
}

.cl-semester-row span {
    color: var(--muted);
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .04em;
    font-size: .68rem;
}

.cl-semester-row strong {
    color: var(--ink);
    font-weight: 800;
    text-align: right;
}

.cl-semester-range {
    margin-top: 4px;
    padding-top: 8px;
    border-top: 1px dashed var(--line);
    font-size: .8rem;
    font-weight: 700;
    color: var(--accent);
}

.cl-empty {
    text-align: center;
    padding: 48px 20px;
    border: 1px dashed var(--line);
    border-radius: 18px;
    color: var(--muted);
}
</style>

<div class="cl">
    <div class="cl-head">
        <div>
            <div class="cl-kicker">Instructor · Archive</div>
            <h1>Archived Classes</h1>
            <p>Classes here are hidden from active lists. Restore any class to bring it back with students and chat history.</p>
        </div>
        <a href="{{ route('instructor.class.list') }}" class="cl-btn cl-btn-ghost">
            <i class="fas fa-arrow-left"></i> Active classes
        </a>
    </div>

    @if(session('success'))
        <div class="cl-alert">{{ session('success') }}</div>
    @endif

    @if($classes->isNotEmpty())
        <div class="cl-grid">
            @foreach($classes as $class)
                @php
                    $semesterStart = $class->created_at;
                    $semesterEnd = $class->semester_ends_at ?? $class->archived_at;
                @endphp
                <article class="cl-card">
                    <h3>{{ $class->name }}</h3>
                    <div class="cl-meta">
                        {{ $class->students_count }} students
                        · {{ $class->activities_count }} activities
                        @if($class->archived_at)
                            · Archived {{ $class->archived_at->diffForHumans() }}
                        @endif
                        @if($class->auto_archived)
                            · Auto-archived
                        @endif
                    </div>
                    <div class="cl-semester">
                        <div class="cl-semester-row">
                            <span>Semester start</span>
                            <strong>{{ $semesterStart?->format('M j, Y') ?? '—' }}</strong>
                        </div>
                        <div class="cl-semester-row">
                            <span>Semester end</span>
                            <strong>{{ $semesterEnd?->format('M j, Y') ?? '—' }}</strong>
                        </div>
                        <div class="cl-semester-row">
                            <span>Archived on</span>
                            <strong>{{ $class->archived_at?->format('M j, Y') ?? '—' }}</strong>
                        </div>
                        @if($semesterStart && $semesterEnd)
                            <div class="cl-semester-range">
                                {{ $semesterStart->format('M j, Y') }} → {{ $semesterEnd->format('M j, Y') }}
                                @if($class->auto_archived)
                                    · ended automatically
                                @endif
                            </div>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('instructor.class.restore', $class->id) }}">
                        @csrf
                        <button type="submit" class="cl-btn cl-btn-primary">
                            <i class="fas fa-rotate-left"></i> Restore class
                        </button>
                    </form>
                </article>
            @endforeach
        </div>
    @else
        <div class="cl-empty">
            <div style="font-size:2rem; margin-bottom:10px;"><i class="fas fa-box-archive"></i></div>
            <h3 style="color:var(--ink); margin:0 0 6px;">No archived classes</h3>
            <p style="margin:0;">When you archive a class, it will appear here.</p>
        </div>
    @endif
</div>
@endsection
