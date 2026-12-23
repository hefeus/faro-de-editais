<?php

use App\Models\User;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

it('suspends and reactivates a user', function () {
    $user = User::factory()->create();

    $this->actingAs($this->admin)
        ->post(route('admin.users.suspend', $user))
        ->assertRedirect();

    expect($user->fresh()->suspended_at)->not->toBeNull();

    $this->actingAs($this->admin)
        ->delete(route('admin.users.unsuspend', $user))
        ->assertRedirect();

    expect($user->fresh()->suspended_at)->toBeNull();
});

it('does not let an admin suspend themselves or another admin', function () {
    $otherAdmin = User::factory()->admin()->create();

    $this->actingAs($this->admin)->post(route('admin.users.suspend', $this->admin))->assertForbidden();
    $this->actingAs($this->admin)->post(route('admin.users.suspend', $otherAdmin))->assertForbidden();

    expect($this->admin->fresh()->suspended_at)->toBeNull()
        ->and($otherAdmin->fresh()->suspended_at)->toBeNull();
});

it('forbids users who are not admins', function () {
    $user = User::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.users.suspend', $user))
        ->assertForbidden();
});

it('logs out a suspended user on the next request', function () {
    $user = User::factory()->suspended()->create();

    $this->actingAs($user)
        ->get(route('salvas.index'))
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', __('Your account is suspended.'));

    $this->assertGuest();
});

it('blocks a suspended user who logs in with a password', function () {
    $user = User::factory()->suspended()->create();

    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
    $this->get(route('salvas.index'))->assertRedirect(route('login'));

    $this->assertGuest();
});

it('keeps the data of a suspended user', function () {
    $user = User::factory()->create();
    $user->alerts()->create(['palavra_chave' => 'trator']);

    $this->actingAs($this->admin)->post(route('admin.users.suspend', $user));
    $this->actingAs($this->admin)->delete(route('admin.users.unsuspend', $user));

    expect($user->alerts()->count())->toBe(1);
});
