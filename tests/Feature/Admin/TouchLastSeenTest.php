<?php

use App\Http\Middleware\TouchLastSeen;
use App\Models\User;

it('records when the user was last seen', function () {
    $this->freezeSecond();
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('licitacoes.index'));

    expect($user->fresh()->last_seen_at?->equalTo(now()))->toBeTrue();
});

it('writes at most once per interval', function () {
    $this->freezeSecond();
    $seenAt = now()->subMinutes(TouchLastSeen::INTERVAL_MINUTES - 5);
    $user = User::factory()->create(['last_seen_at' => $seenAt]);

    $this->actingAs($user)->get(route('licitacoes.index'));

    expect($user->fresh()->last_seen_at->equalTo($seenAt))->toBeTrue();
});

it('refreshes a stale value without touching updated_at', function () {
    $this->freezeSecond();
    $updatedAt = now()->subDay();
    $user = User::factory()->create([
        'last_seen_at' => now()->subMinutes(TouchLastSeen::INTERVAL_MINUTES + 5),
        'updated_at' => $updatedAt,
    ]);

    $this->actingAs($user)->get(route('licitacoes.index'));

    $fresh = $user->fresh();
    expect($fresh->last_seen_at->equalTo(now()))->toBeTrue()
        ->and($fresh->updated_at->equalTo($updatedAt))->toBeTrue();
});
