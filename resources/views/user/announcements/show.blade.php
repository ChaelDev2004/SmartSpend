@extends('layouts.instructor')

@section('title', $announcement->title)
@section('subtitle', 'Announcement')

@section('content')
@php
    $typeMeta = [
        'info' => ['label' => 'Info', 'icon' => 'ri-information-line', 'tone' => 'sky'],
        'warning' => ['label' => 'Warning', 'icon' => 'ri-error-warning-line', 'tone' => 'amber'],
        'success' => ['label' => 'Success', 'icon' => 'ri-checkbox-circle-line', 'tone' => 'ok'],
        'danger' => ['label' => 'Important', 'icon' => 'ri-alarm-warning-line', 'tone' => 'rose'],
    ];
    $meta = $typeMeta[$announcement->type] ?? $typeMeta['info'];
@endphp

<style>
    .ian { font-family:'Manrope',system-ui,sans-serif; max-width:760px; margin:0 auto; color:var(--ink); }
    .ian-back { display:inline-flex; align-items:center; gap:6px; color:var(--accent); font-weight:800; font-size:13px; text-decoration:none; margin-bottom:16px; }
    .ian-card { background:var(--surface); border:1px solid var(--line); border-radius:22px; padding:28px; border-left:4px solid var(--accent); }
    .ian-card.tone-sky { border-left-color:#0ea5e9; }
    .ian-card.tone-amber { border-left-color:#f59e0b; }
    .ian-card.tone-ok { border-left-color:#10b981; }
    .ian-card.tone-rose { border-left-color:#f43f5e; }
    .ian-kicker { font-size:11px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; color:var(--accent); margin-bottom:8px; }
    .ian h1 { font-family:'Fraunces',serif; font-size:clamp(1.5rem,2.4vw,2rem); margin:0 0 10px; }
    .ian-meta { display:flex; flex-wrap:wrap; gap:10px; color:var(--muted); font-size:13px; margin-bottom:18px; }
    .ian-body { font-size:15px; line-height:1.7; color:var(--ink); white-space:pre-wrap; }
</style>

<div class="ian">
    <a class="ian-back" href="{{ route('user.announcements.index') }}"><i class="ri-arrow-left-line"></i> All announcements</a>
    <article class="ian-card tone-{{ $meta['tone'] }}">
        <div class="ian-kicker"><i class="{{ $meta['icon'] }}"></i> {{ $meta['label'] }}</div>
        <h1>{{ $announcement->title }}</h1>
        <div class="ian-meta">
            <span>{{ $announcement->created_at->format('M j, Y g:i A') }}</span>
            @if($announcement->creator)<span>by {{ $announcement->creator->name }}</span>@endif
        </div>
        <div class="ian-body">{!! nl2br(e($announcement->content)) !!}</div>
    </article>
</div>
@endsection
