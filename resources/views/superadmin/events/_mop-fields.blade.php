@php
    $event = $event ?? null;
    $selectedRoles = old('mop_roles', $event->mop_roles ?? []);
@endphp
<div data-mop-fields class="sa-form-panel" style="display:none;grid-column:1 / -1;">
    <p class="sa-form-panel-title">Mode of payment</p>
    <label>Amount (PHP)
        <input type="number" name="payment_amount" min="1" step="0.01" value="{{ old('payment_amount', $event->payment_amount ?? '') }}">
    </label>
    <label>Paid slots
        <input type="number" name="paid_slots" min="1" value="{{ old('paid_slots', $event->paid_slots ?? 50) }}">
    </label>
    <label>Method
        <select name="payment_method">
            <option value="gcash" @selected(old('payment_method', $event->payment_method ?? 'gcash') === 'gcash')>GCash</option>
            <option value="maya" @selected(old('payment_method', $event->payment_method ?? '') === 'maya')>Maya</option>
            <option value="bank" @selected(old('payment_method', $event->payment_method ?? '') === 'bank')>Bank transfer</option>
        </select>
    </label>
    <label>Account name
        <input name="payment_account_name" value="{{ old('payment_account_name', $event->payment_account_name ?? '') }}" maxlength="255">
    </label>
    <label>Account / mobile number
        <input name="payment_account_number" value="{{ old('payment_account_number', $event->payment_account_number ?? '') }}" maxlength="50">
    </label>
    <label>Payment QR
        @if($event?->payment_qr_url)
            <div class="sa-form-preview">
                <img src="{{ $event->payment_qr_url }}" alt="Current payment QR">
                <label>
                    <input type="checkbox" name="remove_payment_qr" value="1" @checked(old('remove_payment_qr'))>
                    Remove current QR
                </label>
            </div>
        @endif
        <input type="file" name="payment_qr" accept="image/*">
    </label>
    <fieldset class="sa-form-fieldset">
        <legend>Who can see these details</legend>
        @foreach(['guest' => 'Guest', 'non_working' => 'Non-working', 'working' => 'Working'] as $role => $label)
            <label>
                <input type="checkbox" name="mop_roles[]" value="{{ $role }}" @checked(in_array($role, (array) $selectedRoles, true))>
                {{ $label }}
            </label>
        @endforeach
    </fieldset>
</div>
