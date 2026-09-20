<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$c = App\Models\Content::where('status', 'approved')->count();
$p = App\Models\Content::where('status', 'pending')->count();
$ea = App\Models\Event::where('status', 'approved')->count();
$ep = App\Models\Event::where('status', 'pending')->count();
$allStatuses = App\Models\Event::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
$contentStatuses = App\Models\Content::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');
$events = App\Models\Event::select('id', 'title', 'status', 'event_date')->orderByDesc('id')->limit(10)->get();
$contents = App\Models\Content::select('id', 'title', 'status', 'type')->orderByDesc('id')->limit(10)->get();

echo json_encode([
    'content_statuses' => $contentStatuses,
    'event_statuses' => $allStatuses,
    'content_approved' => $c,
    'content_pending' => $p,
    'event_approved' => $ea,
    'event_pending' => $ep,
    'recent_events' => $events,
    'recent_contents' => $contents,
], JSON_PRETTY_PRINT);
