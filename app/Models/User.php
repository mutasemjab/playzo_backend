<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory;

    protected $fillable = ['name', 'email', 'password', 'country'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['last_visit' => 'date'];

    public function categories()
    {
        return $this->belongsToMany(Category::class);
    }
}
