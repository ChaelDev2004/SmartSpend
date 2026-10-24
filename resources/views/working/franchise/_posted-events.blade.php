<section class="wfs-card" style="margin-bottom:1.5rem;">
    <div class="wfs-card-head">
        <h3><i class="fas fa-calendar-check" aria-hidden="true"></i> Posted events</h3>
    </div>
    <div class="wfs-card-body">
        <p style="margin:0 0 1rem;color:var(--text-secondary);font-size:0.88rem;">
            Request to apply on a posted event. The franchise application opens only after Super Admin approves that request.
        </p>
        <ul style="margin:0;padding:0;list-style:none;display:grid;gap:0.85rem;">
            @foreach($postedEvents as $postedEvent)
                @php $applyRequest = ($applyRequests ?? collect())->get($postedEvent->id); @endphp
                <li style="display:flex;flex-wrap:wrap;gap:0.75rem;justify-content:space-between;align-items:center;">
                    <div>
                        <strong>{{ $postedEvent->title }}</strong>
                        @if($postedEvent->event_date)
                            <span> · {{ $postedEvent->event_date->format('M d, Y') }}</span>
                        @endif
                        @if($postedEvent->location)
                            <span> · {{ $postedEvent->location }}</span>
                        @endif
                        @if($applyRequest)
                            <div style="font-size:0.82rem;margin-top:0.2rem;">Request: {{ ucfirst($applyRequest->status) }}</div>
                        @endif
                    </div>
                    @if($applyRequest?->status === 'approved' && ($canApply ?? false))
                        <a href="{{ route($franchiseRoutes['apply']) }}" class="btn btn-primary">Apply</a>
                    @elseif($applyRequest?->status === 'approved')
                        <span>Approved</span>
                    @elseif($applyRequest?->status === 'pending')
                        <span>Waiting for Super Admin</span>
                    @else
                        <form method="POST" action="{{ route($franchiseRoutes['request'], $postedEvent) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary">Request to apply</button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</section>
