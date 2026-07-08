<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StudentFavorite extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'facility_id',
        'marker_id',
        'label',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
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
