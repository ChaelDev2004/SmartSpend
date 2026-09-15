<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use HasFactory;

protected $fillable = [
    'instructor_id',
    'scanned_by',
    'date',
    'time',
    'token_used',
];

protected $casts = [
    'date' => 'date',
];



    /**
     * Attendance belongs to an instructor
     */
    public function instructor()
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }
    // Attendance.php


public function scannedBy()
{
    return $this->belongsTo(User::class, 'scanned_by');
}

}
