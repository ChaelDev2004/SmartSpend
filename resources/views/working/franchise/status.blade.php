@extends($layout ?? 'layouts.nonworking')

@section('title', 'Franchise Application Status')
@section('page-title', 'Franchise Application Status')
@section('page-description', 'Track the progress of your franchise applications')

@section('breadcrumb')
<span class="sep"><i class="fas fa-chevron-right" aria-hidden="true"></i></span>
<span class="current">Franchise Status</span>
@endsection

@section('content')
<style>
    /* ============ FRANCHISE STATUS (wfs-) ============ */
    .wfs-layout {
        display: grid;
        grid-template-columns: minmax(0, 1.55fr) minmax(0, 1fr);
        gap: 1.5rem;
        align-items: start;
    }

    @media (max-width: 991.98px) {
        .wfs-layout { grid-template-columns: minmax(0, 1fr); }
    }

    .wfs-stack { display: grid; gap: 1.5rem; min-width: 0; }

    .wfs-card {
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        background: var(--white);
        box-shadow: var(--shadow-xs);
        overflow: hidden;
        min-width: 0;
    }

    .wfs-card-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 1rem 1.25rem;
        border-bottom: 1px solid var(--border);
        background: var(--surface);
    }

    .wfs-card-head h3 {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.95rem;
        letter-spacing: -0.2px;
        color: var(--ink);
        margin: 0;
    }

    .wfs-card-head h3 i { color: var(--accent); font-size: 0.85rem; }

    .wfs-card-body { padding: 1.35rem 1.25rem; }
    .wfs-card-foot { padding: 1rem 1.25rem; border-top: 1px solid var(--border); background: var(--surface); }

    /* ---- Status pill ---- */
    .wfs-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        font-family: 'DM Sans', sans-serif;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.5px;
        text-transform: uppercase;
        padding: 0.35rem 0.85rem;
        border-radius: var(--radius-pill);
        background: var(--surface-2);
        color: var(--text-secondary);
    }

    .wfs-pill.wfs-pill--pending            { background: rgba(255,186,8,0.16);  color: #8a5a00; }
    .wfs-pill.wfs-pill--under_review       { background: rgba(59,130,246,0.14); color: #1e40af; }
    .wfs-pill.wfs-pill--approved           { background: rgba(0,195,163,0.16);  color: #04745f; }
    .wfs-pill.wfs-pill--rejected           { background: rgba(229,62,62,0.13);  color: #9b1c1c; }
    .wfs-pill.wfs-pill--more_info_required { background: rgba(146,149,168,0.18); color: #4a4d63; }

    /* ---- Key/value details ---- */
    .wfs-details {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(220px, 100%), 1fr));
        gap: 1rem 1.25rem;
    }

    .wfs-detail { min-width: 0; }
    .wfs-detail--full { grid-column: 1 / -1; }

    .wfs-detail dt {
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.6px;
        text-transform: uppercase;
        color: var(--text-muted);
        margin: 0 0 0.15rem;
    }

    .wfs-detail dd {
        font-size: 0.92rem;
        font-weight: 600;
        color: var(--text-primary);
        margin: 0;
        overflow-wrap: anywhere;
    }

    /* ---- Timeline ---- */
    .wfs-timeline { position: relative; padding-left: 2rem; margin: 0; }

    .wfs-timeline::before {
        content: '';
        position: absolute;
        left: 9px;
        top: 6px;
        bottom: 6px;
        width: 2px;
        background: var(--border-strong);
    }

    .wfs-timeline-item { position: relative; padding-bottom: 1.35rem; }
    .wfs-timeline-item:last-child { padding-bottom: 0; }

    .wfs-timeline-marker {
        position: absolute;
        left: -2rem;
        top: 3px;
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: var(--white);
        border: 2px solid var(--border-strong);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.6rem;
        color: var(--text-muted);
    }

    .wfs-timeline-item.completed .wfs-timeline-marker {
        background: var(--accent-3);
        border-color: var(--accent-3);
        color: var(--white);
    }

    .wfs-timeline-item h4 {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.9rem;
        letter-spacing: -0.2px;
        color: var(--ink);
        margin: 0 0 0.15rem;
    }

    .wfs-timeline-item p { font-size: 0.83rem; color: var(--text-secondary); margin: 0; }
    .wfs-timeline-item:not(.completed) h4 { color: var(--text-muted); }

    /* ---- History ---- */
    .wfs-history-item {
        display: block;
        padding: 0.9rem 1rem;
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        margin-bottom: 0.65rem;
        transition: all 0.2s var(--ease);
        min-width: 0;
    }

    .wfs-history-item:hover {
        background: var(--surface);
        border-color: var(--border-strong);
        transform: translateX(3px);
    }

    .wfs-history-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 0.6rem;
        flex-wrap: wrap;
    }

    .wfs-history-item h4 {
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.9rem;
        color: var(--ink);
        margin: 0;
        overflow-wrap: anywhere;
    }

    .wfs-history-meta { font-size: 0.78rem; color: var(--text-muted); margin: 0.1rem 0 0; }
    .wfs-history-name { font-size: 0.85rem; color: var(--text-secondary); margin: 0.4rem 0 0; overflow-wrap: anywhere; }
    .wfs-history-type { font-size: 0.78rem; color: var(--text-muted); margin: 0.1rem 0 0; text-transform: capitalize; }

    /* ---- Support ---- */
    .wfs-support-list { list-style: none; padding: 0; margin: 0 0 1.15rem; display: grid; gap: 0.55rem; }

    .wfs-support-list li {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        font-size: 0.86rem;
        color: var(--text-secondary);
        overflow-wrap: anywhere;
    }

    .wfs-support-list i { color: var(--accent); width: 16px; text-align: center; flex-shrink: 0; }

    .wfs-btn-block { width: 100%; justify-content: center; }

    .wfs-btn-danger {
        background: transparent;
        border: 1.5px solid rgba(229,62,62,0.35);
        color: #c53030;
    }

    .wfs-btn-danger:hover { background: #fff5f5; border-color: #e53e3e; color: #9b1c1c; }

    .wfs-alert-action { margin-top: 0.75rem; }

    /* ---- Empty state ---- */
    .wfs-empty {
        text-align: center;
        padding: 3rem 1.25rem;
        border: 1px dashed var(--border-strong);
        border-radius: var(--radius-lg);
        background: var(--surface);
    }

    .wfs-empty-icon {
        width: 72px;
        height: 72px;
        margin: 0 auto 1.1rem;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--white);
        border: 1px solid var(--border);
        color: var(--text-muted);
        font-size: 1.6rem;
        box-shadow: var(--shadow-xs);
    }

    .wfs-empty h3 {
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        font-size: 1.15rem;
        letter-spacing: -0.4px;
        color: var(--ink);
        margin: 0 0 0.35rem;
    }

    .wfs-empty p { font-size: 0.88rem; color: var(--text-secondary); margin: 0 auto 1.5rem; max-width: 380px; }

    @media (max-width: 575.98px) {
        .wfs-card-body { padding: 1.15rem 1rem; }
        .wfs-card-head, .wfs-card-foot { padding: 0.9rem 1rem; }
        .wfs-btn-block, .wfs-card-foot .btn { width: 100%; justify-content: center; }
    }
</style>

@if(($postedEvents ?? collect())->isEmpty())
    <div class="wfs-empty fade-in">
        <div class="wfs-empty-icon"><i class="fas fa-lock" aria-hidden="true"></i></div>
        <h3>Applications are closed</h3>
        <p>You can view this page and apply only after Super Admin posts an event.</p>
    </div>
@elseif($applications->count() > 0)
    <div class="wfs-layout fade-in">

        <!-- Main column -->
        <div class="wfs-stack">

            @include('working.franchise._posted-events')

            <!-- Latest Application Status -->
            <section class="wfs-card">
                <div class="wfs-card-head">
                    <h3><i class="fas fa-file-signature" aria-hidden="true"></i> Latest Application Status</h3>
                    <span class="wfs-pill wfs-pill--{{ $latestApplication->status }} {{ $latestApplication->getStatusBadgeClass() }}">
                        {{ ucfirst(str_replace('_', ' ', $latestApplication->status)) }}
                    </span>
                </div>

                <div class="wfs-card-body">
                    <dl class="wfs-details">
                        <div class="wfs-detail">
                            <dt>Business Name</dt>
                            <dd>{{ $latestApplication->business_name }}</dd>
                        </div>
                        <div class="wfs-detail">
                            <dt>Franchise Name</dt>
                            <dd>{{ $latestApplication->preferred_franchise_name }}</dd>
                        </div>
                        <div class="wfs-detail">
                            <dt>Submitted</dt>
                            <dd>{{ $latestApplication->created_at->format('M d, Y H:i') }}</dd>
                        </div>
                    </dl>

                    <div style="margin-top:1.25rem;">
                        @if($latestApplication->isApproved())
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle" aria-hidden="true"></i>
                                <span>
                                    <strong>Congratulations!</strong> Your franchise application has been approved.
                                    <span class="wfs-alert-action d-block">
                                        <a href="{{ route($franchiseRoutes['home']) }}" class="btn btn-primary">
                                            Back to Dashboard
                                        </a>
                                    </span>
                                </span>
                            </div>
                        @elseif($latestApplication->isRejected())
                            <div class="alert alert-danger">
                                <i class="fas fa-times-circle" aria-hidden="true"></i>
                                <span>
                                    <strong>Application Rejected</strong>
                                    @if($latestApplication->admin_notes)
                                        <span class="d-block mt-1">Reason: {{ $latestApplication->admin_notes }}</span>
                                    @endif
                                </span>
                            </div>
                        @elseif($latestApplication->status == 'more_info_required')
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                                <span>
                                    <strong>More Information Required</strong>
                                    @if($latestApplication->admin_notes)
                                        <span class="d-block mt-1">Notes: {{ $latestApplication->admin_notes }}</span>
                                    @endif
                                </span>
                            </div>
                        @else
                            <div class="alert alert-info">
                                <i class="fas fa-clock" aria-hidden="true"></i>
                                <span>
                                    <strong>Under Review</strong>
                                    <span class="d-block mt-1">Your application is being reviewed by our team. You will be notified once a decision is made.</span>
                                </span>
                            </div>
                        @endif
                    </div>

                    <!-- Status Timeline -->
                    <div style="margin-top:1.5rem;">
                        <h4 class="wfs-block-title" style="font-family:'Syne',sans-serif;font-weight:700;font-size:0.9rem;color:var(--ink);margin:0 0 1rem;">
                            Application Timeline
                        </h4>

                        <div class="wfs-timeline">
                            <div class="wfs-timeline-item {{ $latestApplication->created_at ? 'completed' : '' }}">
                                <span class="wfs-timeline-marker"><i class="fas fa-check" aria-hidden="true"></i></span>
                                <h4>Application Submitted</h4>
                                <p>{{ $latestApplication->created_at->format('M d, Y H:i') }}</p>
                            </div>

                            <div class="wfs-timeline-item {{ $latestApplication->reviewed_at ? 'completed' : '' }}">
                                <span class="wfs-timeline-marker"><i class="fas fa-check" aria-hidden="true"></i></span>
                                <h4>Under Review</h4>
                                @if($latestApplication->reviewed_at)
                                    <p>Review started: {{ $latestApplication->reviewed_at->format('M d, Y H:i') }}</p>
                                @else
                                    <p>Pending review</p>
                                @endif
                            </div>

                            <div class="wfs-timeline-item {{ $latestApplication->isApproved() || $latestApplication->isRejected() ? 'completed' : '' }}">
                                <span class="wfs-timeline-marker"><i class="fas fa-check" aria-hidden="true"></i></span>
                                <h4>Decision</h4>
                                @if($latestApplication->isApproved())
                                    <p>Approved on: {{ $latestApplication->approved_at->format('M d, Y H:i') }}</p>
                                @elseif($latestApplication->isRejected())
                                    <p>Rejected on: {{ $latestApplication->rejected_at->format('M d, Y H:i') }}</p>
                                @else
                                    <p>Awaiting decision</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                @if($latestApplication->isPending())
                <div class="wfs-card-foot">
                    <form action="{{ route($franchiseRoutes['cancel'], $latestApplication) }}" method="POST"
                          onsubmit="return confirm('Are you sure you want to cancel this application?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn wfs-btn-danger">
                            <i class="fas fa-times" aria-hidden="true"></i> Cancel Application
                        </button>
                    </form>
                </div>
                @endif
            </section>

            <!-- Application Summary -->
            <section class="wfs-card">
                <div class="wfs-card-head">
                    <h3><i class="fas fa-clipboard-list" aria-hidden="true"></i> Application Summary</h3>
                </div>
                <div class="wfs-card-body">
                    <dl class="wfs-details">
                        <div class="wfs-detail">
                            <dt>Full Name</dt>
                            <dd>{{ $latestApplication->full_name }}</dd>
                        </div>
                        <div class="wfs-detail">
                            <dt>Email</dt>
                            <dd>{{ $latestApplication->email }}</dd>
                        </div>
                        <div class="wfs-detail">
                            <dt>Phone</dt>
                            <dd>{{ $latestApplication->phone }}</dd>
                        </div>
                        <div class="wfs-detail">
                            <dt>Employment Status</dt>
                            <dd>{{ $latestApplication->getEmploymentStatusText() }}</dd>
                        </div>
                        <div class="wfs-detail">
                            <dt>Business Type</dt>
                            <dd>{{ ucfirst($latestApplication->business_type) }}</dd>
                        </div>
                        <div class="wfs-detail">
                            <dt>Franchise Type</dt>
                            <dd>{{ ucfirst($latestApplication->franchise_type) }}</dd>
                        </div>
                        <div class="wfs-detail">
                            <dt>Meeting Type</dt>
                            <dd>{{ $latestApplication->getMeetingTypeText() }}</dd>
                        </div>
                        <div class="wfs-detail">
                            <dt>Investment Capacity</dt>
                            <dd>₱{{ number_format($latestApplication->investment_capacity, 2) }}</dd>
                        </div>
                        <div class="wfs-detail wfs-detail--full">
                            <dt>Preferred Locations</dt>
                            <dd>{{ $latestApplication->preferred_locations }}</dd>
                        </div>
                    </dl>
                </div>
            </section>
        </div>

        <!-- Side column -->
        <div class="wfs-stack">

            <!-- Application History -->
            <section class="wfs-card">
                <div class="wfs-card-head">
                    <h3><i class="fas fa-clock-rotate-left" aria-hidden="true"></i> Application History</h3>
                </div>
                <div class="wfs-card-body">
                    @foreach($applications as $index => $application)
                        @if($index === 1)
                        <div id="allApplications" style="display: none;">
                        @endif

                        <article class="wfs-history-item">
                            <div class="wfs-history-top">
                                <div style="min-width:0;">
                                    <h4>{{ $application->business_name }}</h4>
                                    <p class="wfs-history-meta">{{ $application->created_at->format('M d, Y') }}</p>
                                </div>
                                <span class="wfs-pill wfs-pill--{{ $application->status }} {{ $application->getStatusBadgeClass() }}">
                                    {{ ucfirst($application->status) }}
                                </span>
                            </div>
                            <p class="wfs-history-name">{{ $application->preferred_franchise_name }}</p>
                            <p class="wfs-history-type">{{ $application->franchise_type }}</p>
                        </article>
                    @endforeach

                    @if($applications->count() > 1)
                        </div>

                        <div class="text-center mt-3">
                            <button type="button" class="btn btn-outline"
                                    onclick="document.getElementById('allApplications').style.display = 'block'">
                                View All Applications
                            </button>
                        </div>
                    @endif
                </div>
            </section>

            <!-- Contact Support -->
            <section class="wfs-card">
                <div class="wfs-card-head">
                    <h3><i class="fas fa-life-ring" aria-hidden="true"></i> Need Help?</h3>
                </div>
                <div class="wfs-card-body">
                    <p style="font-size:0.86rem;color:var(--text-secondary);margin:0 0 1rem;">
                        If you have questions about your application, contact our support team:
                    </p>
                    <ul class="wfs-support-list">
                        <li><i class="fas fa-phone" aria-hidden="true"></i> (02) 1234-5678</li>
                        <li><i class="fas fa-envelope" aria-hidden="true"></i> franchise@example.com</li>
                        <li><i class="fas fa-clock" aria-hidden="true"></i> Mon-Fri, 9AM-6PM</li>
                    </ul>
                    <a href="{{ route($franchiseRoutes['home']) }}" class="btn btn-outline wfs-btn-block">
                        <i class="fas fa-arrow-left" aria-hidden="true"></i> Back to Dashboard
                    </a>
                </div>
            </section>
        </div>
    </div>
@else
    @include('working.franchise._posted-events')
    <div class="wfs-empty fade-in">
        <div class="wfs-empty-icon"><i class="fas fa-file-alt" aria-hidden="true"></i></div>
        <h3>No Franchise Applications Found</h3>
        <p>Request to apply on a posted event. The form opens after Super Admin approves that request.</p>
        @if($canApply ?? false)
            <a href="{{ route($franchiseRoutes['apply']) }}" class="btn btn-primary">
                <i class="fas fa-plus" aria-hidden="true"></i> Apply for Franchise
            </a>
        @endif
    </div>
@endif
@endsection
