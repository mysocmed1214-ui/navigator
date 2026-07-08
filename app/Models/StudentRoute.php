<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentRoute extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'start_marker_id',
        'end_marker_id',
        'path_data',
        'times_used',
        'last_used_at',
    ];

    protected $casts = [
        'path_data' => 'array',
        'times_used' => 'integer',
        'last_used_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function startMarker()
    {
        return $this->belongsTo(Marker::class, 'start_marker_id');
    }

    public function endMarker()
    {
        return $this->belongsTo(Marker::class, 'end_marker_id');
    }
}
