<x-layouts.app>
<div style="max-width:720px;margin:0 auto;padding:28px 20px 60px;color:#14332e;">
    <h1 style="margin-bottom:8px;">Create event</h1>
    <p style="color:#5a736e;margin-top:0;">For applicants is shown to guest, working, and non-working users. MOP lets you set GCash or other payment details for the roles you choose.</p>
    @if($errors->any())
        <div style="background:#fcecea;border:1px solid #e8aaaa;border-radius:12px;padding:12px 14px;margin-bottom:16px;">
            {{ $errors->first() }}
        </div>
    @endif
    <form method="POST" action="{{ route('superadmin.events.store') }}" enctype="multipart/form-data" style="display:grid;gap:14px;background:#fff;border:1px solid #d7e4e1;border-radius:16px;padding:18px;">
        @csrf
        <label>Title
            <input name="title" value="{{ old('title') }}" required maxlength="255" style="display:block;width:100%;margin-top:6px;padding:8px 10px;border:1px solid #d7e4e1;border-radius:10px;">
        </label>
        <label>Description
            <textarea name="description" required rows="5" style="display:block;width:100%;margin-top:6px;padding:8px 10px;border:1px solid #d7e4e1;border-radius:10px;">{{ old('description') }}</textarea>
        </label>
        <label>Date
            <input type="date" name="event_date" value="{{ old('event_date') }}" required style="display:block;width:100%;margin-top:6px;padding:8px 10px;border:1px solid #d7e4e1;border-radius:10px;">
        </label>
        <label>Location
            <input name="location" value="{{ old('location') }}" maxlength="255" style="display:block;width:100%;margin-top:6px;padding:8px 10px;border:1px solid #d7e4e1;border-radius:10px;">
        </label>
        <fieldset style="border:0;padding:0;margin:0;">
            <legend style="font-size:1rem;margin-bottom:8px;">Event type</legend>
            <label style="display:block;margin-bottom:6px;">
                <input type="radio" name="purpose" value="MOP" @checked(in_array(old('purpose'), ['MOP', 'mop'], true)) required onchange="toggleMop(this)">
                MOP
            </label>
            <label style="display:block;">
                <input type="radio" name="purpose" value="applicants" @checked(old('purpose') === 'applicants') required onchange="toggleMop(this)">
                For applicants
            </label>
        </fieldset>
        @include('superadmin.events._mop-fields')
        <label>File (optional)
            <input type="file" name="image" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,image/*" style="display:block;margin-top:6px;">
            <span style="display:block;margin-top:6px;color:#5a736e;font-size:.82rem;">JPG, PNG, WEBP, PDF, DOC, or DOCX. The file type is shown on guest, working, and non-working feeds.</span>
        </label>
        <div style="display:flex;gap:10px;">
            <button type="submit" style="background:#0e7c6b;color:#fff;border:0;border-radius:10px;padding:10px 14px;font-weight:700;">Publish event</button>
            <a href="{{ route('superadmin.events.post') }}" style="padding:10px 14px;color:#14332e;">Cancel</a>
        </div>
    </form>
</div>
<script>
function toggleMop(input) {
    const box = input.form.querySelector('[data-mop-fields]');
    if (box) box.style.display = (input.value === 'MOP' || input.value === 'mop') && input.checked ? 'block' : 'none';
}
document.querySelectorAll('input[name="purpose"]:checked').forEach(toggleMop);
</script>
</x-layouts.app>
