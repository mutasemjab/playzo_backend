<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Spatie\Permission\Traits\HasRoles;

class Admin extends Authenticatable
{
    use HasFactory, HasRoles;

    protected $table = 'admins';

    protected string $guard_name = 'admin';

    protected $fillable = [
        'name', 'email', 'username', 'password',
    ];

    protected $casts = ['is_super' => 'boolean'];

    protected $hidden = ['password'];
}
