@extends('layouts.guest')

@section('title', $event->title)

@section('content')
<a href="{{ route('guest.events.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-gray-500 hover:text-emerald-700 mb-6">
    <i class="fas fa-arrow-left"></i> All events
</a>

<article class="rounded-2xl border border-gray-100 bg-white shadow-sm overflow-hidden">
    <div class="px-6 sm:px-8 pt-7 pb-5 bg-gradient-to-br from-emerald-50 via-white to-teal-50 border-b border-gray-100">
        <div class="flex flex-wrap gap-2 mb-3">
            <span class="rounded-full bg-emerald-100 text-emerald-700 text-xs font-bold px-3 py-1">Approved</span>
            <span class="rounded-full bg-white text-gray-600 text-xs font-semibold px-3 py-1 ring-1 ring-gray-200">
                {{ optional($event->event_date)->format('M j, Y · g:i A') }}
            </span>
        </div>
        <h1 class="text-3xl font-extrabold tracking-tight text-gray-900">{{ $event->title }}</h1>
        <p class="text-sm text-gray-500 mt-2">
            <i class="fas fa-map-marker-alt mr-1"></i>{{ $event->location ?? 'Online' }}
        </p>
        <div class="mt-3 flex items-center gap-3">
            @if($event->creator && $event->creator->profile_image)
                <img src="{{ asset('storage/' . $event->creator->profile_image) }}"
                     alt="{{ $event->creator->name }}"
                     class="w-10 h-10 rounded-full object-cover">
            @endif
            <div>
                <p class="text-sm font-semibold text-gray-800 m-0">Hosted by {{ $event->creator->name ?? 'Organizer' }}</p>
                @if(optional(optional($event->creator)->profile)->bio)
                    <p class="text-xs text-gray-500 m-0">{{ Str::limit($event->creator->profile->bio, 100) }}</p>
                @endif
            </div>
        </div>
    </div>

    <div class="px-6 sm:px-8 py-6 space-y-8">
        @php
            $eventPreview = \App\Support\FilePreview::items(array_filter([
                \App\Support\FilePreview::fromStorage($event->image ?? null, basename((string) ($event->image ?? 'event-image')), null, $event->image_url),
            ]));
        @endphp
        @if(count($eventPreview))
            <section>
                <x-content-viewer :files="$eventPreview" heading="Event media" />
            </section>
        @endif

        <section>
            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-3">About</h2>
            <div class="prose prose-sm max-w-none text-gray-700 leading-relaxed whitespace-pre-wrap">{{ $event->description }}</div>
        </section>

        <section>
            <h2 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-3">Engagement</h2>
            <x-event-engagement :event="$event" />
        </section>

        @include('partials.event-payment-info', ['event' => $event])

        @php
            $paidRegistration = $paidRegistration ?? null;
            $applyRequest = $applyRequest ?? null;
            $franchiseRequestRoute = $franchiseRequestRoute ?? null;
            $franchiseStatusRoute = $franchiseStatusRoute ?? null;
            $franchiseApplyRoute = $franchiseApplyRoute ?? null;
        @endphp

        @guest
            <section>
                <h2 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-3">Registration</h2>
                <div class="rounded-xl bg-slate-50 border border-slate-200 px-4 py-4 text-sm text-slate-700">
                    <p class="m-0 mb-3">Please login first to register for this event.</p>
                    <a href="{{ route('login') }}" class="inline-flex items-center rounded-xl bg-emerald-700 text-white px-4 py-2.5 text-sm font-semibold">
                        Login to register
                    </a>
                </div>
            </section>
        @else
            @if($event->isForApplicants() && $franchiseRequestRoute)
                <section>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-3">Franchise apply</h2>
                    @if($applyRequest?->status === 'approved')
                        <div class="rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm mb-3">
                            Your apply request was approved.
                        </div>
                        <a href="{{ route($franchiseApplyRoute) }}" class="inline-flex items-center rounded-xl bg-emerald-700 text-white px-4 py-2.5 text-sm font-semibold">
                            Submit franchise application
                        </a>
                    @elseif($applyRequest?->status === 'pending')
                        <div class="rounded-xl bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 text-sm mb-3">
                            Your request is waiting for Super Admin review.
                        </div>
                        <a href="{{ route($franchiseStatusRoute) }}" class="inline-flex items-center rounded-xl border border-gray-200 px-4 py-2.5 text-sm font-semibold text-gray-700">
                            View franchise status
                        </a>
                    @else
                        <form method="POST" action="{{ route($franchiseRequestRoute, $event) }}">
                            @csrf
                            <button type="submit" class="inline-flex items-center rounded-xl bg-emerald-700 text-white px-4 py-2.5 text-sm font-semibold">
                                Request to apply
                            </button>
                        </form>
                        <p class="mt-2 text-sm text-gray-500">Super Admin must approve this before you can submit the franchise application.</p>
                    @endif
                </section>
            @elseif($event->showsPaymentTo(auth()->user()))
                <section>
                    <h2 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-3">Avail this event</h2>
                    @if($paidRegistration && $paidRegistration->isApproved())
                        @include('partials.event-ticket-card', [
                            'registration' => $paidRegistration,
                            'ticketUrl' => route('guest.events.my-ticket', $event),
                        ])
                    @elseif($paidRegistration && $paidRegistration->isPending())
                        <div class="rounded-xl bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 text-sm">
                            Your payment proof is pending admin review.
                        </div>
                    @elseif($event->paidSlotsRemaining() > 0)
                        @if($paidRegistration && $paidRegistration->status === 'rejected')
                            <div class="rounded-xl bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm mb-3">
                                Previous registration was rejected.
                                @if($paidRegistration->reject_reason) {{ $paidRegistration->reject_reason }} @endif
                                You may re-submit below.
                            </div>
                        @endif
                        @include('partials.event-apply-form', [
                            'event' => $event,
                            'applyRoute' => route('guest.events.apply', $event),
                        ])
                    @endif
                </section>
            @endif
        @endguest
    </div>
</article>
@endsection
