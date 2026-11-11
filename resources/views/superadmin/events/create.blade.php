<x-layouts.app>
<div class="sa-form-page">
    <h1>Create event</h1>
    <p class="sa-form-lead">For applicants is shown to guest, working, and non-working users. MOP lets you set GCash or other payment details for the roles you choose.</p>
    @if($errors->any())
        <div class="sa-form-alert sa-form-alert-error">{{ $errors->first() }}</div>
    @endif
    <form method="POST" action="{{ route('superadmin.events.store') }}" enctype="multipart/form-data" class="sa-form-card">
        @csrf
        <label>Title
            <input name="title" value="{{ old('title') }}" required maxlength="255">
        </label>
        <label>Description
            <textarea name="description" required rows="5">{{ old('description') }}</textarea>
        </label>
        <label>Date
            <input type="date" name="event_date" value="{{ old('event_date') }}" required>
        </label>
        <label>Location
            <input name="location" value="{{ old('location') }}" maxlength="255">
        </label>
        <fieldset class="sa-form-fieldset">
            <legend>Event type</legend>
            <label>
                <input type="radio" name="purpose" value="MOP" @checked(in_array(old('purpose'), ['MOP', 'mop'], true)) required onchange="toggleMop(this)">
                MOP
            </label>
            <label>
                <input type="radio" name="purpose" value="applicants" @checked(old('purpose') === 'applicants') required onchange="toggleMop(this)">
                For applicants
            </label>
        </fieldset>
        @include('superadmin.events._mop-fields')
        <label>File (optional)
            <input type="file" name="image" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,image/*">
            <span class="sa-form-hint">JPG, PNG, WEBP, PDF, DOC, or DOCX. The file type is shown on guest, working, and non-working feeds.</span>
        </label>
        <div class="sa-form-actions">
            <button type="submit" class="sa-form-btn">Publish event</button>
            <a href="{{ route('superadmin.events.post') }}" class="sa-form-link">Cancel</a>
        </div>
    </form>
</div>
<script>
function toggleMop(input) {
    const box = input.form.querySelector('[data-mop-fields]');
    if (box) box.style.display = (input.value === 'MOP' || input.value === 'mop') && input.checked ? 'grid' : 'none';
}
document.querySelectorAll('input[name="purpose"]:checked').forEach(toggleMop);
</script>
</x-layouts.app>
