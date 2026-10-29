<x-layouts.app>
<style>
.cp-wrap { max-width: 720px; margin: 0 auto; padding: 28px 20px 60px; font-family: Manrope, sans-serif; color: #14332e; }
.cp-err { border: 1px solid #e8aaaa; background: #fcecea; padding: 14px 16px; border-radius: 12px; margin-bottom: 16px; }
.cp-btn { border: 0; border-radius: 10px; padding: 10px 14px; font-weight: 700; background: #0e7c6b; color: #fff; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; }
.cp-btn-ghost { background: #eef5f3; color: #14332e; }
.cp-form { display: grid; gap: 14px; background: #fff; border: 1px solid #d7e4e1; border-radius: 16px; padding: 18px; }
.cp-form label { display: block; font-size: .92rem; }
.cp-form input[type="text"],
.cp-form input[type="url"],
.cp-form input:not([type]),
.cp-form textarea,
.cp-form select {
    display: block; width: 100%; margin-top: 6px; padding: 8px 10px;
    border: 1px solid #d7e4e1; border-radius: 10px;
}
.cp-actions { display: flex; gap: 10px; flex-wrap: wrap; }
.cp-preview { max-width: 220px; border-radius: 12px; border: 1px solid #d7e4e1; margin-top: 8px; }
</style>

<div class="cp-wrap">
    <h1 style="margin:0 0 8px;">Edit content</h1>
    <p style="color:#5a736e;margin-top:0;">Update title, body, type, status, and attached media.</p>

    @if($errors->any())
        <div class="cp-err">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('superadmin.content.update', $content) }}" enctype="multipart/form-data" class="cp-form">
        @csrf
        @method('PUT')

        <label>Title
            <input name="title" value="{{ old('title', $content->title) }}" required maxlength="255">
        </label>
        <label>Body
            <textarea name="body" required rows="6">{{ old('body', $content->body) }}</textarea>
        </label>
        <label>Type
            <select name="type" required>
                @foreach(['text' => 'Text', 'image' => 'Image', 'video' => 'Video', 'pdf' => 'PDF'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', $content->type) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Category
            <input name="category" value="{{ old('category', $content->category) }}" maxlength="255">
        </label>
        <label>Status
            <select name="status" required>
                @foreach(['pending', 'approved', 'rejected', 'suspended'] as $status)
                    <option value="{{ $status }}" @selected(old('status', $content->status) === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </label>
        <label>File
            @if($content->file_url)
                <div>
                    @if($content->type === 'image')
                        <img class="cp-preview" src="{{ $content->file_url }}" alt="Current file">
                    @else
                        <a href="{{ $content->file_url }}" target="_blank" rel="noopener" style="display:inline-block;margin-top:8px;">Current attachment</a>
                    @endif
                    <label style="display:flex;align-items:center;gap:8px;margin-top:8px;font-weight:600;">
                        <input type="checkbox" name="remove_file" value="1" @checked(old('remove_file'))>
                        Remove current file
                    </label>
                </div>
            @endif
            <input type="file" name="file" style="display:block;margin-top:6px;">
        </label>
        <label>Video URL
            <input name="video_url" type="url" value="{{ old('video_url', $content->video_url) }}" placeholder="Required for video without a file">
        </label>

        <div class="cp-actions">
            <button type="submit" class="cp-btn">Save changes</button>
            <a href="{{ route('superadmin.content.show', $content) }}" class="cp-btn cp-btn-ghost">Cancel</a>
        </div>
    </form>
</div>
</x-layouts.app>
