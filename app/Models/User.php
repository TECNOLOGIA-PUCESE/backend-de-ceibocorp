<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;
use Tymon\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        "last_name",
        'id_card',
        'address',
        'email',
        'password',
        'role_id',
        'headquarter_id',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function headquarter()
    {
        return $this->belongsTo(Headquarter::class, 'headquarter_id');
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role->name === 'super_admin';
    }

    public function isAdmin(): bool
    {
        return $this->role->name === 'admin';
    }

    public function isBodeguero(): bool
    {
        return $this->role->name === 'bodeguero';
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [];
    }
}