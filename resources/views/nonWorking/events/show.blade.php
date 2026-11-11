@extends('layouts.nonworking')

@section('title', $event->title)
@section('page-title', 'Event Details')

@section('page-actions')
    <a href="{{ route('nonWorking.events.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Back to Events
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card">
            <!-- Event Header -->
            <div class="card-header bg-primary text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0">{{ $event->title }}</h4>
                        @php
                            $isUpcoming = $event->event_date > now();
                        @endphp
                        <span class="badge bg-{{ $isUpcoming ? 'success' : 'secondary' }} mt-2">
                            @if($isUpcoming)
                                <i class="fas fa-clock me-1"></i> Upcoming Event
                            @else
                                <i class="fas fa-history me-1"></i> Past Event
                            @endif
                        </span>
                    </div>
                    <div class="text-end text-white-50">
                        <div class="fw-bold">{{ $event->event_date->format('F d, Y') }}</div>
                        <div>{{ $event->event_date->format('h:i A') }}</div>
                    </div>
                </div>
            </div>

            <!-- Event Image -->
            @if($event->attachmentIsImage())
                <img src="{{ $event->image_url ?? \App\Support\FilePreview::storageUrl($event->image) }}"
                     class="card-img-top"
                     alt="{{ $event->title }}"
                     style="max-height: 400px; object-fit: cover;">
            @elseif($event->attachmentExtension())
                <div class="px-3 py-3">
                    <span class="badge bg-primary">{{ strtoupper($event->attachmentExtension()) }}</span>
                </div>
            @endif

            <div class="card-body">
                <!-- Event Details -->
                <div class="row mb-4">
                    @if($event->location)
                        <div class="col-md-6 mb-3">
                            <h6 class="text-muted mb-2">
                                <i class="fas fa-map-marker-alt me-1"></i> Location
                            </h6>
                            <div class="p-3 bg-light rounded">
                                <strong>{{ $event->location }}</strong>
                            </div>
                        </div>
                    @endif

                    <div class="col-md-6 mb-3">
                        <h6 class="text-muted mb-2">
                            <i class="fas fa-calendar-alt me-1"></i> Date & Time
                        </h6>
                        <div class="p-3 bg-light rounded">
                            <div class="fw-bold">{{ $event->event_date->format('F d, Y') }}</div>
                            <div class="text-muted">{{ $event->event_date->format('h:i A') }}</div>
                        </div>
                    </div>
                </div>

                <!-- Event Description -->
                <div class="mb-4">
                    <h5 class="text-muted mb-3">Description</h5>
                    <div class="p-3 bg-light rounded">
                        {!! nl2br(e($event->description)) !!}
                    </div>
                </div>

                <div class="mb-4">
                    <h5 class="text-muted mb-3">Engagement</h5>
                    <x-event-engagement :event="$event" />
                </div>

                @include('partials.event-payment-info', ['event' => $event])

                @php
                    $paidRegistration = $paidRegistration ?? null;
                    $applyRequest = $applyRequest ?? null;
                    $franchiseRequestRoute = $franchiseRequestRoute ?? null;
                    $franchiseStatusRoute = $franchiseStatusRoute ?? null;
                    $franchiseApplyRoute = $franchiseApplyRoute ?? null;
                @endphp

                @guest
                    <div class="mb-4">
                        <h5 class="text-muted mb-3">Registration</h5>
                        <div class="alert alert-info mb-3">Please login first to register for this event.</div>
                        <a href="{{ route('login') }}" class="btn btn-primary">Login to register</a>
                    </div>
                @else
                    @if($event->isForApplicants() && $franchiseRequestRoute)
                        <div class="mb-4">
                            <h5 class="text-muted mb-3">Franchise apply</h5>
                            @if($applyRequest?->status === 'approved')
                                <div class="alert alert-success">Your apply request was approved.</div>
                                <a href="{{ route($franchiseApplyRoute) }}" class="btn btn-primary">Submit franchise application</a>
                            @elseif($applyRequest?->status === 'pending')
                                <div class="alert alert-warning">Your request is waiting for Super Admin review.</div>
                                <a href="{{ route($franchiseStatusRoute) }}" class="btn btn-outline-secondary">View franchise status</a>
                            @else
                                <form method="POST" action="{{ route($franchiseRequestRoute, $event) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-primary">Request to apply</button>
                                </form>
                                <p class="text-muted small mt-2 mb-0">Super Admin must approve this before you can submit the franchise application.</p>
                            @endif
                        </div>
                    @elseif($event->showsPaymentTo(auth()->user()))
                        <div class="mb-4">
                            <h5 class="text-muted mb-3">Avail this event</h5>
                            @if($paidRegistration && $paidRegistration->isApproved())
                                @include('partials.event-ticket-card', [
                                    'registration' => $paidRegistration,
                                    'ticketUrl' => route('nonWorking.events.my-ticket', $event),
                                ])
                            @elseif($paidRegistration && $paidRegistration->isPending())
                                <div class="alert alert-warning">Your payment proof is pending admin review.</div>
                            @elseif($event->paidSlotsRemaining() > 0)
                                @if($paidRegistration && $paidRegistration->status === 'rejected')
                                    <div class="alert alert-danger mb-3">
                                        Previous registration was rejected.
                                        @if($paidRegistration->reject_reason) {{ $paidRegistration->reject_reason }} @endif
                                        You may re-submit below.
                                    </div>
                                @endif
                                @include('partials.event-apply-form', [
                                    'event' => $event,
                                    'applyRoute' => route('nonWorking.events.apply', $event),
                                ])
                            @endif
                        </div>
                    @endif
                @endguest

                <hr>

                <!-- Event Metadata -->
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted mb-3">Posted by</h6>
                        <div class="d-flex align-items-center">
                            @if($event->creator && $event->creator->profile_image)
                                <img src="{{ asset('storage/' . $event->creator->profile_image) }}"
                                     alt="{{ $event->creator->name }}"
                                     class="rounded-circle me-3"
                                     style="width:40px;height:40px;object-fit:cover;">
                            @else
                                <div class="bg-primary bg-opacity-10 rounded-circle p-2 me-3">
                                    <i class="fas fa-user text-primary"></i>
                                </div>
                            @endif
                            <div>
                                <strong>
                                    @if($event->creator)
                                        <a href="{{ route('nonWorking.members.show', $event->creator) }}">{{ $event->creator->name }}</a>
                                    @else
                                        Unknown
                                    @endif
                                </strong>
                                <div class="text-muted small">
                                    Created: {{ $event->created_at->format('F d, Y') }}
                                </div>
                                @if(optional(optional($event->creator)->profile)->bio)
                                    <div class="text-muted small">{{ Str::limit($event->creator->profile->bio, 100) }}</div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <h6 class="text-muted mb-3">Approval Details</h6>
                        <div class="d-flex align-items-center">
                            <div class="bg-success bg-opacity-10 rounded-circle p-2 me-3">
                                <i class="fas fa-user-check text-success"></i>
                            </div>
                            <div>
                                <strong>{{ $event->approver->name ?? 'N/A' }}</strong>
                                <div class="text-muted small">
                                    Approved: {{ $event->approved_at ? $event->approved_at->format('F d, Y') : 'N/A' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-footer">
                <div class="d-flex justify-content-between">
                    <a href="{{ route('nonWorking.events.index') }}" class="btn btn-outline-primary">
                        <i class="fas fa-arrow-left me-1"></i> Back to Events
                    </a>
                    @if($isUpcoming)
                        <span class="text-success">
                            <i class="fas fa-info-circle me-1"></i>
                            This event is scheduled for {{ $event->event_date->diffForHumans() }}
                        </span>
                    @else
                        <span class="text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            This event ended {{ $event->event_date->diffForHumans() }}
                        </span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
