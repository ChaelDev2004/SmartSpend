@props([
    'files' => [],
    'videoUrl' => null,
    'heading' => 'Preview',
    'layout' => 'stage',
])

@php
    $files = \App\Support\FilePreview::items($files);
    $embed = \App\Support\FilePreview::videoEmbed($videoUrl);
    $hasFiles = count($files) > 0;
    $hasEmbed = (bool) $embed;
    $primary = $hasFiles ? $files[0] : null;
@endphp

@if($hasFiles || $hasEmbed)
@once
<style>
.cv-wrap {
    --cv-ink:#0f241f; --cv-muted:#6b7f79; --cv-line:rgba(14,124,107,.14);
    --cv-surface:#fff; --cv-soft:#f3f8f6; --cv-accent:#0e7c6b;
    color:var(--cv-ink);
}
.card:has(.cv-wrap), .was-block:has(.cv-wrap) { overflow: visible; }
.cv-head { display:flex; align-items:flex-end; justify-content:space-between; gap:12px; margin:0 0 14px; }
.cv-head h3 { margin:0; font-size:1.05rem; font-weight:800; letter-spacing:-.03em; }
.cv-count {
    font-size:.68rem; font-weight:800; color:var(--cv-accent); background:rgba(14,124,107,.1);
    border-radius:999px; padding:5px 10px; letter-spacing:.08em; text-transform:uppercase;
}
.cv-stage {
    position:relative; overflow:hidden; border-radius:22px;
    background:
        radial-gradient(900px 280px at 12% 0%, rgba(14,124,107,.35), transparent 55%),
        radial-gradient(700px 240px at 100% 100%, rgba(20,90,140,.28), transparent 50%),
        #0b1714;
    box-shadow:0 24px 50px rgba(11,23,20,.18);
}
.cv-stage-body { min-height:min(62vh,520px); display:grid; place-items:center; padding:28px 22px 72px; }
.cv-stage img, .cv-stage video { max-width:100%; max-height:min(58vh,480px); border-radius:16px; display:block; }
.cv-stage img { cursor:zoom-in; box-shadow:0 22px 48px rgba(0,0,0,.35); }
.cv-stage [data-cv-zoom] { cursor:zoom-in; }
.cv-stage video, .cv-stage audio { width:min(100%,880px); background:#000; }
.cv-stage iframe { width:100%; height:min(64vh,540px); border:0; background:#0a1210; }
.cv-stage-empty { text-align:center; color:#e7f3ee; max-width:360px; }
.cv-stage-empty .cv-badge-icon {
    width:72px; height:72px; margin:0 auto 14px; border-radius:22px; display:grid; place-items:center;
    background:rgba(255,255,255,.08); font-size:1.8rem; color:#9dcdb5;
}
.cv-stage-empty strong { display:block; font-size:1.05rem; font-weight:800; margin-bottom:6px; }
.cv-stage-empty span { font-size:.86rem; opacity:.72; line-height:1.5; }
.cv-dock {
    position:absolute; left:14px; right:14px; bottom:14px;
    display:flex; align-items:center; justify-content:space-between; gap:12px;
    padding:10px 12px 10px 14px; border-radius:16px;
    background:rgba(8,18,16,.72); backdrop-filter:blur(16px);
    border:1px solid rgba(255,255,255,.08); color:#f4fbf8;
}
.cv-dock strong { display:block; font-size:.84rem; font-weight:800; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.cv-chip {
    display:inline-flex; margin-top:3px; font-size:.64rem; font-weight:800; letter-spacing:.08em;
    text-transform:uppercase; color:#9dcdb5;
}
.cv-actions { display:flex; gap:8px; flex-shrink:0; }
.cv-btn {
    display:inline-flex; align-items:center; gap:7px; border:0; border-radius:999px;
    padding:9px 13px; font-size:.78rem; font-weight:800; cursor:pointer; text-decoration:none;
    background:#eaf6f2; color:#12332c; font-family:inherit;
}
.cv-btn:hover { background:#fff; color:var(--cv-accent); }
.cv-btn.is-ghost { background:rgba(255,255,255,.1); color:#fff; }
.cv-btn.is-ghost:hover { background:rgba(255,255,255,.18); color:#fff; }
.cv-thumbs { display:flex; gap:10px; overflow:auto; padding:12px 2px 2px; scrollbar-width:thin; }
.cv-thumb {
    flex:0 0 78px; width:78px; height:78px; border:2px solid transparent; border-radius:16px;
    overflow:hidden; background:var(--cv-soft); padding:0; cursor:pointer; position:relative;
}
.cv-thumb img { width:100%; height:100%; object-fit:cover; display:block; }
.cv-thumb.is-file { display:grid; place-items:center; color:var(--cv-accent); font-size:1.25rem; }
.cv-thumb.is-active { border-color:var(--cv-accent); box-shadow:0 0 0 4px rgba(14,124,107,.16); }
.cv-thumb span {
    position:absolute; left:6px; right:6px; bottom:6px; font-size:9px; font-weight:800;
    color:#fff; text-shadow:0 1px 4px rgba(0,0,0,.55); overflow:hidden; text-overflow:ellipsis; white-space:nowrap;
}
.cv-list { display:grid; gap:10px; }
.cv-row {
    display:flex; align-items:center; justify-content:space-between; gap:12px;
    padding:12px 14px; border:1px solid var(--cv-line); border-radius:18px; background:var(--cv-surface);
    box-shadow:0 8px 24px rgba(16,32,24,.04); transition:transform .15s ease, box-shadow .15s ease;
}
.cv-row:hover { transform:translateY(-1px); box-shadow:0 14px 28px rgba(16,32,24,.08); }
.cv-row strong { display:block; font-size:.9rem; font-weight:800; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.cv-row em { font-style:normal; font-size:.72rem; color:var(--cv-muted); letter-spacing:.04em; text-transform:uppercase; }
.cv-icon { width:46px; height:46px; border-radius:14px; display:grid; place-items:center; background:rgba(14,124,107,.12); color:var(--cv-accent); flex-shrink:0; font-size:1.05rem; }
.cv-embed { position:relative; width:100%; aspect-ratio:16/9; border-radius:22px; overflow:hidden; background:#0b1714; margin-top:14px; box-shadow:0 18px 40px rgba(11,23,20,.14); }
.cv-embed iframe { position:absolute; inset:0; width:100%; height:100%; border:0; }
.cv-link { display:flex; align-items:center; gap:8px; margin-top:12px; font-size:.9rem; }
.cv-link a { color:var(--cv-accent); font-weight:800; overflow-wrap:anywhere; }
@media (max-width: 640px) {
    .cv-stage-body { padding:18px 12px 86px; min-height:320px; }
    .cv-dock { flex-wrap:wrap; }
}
</style>
@endonce

<div {{ $attributes->merge(['class' => 'cv-wrap']) }} data-fv-group data-cv-root>
    @if($heading)
        <div class="cv-head">
            <h3>{{ $heading }}</h3>
            @if($hasFiles)
                <span class="cv-count">{{ count($files) }} {{ \Illuminate\Support\Str::plural('file', count($files)) }}</span>
            @endif
        </div>
    @endif

    @if($hasFiles && $layout === 'stage')
        <div class="cv-stage">
            <div class="cv-stage-body" data-cv-stage>
                @if($primary['kind'] === 'image')
                    <img data-cv-zoom src="{{ $primary['view'] }}" alt="{{ $primary['name'] }}">
                @elseif($primary['kind'] === 'video')
                    <video controls preload="metadata" src="{{ $primary['view'] }}"></video>
                @elseif($primary['kind'] === 'audio')
                    <audio controls src="{{ $primary['view'] }}"></audio>
                @elseif($primary['kind'] === 'pdf')
                    <iframe src="{{ $primary['view'] }}" title="{{ $primary['name'] }}"></iframe>
                @else
                    <div class="cv-stage-empty" data-cv-zoom>
                        <div class="cv-badge-icon"><i class="{{ $primary['fa'] }}"></i></div>
                        <strong>{{ $primary['name'] }}</strong>
                        <span>{{ $primary['label'] }} preview opens locally in full view.</span>
                    </div>
                @endif
            </div>
            <div class="cv-dock">
                <div style="min-width:0;">
                    <strong data-cv-name>{{ $primary['name'] }}</strong>
                    <span class="cv-chip" data-cv-kind>{{ $primary['label'] }}</span>
                </div>
                <div class="cv-actions">
                    <button type="button" class="cv-btn is-ghost" data-cv-open data-cv-index="0"
                            data-kind="{{ $primary['kind'] }}" data-name="{{ $primary['name'] }}"
                            data-type="{{ $primary['type'] }}" data-view="{{ $primary['view'] }}"
                            data-dl="{{ $primary['download'] }}" data-fa="{{ $primary['fa'] }}"
                            data-label="{{ $primary['label'] }}">
                        <i class="fas fa-expand"></i> Full view
                    </button>
                    <a class="cv-btn" data-cv-download href="{{ $primary['download'] }}"><i class="fas fa-download"></i> Save</a>
                </div>
            </div>
        </div>

        @if(count($files) > 1)
            <div class="cv-thumbs">
                @foreach($files as $index => $file)
                    <button type="button" class="cv-thumb {{ $file['kind'] === 'image' ? '' : 'is-file' }} {{ $index === 0 ? 'is-active' : '' }}"
                            data-cv-select data-cv-index="{{ $index }}"
                            data-kind="{{ $file['kind'] }}" data-name="{{ $file['name'] }}"
                            data-type="{{ $file['type'] }}" data-view="{{ $file['view'] }}"
                            data-dl="{{ $file['download'] }}" data-fa="{{ $file['fa'] }}"
                            data-label="{{ $file['label'] }}" title="{{ $file['name'] }}">
                        @if($file['kind'] === 'image')
                            <img src="{{ $file['view'] }}" alt="{{ $file['name'] }}">
                            <span>{{ $file['label'] }}</span>
                        @else
                            <i class="{{ $file['fa'] }}"></i>
                        @endif
                    </button>
                @endforeach
            </div>
        @endif
        <div hidden>
            @foreach($files as $index => $file)
                <button type="button" data-fv-open data-cv-index="{{ $index }}"
                        data-kind="{{ $file['kind'] }}" data-name="{{ $file['name'] }}"
                        data-type="{{ $file['type'] }}" data-view="{{ $file['view'] }}"
                        data-dl="{{ $file['download'] }}"></button>
            @endforeach
        </div>
    @elseif($hasFiles)
        <div class="cv-list">
            @foreach($files as $file)
                <div class="cv-row">
                    <div style="display:flex;align-items:center;gap:12px;min-width:0;">
                        <div class="cv-icon"><i class="{{ $file['fa'] }}"></i></div>
                        <div style="min-width:0;">
                            <strong>{{ $file['name'] }}</strong>
                            <em>{{ $file['label'] }}</em>
                        </div>
                    </div>
                    <div class="cv-actions">
                        <button type="button" class="cv-btn" data-fv-open
                                data-kind="{{ $file['kind'] }}" data-name="{{ $file['name'] }}"
                                data-type="{{ $file['type'] }}" data-view="{{ $file['view'] }}"
                                data-dl="{{ $file['download'] }}">
                            <i class="fas fa-eye"></i> View
                        </button>
                        <a class="cv-btn is-ghost" href="{{ $file['download'] }}" style="color:var(--cv-ink);background:var(--cv-soft);"><i class="fas fa-download"></i></a>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if($hasEmbed)
        @if($embed['src'])
            <div class="cv-embed">
                <iframe src="{{ $embed['src'] }}" title="Video preview" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen" allowfullscreen></iframe>
            </div>
        @else
            <div class="cv-link">
                <i class="fas fa-link"></i>
                <a href="{{ $embed['url'] }}" target="_blank" rel="noopener">{{ $embed['url'] }}</a>
            </div>
        @endif
    @endif
</div>

@once
@verbatim
<script>
(function () {
    if (window.__cvStageBound) return;
    window.__cvStageBound = true;

    function escapeHtml(value) {
        return String(value || '').replace(/[&<>"']/g, function (ch) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
        });
    }

    function fileFrom(el) {
        return {
            kind: el.getAttribute('data-kind') || 'other',
            name: el.getAttribute('data-name') || 'File',
            type: el.getAttribute('data-type') || '',
            view: el.getAttribute('data-view') || '',
            download: el.getAttribute('data-dl') || '',
            fa: el.getAttribute('data-fa') || 'fas fa-paperclip',
            label: el.getAttribute('data-label') || 'File',
            index: el.getAttribute('data-cv-index') || '0'
        };
    }

    function openCurrent(root) {
        var open = root.querySelector('[data-cv-open]');
        var index = open ? open.getAttribute('data-cv-index') : '0';
        var source = root.querySelector('[data-fv-open][data-cv-index="' + index + '"]') || root.querySelector('[data-fv-open]');
        if (source) source.click();
    }

    function renderStage(root, file) {
        var stage = root.querySelector('[data-cv-stage]');
        if (!stage) return;
        var src = escapeHtml(file.view);
        var name = escapeHtml(file.name);
        var html = '';
        if (file.kind === 'image') {
            html = '<img data-cv-zoom src="' + src + '" alt="' + name + '">';
        } else if (file.kind === 'video') {
            html = '<video controls preload="metadata" src="' + src + '"></video>';
        } else if (file.kind === 'audio') {
            html = '<audio controls src="' + src + '"></audio>';
        } else if (file.kind === 'pdf') {
            html = '<iframe src="' + src + '" title="' + name + '"></iframe>';
        } else {
            html = '<div class="cv-stage-empty" data-cv-zoom><div class="cv-badge-icon"><i class="' + escapeHtml(file.fa) + '"></i></div><strong>' + name + '</strong><span>' + escapeHtml(file.label) + ' preview opens locally in full view.</span></div>';
        }
        stage.innerHTML = html;
        var nameEl = root.querySelector('[data-cv-name]');
        var kindEl = root.querySelector('[data-cv-kind]');
        var open = root.querySelector('[data-cv-open]');
        var download = root.querySelector('[data-cv-download]');
        if (nameEl) nameEl.textContent = file.name;
        if (kindEl) kindEl.textContent = file.label;
        if (open) {
            open.setAttribute('data-kind', file.kind);
            open.setAttribute('data-name', file.name);
            open.setAttribute('data-type', file.type);
            open.setAttribute('data-view', file.view);
            open.setAttribute('data-dl', file.download);
            open.setAttribute('data-cv-index', file.index);
        }
        if (download) download.setAttribute('href', file.download);
    }

    document.addEventListener('click', function (e) {
        var thumb = e.target.closest('.cv-thumb[data-cv-select]');
        if (thumb) {
            e.preventDefault();
            var root = thumb.closest('[data-cv-root]');
            if (!root) return;
            root.querySelectorAll('.cv-thumb').forEach(function (el) { el.classList.toggle('is-active', el === thumb); });
            renderStage(root, fileFrom(thumb));
            return;
        }

        if (e.target.closest('[data-cv-open], [data-cv-zoom]')) {
            var root = e.target.closest('[data-cv-root]');
            if (!root) return;
            e.preventDefault();
            openCurrent(root);
        }
    });
})();
</script>
@endverbatim
@endonce

@include('partials.rich-file-viewer')
@endif
