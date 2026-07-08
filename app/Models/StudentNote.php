<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentNote extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'class_id',
        'facility_id',
        'marker_id',
        'schedule_id',
        'note_type',
        'content',
        'checklist',
        'attachment_path',
        'voice_path',
    ];

    protected $casts = [
        'checklist' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function studentClass()
    {
        return $this->belongsTo(StudentClass::class, 'class_id');
    }

    public function facility()
    {
        return $this->belongsTo(Facility::class);
    }

    public function marker()
    {
        return $this->belongsTo(Marker::class);
    }
}
