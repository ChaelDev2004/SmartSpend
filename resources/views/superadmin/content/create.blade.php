<x-layouts.app>
<div style="max-width:720px;margin:0 auto;padding:28px 20px 60px;color:#14332e;">
    <h1 style="margin-bottom:8px;">Create content</h1>
    <p style="color:#5a736e;margin-top:0;">This content is published immediately for guest, working, and non-working users.</p>
    @if($errors->any())
        <div style="background:#fcecea;border:1px solid #e8aaaa;border-radius:12px;padding:12px 14px;margin-bottom:16px;">
            {{ $errors->first() }}
        </div>
    @endif
    <form method="POST" action="{{ route('superadmin.content.store') }}" enctype="multipart/form-data" style="display:grid;gap:14px;background:#fff;border:1px solid #d7e4e1;border-radius:16px;padding:18px;">
        @csrf
        <label>Title
            <input name="title" value="{{ old('title') }}" required maxlength="255" style="display:block;width:100%;margin-top:6px;padding:8px 10px;border:1px solid #d7e4e1;border-radius:10px;">
        </label>
        <label>Body
            <textarea name="body" required rows="6" style="display:block;width:100%;margin-top:6px;padding:8px 10px;border:1px solid #d7e4e1;border-radius:10px;">{{ old('body') }}</textarea>
        </label>
        <label>Type
            <select name="type" required style="display:block;width:100%;margin-top:6px;padding:8px 10px;border:1px solid #d7e4e1;border-radius:10px;">
                @foreach(['text' => 'Text', 'image' => 'Image', 'video' => 'Video', 'pdf' => 'PDF'] as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', 'text') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Category
            <input name="category" value="{{ old('category') }}" maxlength="255" style="display:block;width:100%;margin-top:6px;padding:8px 10px;border:1px solid #d7e4e1;border-radius:10px;">
        </label>
        <label>File
            <input type="file" name="file" style="display:block;margin-top:6px;">
        </label>
        <label>Video URL
            <input name="video_url" type="url" value="{{ old('video_url') }}" placeholder="Required for video without a file" style="display:block;width:100%;margin-top:6px;padding:8px 10px;border:1px solid #d7e4e1;border-radius:10px;">
        </label>
        <div style="display:flex;gap:10px;">
            <button type="submit" style="background:#0e7c6b;color:#fff;border:0;border-radius:10px;padding:10px 14px;font-weight:700;">Publish content</button>
            <a href="{{ route('superadmin.content.pending') }}" style="padding:10px 14px;color:#14332e;">Cancel</a>
        </div>
    </form>
</div>
</x-layouts.app>
