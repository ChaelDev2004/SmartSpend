<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class EventRegistration extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'event_id',
        'user_id',
        'full_name',
        'email',
        'phone',
        'proof_path',
        'amount',
        'status',
        'ticket_code',
        'ticket_qr_path',
        'reviewed_by',
        'reviewed_at',
        'reject_reason',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'reviewed_at' => 'datetime',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function getProofUrlAttribute(): ?string
    {
        if (! $this->proof_path) {
            return null;
        }

        if (\App\Support\FilePreview::exists($this->proof_path)) {
            return \App\Support\FilePreview::storageUrl($this->proof_path);
        }

        return asset('storage/' . ltrim($this->proof_path, '/'));
    }

    public function getTicketQrUrlAttribute(): ?string
    {
        if (! $this->ticket_qr_path) {
            return null;
        }

        return asset($this->ticket_qr_path);
    }

    public function generateTicketCode(): string
    {
        do {
            $code = 'EVT' . strtoupper(Str::random(8));
        } while (static::where('ticket_code', $code)->exists());

        return $code;
    }

    public function generateTicketQr(): string
    {
        $directory = public_path('qr/events');
        if (! File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $relative = 'qr/events/ticket_' . $this->id . '.png';
        $absolute = public_path($relative);

        if ($this->ticket_qr_path && File::exists(public_path($this->ticket_qr_path))) {
            File::delete(public_path($this->ticket_qr_path));
        }

        try {
            QrCode::format('png')->size(400)->margin(2)
                ->generate($this->ticket_code, $absolute);

            return $relative;
        } catch (\Throwable $e) {
            $relative = 'qr/events/ticket_' . $this->id . '.svg';
            QrCode::format('svg')->size(400)->margin(2)
                ->generate($this->ticket_code, public_path($relative));

            return $relative;
        }
    }
}
