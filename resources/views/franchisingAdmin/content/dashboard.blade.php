@extends('layouts.franchising-admin')

@section('title', 'Franchising Admin Dashboard')

@section('content')
<div class="container py-4">

    {{-- Page Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold">Franchising Admin Dashboard</h2>
        <a href="{{ route('franchisingAdmin.content.index') }}" class="btn btn-primary">
            View All Contents
        </a>
    </div>

    {{-- Stats Cards --}}
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card shadow-sm border-0">
                <div class="card-body text-center">
                    <h6 class="text-muted">Total Contents</h6>
                    <h3 class="fw-bold">{{ $totalContents ?? 0 }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0">
                <div class="card-body text-center">
                    <h6 class="text-muted">Approved</h6>
                    <h3 class="fw-bold text-success">{{ $approvedContents ?? 0 }}</h3>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card shadow-sm border-0">
                <div class="card-body text-center">
                    <h6 class="text-muted">Pending</h6>
                    <h3 class="fw-bold text-warning">{{ $pendingContents ?? 0 }}</h3>
                </div>
            </div>
        </div>
    </div>

    {{-- Recent Contents --}}
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-bold">
            Recent Contents
        </div>
        <div class="card-body p-0">
            <table class="table table-striped mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Title</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($contents ?? [] as $content)
                        <tr>
                            <td>{{ $content->title }}</td>
                            <td>
                                <span class="badge
                                    @if($content->status === 'approved') bg-success
                                    @elseif($content->status === 'rejected') bg-danger
                                    @else bg-warning text-dark
                                    @endif
                                ">
                                    {{ ucfirst($content->status) }}
                                </span>
                            </td>
                            <td>{{ $content->created_at->format('M d, Y') }}</td>
                            <td class="text-end">
                                <a href="{{ route('franchisingAdmin.contents.show', $content) }}"
                                   class="btn btn-sm btn-outline-primary">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted">
                                No content found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
