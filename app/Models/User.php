<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory;

    protected $fillable = ['name', 'email', 'password', 'country', 'phone', 'email_verified_at'];

    protected $hidden = ['password', 'remember_token', 'phone', 'email_verified_at'];

    protected $casts = ['last_visit' => 'date', 'email_verified_at' => 'datetime'];

    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }
}
