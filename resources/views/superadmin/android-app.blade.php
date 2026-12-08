<x-layouts.app>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&amp;family=Fraunces:opsz,wght@9..144,600;9..144,700&amp;display=swap">
<style>
.aa-wrap { max-width: 720px; margin: 0 auto; padding: 28px 20px 60px; font-family: Manrope, sans-serif; color: #14332e; }
.aa-eyebrow { font-size: 11px; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #0e7c6b; }
.aa-title { font-family: Fraunces, serif; font-size: 1.85rem; margin: 4px 0 8px; letter-spacing: -.02em; }
.aa-sub { color: #5a736e; font-size: .95rem; margin: 0 0 22px; line-height: 1.5; }
.aa-card { background: #fff; border: 1px solid #d7e4e1; border-radius: 16px; box-shadow: 0 4px 18px rgba(14,124,107,.06); padding: 20px 22px; margin-bottom: 16px; }
.aa-ok { border-color: #9dcdb5; background: #eaf4ef; }
.aa-err { border-color: #e8aaaa; background: #fcecea; }
.aa-meta { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin: 0 0 16px; }
.aa-meta div { background: #f8fbfa; border: 1px solid #d7e4e1; border-radius: 12px; padding: 12px; }
.aa-meta span { display: block; font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #5a736e; }
.aa-meta strong { font-size: 1.05rem; }
.aa-label { display: block; font-size: .8rem; font-weight: 700; margin-bottom: 8px; }
.aa-file { width: 100%; }
.aa-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 16px; }
.aa-btn { display: inline-flex; align-items: center; gap: 8px; border-radius: 10px; padding: 10px 14px; font-size: .85rem; font-weight: 700; text-decoration: none; border: 1.5px solid #d7e4e1; background: #fff; color: #14332e; cursor: pointer; }
.aa-btn-primary { background: #0e7c6b; border-color: #0e7c6b; color: #fff; }
.aa-btn-danger { background: #c0392b; border-color: #c0392b; color: #fff; }
.aa-help { font-size: .82rem; color: #5a736e; margin-top: 10px; line-height: 1.5; }
.aa-help ol { margin: 8px 0 0; padding-left: 1.2rem; }
.aa-help li { margin: 4px 0; }
.aa-error { font-size: .8rem; color: #c0392b; margin-top: 6px; }
@media (max-width: 640px) { .aa-meta { grid-template-columns: 1fr; } }
</style>

<div class="aa-wrap">
    <div class="aa-eyebrow">Landing page</div>
    <h1 class="aa-title">Android APK</h1>
    <p class="aa-sub">Publish a direct APK download on the landing page. Visitors install it from this site — it is not listed on the Play Store.</p>

    @if(session('success'))
        <div class="aa-card aa-ok">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="aa-card aa-err">{{ session('error') }}</div>
    @endif
    @if(request('upload') === 'too-large')
        <div class="aa-card aa-err">
            <p style="margin:0 0 8px;"><strong>The APK is larger than PHP’s upload limit</strong> ({{ $phpUploadLimits ?? 'check php.ini' }}).</p>
            <ol style="margin:0; padding-left:1.2rem; line-height:1.55;">
                <li>Stop the current server, then start with:
                    <code>php -d upload_max_filesize=512M -d post_max_size=512M artisan serve</code>
                </li>
                <li>Or skip the browser upload: paste the APK path in the form below and click <strong>Publish from path</strong>.</li>
            </ol>
            @if(!empty($suggestedApkPath))
                <p style="margin:10px 0 0;">Suggested build found:
                    <code style="word-break:break-all;">{{ $suggestedApkPath }}</code>
                </p>
            @endif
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
                <a class="aa-btn aa-btn-primary" href="{{ route('app.download') }}">Download current APK</a>
                <a class="aa-btn" href="{{ url('/welcome#app') }}">View landing page</a>
            </div>
        @else
            <p style="margin:0 0 8px; font-weight:700;">No APK is published yet.</p>
            <p style="margin:0; color:#5a736e; font-size:.9rem;">Do not look in <code>public/downloads</code> — that folder is empty on purpose. It is where the file is saved <em>after</em> you upload it.</p>
        @endif
    </div>

    <form class="aa-card" action="{{ route('superadmin.android-app.publish') }}" method="POST" enctype="multipart/form-data">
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
            <button type="submit" class="aa-btn aa-btn-primary">Publish APK</button>
        </div>
    </form>

    <form class="aa-card" action="{{ route('superadmin.android-app.from-path') }}" method="POST">
        @csrf
        <label class="aa-label" for="apk_path">Or paste the APK path on this PC</label>
        <input class="aa-file" id="apk_path" type="text" name="apk_path" value="{{ old('apk_path', $suggestedApkPath ?? '') }}"
               placeholder="C:\Users\Username\MobileSmartSpendProject\build\app\outputs\flutter-apk\app-release.apk"
               style="border:1.5px solid #d7e4e1;border-radius:10px;padding:10px 12px;font-size:.9rem;"
               @if(request('upload') === 'too-large') autofocus @endif>
        @error('apk_path') <div class="aa-error">{{ $message }}</div> @enderror
        <p class="aa-help">This copies the file on the server and skips the browser upload limit. Right-click the APK in File Explorer → Copy as path, then paste it here.</p>
        <div class="aa-actions">
            <button type="submit" class="aa-btn aa-btn-primary">Publish from path</button>
        </div>
    </form>

    @if($apkReady)
        <form class="aa-card" action="{{ route('superadmin.android-app.remove') }}" method="POST" onsubmit="return confirm('Remove the APK from the landing page?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="aa-btn aa-btn-danger">Remove published APK</button>
        </form>
    @endif
</div>
</x-layouts.app>
