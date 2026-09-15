<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
protected $fillable = [
    'title',
    'description',
    'due_date',
    'points',
    'class_id',
    'attachments',  // ← must be here
];
    // Add this casting
    protected $casts = [
        'due_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
         'attachments' => 'array',
    ];
  public function classRoom()
{
    return $this->belongsTo(ClassRoom::class, 'class_id');
}


  public function submissions()
{
    return $this->hasMany(ActivitySubmission::class, 'activity_id');
}


}

