import { usePage } from '@inertiajs/react';
import type { User } from '@/types';

export function useAuthenticatedUser(): User {
    const { user } = usePage().props.auth;

    if (user === null) {
        throw new Error('This page requires an authenticated user.');
    }

    return user;
}
