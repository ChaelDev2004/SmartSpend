@php
    $editing = isset($event);
    $postsPrefix = $postsPrefix ?? 'nonWorking.posts';
    $canPostMop = $canPostMop ?? false;
    $layout = match(auth()->user()->role ?? 'non_working') {
        'working' => 'layouts.working',
        'guest' => 'layouts.guest',
        default => 'layouts.nonworking',
    };
    $selectedPurpose = old('purpose', ($editing && $event->isMop()) ? 'MOP' : 'free');
@endphp

@extends($layout)

@section('title', $editing ? 'Edit event' : 'Post event')
@section('page-title', $editing ? 'Edit event' : 'Post event')
@section('page-description', $canPostMop
    ? ($editing ? 'Update your event or MOP payment settings' : 'Submit a free or MOP event for Super Admin approval')
    : ($editing ? 'Update your event' : 'Submit an event for Super Admin approval before it goes public'))

@section('content')
<form
    method="POST"
    action="{{ $editing ? route($postsPrefix . '.events.update', $event) : route($postsPrefix . '.events.store') }}"
    enctype="multipart/form-data"
    style="max-width:640px;display:grid;gap:1rem;"
>
    @csrf
    @if($editing)
        @method('PUT')
    @endif
    <div>
        <label for="title">Title</label>
        <input id="title" name="title" value="{{ old('title', $event->title ?? '') }}" required maxlength="255" class="form-control">
        @error('title')<p>{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="description">Description</label>
        <textarea id="description" name="description" required rows="5" class="form-control">{{ old('description', $event->description ?? '') }}</textarea>
        @error('description')<p>{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="event_date">Date</label>
        <input
            id="event_date"
            name="event_date"
            type="date"
            value="{{ old('event_date', isset($event) ? optional($event->event_date)->format('Y-m-d') : '') }}"
            required
            class="form-control"
        >
        @error('event_date')<p>{{ $message }}</p>@enderror
    </div>
    <div>
        <label for="location">Location</label>
        <input id="location" name="location" value="{{ old('location', $event->location ?? '') }}" maxlength="255" class="form-control">
    </div>
    <div>
        <label for="image">Cover image</label>
        @if($editing && $event->image_url)
            <div style="margin:8px 0;">
                <img src="{{ $event->image_url }}" alt="Current cover" style="max-width:160px;border-radius:10px;border:1px solid #d7e4e1;">
                <label style="display:flex;align-items:center;gap:8px;margin-top:8px;">
                    <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>
                    Remove current image
                </label>
            </div>
        @endif
        <input id="image" type="file" name="image" accept="image/*" class="form-control">
        @error('image')<p>{{ $message }}</p>@enderror
    </div>

    <fieldset style="border:1px solid #d7e4e1;border-radius:12px;padding:12px;margin:0;">
        <legend style="font-size:.95rem;padding:0 6px;">Event type</legend>
        <label style="display:block;margin-bottom:8px;">
            <input type="radio" name="purpose" value="free" @checked($selectedPurpose === 'free') onchange="toggleMemberMop(this)">
            Free event
        </label>
        <label style="display:block;{{ $canPostMop ? '' : 'opacity:.55;' }}">
            <input
                type="radio"
                name="purpose"
                value="MOP"
                @checked(in_array($selectedPurpose, ['MOP', 'mop'], true))
                @disabled(! $canPostMop)
                onchange="toggleMemberMop(this)"
            >
            MOP (earn with payment details)
        </label>
        @unless($canPostMop)
            <p style="margin:8px 0 0;color:#5a736e;font-size:.9rem;">MOP unlocks after your franchise application is approved.</p>
        @endunless
        @error('purpose')<p>{{ $message }}</p>@enderror
    </fieldset>

    @if($canPostMop)
        @include('superadmin.events._mop-fields')
    @endif

    <div style="display:flex;flex-wrap:wrap;gap:0.75rem;">
        <button type="submit" class="btn btn-primary">{{ $editing ? 'Save changes' : 'Publish' }}</button>
        <a href="{{ route($postsPrefix . '.index') }}" class="btn btn-outline">Cancel</a>
    </div>
</form>

@if($canPostMop)
<script>
function toggleMemberMop(input) {
    const box = input.form.querySelector('[data-mop-fields]');
    if (!box) return;
    const isMop = (input.value === 'MOP' || input.value === 'mop') && input.checked;
    box.style.display = isMop ? 'block' : 'none';
}
document.addEventListener('DOMContentLoaded', function () {
    const checked = document.querySelector('input[name="purpose"]:checked');
    if (checked) toggleMemberMop(checked);
});
</script>
@endif
@endsection
