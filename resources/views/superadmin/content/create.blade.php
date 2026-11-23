<x-layouts.app>
<div class="sa-form-page">
    <h1>Create content</h1>
    <p class="sa-form-lead">This content is published for guest, working, non-working, and business users. Use Modules for role-specific modules.</p>
    @if($errors->any())
        <div class="sa-form-alert sa-form-alert-error">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('superadmin.content.store') }}" enctype="multipart/form-data" class="sa-form-card">
        @csrf
        <label>Title
            <input name="title" value="{{ old('title') }}" required maxlength="255">
        </label>
        <label>Body
            <textarea name="body" required rows="6">{{ old('body') }}</textarea>
        </label>
        <label>Type
            <select name="type" required>
                @foreach(['text' => 'Text', 'image' => 'Image', 'video' => 'Video', 'pdf' => 'PDF'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', 'text') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Category
            <input name="category" value="{{ old('category') }}" maxlength="255">
        </label>
        <label>File
            <input type="file" name="file">
        </label>
        <label>Video URL
            <input name="video_url" type="url" value="{{ old('video_url') }}" placeholder="Required for video without a file">
        </label>
        <div class="sa-form-actions">
            <button type="submit" class="sa-form-btn">Publish content</button>
            <a href="{{ route('superadmin.content.pending') }}" class="sa-form-link">Cancel</a>
        </div>
    </form>
</div>
</x-layouts.app>
