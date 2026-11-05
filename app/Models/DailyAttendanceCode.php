<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyAttendanceCode extends Model
{
    protected $fillable = [
        'date',
        'token',
        'qr_code_path',
        'generated_by',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function getQrCodeUrlAttribute(): ?string
    {
        return $this->qr_code_path ? asset($this->qr_code_path) : null;
    }
}
