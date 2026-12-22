<?php

namespace App\Actions\Auth;

use App\Data\GoogleIdentity;
use App\Models\User;
use Illuminate\Support\Str;

final class AuthenticateWithGoogle
{
    public function __invoke(GoogleIdentity $identity): ?User
    {
        $linkedUser = User::query()->where('google_id', $identity->id)->first();

        if ($linkedUser !== null) {
            return $linkedUser;
        }

        if (! $identity->emailVerified || $identity->email === '') {
            return null;
        }

        $userWithSameEmail = User::query()->whereRaw('lower(email) = ?', [$identity->email])->first();

        if ($userWithSameEmail !== null) {
            return $this->link($userWithSameEmail, $identity);
        }

        return $this->register($identity);
    }

    private function link(User $user, GoogleIdentity $identity): User
    {
        $attributes = ['google_id' => $identity->id];

        // An unverified account can belong to a person who does not own this e-mail.
        // Replace the password so that person cannot sign in after the link.
        if (! $user->hasVerifiedEmail()) {
            $attributes['password'] = Str::password(64);
            $attributes['email_verified_at'] = now();
        }

        $user->forceFill($attributes)->save();

        return $user;
    }

    private function register(GoogleIdentity $identity): User
    {
        $user = new User;

        $user->forceFill([
            'name' => $identity->name,
            'email' => $identity->email,
            'google_id' => $identity->id,
            'password' => Str::password(64),
            'email_verified_at' => now(),
        ])->save();

        return $user;
    }
}
