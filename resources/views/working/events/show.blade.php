@extends('layouts.working')

@section('title', $event->title)
@section('page-title', $event->title)
@section('page-description', 'Event Details')

@section('breadcrumb')
<span class="sep">/</span>
<a href="{{ route('working.events.index') }}">Events</a>
<span class="sep">/</span>
<span class="current">{{ Str::limit($event->title, 30) }}</span>
@endsection

@section('content')
<style>
    .wes-layout {
        display: grid;
        grid-template-columns: minmax(0, 1.9fr) minmax(0, 1fr);
        gap: 1.5rem;
        align-items: start;
    }
    @media (max-width: 991.98px) {
        .wes-layout { grid-template-columns: minmax(0, 1fr); }
    }

    .wes-panel {
        background: var(--white);
        border: 1px solid var(--border);
        border-radius: var(--radius-lg);
        overflow: hidden;
    }
    .wes-panel + .wes-panel { margin-top: 1.25rem; }
    .wes-panel-head {
        padding: 0.9rem 1.25rem;
        border-bottom: 1px solid var(--border);
        background: var(--surface);
    }
    .wes-panel-head h6 {
        margin: 0;
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.78rem;
        letter-spacing: 1px;
        text-transform: uppercase;
        color: var(--text-muted);
    }
    .wes-panel-body { padding: 1.25rem; }
    .wes-panel-body.is-tight { padding: 0.5rem; }

    .wes-media {
        height: 220px;
        background: var(--surface-2);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--text-muted);
        font-size: 2.4rem;
    }
    .wes-media img { width: 100%; max-width: 100%; height: 100%; object-fit: cover; display: block; }
    .wes-media.is-past img { filter: grayscale(1); opacity: 0.7; }

    .wes-head {
        display: flex;
        align-items: flex-start;
        gap: 1rem;
        flex-wrap: wrap;
        padding: 1.5rem 1.5rem 1.25rem;
        border-bottom: 1px solid var(--border);
    }
    .wes-date {
        flex: 0 0 auto;
        width: 68px;
        padding: 0.6rem 0.25rem;
        border-radius: var(--radius-md);
        background: var(--ink);
        color: var(--white);
        text-align: center;
        line-height: 1;
    }
    .wes-date.is-past { background: var(--text-muted); }
    .wes-date .wes-day {
        display: block;
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        font-size: 1.7rem;
        letter-spacing: -0.5px;
    }
    .wes-date .wes-mon {
        display: block;
        margin-top: 4px;
        font-size: 0.66rem;
        font-weight: 700;
        letter-spacing: 1px;
        text-transform: uppercase;
        opacity: 0.85;
    }
    .wes-head-text { flex: 1 1 180px; min-width: 0; }
    .wes-title {
        margin: 0 0 0.5rem;
        font-family: 'Syne', sans-serif;
        font-weight: 800;
        font-size: 1.35rem;
        line-height: 1.25;
        letter-spacing: -0.6px;
        color: var(--ink);
        overflow-wrap: anywhere;
    }

    .wes-pills { display: flex; flex-wrap: wrap; gap: 0.35rem; }
    .wes-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        max-width: 100%;
        padding: 0.22rem 0.65rem;
        border-radius: var(--radius-pill);
        background: var(--surface-2);
        color: var(--text-secondary);
        font-size: 0.72rem;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .wes-pill.is-live  { background: rgba(0,195,163,0.13); color: #017a67; }
    .wes-pill.is-soon  { background: rgba(255,186,8,0.18); color: #855700; }
    .wes-pill.is-quiet { background: var(--surface-2);     color: var(--text-muted); }

    .wes-section { padding: 1.5rem; }
    .wes-section + .wes-section { border-top: 1px solid var(--border); }
    .wes-section h5 {
        margin: 0 0 0.85rem;
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 1rem;
        letter-spacing: -0.3px;
        color: var(--ink);
    }
    .wes-prose {
        font-size: 0.92rem;
        line-height: 1.75;
        color: var(--text-secondary);
        max-width: 68ch;
        overflow-wrap: anywhere;
    }

    .wes-facts {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(220px, 100%), 1fr));
        gap: 1rem;
    }
    .wes-fact {
        padding: 0.9rem 1rem;
        border: 1px solid var(--border);
        border-radius: var(--radius-md);
        background: var(--surface);
        min-width: 0;
    }
    .wes-fact h6 {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        margin: 0 0 0.3rem;
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.6px;
        text-transform: uppercase;
        color: var(--text-muted);
    }
    .wes-fact p {
        margin: 0;
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--text-primary);
        overflow-wrap: anywhere;
    }

    .wes-foot {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 1.1rem 1.5rem;
        border-top: 1px solid var(--border);
        background: var(--surface);
    }

    .wes-register-note { margin: 0.65rem 0 0; font-size: 0.78rem; color: var(--text-muted); }
    .wes-block-btn { width: 100%; justify-content: center; }

    .wes-list { display: flex; flex-direction: column; }
    .wes-list-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        padding: 0.6rem 0;
        font-size: 0.85rem;
        color: var(--text-secondary);
        min-width: 0;
    }
    .wes-list-row + .wes-list-row { border-top: 1px dashed var(--border); }
    .wes-list-row strong {
        font-weight: 600;
        color: var(--text-primary);
        text-align: right;
        overflow-wrap: anywhere;
    }

    .wes-related {
        display: block;
        padding: 0.8rem;
        border-radius: var(--radius-md);
        text-decoration: none;
        transition: background 0.2s var(--ease);
    }
    .wes-related:hover { background: var(--surface); }
    .wes-related + .wes-related { border-top: 1px solid var(--border); }
    .wes-related-top {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 0.6rem;
    }
    .wes-related-top h6 {
        margin: 0;
        font-family: 'Syne', sans-serif;
        font-weight: 700;
        font-size: 0.88rem;
        color: var(--ink);
        overflow-wrap: anywhere;
    }
    .wes-related-top small { flex-shrink: 0; font-size: 0.72rem; color: var(--text-muted); font-weight: 600; }
    .wes-related p { margin: 0.25rem 0 0.35rem; font-size: 0.8rem; color: var(--text-secondary); overflow-wrap: anywhere; }
    .wes-related .wes-related-loc { display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.74rem; color: var(--text-muted); }

    @media (max-width: 575.98px) {
        .wes-head, .wes-section, .wes-foot { padding: 1.1rem; }
        .wes-media { height: 170px; }
        .wes-foot .btn, .wes-foot form, .wes-foot form .btn { width: 100%; justify-content: center; }
    }
</style>

@php
    $isRegistered = false;
    if (auth()->check() && $event->attendees) {
        $isRegistered = $event->attendees->contains('id', auth()->id());
    }
    $isUpcoming = $event->event_date >= now();
    $isApproved = $event->status == 'approved';
    $paidRegistration = $paidRegistration ?? null;
    $isApplicantsEvent = $event->isForApplicants();
    $applyRequest = $applyRequest ?? null;
    $franchiseRoutes = $franchiseRoutes ?? null;
@endphp

<div class="wes-layout">
    <!-- Main Content -->
    <div>
        <div class="wes-panel">
            <div class="wes-media {{ $isUpcoming ? '' : 'is-past' }}">
                @if($event->attachmentIsImage())
                <img src="{{ $event->image_url ?? \App\Support\FilePreview::storageUrl($event->image) }}" alt="Cover image for {{ $event->title }}">
                @elseif($event->attachmentExtension())
                <span style="font-size:.95rem;font-weight:800;letter-spacing:.04em;">{{ strtoupper($event->attachmentExtension()) }}</span>
                @else
                <i class="fas fa-calendar-alt" aria-hidden="true"></i>
                @endif
            </div>

            <div class="wes-head">
                <time class="wes-date {{ $isUpcoming ? '' : 'is-past' }}"
                      datetime="{{ $event->event_date->format('Y-m-d\TH:i') }}">
                    <span class="wes-day">{{ $event->event_date->format('d') }}</span>
                    <span class="wes-mon">{{ $event->event_date->format('M') }}</span>
                </time>

                <div class="wes-head-text">
                    <h1 class="wes-title">{{ $event->title }}</h1>
                    <div class="wes-pills">
                        <span class="wes-pill {{ $isApproved ? 'is-live' : 'is-quiet' }}">
                            {{ ucfirst($event->status) }}
                        </span>
                        @if($isUpcoming)
                        <span class="wes-pill is-soon">Upcoming</span>
                        @else
                        <span class="wes-pill is-quiet">Past Event</span>
                        @endif
                        <span class="wes-pill">
                            <i class="fas fa-clock" aria-hidden="true"></i>{{ $event->event_date->format('h:i A') }}
                        </span>
                        <span class="wes-pill">
                            <i class="fas fa-map-marker-alt" aria-hidden="true"></i>{{ $event->location ?? 'Online Event' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Description -->
            <div class="wes-section">
                <h5>Description</h5>
                <div class="wes-prose">
                    {!! nl2br(e($event->description)) !!}
                </div>
            </div>

            <div class="wes-section">
                <h5>Engagement</h5>
                <x-event-engagement :event="$event" />
            </div>

            @include('partials.event-payment-info', ['event' => $event])

            @if($event->showsPaymentTo(auth()->user()) && $isUpcoming && $isApproved && $event->paidSlotsRemaining() > 0 && empty($paidRegistration))
                @include('partials.event-apply-form', [
                    'event' => $event,
                    'applyRoute' => route('working.events.apply', $event),
                ])
            @endif

            @if(!empty($paidRegistration))
                <div class="wes-section">
                    @if($paidRegistration->isApproved())
                        @include('partials.event-ticket-card', [
                            'registration' => $paidRegistration,
                            'ticketUrl' => route('working.events.my-ticket', $event),
                        ])
                    @elseif($paidRegistration->isPending())
                        <div class="alert alert-warning">Your payment proof is pending admin review.</div>
                    @else
                        <div class="alert alert-danger">
                            Previous registration was rejected.
                            @if($paidRegistration->reject_reason) {{ $paidRegistration->reject_reason }} @endif
                            You may re-submit below if slots remain.
                        </div>
                        @if($event->paidSlotsRemaining() > 0)
                            @include('partials.event-apply-form', [
                                'event' => $event,
                                'applyRoute' => route('working.events.apply', $event),
                            ])
                        @endif
                    @endif
                </div>
            @endif

            <!-- Details -->
            <div class="wes-section">
                <h5>Details</h5>
                <div class="wes-facts">
                    <div class="wes-fact">
                        <h6><i class="fas fa-map-marker-alt" aria-hidden="true"></i> Location</h6>
                        <p>{{ $event->location ?? 'Online Event' }}</p>
                    </div>
                    <div class="wes-fact">
                        <h6><i class="fas fa-user" aria-hidden="true"></i> Organizer</h6>
                        <p>{{ $event->creator->name ?? 'Unknown' }}</p>
                    </div>
                    <div class="wes-fact">
                        <h6><i class="fas fa-calendar" aria-hidden="true"></i> Created</h6>
                        <p>
                            <time datetime="{{ $event->created_at->format('Y-m-d') }}">
                                {{ $event->created_at->format('F d, Y') }}
                            </time>
                        </p>
                    </div>
                    <div class="wes-fact">
                        <h6><i class="fas fa-clock" aria-hidden="true"></i> Time</h6>
                        <p>{{ $event->event_date->format('h:i A') }}</p>
                    </div>
                </div>
            </div>

            <div class="wes-foot">
                <a href="{{ route('working.events.index') }}" class="btn btn-outline">
                    <i class="fas fa-arrow-left" aria-hidden="true"></i> Back to Events
                </a>

                @if($isApplicantsEvent && $isUpcoming && $isApproved && $franchiseRoutes)
                    @if($applyRequest?->status === 'approved')
                        <a href="{{ route($franchiseRoutes['apply']) }}" class="btn btn-primary">
                            <i class="fas fa-file-signature" aria-hidden="true"></i> Open application
                        </a>
                    @elseif($applyRequest?->status === 'pending')
                        <span class="btn btn-outline" style="pointer-events:none;">Waiting for Super Admin</span>
                    @else
                        <form action="{{ route($franchiseRoutes['request'], $event) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-store" aria-hidden="true"></i> Request to apply
                            </button>
                        </form>
                    @endif
                @elseif($isUpcoming && !$isRegistered && $isApproved && !$event->isPaid())
                <form action="{{ route('working.events.register', $event->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-ticket-alt" aria-hidden="true"></i> Register Now
                    </button>
                </form>
                @endif
            </div>
        </div>
    </div>

    <!-- Side rail -->
    <div>
        <!-- Registration Section -->
        @if($isUpcoming && $isApproved)
        <div class="wes-panel" id="register">
            <div class="wes-panel-head"><h6>{{ $isApplicantsEvent ? 'Franchise apply' : 'Registration' }}</h6></div>
            <div class="wes-panel-body">
                @if($isApplicantsEvent && $franchiseRoutes)
                    @if($applyRequest?->status === 'approved')
                        <div class="alert alert-success">
                            <i class="fas fa-check-circle" aria-hidden="true"></i>
                            <span>Your apply request was approved.</span>
                        </div>
                        <a href="{{ route($franchiseRoutes['apply']) }}" class="btn btn-primary wes-block-btn">
                            <i class="fas fa-file-signature" aria-hidden="true"></i> Submit franchise application
                        </a>
                    @elseif($applyRequest?->status === 'pending')
                        <div class="alert alert-warning">
                            Your request is waiting for Super Admin review.
                        </div>
                        <a href="{{ route($franchiseRoutes['status']) }}" class="btn btn-outline wes-block-btn">
                            View franchise status
                        </a>
                    @elseif($applyRequest?->status === 'rejected')
                        <div class="alert alert-danger">
                            Your previous request was rejected. You can request again.
                        </div>
                        <form action="{{ route($franchiseRoutes['request'], $event) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-primary wes-block-btn">
                                <i class="fas fa-store" aria-hidden="true"></i> Request to apply again
                            </button>
                        </form>
                    @else
                        <form action="{{ route($franchiseRoutes['request'], $event) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-primary wes-block-btn">
                                <i class="fas fa-store" aria-hidden="true"></i> Request to apply
                            </button>
                        </form>
                        <p class="wes-register-note">
                            Super Admin must approve this request before you can submit the franchise application.
                        </p>
                    @endif
                @elseif($event->showsPaymentTo(auth()->user()))
                    @if(!empty($paidRegistration) && $paidRegistration->isApproved())
                        @include('partials.event-ticket-card', [
                            'registration' => $paidRegistration,
                            'ticketUrl' => route('working.events.my-ticket', $event),
                        ])
                    @elseif(!empty($paidRegistration) && $paidRegistration->isPending())
                        <div class="alert alert-warning">Payment proof pending review.</div>
                    @else
                        <p class="wes-register-note">Scan the GCash QR and submit your payment proof on this page.</p>
                    @endif
                @elseif($isRegistered)
                <div class="alert alert-success">
                    <i class="fas fa-check-circle" aria-hidden="true"></i>
                    <span>You are registered for this event!</span>
                </div>

                <a href="{{ route('working.events.my-events') }}" class="btn btn-outline wes-block-btn">
                    <i class="fas fa-calendar-check" aria-hidden="true"></i> View My Registrations
                </a>
                @else
                <form action="{{ route('working.events.register', $event->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-primary wes-block-btn">
                        <i class="fas fa-ticket-alt" aria-hidden="true"></i> Register for Event
                    </button>
                    <p class="wes-register-note">
                        Click to register for this event. You'll receive confirmation immediately.
                    </p>
                </form>
                @endif
            </div>
        </div>
        @endif

        <!-- Event Statistics -->
        <div class="wes-panel">
            <div class="wes-panel-head"><h6>Event Information</h6></div>
            <div class="wes-panel-body">
                <div class="wes-list">
                    <div class="wes-list-row">
                        <span>Date</span>
                        <strong>
                            <time datetime="{{ $event->event_date->format('Y-m-d') }}">
                                {{ $event->event_date->format('M d, Y') }}
                            </time>
                        </strong>
                    </div>
                    <div class="wes-list-row">
                        <span>Time</span>
                        <strong>{{ $event->event_date->format('h:i A') }}</strong>
                    </div>
                    <div class="wes-list-row">
                        <span>Status</span>
                        <span class="wes-pill {{ $isApproved ? 'is-live' : 'is-quiet' }}">
                            {{ ucfirst($event->status) }}
                        </span>
                    </div>
                    <div class="wes-list-row">
                        <span>Location</span>
                        <strong>{{ $event->location ?? 'Online' }}</strong>
                    </div>
                    <div class="wes-list-row">
                        <span>Organizer</span>
                        <strong>{{ $event->creator->name ?? 'Unknown' }}</strong>
                    </div>
                </div>

                @if($isUpcoming)
                <div class="mt-3">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle" aria-hidden="true"></i>
                        <span>
                            @if($event->event_date->isToday())
                                Event is today!
                            @else
                                Event in {{ $event->event_date->diffForHumans() }}
                            @endif
                        </span>
                    </div>
                </div>
                @endif
            </div>
        </div>

        <!-- Related Events -->
        @php
            $relatedEvents = \App\Models\Event::where('status', 'approved')
                ->where('id', '!=', $event->id)
                ->where('event_date', '>=', now())
                ->latest()
                ->take(3)
                ->get();
        @endphp

        @if($relatedEvents->count() > 0)
        <div class="wes-panel">
            <div class="wes-panel-head"><h6>Other Events</h6></div>
            <div class="wes-panel-body is-tight">
                @foreach($relatedEvents as $related)
                <a href="{{ route('working.events.show', $related->id) }}" class="wes-related">
                    <div class="wes-related-top">
                        <h6>{{ Str::limit($related->title, 30) }}</h6>
                        <small>
                            <time datetime="{{ $related->event_date->format('Y-m-d') }}">
                                {{ $related->event_date->format('M d') }}
                            </time>
                        </small>
                    </div>
                    <p>{{ Str::limit($related->description, 50) }}</p>
                    <span class="wes-related-loc">
                        <i class="fas fa-map-marker-alt" aria-hidden="true"></i>{{ Str::limit($related->location, 20) }}
                    </span>
                </a>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
