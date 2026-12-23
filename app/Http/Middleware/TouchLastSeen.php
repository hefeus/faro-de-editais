<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TouchLastSeen
{
    public const int INTERVAL_MINUTES = 15;

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $this->isStale($user)) {
            User::withoutTimestamps(fn () => $user->forceFill(['last_seen_at' => now()])->saveQuietly());
        }

        return $next($request);
    }

    private function isStale(User $user): bool
    {
        return $user->last_seen_at === null
            || $user->last_seen_at->lt(now()->subMinutes(self::INTERVAL_MINUTES));
    }
}
