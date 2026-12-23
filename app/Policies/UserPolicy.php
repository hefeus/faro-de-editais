<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function suspend(User $admin, User $target): bool
    {
        return $admin->is_admin
            && ! $target->is($admin)
            && ! $target->is_admin;
    }
}
