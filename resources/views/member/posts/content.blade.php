@extends('layouts.nonworking')

@section('title', 'Post content')
@section('page-title', 'Post content')
@section('page-description', 'This stays pending until Super Admin approves it')

@section('content')
<form method="POST" action="{{ route('nonWorking.posts.content.store') }}" style="max-width:640px;display:grid;gap:1rem;">
    @csrf
    <div>
        <label for="title">Title</label>
        <input id="title" name="title" value="{{ old('title') }}" required maxlength="255" class="form-control">
        @error('title')<p>{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="body">Body</label>
        <textarea id="body" name="body" required rows="6" class="form-control">{{ old('body') }}</textarea>
        @error('body')<p>{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="type">Type</label>
        <select id="type" name="type" required class="form-control">
            @foreach(['text' => 'Text', 'image' => 'Image', 'video' => 'Video', 'pdf' => 'PDF'] as $value => $label)
                <option value="{{ $value }}" @selected(old('type', 'text') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="category">Category</label>
        <input id="category" name="category" value="{{ old('category') }}" maxlength="255" class="form-control">
    </div>
    <button type="submit" class="btn btn-primary">Submit for approval</button>
</form>
@endsection
