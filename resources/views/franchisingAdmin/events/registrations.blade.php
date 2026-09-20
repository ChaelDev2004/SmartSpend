@extends('layouts.franchising-admin')

@section('title', 'Event Registrations')
@section('icon', 'ticket-alt')
@section('subtitle', 'Review payment proofs and issue ticket codes')

@section('breadcrumbs')
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
        <a href="{{ route('franchisingAdmin.events.index') }}" class="text-sm font-medium text-gray-700 hover:text-green-600">Events</a>
    </li>
    <li class="inline-flex items-center">
        <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
        <a href="{{ route('franchisingAdmin.events.show', $event) }}" class="text-sm font-medium text-gray-700 hover:text-green-600">{{ Str::limit($event->title, 24) }}</a>
    </li>
    <li aria-current="page">
        <div class="flex items-center">
            <i class="fas fa-chevron-right text-gray-400 mx-2"></i>
            <span class="ml-1 text-sm font-medium text-gray-500 md:ml-2">Registrations</span>
        </div>
    </li>
@endsection

@section('header-actions')
    <a href="{{ route('franchisingAdmin.events.show', $event) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 hover:bg-gray-50 rounded-lg">
        <i class="fas fa-arrow-left mr-2"></i> Back to Event
    </a>
@endsection

@section('content')
@if(session('success'))
    <div class="mb-4 rounded-lg bg-green-50 border border-green-200 text-green-800 px-4 py-3">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="mb-4 rounded-lg bg-red-50 border border-red-200 text-red-800 px-4 py-3">
        {{ $errors->first() }}
    </div>
@endif

<div class="bg-white rounded-xl shadow-md overflow-hidden mb-6">
    <div class="px-6 py-4 border-b flex flex-wrap gap-4 justify-between items-center">
        <div>
            <h2 class="text-xl font-bold text-gray-800">{{ $event->title }}</h2>
            <p class="text-sm text-gray-500 mt-1">
                @if($event->isPaid())
                    ₱{{ number_format($event->payment_amount, 2) }} ·
                    {{ $event->occupiedPaidSlots() }} / {{ $event->paid_slots }} slots used ·
                    {{ $event->paidSlotsRemaining() }} remaining
                @else
                    Free event (no paid registration)
                @endif
            </p>
        </div>
        @if($event->payment_qr_url)
            <img src="{{ $event->payment_qr_url }}" alt="GCash QR" class="h-24 w-24 object-contain border rounded-lg bg-white">
        @endif
    </div>
</div>

<div class="bg-white rounded-xl shadow-md overflow-hidden">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Applicant</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Proof</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Amount</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Status</th>
                    <th class="px-4 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Ticket</th>
                    <th class="px-4 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($registrations as $registration)
                    <tr>
                        <td class="px-4 py-4 align-top">
                            <div class="font-semibold text-gray-900">{{ $registration->full_name }}</div>
                            <div class="text-sm text-gray-500">{{ $registration->email }}</div>
                            @if($registration->phone)
                                <div class="text-sm text-gray-500">{{ $registration->phone }}</div>
                            @endif
                            <div class="text-xs text-gray-400 mt-1">{{ $registration->created_at->format('M j, Y g:i A') }}</div>
                        </td>
                        <td class="px-4 py-4 align-top">
                            @if($registration->proof_url)
                                @php $ext = strtolower(pathinfo($registration->proof_path, PATHINFO_EXTENSION)); @endphp
                                @if(in_array($ext, ['jpg','jpeg','png','gif','webp']))
                                    <a href="{{ $registration->proof_url }}" target="_blank" rel="noopener">
                                        <img src="{{ $registration->proof_url }}" alt="Proof" class="h-16 w-16 object-cover rounded border hover:opacity-90">
                                    </a>
                                @else
                                    <a href="{{ $registration->proof_url }}" target="_blank" rel="noopener" class="text-sm text-green-700 font-semibold underline">
                                        View proof
                                    </a>
                                @endif
                            @else
                                <span class="text-gray-400 text-sm">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-4 align-top text-sm font-medium text-gray-800">
                            ₱{{ number_format($registration->amount, 2) }}
                        </td>
                        <td class="px-4 py-4 align-top">
                            @if($registration->status === 'pending')
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">Pending</span>
                            @elseif($registration->status === 'approved')
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-green-100 text-green-800">Approved</span>
                            @else
                                <span class="inline-flex px-2.5 py-1 rounded-full text-xs font-bold bg-red-100 text-red-800">Rejected</span>
                                @if($registration->reject_reason)
                                    <div class="text-xs text-red-600 mt-1">{{ $registration->reject_reason }}</div>
                                @endif
                            @endif
                        </td>
                        <td class="px-4 py-4 align-top">
                            @if($registration->ticket_code)
                                <div class="font-mono text-sm font-bold text-gray-900">{{ $registration->ticket_code }}</div>
                                @if($registration->ticket_qr_url)
                                    <img src="{{ $registration->ticket_qr_url }}" alt="Ticket QR" class="mt-2 h-16 w-16">
                                @endif
                            @else
                                <span class="text-gray-400 text-sm">—</span>
                            @endif
                        </td>
                        <td class="px-4 py-4 align-top text-right whitespace-nowrap">
                            @if($registration->isPending())
                                <form action="{{ route('franchisingAdmin.events.registrations.approve', [$event, $registration]) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center px-3 py-1.5 bg-green-600 text-white text-xs font-semibold rounded-lg hover:bg-green-700">
                                        Approve
                                    </button>
                                </form>
                                <form action="{{ route('franchisingAdmin.events.registrations.reject', [$event, $registration]) }}" method="POST" class="inline mt-2 md:mt-0 md:ml-1"
                                      onsubmit="return confirm('Reject this registration?');">
                                    @csrf
                                    <input type="hidden" name="reject_reason" value="Payment proof not accepted">
                                    <button type="submit" class="inline-flex items-center px-3 py-1.5 bg-red-600 text-white text-xs font-semibold rounded-lg hover:bg-red-700">
                                        Reject
                                    </button>
                                </form>
                            @else
                                <span class="text-xs text-gray-400">No actions</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-gray-500">No registrations yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($registrations->hasPages())
        <div class="px-4 py-3 border-t">{{ $registrations->links() }}</div>
    @endif
</div>
@endsection
