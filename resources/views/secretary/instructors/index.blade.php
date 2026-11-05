@extends('layouts.secretary')

@section('title', 'Instructors')
@section('heading', 'Instructors')
@section('subheading', 'Accounts, classes, and activities')

@section('content')
@include('secretary.partials.ui')

@if (session('success'))
    <div class="sec-alert">{{ session('success') }}</div>
@endif

<div class="sec-split">
    <section class="sec-panel" aria-labelledby="create-instructor">
        <h2 id="create-instructor">New instructor account</h2>
        <form method="POST" action="{{ route('secretary.instructors.store') }}" class="sec-form">
            @csrf
            <div class="sec-field">
                <label for="name">Name</label>
                <input id="name" name="name" value="{{ old('name') }}" required>
                @error('name') <span class="sec-error">{{ $message }}</span> @enderror
            </div>
            <div class="sec-field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required>
                @error('email') <span class="sec-error">{{ $message }}</span> @enderror
            </div>
            <div class="sec-field">
                <label for="phone">Phone</label>
                <input id="phone" name="phone" value="{{ old('phone') }}">
                @error('phone') <span class="sec-error">{{ $message }}</span> @enderror
            </div>
            <button type="submit">Create account</button>
        </form>
    </section>

    <section class="sec-panel">
        <form method="GET" action="{{ route('secretary.instructors.index') }}" class="sec-row">
            <div class="sec-field" style="flex:1; min-width: 180px;">
                <label for="search">Search</label>
                <input id="search" name="search" value="{{ $search }}" placeholder="Name or email">
            </div>
            <button type="submit">Search</button>
        </form>
    </section>
</div>

<section class="sec-panel" style="overflow:auto;">
    <table class="sec-table">
        <thead>
            <tr>
                <th scope="col">Instructor</th>
                <th scope="col">Classes</th>
                <th scope="col">Today</th>
                <th scope="col">Account</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($instructors as $instructor)
                <tr>
                    <td>
                        <a class="sec-link" href="{{ route('secretary.instructors.show', $instructor) }}">{{ $instructor->name }}</a><br>
                        <span class="sec-muted">{{ $instructor->email }}</span>
                    </td>
                    <td>{{ $instructor->taught_classes_count }}</td>
                    <td>
                        @if (in_array($instructor->id, $presentIds, true))
                            <span class="sec-badge ok">Logged today</span>
                        @else
                            <span class="sec-badge wait">Not logged</span>
                        @endif
                    </td>
                    <td>
                        @if ($instructor->is_active)
                            <span class="sec-badge ok">Active</span>
                        @else
                            <span class="sec-badge off">Inactive</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="sec-muted">No instructors match this search.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if ($instructors->hasPages())
        <div style="padding-top:.8rem;">{{ $instructors->links() }}</div>
    @endif
</section>
@endsection
