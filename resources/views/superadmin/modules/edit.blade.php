<x-layouts.app>
@php
    $selectedAudience = old('viewable_by', $module->targetRoles());
@endphp
<style>
.mm-wrap { max-width: 720px; margin: 0 auto; padding: 28px 20px 60px; font-family: Manrope, sans-serif; color: #14332e; }
.mm-err { border: 1px solid #e8aaaa; background: #fcecea; padding: 14px 16px; border-radius: 12px; margin-bottom: 16px; }
.mm-form { display: grid; gap: 14px; background: #fff; border: 1px solid #d7e4e1; border-radius: 16px; padding: 18px; }
.mm-form label { display: block; font-size: .92rem; }
.mm-form input, .mm-form textarea, .mm-form select { display: block; width: 100%; margin-top: 6px; padding: 8px 10px; border: 1px solid #d7e4e1; border-radius: 10px; }
.mm-btn { border: 0; border-radius: 10px; padding: 10px 14px; font-weight: 700; background: #0e7c6b; color: #fff; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; }
.mm-btn-ghost { background: #eef5f3; color: #14332e; }
.mm-actions { display: flex; gap: 10px; flex-wrap: wrap; }
.mm-preview { max-width: 220px; border-radius: 12px; border: 1px solid #d7e4e1; margin-top: 8px; }
</style>

<div class="mm-wrap">
    <h1 style="margin:0 0 8px;">Edit module</h1>
    <p style="color:#5a736e;margin-top:0;">Update module details and role audience. This does not change Content posts.</p>

    @if($errors->any())
        <div class="mm-err">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('superadmin.modules.update', $module) }}" enctype="multipart/form-data" class="mm-form">
        @csrf
        @method('PUT')
        <label>Title
            <input name="title" value="{{ old('title', $module->title) }}" required maxlength="255">
        </label>
        <label>Description
            <textarea name="description" rows="6">{{ old('description', $module->description) }}</textarea>
        </label>
        <label>Type
            <select name="type" required>
                @foreach(['text' => 'Text', 'image' => 'Image', 'video' => 'Video', 'pdf' => 'PDF', 'file' => 'File'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', $module->type) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <fieldset style="border:1px solid #d7e4e1;border-radius:12px;padding:12px;margin:0;">
            <legend style="padding:0 6px;font-weight:700;">Audience *</legend>
            @foreach($audienceRoles as $role)
                <label style="display:flex;align-items:center;gap:8px;margin-bottom:8px;font-weight:600;">
                    <input type="checkbox" name="viewable_by[]" value="{{ $role }}" @checked(collect($selectedAudience)->contains($role))>
                    <span>{{ \App\Models\User::formatRoleLabel($role) }}</span>
                </label>
            @endforeach
        </fieldset>
        <label>File
            @if($module->file_url)
                <div>
                    @if($module->type === 'image')
                        <img class="mm-preview" src="{{ $module->file_url }}" alt="Current file">
                    @else
                        <a href="{{ $module->file_url }}" target="_blank" rel="noopener" style="display:inline-block;margin-top:8px;">Current attachment</a>
                    @endif
                    <label style="display:flex;align-items:center;gap:8px;margin-top:8px;font-weight:600;">
                        <input type="checkbox" name="remove_file" value="1" @checked(old('remove_file'))>
                        Remove current file
                    </label>
                </div>
            @endif
            <input type="file" name="file" style="margin-top:6px;">
        </label>
        <label>Video URL
            <input name="video_url" type="url" value="{{ old('video_url', $module->video_url) }}">
        </label>
        <label style="display:flex;align-items:center;gap:8px;font-weight:600;">
            <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $module->is_published))>
            Published
        </label>
        <div class="mm-actions">
            <button type="submit" class="mm-btn">Save changes</button>
            <a href="{{ route('superadmin.modules.show', $module) }}" class="mm-btn mm-btn-ghost">Cancel</a>
        </div>
    </form>
</div>
</x-layouts.app>
