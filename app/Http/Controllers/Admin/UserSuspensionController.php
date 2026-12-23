<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class UserSuspensionController extends Controller
{
    public function store(User $user): RedirectResponse
    {
        Gate::authorize('suspend', $user);

        $user->forceFill(['suspended_at' => now()])->save();

        Inertia::flash('toast', ['type' => 'info', 'message' => __(':name was suspended.', ['name' => $user->name])]);

        return back();
    }

    public function destroy(User $user): RedirectResponse
    {
        Gate::authorize('suspend', $user);

        $user->forceFill(['suspended_at' => null])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name was reactivated.', ['name' => $user->name])]);

        return back();
    }
}
