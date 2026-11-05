<x-layouts.app>
@php
    use App\Services\DocumentManagementService;
    $accept = DocumentManagementService::acceptAttribute();
    $formats = DocumentManagementService::allowedFormatsLabel();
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
</style>

<div class="dm-wrap">
    <div style="font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#0e7c6b;">Admin</div>
    <h1 class="dm-title">Upload document</h1>
    <p class="dm-sub">Supported: {{ $formats }}. Max 50MB.</p>

    <form class="dm-card" method="POST" action="{{ route('superadmin.documents.store') }}" enctype="multipart/form-data">
        @csrf
        <label class="dm-label" for="title">Title *</label>
        <input class="dm-field" id="title" name="title" value="{{ old('title') }}" required>
        @error('title')<div class="dm-err">{{ $message }}</div>@enderror

        <label class="dm-label" for="description">Description</label>
        <textarea class="dm-field" id="description" name="description" rows="3">{{ old('description') }}</textarea>

        <label class="dm-label" for="category">Category</label>
        <input class="dm-field" id="category" name="category" value="{{ old('category') }}" list="category-list">
        <datalist id="category-list">
            @foreach($categories as $category)
                <option value="{{ $category }}">
            @endforeach
        </datalist>

        <label class="dm-label">Viewable by *</label>
        <div class="dm-roles">
            @foreach($userRoles as $role)
                <label class="dm-check">
                    <input type="checkbox" name="viewable_by[]" value="{{ $role }}"
                           @checked(collect(old('viewable_by', ['all']))->contains($role))>
                    <span>{{ $role === 'all' ? 'All users' : ucfirst(str_replace('_', ' ', $role)) }}</span>
                </label>
            @endforeach
        </div>
        @error('viewable_by')<div class="dm-err">{{ $message }}</div>@enderror

        <label class="dm-label" for="file">File *</label>
        <input class="dm-field" type="file" id="file" name="file" accept="{{ $accept }}" required>
        <p class="dm-help">PDF, Excel, Word, PowerPoint, images, ZIP, and more.</p>
        @error('file')<div class="dm-err">{{ $message }}</div>@enderror

        <label class="dm-check"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', true))> Publish now</label>
        <label class="dm-check"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured'))> Feature this document</label>
        <label class="dm-check" style="margin-bottom:14px;"><input type="checkbox" name="requires_login" value="1" @checked(old('requires_login'))> Require login</label>

        <label class="dm-label" for="password">Optional password</label>
        <input class="dm-field" type="password" id="password" name="password" autocomplete="new-password">

        <label class="dm-label" for="expires_at">Expires at</label>
        <input class="dm-field" type="datetime-local" id="expires_at" name="expires_at" value="{{ old('expires_at') }}">

        <div class="dm-actions">
            <button class="dm-btn" type="submit"><i class="fas fa-upload"></i> Upload</button>
            <a class="dm-btn dm-btn-ghost" href="{{ route('superadmin.documents.index') }}">Cancel</a>
        </div>
    </form>
</div>
</x-layouts.app>
