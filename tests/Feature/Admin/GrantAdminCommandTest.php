<?php

use App\Models\User;

it('grants and revokes admin access by e-mail', function () {
    $user = User::factory()->create(['email' => 'ana@exemplo.test']);

    $this->artisan('admin:grant', ['email' => 'ANA@exemplo.test'])->assertSuccessful();
    expect($user->fresh()->is_admin)->toBeTrue();

    $this->artisan('admin:grant', ['email' => 'ana@exemplo.test', '--revoke' => true])->assertSuccessful();
    expect($user->fresh()->is_admin)->toBeFalse();
});

it('fails for an unknown e-mail', function () {
    $this->artisan('admin:grant', ['email' => 'ninguem@exemplo.test'])->assertFailed();
});
