<x-layouts.app>
<style>
.mm-wrap { max-width: 720px; margin: 0 auto; padding: 28px 20px 60px; font-family: Manrope, sans-serif; color: #14332e; }
.mm-err { border: 1px solid #e8aaaa; background: #fcecea; padding: 14px 16px; border-radius: 12px; margin-bottom: 16px; }
.mm-form { display: grid; gap: 14px; background: #fff; border: 1px solid #d7e4e1; border-radius: 16px; padding: 18px; }
.mm-form label { display: block; font-size: .92rem; }
.mm-form input, .mm-form textarea, .mm-form select { display: block; width: 100%; margin-top: 6px; padding: 8px 10px; border: 1px solid #d7e4e1; border-radius: 10px; }
.mm-btn { border: 0; border-radius: 10px; padding: 10px 14px; font-weight: 700; background: #0e7c6b; color: #fff; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; }
.mm-btn-ghost { background: #eef5f3; color: #14332e; }
.mm-actions { display: flex; gap: 10px; flex-wrap: wrap; }
</style>

<div class="mm-wrap">
    <h1 style="margin:0 0 8px;">Create module</h1>
    <p style="color:#5a736e;margin-top:0;">Modules are separate from Content. Choose which role audience can see this module.</p>

    @if($errors->any())
        <div class="mm-err">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('superadmin.modules.store') }}" enctype="multipart/form-data" class="mm-form">
        @csrf
        <label>Title
            <input name="title" value="{{ old('title') }}" required maxlength="255">
        </label>
        <label>Description
            <textarea name="description" rows="6">{{ old('description') }}</textarea>
        </label>
        <label>Type
            <select name="type" required>
                @foreach(['text' => 'Text', 'image' => 'Image', 'video' => 'Video', 'pdf' => 'PDF', 'file' => 'File'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', 'text') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <fieldset style="border:1px solid #d7e4e1;border-radius:12px;padding:12px;margin:0;">
            <legend style="padding:0 6px;font-weight:700;">Audience *</legend>
            <p style="margin:0 0 10px;color:#5a736e;font-size:.84rem;">Select Guest, Working, Non-working, and/or Business.</p>
            @foreach($audienceRoles as $role)
                <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;font-weight:600;">
                    <input type="checkbox" name="viewable_by[]" value="{{ $role }}" @checked(collect(old('viewable_by', []))->contains($role))>
                    <span>{{ \App\Models\User::formatRoleLabel($role) }}</span>
                </label>
            @endforeach
        </fieldset>
        <label>File
            <input type="file" name="file">
        </label>
        <label>Video URL
            <input name="video_url" type="url" value="{{ old('video_url') }}" placeholder="Optional for video type">
        </label>
        <label style="display:flex;align-items:center;gap:8px;font-weight:600;">
            <input type="checkbox" name="is_published" value="1" @checked(old('is_published', true))>
            Publish now
        </label>
        <div class="mm-actions">
            <button type="submit" class="mm-btn">Save module</button>
            <a href="{{ route('superadmin.modules.index') }}" class="mm-btn mm-btn-ghost">Cancel</a>
        </div>
    </form>
</div>
</x-layouts.app>
