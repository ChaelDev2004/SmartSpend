@extends('layouts.guest')

@section('title', 'Modules')

@push('styles')
<style>
    .gm-head { display:flex; flex-wrap:wrap; align-items:flex-end; justify-content:space-between; gap:12px 20px; margin-bottom:20px; }
    .gm-head h1 { margin:0; font-size:1.75rem; font-weight:800; letter-spacing:-.02em; color:var(--g-ink); }
    .gm-head p { margin:4px 0 0; font-size:.9rem; color:var(--g-muted); }

    .gm-search { position:relative; width:min(100%, 340px); }
    .gm-search i { position:absolute; left:13px; top:50%; transform:translateY(-50%); font-size:.8rem; color:var(--g-soft); pointer-events:none; }
    .gm-search input { width:100%; border:1px solid var(--g-line-strong); border-radius:10px; padding:10px 12px 10px 36px; font-size:.88rem; outline:none; }
    .gm-search input:focus { border-color:var(--g-accent) !important; box-shadow:0 0 0 3px var(--g-accent-soft); }

    .gm-meta-line { font-size:.8rem; color:var(--g-soft); margin:0 0 14px; }
    .gm-meta-line a { color:var(--g-accent-ink); font-weight:700; text-decoration:none; margin-left:6px; }

    .gm-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(260px, 1fr)); gap:20px; }

    .gm-card { display:flex; flex-direction:column; text-decoration:none; color:var(--g-ink);
        background:var(--g-surface); border:1px solid var(--g-line); border-radius:14px; overflow:hidden;
        transition:border-color .15s ease, box-shadow .15s ease; -webkit-tap-highlight-color:transparent; }
    .gm-card:hover { border-color:color-mix(in srgb, var(--g-accent) 35%, var(--g-line)); box-shadow:0 8px 24px rgba(15,36,31,.08); }
    .gm-card:active { box-shadow:none; }
    .gm-card:focus-visible { outline:2px solid var(--g-accent); outline-offset:2px; }

    /* Thumbnail */
    .gm-thumb { position:relative; aspect-ratio:16 / 10; background:var(--g-surface-2); border-bottom:1px solid var(--g-line); overflow:hidden; }
    .gm-thumb img { width:100%; height:100%; object-fit:cover; display:block; transition:transform .3s ease; }
    .gm-card:hover .gm-thumb img { transform:scale(1.03); }
    .gm-play { position:absolute; inset:0; display:grid; place-items:center; }
    .gm-play span { width:44px; height:44px; border-radius:50%; display:grid; place-items:center; background:rgba(0,0,0,.6); color:#fff; font-size:.9rem; padding-left:3px; }

    .gm-file { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:10px;
        background:color-mix(in srgb, var(--gm-kind) 8%, var(--g-surface-2)); }
    .gm-doc { position:relative; width:58px; height:72px; border-radius:6px; background:var(--g-surface);
        border:1px solid color-mix(in srgb, var(--gm-kind) 25%, var(--g-line)); box-shadow:0 2px 6px rgba(15,36,31,.06); }
    .gm-doc::before { content:""; position:absolute; top:-1px; right:-1px; width:16px; height:16px;
        background:color-mix(in srgb, var(--gm-kind) 8%, var(--g-surface-2)); border-left:1px solid color-mix(in srgb, var(--gm-kind) 25%, var(--g-line));
        border-bottom:1px solid color-mix(in srgb, var(--gm-kind) 25%, var(--g-line)); border-bottom-left-radius:4px; }
    .gm-doc b { position:absolute; left:-8px; bottom:12px; font-size:.62rem; font-weight:800; letter-spacing:.04em;
        color:#fff; background:var(--gm-kind); border-radius:4px; padding:3px 6px; }
    .gm-doc i { position:absolute; right:9px; top:24px; width:24px; height:3px; border-radius:2px; background:var(--g-line-strong); box-shadow:0 7px 0 var(--g-line-strong), 0 14px 0 var(--g-line-strong); }
    .gm-file-name { max-width:80%; font-size:.72rem; font-weight:600; color:var(--g-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .gm-empty-thumb { position:absolute; inset:0; display:grid; place-items:center; color:var(--g-soft); font-size:1.6rem; }

    .gm-count { position:absolute; right:10px; bottom:10px; font-size:.7rem; font-weight:700; color:#fff;
        background:rgba(15,23,20,.72); border-radius:6px; padding:3px 7px; display:inline-flex; align-items:center; gap:5px; }

    /* Body */
    .gm-body { display:flex; flex-direction:column; flex:1; padding:14px 16px 16px; }
    .gm-title { margin:0; font-size:1rem; font-weight:700; line-height:1.4; color:var(--g-ink);
        display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
    .gm-card:hover .gm-title { color:var(--g-accent-ink); }
    .gm-desc { margin:4px 0 0; font-size:.84rem; line-height:1.5; color:var(--g-muted);
        display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }

    .gm-poster { display:flex; align-items:center; gap:10px; margin-top:auto; padding-top:14px; }
    .gm-avatar { width:32px; height:32px; flex-shrink:0; border-radius:50%; overflow:hidden; display:inline-flex; align-items:center; justify-content:center;
        background:var(--g-accent-soft); color:var(--g-accent-ink); font-size:.7rem; font-weight:800; line-height:1; }
    .gm-avatar img { width:100%; height:100%; object-fit:cover; display:block; }
    .gm-poster-text { min-width:0; display:flex; flex-direction:column; gap:2px; }
    .gm-poster-text strong { font-size:.8rem; font-weight:600; line-height:1.2; color:var(--g-ink); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .gm-poster-text strong em { font-style:normal; font-weight:800; color:var(--g-accent-ink); }
    .gm-poster-text small { font-size:.72rem; line-height:1.2; color:var(--g-soft); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }

    .gm-empty { border:1px dashed var(--g-line-strong); border-radius:14px; padding:48px 20px; text-align:center; color:var(--g-muted); font-size:.9rem; }
    .gm-empty strong { display:block; color:var(--g-ink); font-size:1rem; margin-bottom:4px; }
</style>
@endpush

@section('content')
@php
    $kindColors = [
        'pdf' => '#dc2626', 'word' => '#2563eb', 'sheet' => '#16a34a', 'slides' => '#ea580c',
        'image' => '#0891b2', 'video' => '#7c3aed', 'audio' => '#db2777', 'archive' => '#a16207',
        'text' => '#475569', 'other' => '#64748b',
    ];
@endphp

<div class="gm-head">
    <div>
        <h1>Modules</h1>
        <p>Learning materials instructors shared with guests.</p>
    </div>
    <form method="GET" class="gm-search" role="search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search modules" aria-label="Search modules">
    </form>
</div>

@if(request()->filled('search'))
    <p class="gm-meta-line">
        {{ $modules->total() }} {{ \Illuminate\Support\Str::plural('result', $modules->total()) }} for “{{ request('search') }}”
        <a href="{{ route('guest.modules.index') }}">Clear</a>
    </p>
@endif

@if($modules->isEmpty())
    <div class="gm-empty">
        @if(request()->filled('search'))
            <strong>No modules match your search</strong>
            Try another keyword.
        @else
            <strong>No modules yet</strong>
            Modules instructors share with guests will show up here.
        @endif
    </div>
@else
    <div class="gm-grid">
        @foreach($modules as $module)
            @php
                $card = $module->card;
                $thumb = $card['thumb'];
                $poster = $card['poster'];
                $description = trim(strip_tags($module->description ?? ''));
            @endphp
            <a href="{{ route('guest.modules.show', $module) }}" class="gm-card">
                <div class="gm-thumb">
                    @if($thumb['type'] === 'image')
                        <div class="gm-empty-thumb"><i class="fa-regular fa-image"></i></div>
                        <img src="{{ $thumb['src'] }}" alt="" loading="lazy" style="position:relative;" onerror="this.remove()">
                        @if(!empty($thumb['video']))
                            <div class="gm-play"><span><i class="fa-solid fa-play"></i></span></div>
                        @endif
                    @elseif($thumb['type'] === 'file')
                        <div class="gm-file" style="--gm-kind: {{ $kindColors[$thumb['kind']] ?? $kindColors['other'] }};">
                            <div class="gm-doc"><i></i><b>{{ \Illuminate\Support\Str::limit($thumb['ext'], 4, '') }}</b></div>
                            <span class="gm-file-name">{{ $thumb['name'] }}</span>
                        </div>
                    @else
                        <div class="gm-empty-thumb"><i class="fa-regular fa-folder-open"></i></div>
                    @endif

                    @if($card['file_count'] > 0)
                        <span class="gm-count"><i class="fa-solid fa-paperclip"></i>{{ $card['file_count'] }}</span>
                    @endif
                </div>

                <div class="gm-body">
                    <h2 class="gm-title">{{ $module->title }}</h2>
                    @if($description !== '')
                        <p class="gm-desc">{{ \Illuminate\Support\Str::limit($description, 140) }}</p>
                    @endif

                    <div class="gm-poster">
                        <span class="gm-avatar">
                            @if($poster['avatar'])
                                <img src="{{ $poster['avatar'] }}" alt="" loading="lazy">
                            @else
                                {{ $poster['initials'] }}
                            @endif
                        </span>
                        <span class="gm-poster-text">
                            @if($card['is_mine'])
                                <strong>Posted by <em>you</em></strong>
                            @else
                                <strong>{{ $poster['name'] }}</strong>
                            @endif
                            <small>
                                {{ $module->created_at?->diffForHumans() }}
                                · {{ number_format((int) $module->view_count) }} {{ \Illuminate\Support\Str::plural('view', (int) $module->view_count) }}
                            </small>
                        </span>
                    </div>
                </div>
            </a>
        @endforeach
    </div>
    <div style="margin-top:28px;">{{ $modules->links() }}</div>
@endif
@endsection
