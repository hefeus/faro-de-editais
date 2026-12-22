<?php

namespace App\Data;

use Laravel\Socialite\AbstractUser;
use Laravel\Socialite\Contracts\User as SocialiteUser;

final readonly class GoogleIdentity
{
    public function __construct(
        public string $id,
        public string $name,
        public string $email,
        public bool $emailVerified,
    ) {}

    public static function fromSocialite(SocialiteUser $user): self
    {
        $raw = $user instanceof AbstractUser ? $user->getRaw() : [];

        return new self(
            id: (string) $user->getId(),
            name: (string) ($user->getName() ?: $user->getEmail()),
            email: mb_strtolower((string) $user->getEmail()),
            emailVerified: ($raw['email_verified'] ?? false) === true,
        );
    }
}
