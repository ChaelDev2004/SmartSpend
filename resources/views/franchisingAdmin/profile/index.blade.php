@extends('layouts.franchising-admin')

@section('title', 'My Profile')
@section('subtitle', 'View and manage your profile information')
@section('icon', 'user-circle')

@section('header-actions')
    <a href="{{ route('franchising.profile.edit') }}" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-xl text-sm font-semibold transition flex items-center gap-2">
        <i class="fas fa-edit"></i> Edit Profile
    </a>
@endsection

@section('content')
<div class="max-w-7xl mx-auto">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- Profile Sidebar --}}
        <div class="lg:col-span-1">
            <div class="card text-center">
                <div class="relative inline-block mx-auto">
                    <div class="w-32 h-32 mx-auto rounded-full overflow-hidden border-4 border-green-100">
                        @if($user->profile_image)
                            <img src="{{ Storage::url($user->profile_image) }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full bg-gradient-to-br from-green-400 to-green-600 flex items-center justify-center text-white text-4xl font-bold">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                        @endif
                    </div>
                </div>

                <h2 class="text-xl font-bold text-gray-800 mt-4">{{ $user->name }}</h2>
                <p class="text-sm text-gray-500">{{ $user->email }}</p>

                <div class="mt-4 pt-4 border-t border-gray-100">
                    <div class="flex justify-between text-sm mb-2">
                        <span class="text-gray-500">Role:</span>
                        <span class="font-semibold text-green-600">{{ ucfirst(str_replace('_', ' ', $user->role)) }}</span>
                    </div>
                    <div class="flex justify-between text-sm mb-2">
                        <span class="text-gray-500">Status:</span>
                        <span class="font-semibold">
                            @if($user->status === 'active' && $user->is_active)
                                <span class="text-green-600">Active</span>
                            @else
                                <span class="text-red-600">Inactive</span>
                            @endif
                        </span>
                    </div>
                    <div class="flex justify-between text-sm mb-2">
                        <span class="text-gray-500">Member since:</span>
                        <span class="font-semibold">{{ $user->created_at->format('M d, Y') }}</span>
                    </div>
                    @if($user->phone)
                    <div class="flex justify-between text-sm mb-2">
                        <span class="text-gray-500">Phone:</span>
                        <span class="font-semibold">{{ $user->phone }}</span>
                    </div>
                    @endif
                    @if($user->last_login_at)
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-500">Last login:</span>
                        <span class="font-semibold">{{ $user->last_login_at->diffForHumans() }}</span>
                    </div>
                    @endif
                </div>

                <div class="mt-4 pt-4 border-t border-gray-100">
                    <a href="" class="block w-full px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg text-sm font-semibold transition text-center">
                        <i class="fas fa-cog mr-2"></i> Account Settings
                    </a>
                </div>
            </div>

            {{-- Statistics Cards --}}
            <div class="card mt-6">
                <h3 class="font-bold text-gray-800 mb-4">Statistics</h3>
                <div class="space-y-3">
                    <div class="flex justify-between items-center">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-check-circle text-green-600 text-sm"></i>
                            </div>
                            <span class="text-sm text-gray-600">Content Approved</span>
                        </div>
                        <span class="font-bold text-gray-800">{{ $stats['total_content_approved'] }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-calendar-alt text-blue-600 text-sm"></i>
                            </div>
                            <span class="text-sm text-gray-600">Events Created</span>
                        </div>
                        <span class="font-bold text-gray-800">{{ $stats['total_events_created'] }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 bg-purple-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-bell text-purple-600 text-sm"></i>
                            </div>
                            <span class="text-sm text-gray-600">Notifications</span>
                        </div>
                        <span class="font-bold text-gray-800">{{ $stats['total_notifications'] }}</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <div class="flex items-center gap-2">
                            <div class="w-8 h-8 bg-yellow-100 rounded-lg flex items-center justify-center">
                                <i class="fas fa-envelope text-yellow-600 text-sm"></i>
                            </div>
                            <span class="text-sm text-gray-600">Unread</span>
                        </div>
                        <span class="font-bold text-yellow-600">{{ $stats['unread_notifications'] }}</span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Content --}}
        <div class="lg:col-span-2">
            {{-- Recent Activity --}}
            <div class="card">
                <h3 class="font-bold text-gray-800 mb-4">Recent Activity</h3>
                @if($recentActivity->count() > 0)
                    <div class="space-y-3">
                        @foreach($recentActivity as $activity)
                            <div class="flex items-start gap-3 pb-3 border-b border-gray-100 last:border-0">
                                <div class="w-10 h-10 rounded-lg bg-{{ $activity['color'] }}-100 flex items-center justify-center flex-shrink-0">
                                    <i class="fas fa-{{ $activity['icon'] }} text-{{ $activity['color'] }}-600"></i>
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm font-medium text-gray-800">{{ $activity['action'] }}: <span class="font-normal">{{ $activity['title'] }}</span></p>
                                    <p class="text-xs text-gray-500 mt-1">{{ $activity['created_at']->diffForHumans() }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-8">
                        <i class="fas fa-history text-gray-300 text-4xl mb-3"></i>
                        <p class="text-gray-500">No recent activity found</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
