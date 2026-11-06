<x-layouts.app>
<style>
.ep-wrap { max-width: 720px; margin: 0 auto; padding: 28px 20px 60px; font-family: Manrope, sans-serif; color: #14332e; }
.ep-err { border: 1px solid #e8aaaa; background: #fcecea; padding: 14px 16px; border-radius: 12px; margin-bottom: 16px; }
.ep-btn { border: 0; border-radius: 10px; padding: 10px 14px; font-weight: 700; background: #0e7c6b; color: #fff; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; }
.ep-btn-ghost { background: #eef5f3; color: #14332e; }
.ep-form { display: grid; gap: 14px; background: #fff; border: 1px solid #d7e4e1; border-radius: 16px; padding: 18px; }
.ep-form label { display: block; font-size: .92rem; }
.ep-form input[type="text"],
.ep-form input[type="date"],
.ep-form input[type="number"],
.ep-form input:not([type]),
.ep-form textarea,
.ep-form select {
    display: block; width: 100%; margin-top: 6px; padding: 8px 10px;
    border: 1px solid #d7e4e1; border-radius: 10px;
}
.ep-actions { display: flex; gap: 10px; flex-wrap: wrap; }
.ep-preview { max-width: 220px; border-radius: 12px; border: 1px solid #d7e4e1; margin-top: 8px; }
</style>

<div class="ep-wrap">
    <h1 style="margin:0 0 8px;">Edit event</h1>
    <p style="color:#5a736e;margin-top:0;">Update event details, image, and MOP payment settings.</p>

    @if($errors->any())
        <div class="ep-err">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('superadmin.events.update', $event) }}" enctype="multipart/form-data" class="ep-form" id="ep-edit-form">
        @csrf
        @method('PUT')

        <label>Title
            <input name="title" value="{{ old('title', $event->title) }}" required maxlength="255">
        </label>
        <label>Description
            <textarea name="description" required rows="5">{{ old('description', $event->description) }}</textarea>
        </label>
        <label>Date
            <input type="date" name="event_date" value="{{ old('event_date', optional($event->event_date)->format('Y-m-d')) }}" required>
        </label>
        <label>Location
            <input name="location" value="{{ old('location', $event->location) }}" maxlength="255">
        </label>

        <fieldset style="border:0;padding:0;margin:0;">
            <legend style="font-size:1rem;margin-bottom:8px;">Event type</legend>
            <label style="display:block;margin-bottom:6px;">
                <input type="radio" name="purpose" value="MOP" @checked(in_array(old('purpose', $event->isMop() ? 'MOP' : $event->purpose), ['MOP', 'mop'], true)) required onchange="toggleMopFields(this)">
                MOP
            </label>
            <label style="display:block;">
                <input type="radio" name="purpose" value="applicants" @checked(old('purpose', $event->isMop() ? '' : 'applicants') === 'applicants') required onchange="toggleMopFields(this)">
                For applicants
            </label>
        </fieldset>

        @include('superadmin.events._mop-fields', ['event' => $event])

        <label>File (optional)
            @if($event->image)
                <div>
                    @if($event->attachmentIsImage())
                        <img class="ep-preview" src="{{ $event->image_url }}" alt="Current event file">
                    @else
                        <div class="ep-chip">{{ strtoupper($event->attachmentExtension() ?? 'FILE') }}</div>
                    @endif
                    <label style="display:flex;align-items:center;gap:8px;margin-top:8px;font-weight:600;">
                        <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>
                        Remove current file
                    </label>
                </div>
            @endif
            <input type="file" name="image" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,image/*" style="display:block;margin-top:6px;">
        </label>

        <div class="ep-actions">
            <button type="submit" class="ep-btn">Save changes</button>
            <a href="{{ route('superadmin.events.show', $event) }}" class="ep-btn ep-btn-ghost">Cancel</a>
        </div>
    </form>
</div>

<script>
function toggleMopFields(input) {
    const form = input.form || input.closest('form');
    if (!form) return;
    const box = form.querySelector('[data-mop-fields]');
    if (!box) return;
    const value = input.type === 'radio' ? input.value : input.value;
    const checked = input.type === 'radio' ? input.checked : true;
    box.style.display = (value === 'MOP' || value === 'mop') && checked ? 'block' : 'none';
}
document.querySelectorAll('#ep-edit-form input[name="purpose"]:checked').forEach(toggleMopFields);
</script>
</x-layouts.app>
