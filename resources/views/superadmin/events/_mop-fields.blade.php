@php
    $event = $event ?? null;
    $selectedRoles = old('mop_roles', $event->mop_roles ?? []);
@endphp
<div data-mop-fields style="display:none;grid-column:1 / -1;border:1px solid #d7e4e1;border-radius:12px;padding:12px;background:#f7fbfa;">
    <p style="margin:0 0 10px;font-weight:700;">Mode of payment</p>
    <label style="display:block;margin-bottom:10px;">Amount (PHP)
        <input type="number" name="payment_amount" min="1" step="0.01" value="{{ old('payment_amount', $event->payment_amount ?? '') }}" style="display:block;width:100%;margin-top:6px;padding:8px 10px;border:1px solid #d7e4e1;border-radius:10px;">
    </label>
    <label style="display:block;margin-bottom:10px;">Paid slots
        <input type="number" name="paid_slots" min="1" value="{{ old('paid_slots', $event->paid_slots ?? 50) }}" style="display:block;width:100%;margin-top:6px;padding:8px 10px;border:1px solid #d7e4e1;border-radius:10px;">
    </label>
    <label style="display:block;margin-bottom:10px;">Method
        <select name="payment_method" style="display:block;width:100%;margin-top:6px;padding:8px 10px;border:1px solid #d7e4e1;border-radius:10px;">
            <option value="gcash" @selected(old('payment_method', $event->payment_method ?? 'gcash') === 'gcash')>GCash</option>
            <option value="maya" @selected(old('payment_method', $event->payment_method ?? '') === 'maya')>Maya</option>
            <option value="bank" @selected(old('payment_method', $event->payment_method ?? '') === 'bank')>Bank transfer</option>
        </select>
    </label>
    <label style="display:block;margin-bottom:10px;">Account name
        <input name="payment_account_name" value="{{ old('payment_account_name', $event->payment_account_name ?? '') }}" maxlength="255" style="display:block;width:100%;margin-top:6px;padding:8px 10px;border:1px solid #d7e4e1;border-radius:10px;">
    </label>
    <label style="display:block;margin-bottom:10px;">Account / mobile number
        <input name="payment_account_number" value="{{ old('payment_account_number', $event->payment_account_number ?? '') }}" maxlength="50" style="display:block;width:100%;margin-top:6px;padding:8px 10px;border:1px solid #d7e4e1;border-radius:10px;">
    </label>
    <label style="display:block;margin-bottom:10px;">Payment QR
        @if($event?->payment_qr_url)
            <div style="margin:8px 0;">
                <img src="{{ $event->payment_qr_url }}" alt="Current payment QR" style="max-width:160px;border-radius:10px;border:1px solid #d7e4e1;">
                <label style="display:flex;align-items:center;gap:8px;margin-top:8px;font-weight:600;">
                    <input type="checkbox" name="remove_payment_qr" value="1" @checked(old('remove_payment_qr'))>
                    Remove current QR
                </label>
            </div>
        @endif
        <input type="file" name="payment_qr" accept="image/*" style="display:block;margin-top:6px;">
    </label>
    <fieldset style="border:0;padding:0;margin:0;">
        <legend style="font-size:.95rem;margin-bottom:6px;">Who can see these details</legend>
        @foreach(['guest' => 'Guest', 'non_working' => 'Non-working', 'working' => 'Working'] as $role => $label)
            <label style="display:block;margin-bottom:4px;">
                <input type="checkbox" name="mop_roles[]" value="{{ $role }}" @checked(in_array($role, (array) $selectedRoles, true))>
                {{ $label }}
            </label>
        @endforeach
    </fieldset>
</div>
