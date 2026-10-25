@extends('layouts.secretary')

@section('title', 'Instructor report')
@section('heading', 'Instructor report')
@section('subheading', $from->format('M j, Y').' – '.$to->format('M j, Y'))

@section('content')
@include('secretary.partials.ui')

<form method="GET" action="{{ route('secretary.report') }}" class="sec-row sec-panel">
    <div class="sec-field">
        <label for="from">From</label>
        <input id="from" type="date" name="from" value="{{ $from->toDateString() }}">
    </div>
    <div class="sec-field">
        <label for="to">To</label>
        <input id="to" type="date" name="to" value="{{ $to->toDateString() }}">
    </div>
    <button type="submit">Apply</button>
    <a class="sec-btn secondary" href="{{ route('secretary.report.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}">Download CSV</a>
    <button type="button" class="secondary" onclick="window.print()">Print</button>
</form>

<div class="sec-stats">
    <div class="sec-stat"><span>Instructors</span><strong>{{ $totals['instructors'] }}</strong></div>
    <div class="sec-stat"><span>Days present</span><strong>{{ $totals['present_days'] }}</strong></div>
    <div class="sec-stat"><span>Activities</span><strong>{{ $totals['activities'] }}</strong></div>
    <div class="sec-stat"><span>Submissions</span><strong>{{ $totals['submissions'] }}</strong></div>
</div>

<section class="sec-panel" style="overflow:auto;" aria-labelledby="report-table">
    <h2 id="report-table" class="sec-label" style="margin-bottom:.6rem;">By instructor</h2>
    <table class="sec-table">
        <thead>
            <tr>
                <th scope="col">Instructor</th>
                <th scope="col">Classes</th>
                <th scope="col">Days present</th>
                <th scope="col">Activities</th>
                <th scope="col">Submissions</th>
                <th scope="col">Graded</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td>
                        <a class="sec-link" href="{{ route('secretary.instructors.show', $row['id']) }}">{{ $row['name'] }}</a><br>
                        <span class="sec-muted">{{ $row['email'] }}</span>
                    </td>
                    <td>{{ $row['classes'] }}</td>
                    <td>{{ $row['present_days'] }}</td>
                    <td>{{ $row['activities'] }}</td>
                    <td>{{ $row['submissions'] }}</td>
                    <td>{{ $row['graded'] }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="sec-muted">No instructors to report.</td></tr>
            @endforelse
        </tbody>
    </table>
</section>
@endsection
