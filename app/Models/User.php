<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLE_ADMIN = 0;
    public const ROLE_USER = 1;

    protected $table = 'users';

    /** Seuls ces champs peuvent être assignés en masse (protection « mass assignment »). */
    protected $fillable = [
        'fullname', 'email', 'username', 'password', 'phone', 'country', 'avatar_url',
        'auth_method', 'google_id', 'facebook_id', 'plan', 'plan_end_date', 'email_verified_at',
    ];

    protected $hidden = ['password', 'remember_token', 'reset_token', 'admin_temp_password'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'plan_end_date' => 'datetime',
            'reset_token_expires_at' => 'datetime',
            'is_active' => 'boolean',
            'is_blocked' => 'boolean',
            'role' => 'integer',
        ];
    }

    public function isAdmin(): bool
    {
        return (int) $this->role === self::ROLE_ADMIN;
    }

    public function permissions()
    {
        return $this->hasMany(AdminPermission::class, 'admin_id');
    }

    public function portfolios()
    {
        return $this->hasMany(Portfolio::class);
    }

    public function cvs()
    {
        return $this->hasMany(Cv::class);
    }
}
