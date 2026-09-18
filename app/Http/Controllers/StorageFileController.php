<?php

namespace App\Http\Controllers;

use App\Support\FilePreview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StorageFileController extends Controller
{
    /**
     * Serve a public-disk file through Laravel.
     * This avoids broken public/storage symlinks on Docker hosts.
     */
    public function show(Request $request, string $path): StreamedResponse
    {
        $path = str_replace('\\', '/', $path);
        $path = ltrim($path, '/');

        // Block path traversal.
        if ($path === '' || str_contains($path, '..')) {
            abort(404);
        }

        if (! Storage::disk('public')->exists($path)) {
            abort(404);
        }

        $mime = FilePreview::mime($path);
        $download = $request->boolean('download');
        $name = basename($path);

        return Storage::disk('public')->response(
            $path,
            $name,
            [
                'Content-Type' => $mime,
                'Cache-Control' => 'public, max-age=604800',
            ],
            $download ? 'attachment' : 'inline'
        );
    }
}
