@extends('layouts.student')

@section('content')
<div class="container mx-auto px-4 py-8">
    {{-- Header --}}
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-800">My Activities Dashboard</h1>
        <p class="text-gray-600 mt-2">Overview of all activities across your classes</p>
    </div>

    {{-- Statistics Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-blue-100 text-blue-600 mr-4">
                    <i class="ri-folder-line text-xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Total Activities</p>
                    <p class="text-2xl font-bold text-gray-800">{{ $totalAssignments ?? 0 }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-green-100 text-green-600 mr-4">
                    <i class="ri-checkbox-circle-line text-xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Completed</p>
                    <p class="text-2xl font-bold text-gray-800">{{ $completedAssignments ?? 0 }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-yellow-100 text-yellow-600 mr-4">
                    <i class="ri-time-line text-xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Pending</p>
                    <p class="text-2xl font-bold text-gray-800">{{ $pendingAssignments ?? 0 }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex items-center">
                <div class="p-3 rounded-full bg-red-100 text-red-600 mr-4">
                    <i class="ri-alert-line text-xl"></i>
                </div>
                <div>
                    <p class="text-sm text-gray-500">Overdue</p>
                    <p class="text-2xl font-bold text-gray-800">{{ $overdueCount ?? 0 }}</p>
                </div>
            </div>
        </div>
    </div>

    {{-- My Classes Section --}}
    <div class="mb-8">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-2xl font-bold text-gray-800">My Classes</h2>
            <span class="text-sm text-gray-500">{{ $enrolledClasses->count() ?? 0 }} classes</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($enrolledClasses ?? [] as $class)
                @php
                    $classActivities = $sortedActivities->where('class_id', $class->id);
                    $completedInClass = $classActivities->filter(function($activity) {
                        return $activity->submissions->first() && $activity->submissions->first()->is_done;
                    })->count();
                    $totalInClass = $classActivities->count();
                    $progress = $totalInClass > 0 ? ($completedInClass / $totalInClass) * 100 : 0;
                @endphp

                <a href="{{ route('student.activities.index', $class->id) }}"
                   class="bg-white rounded-lg shadow p-6 hover:shadow-lg transition-shadow">
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <h3 class="font-bold text-lg text-gray-800">{{ $class->name }}</h3>
                            <p class="text-sm text-gray-500">{{ $class->instructor->name ?? 'Unknown Instructor' }}</p>
                        </div>
                        <span class="text-xs px-2 py-1 rounded bg-blue-100 text-blue-800">
                            {{ $totalInClass }} activities
                        </span>
                    </div>

                    <div class="mb-3">
                        <div class="flex justify-between text-sm mb-1">
                            <span>Progress</span>
                            <span>{{ number_format($progress, 0) }}%</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2">
                            <div class="bg-green-600 h-2 rounded-full" style="width: {{ $progress }}%"></div>
                        </div>
                    </div>

                    <div class="text-sm text-gray-600">
                        <span class="text-green-600">{{ $completedInClass }} completed</span> •
                        <span class="text-yellow-600">{{ $totalInClass - $completedInClass }} pending</span>
                    </div>
                </a>
            @empty
                <div class="col-span-3 text-center py-12">
                    <div class="text-gray-400 mb-4">
                        <i class="ri-book-line text-6xl"></i>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">No classes yet</h3>
                    <p class="text-gray-500">You haven't joined any classes yet.</p>
                    <a href="{{ route('student.class.list') }}" class="mt-4 inline-block text-blue-600 hover:underline">
                        Browse available classes →
                    </a>
                </div>
            @endforelse
        </div>
    </div>

    {{-- All Activities Section --}}
    <div class="mb-8">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-2xl font-bold text-gray-800">All Activities</h2>
            <div class="flex space-x-2">
                <button onclick="filterActivities('all')" class="px-3 py-1 rounded bg-blue-600 text-white text-sm filter-btn">All</button>
                <button onclick="filterActivities('pending')" class="px-3 py-1 rounded bg-yellow-100 text-yellow-800 text-sm filter-btn">Pending</button>
                <button onclick="filterActivities('completed')" class="px-3 py-1 rounded bg-green-100 text-green-800 text-sm filter-btn">Completed</button>
                <button onclick="filterActivities('overdue')" class="px-3 py-1 rounded bg-red-100 text-red-800 text-sm filter-btn">Overdue</button>
            </div>
        </div>

        {{-- Overdue Activities --}}
        @if(isset($overdueActivities) && $overdueActivities->count() > 0)
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-red-700 mb-3 flex items-center">
                    <i class="ri-alert-line mr-2"></i>
                    Overdue ({{ $overdueActivities->count() }})
                </h3>
                <div class="space-y-3" id="overdue-activities">
                    @foreach($overdueActivities as $activity)
                        @include('student.activities.partials.activity-card', ['activity' => $activity])
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Upcoming Activities --}}
        @if(isset($upcomingActivities) && $upcomingActivities->count() > 0)
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-blue-700 mb-3">Upcoming ({{ $upcomingActivities->count() }})</h3>
                <div class="space-y-3" id="upcoming-activities">
                    @foreach($upcomingActivities as $activity)
                        @include('student.activities.partials.activity-card', ['activity' => $activity])
                    @endforeach
                </div>
            </div>
        @endif

        {{-- No Due Date --}}
        @if(isset($noDueDateActivities) && $noDueDateActivities->count() > 0)
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-gray-700 mb-3">No Due Date ({{ $noDueDateActivities->count() }})</h3>
                <div class="space-y-3" id="no-due-date-activities">
                    @foreach($noDueDateActivities as $activity)
                        @include('student.activities.partials.activity-card', ['activity' => $activity])
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Completed Activities --}}
        @if(isset($completedActivities) && $completedActivities->count() > 0)
            <div class="mb-6">
                <h3 class="text-lg font-semibold text-green-700 mb-3">Completed ({{ $completedActivities->count() }})</h3>
                <div class="space-y-3" id="completed-activities">
                    @foreach($completedActivities as $activity)
                        @include('student.activities.partials.activity-card', ['activity' => $activity])
                    @endforeach
                </div>
            </div>
        @endif

        @if(($totalAssignments ?? 0) == 0)
            <div class="text-center py-12 bg-white rounded-lg shadow">
                <div class="text-gray-400 mb-4">
                    <i class="ri-folder-line text-6xl"></i>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No activities yet</h3>
                <p class="text-gray-500">Your instructors haven't assigned any activities yet.</p>
            </div>
        @endif
    </div>
</div>

{{-- JavaScript for Filtering --}}
<script>
function filterActivities(filter) {
    const cards = document.querySelectorAll('.activity-card');

    cards.forEach(card => {
        const status = card.getAttribute('data-status');

        if (filter === 'all') {
            card.style.display = 'block';
        } else if (filter === 'pending') {
            card.style.display = status === 'pending' || status === 'overdue' ? 'block' : 'none';
        } else if (filter === 'completed') {
            card.style.display = status === 'completed' ? 'block' : 'none';
        } else if (filter === 'overdue') {
            card.style.display = status === 'overdue' ? 'block' : 'none';
        }
    });

    // Update button states
    document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.classList.remove('bg-blue-600', 'text-white');
        btn.classList.add('bg-gray-100', 'text-gray-800');
    });

    event.target.classList.remove('bg-gray-100', 'text-gray-800');
    event.target.classList.add('bg-blue-600', 'text-white');
}
</script>
@endsection
