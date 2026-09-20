<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$tables = Illuminate\Support\Facades\Schema::getTableListing();
sort($tables);
$out = [];
foreach ($tables as $t) {
    $cols = Illuminate\Support\Facades\DB::select("SHOW FULL COLUMNS FROM `{$t}`");
    $out[$t] = array_map(function ($c) {
        return [
            'Field' => $c->Field,
            'Type' => $c->Type,
            'Null' => $c->Null,
            'Key' => $c->Key,
            'Default' => $c->Default,
            'Extra' => $c->Extra,
        ];
    }, $cols);
}
file_put_contents(__DIR__ . '/_schema_dump.json', json_encode($out, JSON_PRETTY_PRINT));
echo 'tables=' . count($out) . PHP_EOL;
