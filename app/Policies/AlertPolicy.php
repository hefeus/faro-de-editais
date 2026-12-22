<?php

namespace App\Policies;

use App\Models\Alert;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AlertPolicy
{
    public function create(User $user): Response
    {
        return $user->alerts()->count() < Alert::MAX_PER_USER
            ? Response::allow()
            : Response::deny('Você atingiu o limite de '.Alert::MAX_PER_USER.' alertas.');
    }

    public function update(User $user, Alert $alert): bool
    {
        return $alert->user_id === $user->id;
    }

    public function delete(User $user, Alert $alert): bool
    {
        return $alert->user_id === $user->id;
    }
}
