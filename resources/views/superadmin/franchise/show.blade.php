<x-layouts.app>
<style>
    /* Theme tokens must live on .sa-biz-modal too — modals are outside .sa-biz. */
    .sa-biz,
    .sa-biz-modal {
        --surface: #ffffff;
        --surface-2: #f4faf8;
        --border: #d7e4e1;
        --text: #102018;
        --muted: #5a736e;
        --accent: #0e7c6b;
        --accent-soft: #e7f6f2;
        --warn: #b7791f;
        --warn-soft: #fdf6e7;
        --success: #1f9d6c;
        --success-soft: #eaf7f1;
        --danger: #b42318;
        --danger-soft: #fdecea;
        --shadow: 0 10px 30px rgba(16, 32, 24, .06);
        color: var(--text);
    }
    html.dark-mode .sa-biz,
    html.dark-mode .sa-biz-modal,
    [data-theme="dark"] .sa-biz,
    [data-theme="dark"] .sa-biz-modal {
        --surface: #14201c;
        --surface-2: #1a2924;
        --border: #2a3d36;
        --text: #e8f2ee;
        --muted: #9bb0a8;
        --accent: #3db89f;
        --accent-soft: rgba(61, 184, 159, .14);
        --warn: #e0a84e;
        --warn-soft: rgba(224, 168, 78, .14);
        --success: #3ecf8e;
        --success-soft: rgba(62, 207, 142, .14);
        --danger: #f07167;
        --danger-soft: rgba(240, 113, 103, .14);
        --shadow: 0 12px 32px rgba(0, 0, 0, .28);
    }
    .sa-biz {
        max-width: 1100px;
        margin: 0 auto;
        padding: 28px 20px 64px;
    }
    .sa-biz *,
    .sa-biz-modal * { box-sizing: border-box; }
    .sa-biz-top { display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: flex-start; margin-bottom: 18px; }
    .sa-biz-top h1 { margin: 0 0 6px; font-size: clamp(1.35rem, 2.4vw, 1.8rem); letter-spacing: -.02em; }
    .sa-biz-top p { margin: 0; color: var(--muted); }
    .sa-biz-alert {
        background: var(--success-soft); border: 1px solid var(--border); border-radius: 14px;
        padding: 12px 14px; margin-bottom: 16px; font-weight: 600;
    }
    .sa-biz-alert.error { background: var(--danger-soft); color: var(--danger); }
    .sa-biz-badge {
        display: inline-block; padding: 4px 10px; border-radius: 999px;
        font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em;
    }
    .sa-biz-badge.pending { background: var(--warn-soft); color: var(--warn); }
    .sa-biz-badge.under_review, .sa-biz-badge.more_info_required { background: var(--accent-soft); color: var(--accent); }
    .sa-biz-badge.approved { background: var(--success-soft); color: var(--success); }
    .sa-biz-badge.rejected { background: var(--danger-soft); color: var(--danger); }
    .sa-biz-grid { display: grid; gap: 16px; }
    @media (min-width: 900px) { .sa-biz-grid { grid-template-columns: 1.6fr .9fr; align-items: start; } }
    .sa-biz-card {
        background: var(--surface); border: 1px solid var(--border); border-radius: 18px;
        box-shadow: var(--shadow); padding: 18px; margin-bottom: 14px;
    }
    .sa-biz-card h2 { margin: 0 0 14px; font-size: 1rem; }
    .sa-biz-rows { display: grid; gap: 12px; }
    @media (min-width: 640px) { .sa-biz-rows.two { grid-template-columns: 1fr 1fr; } }
    .sa-biz-field label { display: block; font-size: .75rem; color: var(--muted); margin-bottom: 4px; text-transform: uppercase; letter-spacing: .04em; }
    .sa-biz-field p { margin: 0; font-weight: 600; line-height: 1.4; word-break: break-word; }
    .sa-biz-btn {
        display: inline-flex; align-items: center; justify-content: center; width: 100%;
        padding: 10px 14px; border-radius: 12px; border: 0; margin-bottom: 8px;
        background: var(--accent); color: #fff; font-weight: 700; text-decoration: none; font-size: .9rem; cursor: pointer;
    }
    .sa-biz-btn.ghost { background: transparent; border: 1px solid var(--border); color: var(--text); }
    .sa-biz-btn.danger { background: var(--danger); color: #fff; }
    .sa-biz-btn.warn { background: var(--warn); color: #fff; }
    .sa-biz-link { color: var(--accent); font-weight: 700; text-decoration: none; }
    .sa-biz-modal {
        display: none; position: fixed; inset: 0; z-index: 1200; background: rgba(8, 16, 14, .45);
        align-items: center; justify-content: center; padding: 20px;
    }
    .sa-biz-modal.open { display: flex; }
    .sa-biz-modal-card {
        width: min(480px, 100%); background: var(--surface); border-radius: 18px;
        border: 1px solid var(--border); padding: 18px; box-shadow: var(--shadow);
        color: var(--text);
    }
    .sa-biz-modal-card h3 { margin: 0 0 8px; color: var(--text); }
    .sa-biz-modal-card label { display: block; font-size: .8rem; font-weight: 600; color: var(--text); margin-bottom: 6px; }
    .sa-biz-modal-card p { margin: 0 0 12px; color: var(--muted); font-size: .92rem; }
    .sa-biz-modal-card textarea {
        width: 100%; min-height: 110px; border: 1px solid var(--border); border-radius: 12px;
        padding: 10px 12px; background: var(--surface-2); color: var(--text); margin-bottom: 12px;
        resize: vertical;
    }
    .sa-biz-modal-actions {
        display: flex; flex-wrap: wrap; gap: 8px; justify-content: flex-end; align-items: center;
    }
    .sa-biz-modal-actions .sa-biz-btn {
        width: auto; min-width: 96px; margin: 0; flex: 0 0 auto;
    }
</style>

@php
    $canDecide = in_array($application->status, ['pending', 'under_review', 'more_info_required'], true);
    $documentTypes = $documentTypes ?? ['id_proof', 'resume', 'business_plan', 'financial_statement'];
    $documents = $documents ?? ($application->documents ?? []);
    $applicantRole = $application->user?->role;
@endphp

<div class="sa-biz">
    <div class="sa-biz-top">
        <div>
            <h1>{{ $application->business_name ?: 'Franchise application' }}</h1>
            <p>
                Application #{{ $application->id }}
                · <span class="sa-biz-badge {{ $application->status }}">{{ str_replace('_', ' ', $application->status) }}</span>
                · Applicant role: <strong>{{ $applicantRole ? ucwords(str_replace('_', ' ', $applicantRole)) : '—' }}</strong>
            </p>
        </div>
        <a class="sa-biz-btn ghost" style="width:auto;" href="{{ route('superadmin.franchise.applications') }}">Back to list</a>
    </div>

    @if(session('success'))
        <div class="sa-biz-alert">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="sa-biz-alert error">{{ session('error') }}</div>
    @endif

    <div class="sa-biz-grid">
        <div>
            <section class="sa-biz-card">
                <h2>Personal information</h2>
                <div class="sa-biz-rows two">
                    <div class="sa-biz-field"><label>Full name</label><p>{{ $application->full_name ?: '—' }}</p></div>
                    <div class="sa-biz-field"><label>Email</label><p>{{ $application->email ?: '—' }}</p></div>
                    <div class="sa-biz-field"><label>Phone</label><p>{{ $application->phone ?: '—' }}</p></div>
                    <div class="sa-biz-field"><label>Occupation</label><p>{{ $application->occupation ?: '—' }}</p></div>
                    <div class="sa-biz-field" style="grid-column:1 / -1;"><label>Address</label><p>{{ $application->address ?: '—' }}</p></div>
                </div>
            </section>

            <section class="sa-biz-card">
                <h2>Employment & finances</h2>
                <div class="sa-biz-rows two">
                    <div class="sa-biz-field"><label>Employment status</label><p>{{ $application->employment_status ? ucwords(str_replace('_', ' ', $application->employment_status)) : '—' }}</p></div>
                    <div class="sa-biz-field"><label>Current employer</label><p>{{ $application->current_employer ?: '—' }}</p></div>
                    <div class="sa-biz-field"><label>Current position</label><p>{{ $application->current_position ?: '—' }}</p></div>
                    <div class="sa-biz-field"><label>Years of experience</label><p>{{ $application->years_of_experience ?? '—' }}</p></div>
                    <div class="sa-biz-field"><label>Monthly income</label><p>{{ $application->monthly_income !== null ? '₱' . number_format((float) $application->monthly_income, 2) : '—' }}</p></div>
                    <div class="sa-biz-field"><label>Investment capacity</label><p>{{ $application->investment_capacity !== null ? '₱' . number_format((float) $application->investment_capacity, 2) : '—' }}</p></div>
                </div>
            </section>

            <section class="sa-biz-card">
                <h2>Business details</h2>
                <div class="sa-biz-rows two">
                    <div class="sa-biz-field"><label>Business name</label><p>{{ $application->business_name ?: '—' }}</p></div>
                    <div class="sa-biz-field"><label>Business type</label><p>{{ $application->business_type ? ucfirst($application->business_type) : '—' }}</p></div>
                    <div class="sa-biz-field"><label>Preferred franchise name</label><p>{{ $application->preferred_franchise_name ?: '—' }}</p></div>
                    <div class="sa-biz-field"><label>Franchise type</label><p>{{ $application->franchise_type ?: '—' }}{{ $application->other_franchise_type ? ' (' . $application->other_franchise_type . ')' : '' }}</p></div>
                    <div class="sa-biz-field" style="grid-column:1 / -1;"><label>Preferred locations</label><p>{{ $application->preferred_locations ?: '—' }}</p></div>
                    <div class="sa-biz-field" style="grid-column:1 / -1;"><label>Additional locations</label><p>{{ $application->additional_locations ?: '—' }}</p></div>
                </div>
            </section>

            <section class="sa-biz-card">
                <h2>Meeting preferences</h2>
                <div class="sa-biz-rows two">
                    <div class="sa-biz-field"><label>Meeting type</label><p>{{ $application->meeting_type ? strtoupper($application->meeting_type) : '—' }}</p></div>
                    <div class="sa-biz-field"><label>Availability</label><p>{{ $application->availability_schedule ?: '—' }}</p></div>
                    <div class="sa-biz-field" style="grid-column:1 / -1;"><label>Additional notes</label><p>{{ $application->additional_notes ?: '—' }}</p></div>
                </div>
            </section>

            <section class="sa-biz-card">
                <h2>Proofs &amp; documents</h2>
                <div class="sa-biz-rows two">
                    @foreach($documentTypes as $type)
                        @php
                            $path = $documents[$type] ?? null;
                            $label = match ($type) {
                                'id_proof' => 'ID proof',
                                'resume' => 'Resume',
                                'business_plan' => 'Business plan',
                                'financial_statement' => 'Financial statement',
                                default => str_replace('_', ' ', $type),
                            };
                        @endphp
                        <div class="sa-biz-field" style="border:1px solid var(--border);border-radius:12px;padding:12px;">
                            <label>{{ $label }}</label>
                            @if($path)
                                <p style="margin-bottom:8px;">{{ basename($path) }}</p>
                                <p style="display:flex;flex-wrap:wrap;gap:10px;">
                                    <a class="sa-biz-link" target="_blank" href="{{ route('superadmin.franchise.view-document', [$application, $type]) }}">View</a>
                                    <a class="sa-biz-link" href="{{ route('superadmin.franchise.download-document', [$application, $type]) }}">Download</a>
                                </p>
                            @else
                                <p style="color:var(--muted);font-weight:500;">Not uploaded</p>
                            @endif
                        </div>
                    @endforeach
                    @foreach($documents as $type => $path)
                        @if($path && ! in_array($type, $documentTypes, true))
                            <div class="sa-biz-field" style="border:1px solid var(--border);border-radius:12px;padding:12px;">
                                <label>{{ str_replace('_', ' ', $type) }}</label>
                                <p style="margin-bottom:8px;">{{ basename($path) }}</p>
                                <p style="display:flex;flex-wrap:wrap;gap:10px;">
                                    <a class="sa-biz-link" target="_blank" href="{{ route('superadmin.franchise.view-document', [$application, $type]) }}">View</a>
                                    <a class="sa-biz-link" href="{{ route('superadmin.franchise.download-document', [$application, $type]) }}">Download</a>
                                </p>
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>
        </div>

        <aside>
            <section class="sa-biz-card">
                <h2>Actions</h2>
                @if($application->status === 'pending')
                    <form method="POST" action="{{ route('superadmin.franchise.start-review', $application) }}">
                        @csrf
                        <button type="submit" class="sa-biz-btn ghost">Start review</button>
                    </form>
                @endif

                @if($canDecide)
                    <button type="button" class="sa-biz-btn" data-sa-open="approveModal">Approve &amp; activate business</button>
                    <button type="button" class="sa-biz-btn danger" data-sa-open="rejectModal">Reject</button>
                    <button type="button" class="sa-biz-btn warn" data-sa-open="moreInfoModal">Request more info</button>
                @endif

                @if($application->status === 'approved' && ! $application->isProvisioned())
                    <form method="POST" action="{{ route('superadmin.franchise.activate', $application) }}">
                        @csrf
                        <button type="submit" class="sa-biz-btn">Activate business account</button>
                    </form>
                @endif

                @if($application->isProvisioned())
                    <p style="margin:0;color:var(--muted);font-size:.9rem;">
                        Business active on <strong>{{ $application->businessUser?->email ?? $application->user?->email }}</strong>.
                        MOP posting is unlocked for this login.
                    </p>
                @endif
            </section>

            <section class="sa-biz-card">
                <h2>Applicant account</h2>
                <div class="sa-biz-rows">
                    <div class="sa-biz-field"><label>Member name</label><p>{{ $application->user?->name ?: '—' }}</p></div>
                    <div class="sa-biz-field"><label>Member email</label><p>{{ $application->user?->email ?: '—' }}</p></div>
                    <div class="sa-biz-field"><label>Account role</label><p>{{ $applicantRole ? ucwords(str_replace('_', ' ', $applicantRole)) : '—' }}</p></div>
                    <div class="sa-biz-field"><label>Phone (account)</label><p>{{ $application->user?->phone ?: ($application->user?->profile?->phone ?? '—') }}</p></div>
                    <div class="sa-biz-field"><label>Submitted</label><p>{{ optional($application->created_at)->format('M j, Y g:i A') ?: '—' }}</p></div>
                    <div class="sa-biz-field"><label>Proof files</label><p>{{ collect($documents)->filter()->count() }} uploaded</p></div>
                    @if($application->admin_notes)
                        <div class="sa-biz-field"><label>Admin notes</label><p>{{ $application->admin_notes }}</p></div>
                    @endif
                    @if($application->reviewer)
                        <div class="sa-biz-field"><label>Reviewed by</label><p>{{ $application->reviewer->name }} · {{ optional($application->reviewed_at)->format('M j, Y g:i A') }}</p></div>
                    @endif
                </div>
            </section>

            @if($userApplications->isNotEmpty())
            <section class="sa-biz-card">
                <h2>Other applications</h2>
                @foreach($userApplications as $related)
                    <p style="margin:0 0 8px;">
                        <a class="sa-biz-link" href="{{ route('superadmin.franchise.show', $related) }}">{{ $related->business_name ?: 'Application #'.$related->id }}</a>
                        <span style="color:var(--muted);font-size:.85rem;"> · {{ str_replace('_', ' ', $related->status) }}</span>
                    </p>
                @endforeach
            </section>
            @endif
        </aside>
    </div>
</div>

@if($canDecide)
<div class="sa-biz-modal" id="approveModal" role="dialog" aria-modal="true">
    <div class="sa-biz-modal-card">
        <form method="POST" action="{{ route('superadmin.franchise.approve', $application) }}">
            @csrf
            <h3>Approve &amp; activate business</h3>
            <p>This converts the applicant’s current account to <strong>business</strong> (same login) and unlocks MOP + event posting.</p>
            <label for="approveNotes">Admin notes (optional)</label>
            <textarea id="approveNotes" name="admin_notes" placeholder="Notes for the applicant..."></textarea>
            <div class="sa-biz-modal-actions">
                <button type="button" class="sa-biz-btn ghost" data-sa-close>Cancel</button>
                <button type="submit" class="sa-biz-btn">Approve</button>
            </div>
        </form>
    </div>
</div>

<div class="sa-biz-modal" id="rejectModal" role="dialog" aria-modal="true">
    <div class="sa-biz-modal-card">
        <form method="POST" action="{{ route('superadmin.franchise.reject', $application) }}">
            @csrf
            <h3>Reject application</h3>
            <p>Tell the applicant why this application was rejected.</p>
            <label for="rejectNotes">Reason <span style="color:var(--danger)">*</span></label>
            <textarea id="rejectNotes" name="admin_notes" required placeholder="Reason for rejection..."></textarea>
            <div class="sa-biz-modal-actions">
                <button type="button" class="sa-biz-btn ghost" data-sa-close>Cancel</button>
                <button type="submit" class="sa-biz-btn danger">Reject</button>
            </div>
        </form>
    </div>
</div>

<div class="sa-biz-modal" id="moreInfoModal" role="dialog" aria-modal="true">
    <div class="sa-biz-modal-card">
        <form method="POST" action="{{ route('superadmin.franchise.request-more-info', $application) }}">
            @csrf
            <h3>Request more information</h3>
            <p>Specify what the applicant still needs to provide.</p>
            <label for="moreInfoNotes">Information needed <span style="color:var(--danger)">*</span></label>
            <textarea id="moreInfoNotes" name="admin_notes" required placeholder="Additional documents or details needed..."></textarea>
            <div class="sa-biz-modal-actions">
                <button type="button" class="sa-biz-btn ghost" data-sa-close>Cancel</button>
                <button type="submit" class="sa-biz-btn warn">Send request</button>
            </div>
        </form>
    </div>
</div>
@endif

<script>
document.querySelectorAll('[data-sa-open]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const modal = document.getElementById(btn.getAttribute('data-sa-open'));
        if (modal) modal.classList.add('open');
    });
});
document.querySelectorAll('[data-sa-close]').forEach((btn) => {
    btn.addEventListener('click', () => {
        btn.closest('.sa-biz-modal')?.classList.remove('open');
    });
});
document.querySelectorAll('.sa-biz-modal').forEach((modal) => {
    modal.addEventListener('click', (event) => {
        if (event.target === modal) modal.classList.remove('open');
    });
});
</script>
</x-layouts.app>
