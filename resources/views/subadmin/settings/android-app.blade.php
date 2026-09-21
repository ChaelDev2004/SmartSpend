@extends('layouts.sub-admin')

@section('title', 'Android APK')
@section('icon', 'mobile-screen')
@section('subtitle', 'Publish a direct APK download on the landing page')

@section('breadcrumbs')
    <li class="breadcrumb-item">Settings</li>
    <li class="breadcrumb-item active">Android APK</li>
@endsection

@section('header-actions')
    <a href="{{ url('/welcome#app') }}" class="btn-act sec" style="text-decoration:none;">
        <i class="fas fa-external-link-alt"></i> Landing page
    </a>
@endsection

@push('styles')
<style>
.aa-card {
    background: var(--surf); border: 1px solid var(--bdr);
    border-radius: 16px; box-shadow: var(--sh-sm);
    padding: 18px 20px; margin-bottom: 16px; max-width: 760px;
}
.aa-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin: 0 0 16px; }
.aa-meta div {
    background: var(--surf2); border: 1px solid var(--bdr);
    border-radius: var(--rsm); padding: 12px;
}
.aa-meta span {
    display: block; font-size: .67rem; font-weight: 700;
    text-transform: uppercase; letter-spacing: .07em; color: var(--t3);
}
.aa-meta strong { font-size: 1.02rem; color: var(--t1); }
.aa-label { display: block; font-size: .78rem; font-weight: 700; color: var(--t1); margin-bottom: 8px; }
.aa-file, .aa-input {
    width: 100%; background: var(--surf2); border: 1px solid var(--bdr);
    border-radius: var(--rsm); padding: 10px 12px; color: var(--t1); font-size: .9rem;
}
.aa-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 16px; }
.aa-help { font-size: .82rem; color: var(--t2); margin-top: 10px; line-height: 1.5; }
.aa-help ol { margin: 8px 0 0; padding-left: 1.2rem; }
.aa-help li { margin: 4px 0; }
.aa-error { font-size: .8rem; color: var(--c-err); margin-top: 6px; }
.btn-act.danger { background: var(--c-err); color: #fff; }
.btn-act.danger:hover { filter: brightness(.95); }
@media (max-width: 640px) { .aa-meta { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
@if(request('upload') === 'too-large')
    <div class="ss-al err" role="alert">
        <i class="fas fa-exclamation-circle"></i>
        <span>
            The APK is larger than PHP’s upload limit ({{ $phpUploadLimits ?? 'check php.ini' }}).
            Restart with <code>php -d upload_max_filesize=512M -d post_max_size=512M artisan serve</code>,
            or paste the APK path below and click <strong>Publish from path</strong>.
            @if(!empty($suggestedApkPath))
                Suggested: <code>{{ $suggestedApkPath }}</code>
            @endif
        </span>
        <button class="x" onclick="this.closest('.ss-al').remove()"><i class="fas fa-times"></i></button>
    </div>
@endif

<div class="aa-card">
    @if($apkReady)
        <p style="margin:0 0 14px; font-weight:700;">A build is live on the landing page.</p>
        <div class="aa-meta">
            <div><span>File</span><strong>{{ $downloadName }}</strong></div>
            <div><span>Size</span><strong>{{ $apkSize }}</strong></div>
            <div><span>Version</span><strong>v{{ $apkVersion }}</strong></div>
            <div><span>Min Android</span><strong>{{ $apkMinOs }}+</strong></div>
        </div>
        <div class="aa-actions">
            <a class="btn-act pri" href="{{ route('app.download') }}" style="text-decoration:none;">
                <i class="fas fa-download"></i> Download current APK
            </a>
        </div>
    @else
        <p style="margin:0 0 8px; font-weight:700;">No APK is published yet.</p>
        <p style="margin:0; color:var(--t2); font-size:.9rem;">
            Do not look in <code>public/downloads</code> — that folder is empty on purpose. It is where the file is saved <em>after</em> you upload it.
        </p>
    @endif
</div>

<form class="aa-card" action="{{ route('subadmin.settings.android-app.publish') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <label class="aa-label" for="apk">{{ $apkReady ? 'Replace APK' : 'Upload APK' }}</label>
    <input class="aa-file" id="apk" type="file" name="apk" accept=".apk,application/vnd.android.package-archive" required>
    @error('apk') <div class="aa-error">{{ $message }}</div> @enderror
    <div class="aa-help">
        In the file picker, leave <code>public\downloads</code> and open the folder where your Android build saved the APK:
        <ol>
            <li>Your PC <strong>Downloads</strong> folder, or</li>
            <li>Android Studio: <code>app\release\app-release.apk</code>, or</li>
            <li>Flutter: <code>build\app\outputs\flutter-apk\app-release.apk</code></li>
        </ol>
        If the list is empty, change the filter from “Custom Files” to <strong>All files</strong>, then pick the <code>.apk</code>. Max 250 MB.
    </div>
    <div class="aa-actions">
        <button type="submit" class="btn-act pri">Publish APK</button>
    </div>
</form>

<form class="aa-card" action="{{ route('subadmin.settings.android-app.from-path') }}" method="POST">
    @csrf
    <label class="aa-label" for="apk_path">Or paste the APK path on this PC</label>
    <input class="aa-input" id="apk_path" type="text" name="apk_path" value="{{ old('apk_path', $suggestedApkPath ?? '') }}"
           placeholder="C:\Users\Username\MobileSmartSpendProject\build\app\outputs\flutter-apk\app-release.apk"
           @if(request('upload') === 'too-large') autofocus @endif>
    @error('apk_path') <div class="aa-error">{{ $message }}</div> @enderror
    <p class="aa-help">This copies the file on the server and skips the browser upload limit. Right-click the APK in File Explorer → Copy as path, then paste it here.</p>
    <div class="aa-actions">
        <button type="submit" class="btn-act pri">Publish from path</button>
    </div>
</form>

@if($apkReady)
    <form class="aa-card" action="{{ route('subadmin.settings.android-app.remove') }}" method="POST"
          onsubmit="return confirm('Remove the APK from the landing page?');">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn-act danger">Remove published APK</button>
    </form>
@endif
@endsection
