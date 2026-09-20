@php
    $user = auth()->user();
    $defaultName = old('full_name', $user->name ?? '');
    $defaultEmail = old('email', $user->email ?? '');
    $defaultPhone = old('phone', $user->phone ?? '');
@endphp

<form action="{{ $applyRoute }}" method="POST" enctype="multipart/form-data" class="event-apply-form" style="margin-top:1rem;">
    @csrf

    @if($errors->any())
        <div style="margin-bottom:0.75rem;padding:0.75rem;border-radius:0.5rem;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:0.875rem;">
            {{ $errors->first() }}
        </div>
    @endif

    <div style="display:grid;gap:0.75rem;">
        <div>
            <label for="full_name" style="display:block;font-size:0.8rem;font-weight:600;margin-bottom:0.25rem;">Full name *</label>
            <input type="text" id="full_name" name="full_name" value="{{ $defaultName }}" required
                   style="width:100%;padding:0.5rem 0.75rem;border:1px solid #d1d5db;border-radius:0.5rem;">
        </div>
        <div>
            <label for="email" style="display:block;font-size:0.8rem;font-weight:600;margin-bottom:0.25rem;">Email *</label>
            <input type="email" id="email" name="email" value="{{ $defaultEmail }}" required
                   style="width:100%;padding:0.5rem 0.75rem;border:1px solid #d1d5db;border-radius:0.5rem;">
        </div>
        <div>
            <label for="phone" style="display:block;font-size:0.8rem;font-weight:600;margin-bottom:0.25rem;">Phone</label>
            <input type="text" id="phone" name="phone" value="{{ $defaultPhone }}"
                   style="width:100%;padding:0.5rem 0.75rem;border:1px solid #d1d5db;border-radius:0.5rem;"
                   placeholder="09XXXXXXXXX">
        </div>
        <div>
            <label for="proof" style="display:block;font-size:0.8rem;font-weight:600;margin-bottom:0.25rem;">Proof of payment *</label>
            <input type="file" id="proof" name="proof" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf" required
                   style="width:100%;padding:0.5rem 0;font-size:0.875rem;">
            <div style="font-size:0.75rem;color:#6b7280;margin-top:0.25rem;">JPG, PNG, or PDF. Max 2MB. Upload your GCash receipt/screenshot.</div>
            @error('proof')
                <div style="color:#b91c1c;font-size:0.75rem;margin-top:0.25rem;">{{ $message }}</div>
            @enderror
        </div>
        <button type="submit"
                style="margin-top:0.25rem;padding:0.65rem 1rem;background:#059669;color:#fff;border:none;border-radius:0.5rem;font-weight:700;cursor:pointer;">
            Submit registration &amp; proof
        </button>
    </div>
</form>
