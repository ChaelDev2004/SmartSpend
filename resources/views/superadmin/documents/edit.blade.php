<x-layouts.app>
@php
    use App\Services\DocumentManagementService;
    $accept = DocumentManagementService::acceptAttribute();
    $viewable = old('viewable_by', is_array($document->viewable_by) ? $document->viewable_by : (json_decode($document->viewable_by ?? '[]', true) ?: []));
@endphp
<style>
.dm-wrap { max-width: 760px; margin: 0 auto; padding: 28px 20px 60px; color: #14332e; font-family: Manrope, sans-serif; }
.dm-title { font-size: 1.7rem; margin: 4px 0 8px; }
.dm-sub { color: #5a736e; margin: 0 0 18px; }
.dm-card { background: #fff; border: 1px solid #d7e4e1; border-radius: 16px; padding: 18px; }
.dm-label { display: block; font-weight: 700; margin-bottom: 6px; font-size: .9rem; }
.dm-field { width: 100%; border: 1px solid #d7e4e1; border-radius: 10px; padding: 10px 12px; margin-bottom: 14px; background: #fff; }
.dm-help { color: #5a736e; font-size: .82rem; margin: -8px 0 14px; }
.dm-roles { border: 1px solid #d7e4e1; border-radius: 12px; padding: 12px; max-height: 220px; overflow: auto; margin-bottom: 14px; }
.dm-check { display: flex; align-items: center; gap: 8px; margin-bottom: 8px; }
.dm-actions { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 8px; }
.dm-btn { display: inline-flex; align-items: center; gap: 6px; border: 0; border-radius: 10px; padding: 10px 14px; font-weight: 700; background: #0e7c6b; color: #fff; text-decoration: none; cursor: pointer; }
.dm-btn-ghost { background: #eef5f3; color: #14332e; }
.dm-err { color: #c0392b; font-size: .82rem; margin: -8px 0 12px; }
.dm-current { border: 1px solid #d7e4e1; border-radius: 12px; padding: 12px; margin-bottom: 14px; display: flex; gap: 12px; align-items: center; }
</style>

<div class="dm-wrap">
    <div style="font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#0e7c6b;">Admin</div>
    <h1 class="dm-title">Edit document</h1>
    <p class="dm-sub">{{ $document->title }}</p>

    <form class="dm-card" method="POST" action="{{ route('superadmin.documents.update', $document) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <label class="dm-label" for="title">Title *</label>
        <input class="dm-field" id="title" name="title" value="{{ old('title', $document->title) }}" required>
        @error('title')<div class="dm-err">{{ $message }}</div>@enderror

        <label class="dm-label" for="description">Description</label>
        <textarea class="dm-field" id="description" name="description" rows="3">{{ old('description', $document->description) }}</textarea>

        <label class="dm-label" for="category">Category</label>
        <input class="dm-field" id="category" name="category" value="{{ old('category', $document->category) }}" list="category-list">
        <datalist id="category-list">
            @foreach($categories as $category)
                <option value="{{ $category }}">
            @endforeach
        </datalist>

        <label class="dm-label">Current file</label>
        <div class="dm-current">
            <i class="{{ $document->file_icon }} fa-lg"></i>
            <div>
                <strong>{{ $document->file_name }}</strong>
                <div class="dm-help" style="margin:0;">{{ $document->file_size_formatted }} · {{ strtoupper($document->file_type) }}</div>
            </div>
        </div>

        <label class="dm-label" for="file">Replace file (optional)</label>
        <input class="dm-field" type="file" id="file" name="file" accept="{{ $accept }}">
        <p class="dm-help">Leave empty to keep the current file.</p>
        @error('file')<div class="dm-err">{{ $message }}</div>@enderror

        <label class="dm-label">Viewable by *</label>
        <div class="dm-roles">
            @foreach($userRoles as $role)
                <label class="dm-check">
                    <input type="checkbox" name="viewable_by[]" value="{{ $role }}"
                           @checked(collect($viewable)->contains($role))>
                    <span>{{ $role === 'all' ? 'All users' : ucfirst(str_replace('_', ' ', $role)) }}</span>
                </label>
            @endforeach
        </div>

        <label class="dm-check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $document->is_published))> Published</label>
        <label class="dm-check"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $document->is_featured))> Featured</label>
        <label class="dm-check" style="margin-bottom:14px;"><input type="checkbox" name="requires_login" value="1" @checked(old('requires_login', $document->requires_login))> Require login</label>

        <label class="dm-label" for="password">Change password</label>
        <input class="dm-field" type="password" id="password" name="password" autocomplete="new-password">
        @if($document->password)
            <label class="dm-check" style="margin-bottom:14px;"><input type="checkbox" name="remove_password" value="1"> Remove password</label>
        @endif

        <label class="dm-label" for="expires_at">Expires at</label>
        <input class="dm-field" type="datetime-local" id="expires_at" name="expires_at"
               value="{{ old('expires_at', optional($document->expires_at)->format('Y-m-d\TH:i')) }}">

        <div class="dm-actions">
            <button class="dm-btn" type="submit">Save changes</button>
            <a class="dm-btn dm-btn-ghost" href="{{ route('superadmin.documents.index') }}">Cancel</a>
        </div>
    </form>
</div>
</x-layouts.app>
