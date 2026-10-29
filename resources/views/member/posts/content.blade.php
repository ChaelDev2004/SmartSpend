@php
    $editing = isset($content);
    $postsPrefix = $postsPrefix ?? 'nonWorking.posts';
    $layout = match(auth()->user()->role ?? 'non_working') {
        'working' => 'layouts.working',
        'guest' => 'layouts.guest',
        default => 'layouts.nonworking',
    };
@endphp

@extends($layout)

@section('title', $editing ? 'Edit content' : 'Post content')
@section('page-title', $editing ? 'Edit content' : 'Post content')
@section('page-description', $editing ? 'Update your published post' : 'Publish content for other members to see')

@section('content')
<form
    method="POST"
    action="{{ $editing ? route($postsPrefix . '.content.update', $content) : route($postsPrefix . '.content.store') }}"
    style="max-width:640px;display:grid;gap:1rem;"
>
    @csrf
    @if($editing)
        @method('PUT')
    @endif
    <div>
        <label for="title">Title</label>
        <input id="title" name="title" value="{{ old('title', $content->title ?? '') }}" required maxlength="255" class="form-control">
        @error('title')<p>{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="body">Body</label>
        <textarea id="body" name="body" required rows="6" class="form-control">{{ old('body', $content->body ?? '') }}</textarea>
        @error('body')<p>{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="type">Type</label>
        <select id="type" name="type" required class="form-control">
            @foreach(['text' => 'Text', 'image' => 'Image', 'video' => 'Video', 'pdf' => 'PDF'] as $value => $label)
                <option value="{{ $value }}" @selected(old('type', $content->type ?? 'text') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="category">Category</label>
        <input id="category" name="category" value="{{ old('category', $content->category ?? '') }}" maxlength="255" class="form-control">
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:0.75rem;">
        <button type="submit" class="btn btn-primary">{{ $editing ? 'Save changes' : 'Publish' }}</button>
        <a href="{{ route($postsPrefix . '.index') }}" class="btn btn-outline">Cancel</a>
    </div>
</form>
@endsection
