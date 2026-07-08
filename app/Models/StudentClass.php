<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentClass extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'facility_id',
        'subject_name',
        'subject_code',
        'building',
        'room',
        'floor',
        'instructor',
        'color',
    ];

    public function facility()
    {
        return $this->belongsTo(Facility::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function schedules()
    {
        return $this->hasMany(StudentClassSchedule::class, 'class_id');
    }

    public function notes()
    {
        return $this->hasMany(StudentNote::class, 'class_id');
    }

    public function events()
    {
        return $this->hasMany(StudentCalendarEvent::class, 'class_id');
    }
}
