<?php

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

use App\Models\User;

$user = User::where('role', 'working')->first();
if (!$user) {
    echo "No working user found\n";
    exit(1);
}
echo "Working user id={$user->id} email={$user->email}\n";

$token = $user->createToken('tmp-test')->plainTextToken;

foreach (['/api/working/ads', '/api/working/events', '/api/working/events?filter=upcoming', '/api/working/dashboard', '/api/working/ads/saved'] as $uri) {
    $request = Illuminate\Http\Request::create($uri, 'GET', [], [], [], [
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_AUTHORIZATION' => 'Bearer ' . $token,
    ]);
    $response = $kernel->handle($request);
    $body = $response->getContent();
    $decoded = json_decode($body, true);
    echo "\n=== $uri ===\n";
    echo "status: " . $response->getStatusCode() . "\n";
    echo "content-type: " . $response->headers->get('content-type') . "\n";
    if ($decoded === null) {
        echo "body preview: " . substr(strip_tags($body), 0, 400) . "\n";
        // check redirect
        if ($response->isRedirection()) {
            echo "REDIRECT to: " . $response->headers->get('Location') . "\n";
        }
    } else {
        echo "success: " . json_encode($decoded['success'] ?? null) . "\n";
        if (isset($decoded['message'])) echo "message: {$decoded['message']}\n";
        if (isset($decoded['data'])) {
            $d = $decoded['data'];
            echo "data type: " . gettype($d) . "\n";
            if (is_array($d)) {
                echo "is_list: " . (array_is_list($d) ? 'yes' : 'no') . "\n";
                if (array_is_list($d)) {
                    echo "count: " . count($d) . "\n";
                } else {
                    echo "keys: " . implode(',', array_keys($d)) . "\n";
                    foreach (['upcoming_events','recent_ads'] as $k) {
                        if (isset($d[$k])) {
                            $v = $d[$k];
                            echo "  $k type=" . gettype($v) . " list=" . (is_array($v) && array_is_list($v) ? 'yes' : 'no') . " count=" . (is_array($v) ? count($v) : '-') . "\n";
                        }
                    }
                }
            }
        }
        if (isset($decoded['meta']['total'])) echo "meta.total: {$decoded['meta']['total']}\n";
    }
    $kernel->terminate($request, $response);
}
