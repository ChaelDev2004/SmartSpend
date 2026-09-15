<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DocumentDownload extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'document_downloads';

    protected $fillable = [
        'document_id',
        'user_id',
        'ip_address',
        'user_agent',
        'country',
        'city',
        'device_type',
        'browser',
        'platform',
        'referrer',
        'downloaded_at',
    ];

    protected $casts = [
        'document_id' => 'integer',
        'user_id' => 'integer',
        'downloaded_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    /**
     * Get the document that was downloaded.
     */
    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    /**
     * Get the user who downloaded the document.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Log a document download.
     */
  public static function logDownload($document, $userId = null, $request = null)
{
    $request = $request ?? request();

    return self::create([
        'document_id' => $document->id,
        'user_id' => $userId,
        'ip_address' => $request->ip(),
        'user_agent' => $request->userAgent(),

        'downloaded_at' => now(),
    ]);
}
}
