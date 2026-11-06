@extends('layouts.nonworking')

@section('title', 'Events')
@section('page-title', 'Events')

@section('page-actions')
    <div class="d-flex">
        <div class="btn-group btn-group-sm me-2">
            <a href="{{ route('nonWorking.events.index') }}"
               class="btn btn-{{ !request('status') ? 'primary' : 'outline-primary' }}">
                All Events
            </a>
            <a href="{{ route('nonWorking.events.index', ['status' => 'upcoming']) }}"
               class="btn btn-{{ request('status') === 'upcoming' ? 'primary' : 'outline-primary' }}">
                Upcoming
            </a>
            <a href="{{ route('nonWorking.events.index', ['status' => 'past']) }}"
               class="btn btn-{{ request('status') === 'past' ? 'primary' : 'outline-primary' }}">
                Past
            </a>
        </div>

        <form method="GET" action="{{ route('nonWorking.events.index') }}" class="d-flex">
            <input type="text"
                   name="search"
                   class="form-control form-control-sm"
                   placeholder="Search events..."
                   value="{{ request('search') }}"
                   style="min-width: 200px;">
            <button type="submit" class="btn btn-sm btn-primary ms-2">
                <i class="fas fa-search"></i>
            </button>
        </form>
    </div>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">Events</h5>
                <small class="text-muted">
                    @if(request('status') === 'upcoming')
                        Showing upcoming events
                    @elseif(request('status') === 'past')
                        Showing past events
                    @else
                        Showing all events
                    @endif
                </small>
            </div>

            <div class="card-body">
                @if($events->count() > 0)
                    <div class="row">
                        @foreach($events as $event)
                            @php
                                $isUpcoming = $event->event_date > now();
                            @endphp

                            <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card h-100">
                                    <!-- Event Image -->
                                    @if($event->attachmentIsImage())
                                        <img src="{{ $event->image_url ?? \App\Support\FilePreview::storageUrl($event->image) }}"
                                             class="card-img-top"
                                             alt="{{ $event->title }}"
                                             style="height: 180px; object-fit: cover;">
                                    @elseif($event->attachmentExtension())
                                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center"
                                             style="height: 180px;">
                                            <span class="badge bg-primary">{{ strtoupper($event->attachmentExtension()) }}</span>
                                        </div>
                                    @else
                                        <div class="card-img-top bg-light d-flex align-items-center justify-content-center"
                                             style="height: 180px;">
                                            <i class="fas fa-calendar-alt fa-3x text-secondary"></i>
                                        </div>
                                    @endif

                                    <!-- Event Status Badge -->
                                    <div class="position-absolute top-0 end-0 m-3">
                                        @if($isUpcoming)
                                            <span class="badge bg-success">
                                                <i class="fas fa-clock me-1"></i> Upcoming
                                            </span>
                                        @else
                                            <span class="badge bg-secondary">
                                                <i class="fas fa-history me-1"></i> Past
                                            </span>
                                        @endif
                                    </div>

                                    <div class="card-body">
                                        <h5 class="card-title">{{ Str::limit($event->title, 50) }}</h5>
                                        @if($event->purposeLabel() !== '')
                                            <span class="badge {{ $event->purpose === 'applicants' ? 'bg-primary' : 'bg-dark' }} mb-2" style="text-transform:none;letter-spacing:.04em;">{{ $event->purposeLabel() }}</span>
                                        @endif

                                        <!-- Event Details -->
                                        <div class="mb-3">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="fas fa-calendar-day text-primary me-2"></i>
                                                <span>{{ $event->event_date->format('F d, Y') }}</span>
                                            </div>
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="fas fa-clock text-primary me-2"></i>
                                                <span>{{ $event->event_date->format('h:i A') }}</span>
                                            </div>
                                            @if($event->location)
                                                <div class="d-flex align-items-center mb-2">
                                                    <i class="fas fa-map-marker-alt text-primary me-2"></i>
                                                    <span>{{ Str::limit($event->location, 30) }}</span>
                                                </div>
                                            @endif
                                            <div class="d-flex align-items-center">
                                                <i class="fas fa-user text-primary me-2"></i>
                                                <span>{{ $event->creator->name ?? 'Unknown' }}</span>
                                            </div>
                                        </div>

                                        <!-- Event Description -->
                                        <p class="card-text text-muted small">
                                            {{ Str::limit($event->description, 80) }}
                                        </p>
                                    </div>

                                    <div class="card-footer bg-transparent">
                                        <a href="{{ route('nonWorking.events.show', $event->id) }}"
                                           class="btn btn-outline-primary w-100">
                                            <i class="fas fa-eye me-1"></i> View Details
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-center mt-4">
                        {{ $events->withQueryString()->links() }}
                    </div>
                @else
                    <div class="text-center py-5">
                        <i class="fas fa-calendar-times fa-4x text-muted mb-3"></i>
                        <h5>No events found</h5>
                        <p class="text-muted">
                            @if(request('search'))
                                No results found for "{{ request('search') }}"
                            @else
                                No events available at the moment.
                            @endif
                        </p>
                        <a href="{{ route('nonWorking.events.index') }}" class="btn btn-primary">
                            <i class="fas fa-redo me-1"></i> Refresh
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        // Update event status based on current time
        $('.event-status').each(function() {
            const eventDate = new Date($(this).data('date'));
            const now = new Date();
            const badge = $(this);

            if (eventDate > now) {
                badge.removeClass('bg-secondary').addClass('bg-success').text('Upcoming');
            } else {
                badge.removeClass('bg-success').addClass('bg-secondary').text('Past');
            }
        });
    });
</script>
@endsection
