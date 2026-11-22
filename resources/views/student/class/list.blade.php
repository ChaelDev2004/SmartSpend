@extends('layouts.student')

@section('title', 'My Classes')

@section('content')
<style>
.cl-page { max-width: 1120px; margin: 0 auto; animation: clIn .4s ease both; }
@keyframes clIn { from { opacity:0; transform:translateY(8px);} to { opacity:1; transform:none;} }
.cl-head {
    display:flex; justify-content:space-between; align-items:flex-end;
    gap:1rem; flex-wrap:wrap; margin-bottom:1.25rem;
}
.cl-head h1 {
    font-family:'Syne',sans-serif; font-size:clamp(1.45rem,3vw,1.85rem);
    font-weight:800; letter-spacing:-.03em; margin:0 0 .25rem; color:var(--ink);
}
.cl-head p { margin:0; color:var(--ink-muted); font-size:.9rem; }
.cl-cta {
    display:inline-flex; align-items:center; gap:.45rem;
    padding:.65rem 1rem; border-radius:999px; background:var(--accent); color:#fff;
    text-decoration:none; font-weight:600; font-size:.85rem;
}
.cl-cta:hover { background:var(--accent-deep); color:#fff; }
.cl-grid {
    display:grid; grid-template-columns:repeat(auto-fill,minmax(min(300px,100%),1fr));
    gap:1rem; margin-bottom:1.25rem;
}
.cl-card {
    background:var(--white); border:1.5px solid var(--border); border-radius:18px;
    overflow:hidden; box-shadow:var(--shadow-sm); transition:.2s ease;
    display:flex; flex-direction:column;
}
.cl-card:hover { transform:translateY(-3px); box-shadow:var(--shadow-md); border-color:var(--accent-mid); }
.cl-cover {
    height:92px; background:linear-gradient(135deg,#1c2140,#5c6ef8 70%);
    position:relative;
}
.cl-cover img { width:100%; height:100%; object-fit:cover; }
.cl-avatar {
    position:absolute; left:1rem; bottom:-22px;
    width:48px; height:48px; border-radius:14px; background:#fff;
    border:3px solid #fff; box-shadow:var(--shadow-sm);
    display:grid; place-items:center; font-family:'Syne',sans-serif;
    font-weight:800; color:var(--accent); font-size:1.1rem;
}
.cl-body { padding:1.7rem 1.1rem 1.1rem; flex:1; display:flex; flex-direction:column; }
.cl-title { font-family:'Syne',sans-serif; font-size:1.05rem; font-weight:700; margin:0 0 .35rem; }
.cl-inst { font-size:.82rem; color:var(--ink-muted); margin-bottom:.85rem; display:flex; gap:.4rem; align-items:center; }
.cl-meta {
    display:grid; grid-template-columns:1fr 1fr; gap:.55rem;
    background:var(--surface); border-radius:12px; padding:.75rem; margin-bottom:1rem;
}
.cl-meta span { display:block; font-size:.68rem; color:var(--ink-muted); text-transform:uppercase; letter-spacing:.04em; font-weight:600; }
.cl-meta strong { font-size:.84rem; color:var(--ink); font-weight:600; }
.cl-code { font-family:ui-monospace,monospace; letter-spacing:.06em; color:var(--accent-deep); }
.cl-foot {
    margin-top:auto; display:flex; justify-content:space-between; align-items:center;
    gap:.75rem; padding-top:.85rem; border-top:1px solid var(--border);
}
.cl-date { font-size:.75rem; color:var(--ink-muted); }
.cl-btn {
    display:inline-flex; align-items:center; gap:.4rem;
    padding:.5rem .85rem; border-radius:999px; background:var(--accent-soft);
    color:var(--accent-deep); text-decoration:none; font-size:.8rem; font-weight:700;
}
.cl-btn:hover { background:var(--accent); color:#fff; }
.cl-empty {
    text-align:center; padding:2.5rem 1.25rem; background:var(--white);
    border:1.5px dashed var(--border); border-radius:18px; margin-bottom:1.25rem;
}
.cl-empty h3 { font-family:'Syne',sans-serif; margin:.75rem 0 .35rem; }
.cl-empty p { color:var(--ink-muted); margin:0 auto 1rem; max-width:38ch; font-size:.9rem; }
.cl-join {
    background:var(--white); border:1.5px solid var(--border); border-radius:18px;
    padding:1.25rem; box-shadow:var(--shadow-sm);
}
.cl-join h2 {
    font-family:'Syne',sans-serif; font-size:1.05rem; font-weight:700;
    margin:0 0 1rem; display:flex; align-items:center; gap:.5rem;
}
.cl-form { display:flex; gap:.75rem; flex-wrap:wrap; }
.cl-input {
    flex:1; min-width:220px; padding:.85rem 1rem; border-radius:12px;
    border:1.5px solid var(--border); background:var(--surface);
    font-family:ui-monospace,monospace; letter-spacing:.05em; font-size:.95rem;
}
.cl-input:focus { outline:none; border-color:var(--accent); background:#fff; box-shadow:0 0 0 3px rgba(92,110,248,.15); }
.cl-submit {
    padding:.85rem 1.25rem; border:none; border-radius:12px; background:var(--accent);
    color:#fff; font-weight:700; cursor:pointer;
}
.cl-submit:hover { background:var(--accent-deep); }
.cl-note { margin-top:.85rem; font-size:.82rem; color:var(--ink-muted); display:flex; gap:.45rem; align-items:center; }
</style>

<div class="cl-page">
    <div class="cl-head">
        <div>
            <h1>My Classes</h1>
            <p>Browse enrolled rooms or join a new class with a code / QR.</p>
        </div>
        <a class="cl-cta" href="{{ route('student.scan-qr') }}"><i class="fas fa-qrcode"></i> Scan QR</a>
    </div>

    @if(isset($classes) && $classes->count())
        <div class="cl-grid">
            @foreach($classes as $class)
                <article class="cl-card">
                    <div class="cl-cover">
                        @if($class->imageUrl())
                            <img src="{{ $class->imageUrl() }}" alt="{{ $class->name }}">
                        @endif
                        <div class="cl-avatar">{{ strtoupper(substr($class->name, 0, 1)) }}</div>
                    </div>
                    <div class="cl-body">
                        <h3 class="cl-title">{{ $class->name }}</h3>
                        <div class="cl-inst">
                            <i class="fas fa-user-tie"></i>
                            {{ optional($class->instructor)->name ?? 'No instructor assigned' }}
                        </div>
                        <div class="cl-meta">
                            <div>
                                <span>Code</span>
                                <strong class="cl-code">{{ $class->join_code }}</strong>
                            </div>
                            <div>
                                <span>Modules</span>
                                <strong>{{ $class->modules_count ?? 0 }}</strong>
                            </div>
                            <div>
                                <span>Activities</span>
                                <strong>{{ $class->activities_count ?? 0 }}</strong>
                            </div>
                            <div>
                                <span>Students</span>
                                <strong>{{ $class->students_count ?? $class->students->count() }}</strong>
                            </div>
                        </div>
                        <div class="cl-foot">
                            <div class="cl-date">
                                Joined {{ optional($class->pivot)->created_at?->format('M d, Y') ?? 'Recently' }}
                            </div>
                            <div style="display:flex;gap:.45rem;flex-wrap:wrap;justify-content:flex-end;">
                                <a class="cl-btn" href="{{ route('student.modules.index', ['class_room_id' => $class->id]) }}">
                                    <i class="fas fa-folder-open"></i> Modules
                                </a>
                                <a class="cl-btn" href="{{ route('student.activities.index', ['class_room_id' => $class->id]) }}">
                                    <i class="fas fa-clipboard-list"></i> Activities
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @else
        <div class="cl-empty">
            <i class="fas fa-chalkboard fa-2x" style="color:var(--accent)"></i>
            <h3>No classes yet</h3>
            <p>Join with a class code below or scan your instructor’s QR code.</p>
            <a class="cl-cta" href="{{ route('student.scan-qr') }}"><i class="fas fa-qrcode"></i> Open scanner</a>
        </div>
    @endif

    <div class="cl-join" id="join-form">
        <h2><i class="fas fa-user-plus" style="color:var(--accent)"></i> Join a class</h2>
        <form method="POST" action="{{ route('student.join.class') }}" class="cl-form">
            @csrf
            <input type="text"
                   name="join_code"
                   placeholder="Enter class code"
                   class="cl-input"
                   required
                   maxlength="20"
                   pattern="[A-Za-z0-9]+"
                   title="Letters and numbers only">
            <button type="submit" class="cl-submit">Join class</button>
        </form>
        <div class="cl-note">
            <i class="fas fa-info-circle"></i>
            Ask your instructor for the join code if you cannot scan the QR.
        </div>
    </div>
</div>
@endsection
