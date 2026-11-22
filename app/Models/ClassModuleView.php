<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassModuleView extends Model
{
    protected $fillable = [
        'class_module_id',
        'user_id',
        'count',
        'first_viewed_at',
        'last_viewed_at',
    ];

    protected $casts = [
        'count' => 'integer',
        'first_viewed_at' => 'datetime',
        'last_viewed_at' => 'datetime',
    ];

    public function module(): BelongsTo
    {
        return $this->belongsTo(ClassModule::class, 'class_module_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
