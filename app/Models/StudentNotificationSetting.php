<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentNotificationSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'class_reminders',
        'route_alerts',
        'campus_events',
        'emergency_alerts',
        'weather_alerts',
    ];

    protected $casts = [
        'class_reminders' => 'boolean',
        'route_alerts' => 'boolean',
        'campus_events' => 'boolean',
        'emergency_alerts' => 'boolean',
        'weather_alerts' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
