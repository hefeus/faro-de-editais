<?php

namespace App\Actions\Admin;

use App\Models\User;

final readonly class GrantAdminAccess
{
    public function __invoke(User $user, bool $granted = true): void
    {
        $user->forceFill(['is_admin' => $granted])->save();
    }
}
