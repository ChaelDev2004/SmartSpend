<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ArchiveSetting extends Model
{
    protected $fillable = [
        'purge_after_days',
        'updated_by',
    ];

    protected $casts = [
        'purge_after_days' => 'integer',
    ];

    public static function current(): self
    {
        $setting = static::query()->first();

        if (!$setting) {
            $setting = static::create(['purge_after_days' => 30]);
        }

        return $setting;
    }

    public static function purgeAfterDays(): int
    {
        return max(1, (int) static::current()->purge_after_days);
    }
}
