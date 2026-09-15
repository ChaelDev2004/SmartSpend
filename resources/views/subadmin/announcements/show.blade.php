{{-- resources/views/subadmin/announcements/show.blade.php --}}
@extends('layouts.sub-admin')

@section('title', 'Announcement Details')

@section('content')
<div class="container-fluid px-4">
    <h1 class="mt-4">Announcement Details</h1>
    <ol class="breadcrumb mb-4">
        <li class="breadcrumb-item"><a href="{{ route('subadmin.dashboard') }}">Dashboard</a></li>
        <li class="breadcrumb-item"><a href="{{ route('subadmin.announcements.index') }}">Announcements</a></li>
        <li class="breadcrumb-item active">Details</li>
    </ol>

    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <i class="fas fa-bullhorn me-1"></i>
                        Announcement Details
                    </div>
                    <div class="btn-group">
                        <a href="{{ route('subadmin.announcements.edit', $announcement) }}" class="btn btn-sm btn-primary">
                            <i class="fas fa-edit me-1"></i> Edit
                        </a>
                        <form action="{{ route('subadmin.announcements.toggle', $announcement) }}" method="POST" class="d-inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-sm btn-{{ $announcement->is_active ? 'warning' : 'success' }}">
                                <i class="fas fa-power-off me-1"></i>
                                {{ $announcement->is_active ? 'Deactivate' : 'Activate' }}
                            </button>
                        </form>
                        <form action="{{ route('subadmin.announcements.toggle-pin', $announcement) }}" method="POST" class="d-inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-sm btn-{{ $announcement->is_pinned ? 'secondary' : 'warning' }}">
                                <i class="fas fa-thumbtack me-1"></i>
                                {{ $announcement->is_pinned ? 'Unpin' : 'Pin' }}
                            </button>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-12">
                            <h2 class="mb-3">{{ $announcement->title }}</h2>

                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <span class="badge bg-{{ $announcement->type }}">
                                    {{ ucfirst($announcement->type) }}
                                </span>
                                <span class="badge bg-secondary">
                                    {{ str_replace('_', ' ', ucfirst($announcement->target_audience)) }}
                                </span>
                                @if($announcement->is_active)
                                    <span class="badge bg-success">Active</span>
                                @else
                                    <span class="badge bg-danger">Inactive</span>
                                @endif
                                @if($announcement->is_pinned)
                                    <span class="badge bg-warning"><i class="fas fa-thumbtack"></i> Pinned</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="row mb-4">
                        <div class="col-md-12">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <strong>Content</strong>
                                </div>
                                <div class="card-body">
                                    {!! nl2br(e($announcement->content)) !!}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <strong>Timing Information</strong>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm">
                                        <tr>
                                            <th width="40%">Start Date:</th>
                                            <td>
                                                @if($announcement->start_date)
                                                    {{ \Carbon\Carbon::parse($announcement->start_date)->format('M d, Y h:i A') }}
                                                @else
                                                    <span class="text-muted">Not Set</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>End Date:</th>
                                            <td>
                                                @if($announcement->end_date)
                                                    {{ \Carbon\Carbon::parse($announcement->end_date)->format('M d, Y h:i A') }}
                                                @else
                                                    <span class="text-muted">Not Set</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <th>Created At:</th>
                                            <td>{{ $announcement->created_at->format('M d, Y h:i A') }}</td>
                                        </tr>
                                        <tr>
                                            <th>Last Updated:</th>
                                            <td>{{ $announcement->updated_at->format('M d, Y h:i A') }}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header bg-light">
                                    <strong>Author Information</strong>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm">
                                        <tr>
                                            <th width="40%">Created By:</th>
                                            <td>{{ $announcement->creator->name ?? 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Email:</th>
                                            <td>{{ $announcement->creator->email ?? 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <th>Role:</th>
                                            <td>
                                                @if($announcement->creator)
                                                    <span class="badge bg-info">
                                                        {{ str_replace('_', ' ', ucfirst($announcement->creator->role)) }}
                                                    </span>
                                                @else
                                                    N/A
                                                @endif
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row mt-4">
                        <div class="col-md-12">
                            <div class="d-flex justify-content-between">
                                <a href="{{ route('subadmin.announcements.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left me-1"></i> Back to List
                                </a>

                                <form action="{{ route('subadmin.announcements.delete', $announcement) }}"
                                      method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger"
                                            onclick="return confirm('Are you sure you want to delete this announcement?')">
                                        <i class="fas fa-trash me-1"></i> Delete Announcement
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
