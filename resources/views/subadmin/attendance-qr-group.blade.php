@extends('layouts.sub-admin')

@section('title', $roster['group_label'] ?? 'Faculty group')

@section('content')
    @include('partials.attendance-station-qr-group')
@endsection
