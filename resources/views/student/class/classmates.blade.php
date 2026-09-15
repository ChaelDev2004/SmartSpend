@extends('layouts.student')

@section('title', 'Classmates')

@section('content')
<style>
.cm-page { max-width: 980px; margin: 0 auto; animation: cmIn .4s ease both; }
@keyframes cmIn { from { opacity:0; transform:translateY(8px);} to { opacity:1; transform:none;} }
.cm-head { display:flex; justify-content:space-between; align-items:flex-end; gap:1rem; flex-wrap:wrap; margin-bottom:1.25rem; }
.cm-head h1 { font-family:'Syne',sans-serif; font-size:clamp(1.35rem,3vw,1.7rem); font-weight:800; margin:0 0 .25rem; letter-spacing:-.03em; }
.cm-head p { margin:0; color:var(--ink-muted); font-size:.9rem; }
.cm-back {
    display:inline-flex; align-items:center; gap:.4rem; padding:.55rem .9rem; border-radius:999px;
    border:1.5px solid var(--border); color:var(--ink-soft); text-decoration:none; font-weight:600; font-size:.82rem; background:#fff;
}
.cm-back:hover { border-color:var(--accent-mid); color:var(--accent-deep); background:var(--accent-soft); }
.cm-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(240px,1fr)); gap:.85rem; }
.cm-card {
    background:#fff; border:1.5px solid var(--border); border-radius:16px; padding:1rem;
    display:flex; gap:.85rem; align-items:center; box-shadow:var(--shadow-sm); transition:.2s ease;
}
.cm-card:hover { transform:translateY(-2px); box-shadow:var(--shadow-md); border-color:var(--accent-mid); }
.cm-av {
    width:48px; height:48px; border-radius:14px; object-fit:cover; flex-shrink:0;
    background:linear-gradient(135deg,var(--accent),#22c87a); color:#fff;
    display:grid; place-items:center; font-family:'Syne',sans-serif; font-weight:800;
}
.cm-name { font-weight:700; font-size:.95rem; margin:0 0 .15rem; color:var(--ink); }
.cm-email { font-size:.78rem; color:var(--ink-muted); margin:0; word-break:break-all; }
.cm-empty {
    text-align:center; padding:2.5rem 1rem; background:#fff; border:1.5px dashed var(--border); border-radius:16px; color:var(--ink-muted);
}
.cm-count { margin-top:1rem; font-size:.84rem; color:var(--ink-muted); }
</style>

<div class="cm-page">
    <div class="cm-head">
        <div>
            <h1>{{ $class->name ?? 'Classmates' }}</h1>
            <p>People enrolled in this class with you.</p>
        </div>
        <a class="cm-back" href="{{ route('student.class.list') }}"><i class="fas fa-arrow-left"></i> Classes</a>
    </div>

    @if($classmates->count() > 0)
        <div class="cm-grid">
            @foreach($classmates as $classmate)
                <div class="cm-card">
                    @if(!empty($classmate->profile_image))
                        <img class="cm-av" src="{{ asset('storage/' . $classmate->profile_image) }}" alt="{{ $classmate->name }}">
                    @else
                        <div class="cm-av">{{ strtoupper(substr($classmate->name ?? 'U', 0, 1)) }}</div>
                    @endif
                    <div>
                        <p class="cm-name">{{ $classmate->name ?? 'Unknown' }}</p>
                        <p class="cm-email">{{ $classmate->email ?? 'No email' }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <p class="cm-count">{{ $classmates->count() }} classmate{{ $classmates->count() === 1 ? '' : 's' }}</p>
    @else
        <div class="cm-empty">No classmates found in this class yet.</div>
    @endif
</div>
@endsection
