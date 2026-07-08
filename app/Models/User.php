<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'id_number',
        'role',
        'course',
        'year_level',
        'preferred_theme',
        'preferred_language',
        'avatar_path',
    ];


    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the guest associated with the user
     */
    public function guest()
    {
        return $this->hasOne(Guest::class);
    }

    /**
     * Get the allowed ID associated with the user
     */
    public function allowedId()
    {
        return $this->hasOne(AllowedId::class, 'id_number', 'id_number');
    }

    public function studentClasses()
    {
        return $this->hasMany(StudentClass::class);
    }

    public function studentNotes()
    {
        return $this->hasMany(StudentNote::class);
    }

    public function studentFavorites()
    {
        return $this->hasMany(StudentFavorite::class);
    }

    public function studentRoutes()
    {
        return $this->hasMany(StudentRoute::class);
    }

    public function studentTodos()
    {
        return $this->hasMany(StudentTodo::class);
    }

    public function studentNotificationSetting()
    {
        return $this->hasOne(StudentNotificationSetting::class);
    }
}
