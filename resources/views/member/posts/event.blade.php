@extends('layouts.nonworking')

@section('title', 'Post event')
@section('page-title', 'Post event')
@section('page-description', 'This stays hidden until Super Admin posts it')

@section('content')
<form method="POST" action="{{ route('nonWorking.posts.events.store') }}" style="max-width:640px;display:grid;gap:1rem;">
    @csrf
    <div>
        <label for="title">Title</label>
        <input id="title" name="title" value="{{ old('title') }}" required maxlength="255" class="form-control">
        @error('title')<p>{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="description">Description</label>
        <textarea id="description" name="description" required rows="5" class="form-control">{{ old('description') }}</textarea>
        @error('description')<p>{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="event_date">Date</label>
        <input id="event_date" name="event_date" type="date" value="{{ old('event_date') }}" required class="form-control">
        @error('event_date')<p>{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="location">Location</label>
        <input id="location" name="location" value="{{ old('location') }}" maxlength="255" class="form-control">
    </div>
    <button type="submit" class="btn btn-primary">Submit for posting</button>
</form>
@endsection
