<?php

namespace App\Providers;

use App\Models\Admin;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(Gate $gate): void
    {
        $gate->before(fn ($user) => $user instanceof Admin && $user->is_super ? true : null);
        $this->registerPolicies();
    }
}
