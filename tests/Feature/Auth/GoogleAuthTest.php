<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as GoogleUser;

function fakeGoogleUser(array $attributes = [], bool $emailVerified = true): void
{
    $user = GoogleUser::fake([
        'id' => 'google-123',
        'name' => 'Maria Souza',
        'email' => 'maria@gmail.com',
        ...$attributes,
    ]);

    $user->setRaw([...$user->getRaw(), 'email_verified' => $emailVerified]);

    Socialite::fake('google', $user);
}

it('redirects the guest to the Google consent screen', function () {
    Socialite::fake('google');

    $this->get(route('google.redirect'))
        ->assertRedirect('https://socialite.fake/google/authorize');
});

it('creates a verified user on the first Google login', function () {
    fakeGoogleUser();

    $this->get(route('google.callback'))
        ->assertRedirect(route('licitacoes.index', absolute: false));

    $user = User::query()->sole();

    expect($user)
        ->email->toBe('maria@gmail.com')
        ->name->toBe('Maria Souza')
        ->google_id->toBe('google-123')
        ->and($user->hasVerifiedEmail())->toBeTrue();

    $this->assertAuthenticatedAs($user);
});

it('links Google to a verified account with the same e-mail and keeps its password', function () {
    $user = User::factory()->create(['email' => 'Maria@Gmail.com']);
    fakeGoogleUser();

    $this->get(route('google.callback'))->assertRedirect();

    $user->refresh();

    expect(User::query()->count())->toBe(1)
        ->and($user->google_id)->toBe('google-123')
        ->and(Hash::check('password', $user->password))->toBeTrue();

    $this->assertAuthenticatedAs($user);
});

it('replaces the password when it links an unverified account', function () {
    $user = User::factory()->unverified()->create(['email' => 'maria@gmail.com']);
    fakeGoogleUser();

    $this->get(route('google.callback'))->assertRedirect();

    $user->refresh();

    expect($user->hasVerifiedEmail())->toBeTrue()
        ->and(Hash::check('password', $user->password))->toBeFalse();

    $this->assertAuthenticatedAs($user);
});

it('finds the user by Google id after an e-mail change', function () {
    $user = User::factory()->create(['email' => 'novo@empresa.com', 'google_id' => 'google-123']);
    fakeGoogleUser();

    $this->get(route('google.callback'))->assertRedirect();

    expect(User::query()->count())->toBe(1);
    $this->assertAuthenticatedAs($user);
});

it('refuses an unverified Google e-mail', function () {
    $user = User::factory()->create(['email' => 'maria@gmail.com']);
    fakeGoogleUser(emailVerified: false);

    $this->get(route('google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    expect($user->refresh()->google_id)->toBeNull()
        ->and(User::query()->count())->toBe(1);
    $this->assertGuest();
});

it('sends a user with two-factor enabled to the challenge', function () {
    $user = User::factory()->withTwoFactor()->create(['google_id' => 'google-123']);
    fakeGoogleUser();

    $this->get(route('google.callback'))
        ->assertRedirect(route('two-factor.login'))
        ->assertSessionHas('login.id', $user->id);

    $this->assertGuest();
});

it('returns to the login page when the OAuth callback fails', function () {
    Socialite::fake('google', fn () => throw new InvalidStateException);

    $this->get(route('google.callback'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('does not let an authenticated user start the Google flow', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('google.redirect'))
        ->assertRedirect();

    $this->assertAuthenticated();
});
