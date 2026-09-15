<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivitySubmission extends Model
{
    use HasFactory;

    protected $fillable = [
        'activity_id',
        'user_id',
        'comment', // Changed from content
        'file_path',
        'original_filename',
        'file_type',
        'file_size',
        'image_path',
        'attachments',
        'status',
        'instructor_feedback',
        'score',
        'submitted_at',
        'graded_at'
    ];

    protected $casts = [
        'attachments' => 'array',
        'submitted_at' => 'datetime',
        'graded_at' => 'datetime',
        'score' => 'decimal:2'
    ];

    public function activity()
    {
        return $this->belongsTo(Activity::class);
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
        // Submission belongs to a user (student)
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Submission belongs to an activity

}
