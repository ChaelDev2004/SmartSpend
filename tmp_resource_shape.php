<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Content;
use App\Models\Event;
use App\Http\Resources\ContentResource;
use App\Http\Resources\EventResource;
use Illuminate\Http\Request;

$request = Request::create('/api/working/ads', 'GET');
$app->instance('request', $request);

try {
    $ads = Content::where('status', 'approved')->latest()->paginate(5);
    $payload = [
        'success' => true,
        'data' => ContentResource::collection($ads),
        'meta' => [
            'current_page' => $ads->currentPage(),
            'total' => $ads->total(),
        ],
    ];
    $encoded = json_encode($payload);
    $decoded = json_decode($encoded, true);
    echo "ADS data type: " . gettype($decoded['data']) . "\n";
    echo "ADS is list: " . (array_is_list($decoded['data'] ?? []) ? 'yes' : 'no') . "\n";
    echo "ADS keys: " . json_encode(array_keys($decoded['data'] ?? [])) . "\n";
    echo "ADS count/sample: " . (is_array($decoded['data']) ? (isset($decoded['data'][0]) ? json_encode(array_keys($decoded['data'][0])) : json_encode($decoded['data'])) : 'n/a') . "\n";
    if (isset($decoded['data']['data'])) {
        echo "NESTED WRAP DETECTED for ads\n";
    }
} catch (Throwable $e) {
    echo "ADS ERROR: " . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() . "\n";
}

try {
    $events = Event::where('status', 'approved')->latest()->paginate(5);
    $payload = [
        'success' => true,
        'data' => EventResource::collection($events),
    ];
    $encoded = json_encode($payload);
    $decoded = json_decode($encoded, true);
    echo "EVENTS data type: " . gettype($decoded['data']) . "\n";
    echo "EVENTS is list: " . (array_is_list($decoded['data'] ?? []) ? 'yes' : 'no') . "\n";
    if (isset($decoded['data']['data'])) {
        echo "NESTED WRAP DETECTED for events\n";
    }
    echo "Approved events total in page meta sense: " . $events->total() . "\n";
} catch (Throwable $e) {
    echo "EVENTS ERROR: " . $e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine() . "\n";
}

// Dashboard nested collections
try {
    $upcoming = Event::where('status', 'approved')->take(5)->get();
    $recent = Content::where('status', 'approved')->take(6)->get();
    $payload = [
        'success' => true,
        'data' => [
            'upcoming_events' => EventResource::collection($upcoming),
            'recent_ads' => ContentResource::collection($recent),
        ],
    ];
    $decoded = json_decode(json_encode($payload), true);
    echo "dashboard upcoming type: " . gettype($decoded['data']['upcoming_events']) . " list?" . (array_is_list($decoded['data']['upcoming_events']) ? 'yes' : 'no') . "\n";
    echo "dashboard ads type: " . gettype($decoded['data']['recent_ads']) . " list?" . (array_is_list($decoded['data']['recent_ads']) ? 'yes' : 'no') . "\n";
} catch (Throwable $e) {
    echo "DASH ERROR: " . $e->getMessage() . "\n";
}
