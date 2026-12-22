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
            : Response::deny(__('You have reached the limit of :max alerts.', ['max' => Alert::MAX_PER_USER]));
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
