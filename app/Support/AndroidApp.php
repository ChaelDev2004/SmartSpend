<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

/**
 * Metadata for the downloadable Android build.
 *
 * Super admins publish it from the dashboard, or drop a signed APK at
 * public/downloads/smartspend.apk. The landing page serves that file
 * directly — no Play Store listing is required.
 */
final class AndroidApp
{
    public const FILENAME = 'smartspend.apk';

    public static function directory(): string
    {
        return public_path('downloads');
    }

    public static function path(): string
    {
        $preferred = self::directory() . DIRECTORY_SEPARATOR . self::FILENAME;
        if (is_file($preferred)) {
            return $preferred;
        }

        $matches = glob(self::directory() . DIRECTORY_SEPARATOR . '*.apk') ?: [];

        return $matches[0] ?? $preferred;
    }

    public static function isAvailable(): bool
    {
        return is_file(self::path());
    }

    public static function version(): string
    {
        return (string) config('app.android_version', '1.0.0');
    }

    public static function minAndroid(): string
    {
        return (string) config('app.android_min_os', '7.0');
    }

    /**
     * Human readable file size, or null when no build is published.
     */
    public static function size(): ?string
    {
        if (! self::isAvailable()) {
            return null;
        }

        $bytes = (int) filesize(self::path());

        return $bytes >= 1048576
            ? round($bytes / 1048576, 1) . ' MB'
            : max(1, (int) round($bytes / 1024)) . ' KB';
    }

    public static function updatedAt(): ?Carbon
    {
        return self::isAvailable()
            ? Carbon::createFromTimestamp((int) filemtime(self::path()))
            : null;
    }

    /**
     * Filename offered to the browser.
     */
    public static function downloadName(): string
    {
        $app = str_replace(' ', '-', (string) config('app.name', 'SmartSpend'));

        return "{$app}-v" . self::version() . '.apk';
    }

    public static function publish(UploadedFile $file): string
    {
        File::ensureDirectoryExists(self::directory());
        self::clearPublished();
        $file->move(self::directory(), self::FILENAME);

        return self::path();
    }

    public static function publishFromPath(string $source): string
    {
        $source = trim($source, " \t\n\r\0\x0B\"'");

        if ($source === '' || ! is_file($source)) {
            throw new \InvalidArgumentException('That file path does not exist.');
        }

        if (strtolower((string) pathinfo($source, PATHINFO_EXTENSION)) !== 'apk') {
            throw new \InvalidArgumentException('That path is not an APK file.');
        }

        File::ensureDirectoryExists(self::directory());
        self::clearPublished();
        File::copy($source, self::directory() . DIRECTORY_SEPARATOR . self::FILENAME);

        return self::path();
    }

    private static function clearPublished(): void
    {
        foreach (glob(self::directory() . DIRECTORY_SEPARATOR . '*.apk') ?: [] as $existing) {
            File::delete($existing);
        }
    }

    public static function unpublish(): void
    {
        self::clearPublished();
    }
}
