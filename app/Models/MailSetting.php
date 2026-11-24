<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class MailSetting extends Model
{
    protected $fillable = [
        'from_address',
        'from_name',
        'updated_by',
    ];

    public static function current(): self
    {
        if (! Schema::hasTable('mail_settings')) {
            return new static([
                'from_address' => config('mail.from.address'),
                'from_name' => config('mail.from.name'),
            ]);
        }

        $setting = static::query()->first();

        if (! $setting) {
            $setting = static::create([
                'from_address' => config('mail.from.address'),
                'from_name' => config('mail.from.name'),
            ]);
        }

        return $setting;
    }

    public static function fromAddress(): string
    {
        $address = trim((string) static::current()->from_address);

        return $address !== '' ? $address : (string) config('mail.from.address', 'hello@example.com');
    }

    public static function fromName(): string
    {
        $name = trim((string) static::current()->from_name);

        return $name !== '' ? $name : (string) config('mail.from.name', 'SmartSpend');
    }

    public static function applyToConfig(): void
    {
        if (! Schema::hasTable('mail_settings')) {
            return;
        }

        config([
            'mail.from.address' => static::fromAddress(),
            'mail.from.name' => static::fromName(),
        ]);
    }
}
