@extends($layout ?? 'layouts.nonworking')

@section('title', 'Apply for Franchise')
@section('page-title', 'Franchise Application')
@section('page-description', 'Complete all 4 steps to submit your application')

@section('breadcrumb')
<span class="sep"><i class="fas fa-chevron-right" aria-hidden="true"></i></span>
<span class="current">Franchise Application</span>
@endsection

@section('content')
<style>
    /* ============ FRANCHISE APPLY (wfa-) ============ */
    .wfa-form { min-width: 0; }

    /* ---- Stepper ---- */
    .wfa-progress { margin-bottom: 2rem; }

    .wfa-progress .progress {
        height: 6px;
        background: var(--surface-2);
        border-radius: var(--radius-pill);
        overflow: hidden;
    }

    .wfa-progress .progress-bar {
        background: linear-gradient(90deg, var(--accent) 0%, var(--accent-2) 100%);
        border-radius: var(--radius-pill);
        transition: width 0.4s var(--ease);
    }

    .wfa-steps {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.5rem;
        margin-top: 0.9rem;
    }

    .wfa-steps .step {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.4rem;
        text-align: center;
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1.3;
        color: var(--text-muted);
        transition: color 0.25s var(--ease);
        min-width: 0;
    }

    .wfa-step-num {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--surface-2);
        color: var(--text-muted);
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.8rem;
        border: 1.5px solid transparent;
        transition: all 0.25s var(--ease);
    }

    .wfa-steps .step.active { color: var(--ink); }
    .wfa-steps .step.active .wfa-step-num {
        background: var(--ink);
        color: var(--white);
        border-color: var(--ink);
    }

    .wfa-steps .step.completed { color: var(--text-secondary); }
    .wfa-steps .step.completed .wfa-step-num {
        background: rgba(0,195,163,0.15);
        color: #04745f;
        border-color: rgba(0,195,163,0.45);
        font-size: 0;
    }

    .wfa-steps .step.completed .wfa-step-num::after {
        content: '\f00c';
        font-family: 'Font Awesome 6 Free';
        font-weight: 900;
        font-size: 0.72rem;
    }

    .wfa-step-label { display: block; overflow-wrap: anywhere; }

    /* ---- Sections ---- */
    .wfa-section-head { margin-bottom: 1.4rem; }

    .wfa-eyebrow {
        display: inline-block;
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 1px;
        text-transform: uppercase;
        color: var(--accent);
        margin-bottom: 0.3rem;
    }

    .wfa-section-head h3 {
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        font-size: 1.2rem;
        letter-spacing: -0.5px;
        color: var(--ink);
        margin: 0 0 0.3rem;
    }

    .wfa-section-head p { font-size: 0.86rem; color: var(--text-secondary); margin: 0; }

    .wfa-block {
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        padding: 1.5rem;
        margin-bottom: 1.25rem;
        min-width: 0;
    }

    .wfa-block-title {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.95rem;
        letter-spacing: -0.2px;
        color: var(--ink);
        margin: 0 0 1.1rem;
    }

    .wfa-block-title i { color: var(--accent); font-size: 0.85rem; }

    /* ---- Fields ---- */
    .wfa-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(240px, 100%), 1fr));
        gap: 1.1rem;
    }

    .wfa-field { min-width: 0; display: flex; flex-direction: column; gap: 0.35rem; }
    .wfa-field--full { grid-column: 1 / -1; }

    .wfa-label {
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        color: var(--text-secondary);
        margin: 0;
    }

    .wfa-req { color: var(--accent); margin-left: 2px; }

    .wfa-form .form-control,
    .wfa-file {
        width: 100%;
        max-width: 100%;
        font-family: 'DM Sans', sans-serif;
        font-size: 0.9rem;
        color: var(--text-primary);
        background: var(--surface);
        border: 1.5px solid var(--border-strong);
        border-radius: var(--radius-sm);
        padding: 0.7rem 0.9rem;
        outline: none;
        box-shadow: none;
        transition: border-color 0.2s var(--ease), background 0.2s var(--ease), box-shadow 0.2s var(--ease);
    }

    .wfa-form textarea.form-control { resize: vertical; min-height: 84px; line-height: 1.6; }
    .wfa-file { padding: 0.55rem 0.75rem; font-size: 0.85rem; cursor: pointer; }

    .wfa-form select.form-control {
        appearance: none;
        -webkit-appearance: none;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%235a5f7a'%3E%3Cpath d='M8 11L3 6h10z'/%3E%3C/svg%3E");
        background-repeat: no-repeat;
        background-position: right 0.85rem center;
        background-size: 14px;
        padding-right: 2.25rem;
        cursor: pointer;
    }

    .wfa-form .form-control:focus,
    .wfa-file:focus {
        border-color: var(--ink);
        background-color: var(--white);
        box-shadow: 0 0 0 3px rgba(13,15,26,0.07);
    }

    .wfa-help { font-size: 0.78rem; color: var(--text-muted); }

    .wfa-error {
        display: flex;
        align-items: flex-start;
        gap: 0.35rem;
        font-size: 0.78rem;
        font-weight: 500;
        color: #c53030;
    }

    /* JS-driven invalid state */
    .wfa-form .is-invalid,
    .wfa-form .form-control[aria-invalid="true"],
    .wfa-file[aria-invalid="true"] {
        border-color: #e53e3e;
        background-color: #fff7f7;
    }

    .wfa-form .is-invalid:focus { box-shadow: 0 0 0 3px rgba(229,62,62,0.15); }

    /* ---- Notice ---- */
    .wfa-notice {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        padding: 1rem 1.15rem;
        border-radius: var(--radius-md);
        background: #eff6ff;
        border-left: 3px solid #3b82f6;
        color: #1e40af;
        font-size: 0.86rem;
        margin-top: 1.25rem;
    }

    .wfa-notice i { margin-top: 0.15rem; flex-shrink: 0; }

    /* ---- Sticky nav footer ---- */
    .wfa-nav {
        position: sticky;
        bottom: 0;
        z-index: 5;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        margin-top: 1.5rem;
        padding: 1rem 0;
        background: var(--white);
        border-top: 1px solid var(--border);
    }

    .wfa-nav--end { justify-content: flex-end; }

    .wfa-submit { background: var(--accent); color: var(--white); }
    .wfa-submit:hover { background: #e6421f; color: var(--white); }

    /* ---- Inline toast host ---- */
    .wfa-form .notification-toast {
        position: sticky;
        top: 1rem;
        z-index: 10;
        margin-bottom: 1.25rem;
    }

    .step-content { animation: wfaFade 0.35s var(--ease); }

    @keyframes wfaFade {
        from { opacity: 0; transform: translateX(14px); }
        to   { opacity: 1; transform: translateX(0); }
    }

    @media (max-width: 767.98px) {
        .wfa-steps { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 0.35rem; }
        .wfa-steps .step { font-size: 0.65rem; }
        .wfa-step-num { width: 26px; height: 26px; font-size: 0.72rem; }
    }

    @media (max-width: 575.98px) {
        .wfa-block { padding: 1.15rem; }
        .wfa-step-label { display: none; }
        .wfa-nav > * { flex: 1 1 100%; justify-content: center; }
    }
</style>

<form id="franchiseForm" class="wfa-form" method="POST" action="{{ route($franchiseRoutes['submit']) }}" enctype="multipart/form-data" novalidate>
    @csrf

    <div id="wfaAlerts"></div>

    <!-- Progress Bar -->
    <div class="form-progress wfa-progress">
        <div class="progress" style="height: 6px;">
            <div class="progress-bar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" aria-label="Application progress"></div>
        </div>
        <div class="wfa-steps">
            <span class="step active" data-step="1">
                <span class="wfa-step-num">1</span>
                <span class="wfa-step-label">Personal Details</span>
            </span>
            <span class="step" data-step="2">
                <span class="wfa-step-num">2</span>
                <span class="wfa-step-label">Business Details</span>
            </span>
            <span class="step" data-step="3">
                <span class="wfa-step-num">3</span>
                <span class="wfa-step-label">Meeting Details</span>
            </span>
            <span class="step" data-step="4">
                <span class="wfa-step-num">4</span>
                <span class="wfa-step-label">Documents</span>
            </span>
        </div>
    </div>

    <!-- Step 1: Personal Details -->
    <div class="step-content" id="step1">
        <div class="wfa-section-head">
            <span class="wfa-eyebrow">Step 1 of 4</span>
            <h3>Personal Details</h3>
            <p>Tell us who you are and how we can reach you.</p>
        </div>

        <div class="wfa-block">
            <h4 class="wfa-block-title"><i class="fas fa-user" aria-hidden="true"></i> Contact Information</h4>

            <div class="wfa-grid">
                <div class="wfa-field">
                    <label class="wfa-label" for="full_name">Full Name <span class="wfa-req" aria-hidden="true">*</span></label>
                    <input type="text" class="form-control" id="full_name" name="full_name" value="{{ old('full_name', auth()->user()->name) }}" required
                           @error('full_name') aria-invalid="true" aria-describedby="full_name_error" @enderror>
                    @error('full_name')
                        <span class="wfa-error" id="full_name_error" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}</span>
                    @enderror
                </div>

                <div class="wfa-field">
                    <label class="wfa-label" for="email">Email Address <span class="wfa-req" aria-hidden="true">*</span></label>
                    <input type="email" class="form-control" id="email" name="email" value="{{ old('email', auth()->user()->email) }}" required
                           @error('email') aria-invalid="true" aria-describedby="email_error" @enderror>
                    @error('email')
                        <span class="wfa-error" id="email_error" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}</span>
                    @enderror
                </div>

                <div class="wfa-field">
                    <label class="wfa-label" for="phone">Phone Number <span class="wfa-req" aria-hidden="true">*</span></label>
                    <input type="text" class="form-control" id="phone" name="phone" value="{{ old('phone', auth()->user()->phone) }}" required
                           @error('phone') aria-invalid="true" aria-describedby="phone_error" @enderror>
                    @error('phone')
                        <span class="wfa-error" id="phone_error" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}</span>
                    @enderror
                </div>

                <div class="wfa-field">
                    <label class="wfa-label" for="occupation">Occupation <span class="wfa-req" aria-hidden="true">*</span></label>
                    <input type="text" class="form-control" id="occupation" name="occupation" value="{{ old('occupation') }}" required
                           @error('occupation') aria-invalid="true" aria-describedby="occupation_error" @enderror>
                    @error('occupation')
                        <span class="wfa-error" id="occupation_error" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}</span>
                    @enderror
                </div>

                <div class="wfa-field wfa-field--full">
                    <label class="wfa-label" for="address">Full Address <span class="wfa-req" aria-hidden="true">*</span></label>
                    <textarea class="form-control" id="address" name="address" rows="2" required
                              @error('address') aria-invalid="true" aria-describedby="address_error" @enderror>{{ old('address') }}</textarea>
                    @error('address')
                        <span class="wfa-error" id="address_error" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}</span>
                    @enderror
                </div>
            </div>
        </div>

        <div class="wfa-block">
            <h4 class="wfa-block-title"><i class="fas fa-briefcase" aria-hidden="true"></i> Employment &amp; Capacity</h4>

            <div class="wfa-grid">
                <div class="wfa-field">
                    <label class="wfa-label" for="employment_status">Employment Status <span class="wfa-req" aria-hidden="true">*</span></label>
                    <select class="form-control" id="employment_status" name="employment_status" required
                            @error('employment_status') aria-invalid="true" aria-describedby="employment_status_error" @enderror>
                        <option value="">Select Status</option>
                        <option value="employed" {{ old('employment_status') == 'employed' ? 'selected' : '' }}>Employed</option>
                        <option value="self_employed" {{ old('employment_status') == 'self_employed' ? 'selected' : '' }}>Self Employed</option>
                        <option value="business_owner" {{ old('employment_status') == 'business_owner' ? 'selected' : '' }}>Business Owner</option>
                    </select>
                    @error('employment_status')
                        <span class="wfa-error" id="employment_status_error" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}</span>
                    @enderror
                </div>

                <div class="wfa-field">
                    <label class="wfa-label" for="investment_capacity">Investment Capacity (₱) <span class="wfa-req" aria-hidden="true">*</span></label>
                    <input type="number" class="form-control" id="investment_capacity" name="investment_capacity" value="{{ old('investment_capacity') }}" min="0" step="1000" required
                           @error('investment_capacity') aria-invalid="true" aria-describedby="investment_capacity_error" @enderror>
                    @error('investment_capacity')
                        <span class="wfa-error" id="investment_capacity_error" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}</span>
                    @enderror
                </div>
            </div>

            <!-- Employment details (shown only for employed) -->
            <div id="employmentDetails" style="display: none;">
                <div class="wfa-grid" style="margin-top:1.1rem;">
                    <div class="wfa-field">
                        <label class="wfa-label" for="current_employer">Current Employer</label>
                        <input type="text" class="form-control" id="current_employer" name="current_employer" value="{{ old('current_employer') }}">
                    </div>
                    <div class="wfa-field">
                        <label class="wfa-label" for="current_position">Current Position</label>
                        <input type="text" class="form-control" id="current_position" name="current_position" value="{{ old('current_position') }}">
                    </div>
                </div>
            </div>

            <div class="wfa-grid" style="margin-top:1.1rem;">
                <div class="wfa-field">
                    <label class="wfa-label" for="years_of_experience">Years of Relevant Experience</label>
                    <input type="number" class="form-control" id="years_of_experience" name="years_of_experience" value="{{ old('years_of_experience') }}" min="0" max="50">
                </div>
                <div class="wfa-field">
                    <label class="wfa-label" for="monthly_income">Monthly Income (₱)</label>
                    <input type="number" class="form-control" id="monthly_income" name="monthly_income" value="{{ old('monthly_income') }}" min="0" step="100">
                </div>
            </div>
        </div>

        <div class="wfa-nav wfa-nav--end">
            <button type="button" class="btn btn-primary next-step" data-next="step2">
                Next Step <i class="fas fa-arrow-right" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <!-- Step 2: Business Details -->
    <div class="step-content" id="step2" style="display: none;">
        <div class="wfa-section-head">
            <span class="wfa-eyebrow">Step 2 of 4</span>
            <h3>Business Details</h3>
            <p>Describe the franchise you want to operate and where.</p>
        </div>

        <div class="wfa-block">
            <h4 class="wfa-block-title"><i class="fas fa-store" aria-hidden="true"></i> Business Profile</h4>

            <div class="wfa-grid">
                <div class="wfa-field">
                    <label class="wfa-label" for="business_name">Business Name <span class="wfa-req" aria-hidden="true">*</span></label>
                    <input type="text" class="form-control" id="business_name" name="business_name" value="{{ old('business_name') }}" required
                           @error('business_name') aria-invalid="true" aria-describedby="business_name_error" @enderror>
                    @error('business_name')
                        <span class="wfa-error" id="business_name_error" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}</span>
                    @enderror
                </div>

                <div class="wfa-field">
                    <label class="wfa-label" for="business_type">Business Type <span class="wfa-req" aria-hidden="true">*</span></label>
                    <select class="form-control" id="business_type" name="business_type" required
                            @error('business_type') aria-invalid="true" aria-describedby="business_type_error" @enderror>
                        <option value="">Select Type</option>
                        <option value="new" {{ old('business_type') == 'new' ? 'selected' : '' }}>New Business</option>
                        <option value="existing" {{ old('business_type') == 'existing' ? 'selected' : '' }}>Existing Business</option>
                    </select>
                    @error('business_type')
                        <span class="wfa-error" id="business_type_error" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}</span>
                    @enderror
                </div>

                <div class="wfa-field wfa-field--full">
                    <label class="wfa-label" for="preferred_franchise_name">Preferred Franchise Name <span class="wfa-req" aria-hidden="true">*</span></label>
                    <input type="text" class="form-control" id="preferred_franchise_name" name="preferred_franchise_name" value="{{ old('preferred_franchise_name') }}" required
                           aria-describedby="preferred_franchise_name_help @error('preferred_franchise_name') preferred_franchise_name_error @enderror"
                           @error('preferred_franchise_name') aria-invalid="true" @enderror>
                    <span class="wfa-help" id="preferred_franchise_name_help">Enter the franchise name you want to operate</span>
                    @error('preferred_franchise_name')
                        <span class="wfa-error" id="preferred_franchise_name_error" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}</span>
                    @enderror
                </div>
            </div>
        </div>

        <div class="wfa-block">
            <h4 class="wfa-block-title"><i class="fas fa-location-dot" aria-hidden="true"></i> Locations</h4>

            <div class="wfa-grid">
                <div class="wfa-field wfa-field--full">
                    <label class="wfa-label" for="preferred_locations">Preferred Locations <span class="wfa-req" aria-hidden="true">*</span></label>
                    <textarea class="form-control" id="preferred_locations" name="preferred_locations" rows="2" required
                              aria-describedby="preferred_locations_help @error('preferred_locations') preferred_locations_error @enderror"
                              @error('preferred_locations') aria-invalid="true" @enderror>{{ old('preferred_locations') }}</textarea>
                    <span class="wfa-help" id="preferred_locations_help">List your preferred locations for the franchise (e.g., "Makati City, Taguig, or Quezon City")</span>
                    @error('preferred_locations')
                        <span class="wfa-error" id="preferred_locations_error" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}</span>
                    @enderror
                </div>

                <div class="wfa-field wfa-field--full">
                    <label class="wfa-label" for="additional_locations">Additional Location Preferences (Optional)</label>
                    <textarea class="form-control" id="additional_locations" name="additional_locations" rows="2">{{ old('additional_locations') }}</textarea>
                </div>
            </div>
        </div>

        <div class="wfa-block">
            <h4 class="wfa-block-title"><i class="fas fa-layer-group" aria-hidden="true"></i> Franchise Category</h4>

            <div class="wfa-grid">
                <div class="wfa-field">
                    <label class="wfa-label" for="franchise_type">Franchise Type <span class="wfa-req" aria-hidden="true">*</span></label>
                    <select class="form-control" id="franchise_type" name="franchise_type" required
                            @error('franchise_type') aria-invalid="true" aria-describedby="franchise_type_error" @enderror>
                        <option value="">Select Type</option>
                        <option value="food" {{ old('franchise_type') == 'food' ? 'selected' : '' }}>Food &amp; Beverage</option>
                        <option value="retail" {{ old('franchise_type') == 'retail' ? 'selected' : '' }}>Retail</option>
                        <option value="service" {{ old('franchise_type') == 'service' ? 'selected' : '' }}>Service</option>
                        <option value="education" {{ old('franchise_type') == 'education' ? 'selected' : '' }}>Education</option>
                        <option value="other" {{ old('franchise_type') == 'other' ? 'selected' : '' }}>Other</option>
                    </select>
                    @error('franchise_type')
                        <span class="wfa-error" id="franchise_type_error" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}</span>
                    @enderror
                </div>

                <div id="otherFranchiseTypeContainer" style="display: none;">
                    <div class="wfa-field">
                        <label class="wfa-label" for="other_franchise_type">Please specify <span class="wfa-req" aria-hidden="true">*</span></label>
                        <input type="text" class="form-control" id="other_franchise_type" name="other_franchise_type" value="{{ old('other_franchise_type') }}"
                               @error('other_franchise_type') aria-invalid="true" aria-describedby="other_franchise_type_error" @enderror>
                        @error('other_franchise_type')
                            <span class="wfa-error" id="other_franchise_type_error" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}</span>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="wfa-nav">
            <button type="button" class="btn btn-outline prev-step" data-prev="step1">
                <i class="fas fa-arrow-left" aria-hidden="true"></i> Previous
            </button>
            <button type="button" class="btn btn-primary next-step" data-next="step3">
                Next Step <i class="fas fa-arrow-right" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <!-- Step 3: Meeting Details -->
    <div class="step-content" id="step3" style="display: none;">
        <div class="wfa-section-head">
            <span class="wfa-eyebrow">Step 3 of 4</span>
            <h3>Meeting &amp; Schedule</h3>
            <p>Let us know how and when you would like to meet.</p>
        </div>

        <div class="wfa-block">
            <h4 class="wfa-block-title"><i class="fas fa-handshake" aria-hidden="true"></i> Meeting Preference</h4>

            <div class="wfa-grid">
                <div class="wfa-field">
                    <label class="wfa-label" for="meeting_type">Preferred Meeting Type <span class="wfa-req" aria-hidden="true">*</span></label>
                    <select class="form-control" id="meeting_type" name="meeting_type" required
                            @error('meeting_type') aria-invalid="true" aria-describedby="meeting_type_error" @enderror>
                        <option value="">Select Type</option>
                        <option value="f2f" {{ old('meeting_type') == 'f2f' ? 'selected' : '' }}>Face-to-Face Meeting</option>
                        <option value="online" {{ old('meeting_type') == 'online' ? 'selected' : '' }}>Online Meeting</option>
                    </select>
                    @error('meeting_type')
                        <span class="wfa-error" id="meeting_type_error" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}</span>
                    @enderror
                </div>

                <div class="wfa-field wfa-field--full">
                    <label class="wfa-label" for="availability_schedule">Availability Schedule <span class="wfa-req" aria-hidden="true">*</span></label>
                    <textarea class="form-control" id="availability_schedule" name="availability_schedule" rows="4" required
                              aria-describedby="availability_schedule_help @error('availability_schedule') availability_schedule_error @enderror"
                              @error('availability_schedule') aria-invalid="true" @enderror>{{ old('availability_schedule') }}</textarea>
                    <span class="wfa-help" id="availability_schedule_help">Please provide your available days and times for meetings (e.g., "Monday to Friday, 9 AM - 5 PM; Weekends by appointment")</span>
                    @error('availability_schedule')
                        <span class="wfa-error" id="availability_schedule_error" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}</span>
                    @enderror
                </div>

                <div class="wfa-field wfa-field--full">
                    <label class="wfa-label" for="additional_notes">Additional Notes (Optional)</label>
                    <textarea class="form-control" id="additional_notes" name="additional_notes" rows="3"
                              aria-describedby="additional_notes_help">{{ old('additional_notes') }}</textarea>
                    <span class="wfa-help" id="additional_notes_help">Any additional information you'd like to share</span>
                </div>
            </div>
        </div>

        <div class="wfa-nav">
            <button type="button" class="btn btn-outline prev-step" data-prev="step2">
                <i class="fas fa-arrow-left" aria-hidden="true"></i> Previous
            </button>
            <button type="button" class="btn btn-primary next-step" data-next="step4">
                Next Step <i class="fas fa-arrow-right" aria-hidden="true"></i>
            </button>
        </div>
    </div>

    <!-- Step 4: Documents -->
    <div class="step-content" id="step4" style="display: none;">
        <div class="wfa-section-head">
            <span class="wfa-eyebrow">Step 4 of 4</span>
            <h3>Required Documents</h3>
            <p>Please upload the required documents. All documents should be in PDF, Word, or image format.</p>
        </div>

        <div class="wfa-block">
            <h4 class="wfa-block-title"><i class="fas fa-file-arrow-up" aria-hidden="true"></i> Uploads</h4>

            <div class="wfa-grid">
                <div class="wfa-field">
                    <label class="wfa-label" for="id_proof">Valid ID Proof <span class="wfa-req" aria-hidden="true">*</span></label>
                    <input type="file" class="wfa-file" id="id_proof" name="id_proof" accept=".pdf,.jpg,.jpeg,.png" required
                           aria-describedby="id_proof_help @error('id_proof') id_proof_error @enderror"
                           @error('id_proof') aria-invalid="true" @enderror>
                    <span class="wfa-help" id="id_proof_help">(Passport, Driver's License, or any government-issued ID) - Max: 2MB</span>
                    @error('id_proof')
                        <span class="wfa-error" id="id_proof_error" role="alert"><i class="fas fa-circle-exclamation" aria-hidden="true"></i>{{ $message }}</span>
                    @enderror
                </div>

                <div class="wfa-field">
                    <label class="wfa-label" for="resume">Resume/CV (Optional)</label>
                    <input type="file" class="wfa-file" id="resume" name="resume" accept=".pdf,.doc,.docx" aria-describedby="resume_help">
                    <span class="wfa-help" id="resume_help">Max: 5MB</span>
                </div>

                <div class="wfa-field">
                    <label class="wfa-label" for="business_plan">Business Plan (Optional)</label>
                    <input type="file" class="wfa-file" id="business_plan" name="business_plan" accept=".pdf,.doc,.docx" aria-describedby="business_plan_help">
                    <span class="wfa-help" id="business_plan_help">Max: 5MB</span>
                </div>

                <div class="wfa-field">
                    <label class="wfa-label" for="financial_statement">Financial Statement (Optional)</label>
                    <input type="file" class="wfa-file" id="financial_statement" name="financial_statement" accept=".pdf" aria-describedby="financial_statement_help">
                    <span class="wfa-help" id="financial_statement_help">Max: 5MB</span>
                </div>
            </div>

            <div class="wfa-notice">
                <i class="fas fa-info-circle" aria-hidden="true"></i>
                <span>
                    <strong>Note:</strong> After submission, your application will be reviewed by our team.
                    You will be notified via email about the status of your application.
                </span>
            </div>
        </div>

        <div class="wfa-nav">
            <button type="button" class="btn btn-outline prev-step" data-prev="step3">
                <i class="fas fa-arrow-left" aria-hidden="true"></i> Previous
            </button>
            <button type="submit" class="btn wfa-submit">
                <i class="fas fa-paper-plane" aria-hidden="true"></i> Submit Application
            </button>
        </div>
    </div>
</form>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    let currentStep = 1;
    const totalSteps = 4;
    const progressBar = document.querySelector('.progress-bar');
    const alertHost = document.getElementById('wfaAlerts');

    // Update progress bar
    function updateProgressBar() {
        const percentage = ((currentStep - 1) / (totalSteps - 1)) * 100;
        progressBar.style.width = percentage + '%';
        progressBar.setAttribute('aria-valuenow', percentage);

        // Update step indicators
        document.querySelectorAll('.step').forEach(step => {
            const stepNum = parseInt(step.dataset.step);
            if (stepNum < currentStep) {
                step.classList.add('completed');
                step.classList.add('active');
            } else if (stepNum === currentStep) {
                step.classList.add('active');
                step.classList.remove('completed');
            } else {
                step.classList.remove('active', 'completed');
            }
        });
    }

    // Show step
    function showStep(stepNum) {
        document.querySelectorAll('.step-content').forEach(content => {
            content.style.display = 'none';
        });
        document.getElementById('step' + stepNum).style.display = 'block';
        currentStep = stepNum;
        updateProgressBar();
    }

    // Improved validation function that only validates visible required fields
    function validateStep(step) {
        const stepElement = document.getElementById('step' + step);
        // Get all required inputs, selects, textareas that are visible and not hidden
        const requiredElements = stepElement.querySelectorAll('input[required], select[required], textarea[required]');
        let isValid = true;
        let firstInvalid = null;

        requiredElements.forEach(element => {
            // Check if element is visible (not hidden and not inside a hidden container)
            const isVisible = element.offsetParent !== null &&
                             !element.closest('[style*="display: none"]') &&
                             element.type !== 'hidden';

            if (isVisible) {
                let value = element.value.trim();

                // Special handling for file inputs
                if (element.type === 'file') {
                    if (element.files.length === 0) {
                        element.classList.add('is-invalid');
                        isValid = false;
                        if (!firstInvalid) firstInvalid = element;
                    } else {
                        element.classList.remove('is-invalid');
                    }
                }
                // Special handling for number inputs with value 0
                else if (element.type === 'number' && value === '0') {
                    // 0 might be a valid value, so we'll consider it filled
                    element.classList.remove('is-invalid');
                }
                // Regular validation for other inputs
                else if (!value) {
                    element.classList.add('is-invalid');
                    isValid = false;
                    if (!firstInvalid) firstInvalid = element;
                } else {
                    element.classList.remove('is-invalid');
                }
            }
        });

        if (!isValid) {
            const errorMessage = 'Please fill in all required fields before proceeding.';
            // Use a more elegant error display instead of alert
            showNotification(errorMessage, 'danger');
            if (firstInvalid) {
                firstInvalid.focus();
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        } else {
            // Clear any existing error notifications
            clearNotifications();
        }

        return isValid;
    }

    // Helper function to show notification
    function showNotification(message, type = 'danger') {
        // Remove existing notifications
        clearNotifications();

        // Create notification element
        const notification = document.createElement('div');
        notification.className = `alert alert-${type} alert-dismissible fade show notification-toast`;
        notification.setAttribute('role', 'alert');
        notification.innerHTML = `
            <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
            <span><strong>${type === 'danger' ? 'Error!' : 'Success!'}</strong> ${message}</span>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        `;

        alertHost.insertBefore(notification, alertHost.firstChild);

        // Auto dismiss after 5 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 5000);
    }

    function clearNotifications() {
        document.querySelectorAll('.notification-toast').forEach(notification => {
            notification.remove();
        });
    }

    // Next step buttons
    document.querySelectorAll('.next-step').forEach(button => {
        button.addEventListener('click', function() {
            const nextStep = parseInt(this.dataset.next.replace('step', ''));
            if (validateStep(currentStep)) {
                showStep(nextStep);
            }
        });
    });

    // Previous step buttons
    document.querySelectorAll('.prev-step').forEach(button => {
        button.addEventListener('click', function() {
            const prevStep = parseInt(this.dataset.prev.replace('step', ''));
            showStep(prevStep);
        });
    });

    // Real-time validation removal when user starts typing
    document.querySelectorAll('input, select, textarea').forEach(element => {
        element.addEventListener('input', function() {
            this.classList.remove('is-invalid');
        });
        element.addEventListener('change', function() {
            this.classList.remove('is-invalid');
        });
    });

    // Show/hide employment details based on status
    const employmentStatus = document.getElementById('employment_status');
    const employmentDetails = document.getElementById('employmentDetails');
    const currentEmployer = document.getElementById('current_employer');
    const currentPosition = document.getElementById('current_position');

    if (employmentStatus) {
        employmentStatus.addEventListener('change', function() {
            if (this.value === 'employed') {
                employmentDetails.style.display = 'block';
                // Make fields required when visible
                currentEmployer.required = true;
                currentPosition.required = true;
            } else {
                employmentDetails.style.display = 'none';
                // Remove required when hidden
                currentEmployer.required = false;
                currentPosition.required = false;
                // Clear values
                currentEmployer.value = '';
                currentPosition.value = '';
                // Remove validation styling
                currentEmployer.classList.remove('is-invalid');
                currentPosition.classList.remove('is-invalid');
            }
        });
    }

    // Show/hide other franchise type input
    const franchiseType = document.getElementById('franchise_type');
    const otherFranchiseTypeContainer = document.getElementById('otherFranchiseTypeContainer');
    const otherFranchiseType = document.getElementById('other_franchise_type');

    if (franchiseType) {
        franchiseType.addEventListener('change', function() {
            if (this.value === 'other') {
                otherFranchiseTypeContainer.style.display = 'block';
                otherFranchiseType.required = true;
            } else {
                otherFranchiseTypeContainer.style.display = 'none';
                otherFranchiseType.required = false;
                otherFranchiseType.value = '';
                otherFranchiseType.classList.remove('is-invalid');
            }
        });
    }

    // Form submission validation
    const form = document.getElementById('franchiseForm');
    if (form) {
        const submitBtn = form.querySelector('button[type="submit"]');
        const submitBtnHtml = submitBtn ? submitBtn.innerHTML : '';

        form.addEventListener('submit', function(e) {
            // Validate all steps before submission
            let allValid = true;
            for (let step = 1; step <= 4; step++) {
                // Temporarily show each step to validate
                const stepElement = document.getElementById('step' + step);
                const originalDisplay = stepElement.style.display;
                stepElement.style.display = 'block';

                if (!validateStep(step)) {
                    allValid = false;
                    showStep(step); // Show the step with errors
                    break;
                }

                stepElement.style.display = originalDisplay;
            }

            if (!allValid) {
                e.preventDefault();
                showNotification('Please complete all required fields correctly before submitting.', 'danger');
                // Restore the submit button disabled by the layout's global loading handler
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = submitBtnHtml;
                }
            }
        });
    }

    // Initialize
    updateProgressBar();

    // Trigger change events to set initial state
    if (employmentStatus) employmentStatus.dispatchEvent(new Event('change'));
    if (franchiseType) franchiseType.dispatchEvent(new Event('change'));
});
</script>
@endpush
@endsection
