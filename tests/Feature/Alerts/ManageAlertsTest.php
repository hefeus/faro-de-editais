<?php

use App\Enums\Uf;
use App\Models\Alert;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('creates an alert for the user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('alertas.store'), ['palavra_chave' => '  trator ', 'uf' => 'RN', 'somente_abertas' => true])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $alert = $user->alerts()->sole();

    expect($alert->palavra_chave)->toBe('trator')
        ->and($alert->uf)->toBe(Uf::RN)
        ->and($alert->somente_abertas)->toBeTrue()
        ->and($alert->ativo)->toBeTrue();
});

it('requires a keyword or a state', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('alertas.store'), ['palavra_chave' => '   ', 'somente_abertas' => false])
        ->assertSessionHasErrors('palavra_chave');

    expect($user->alerts()->count())->toBe(0);
});

it('rejects an unknown state', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('alertas.store'), ['uf' => 'XX'])
        ->assertSessionHasErrors('uf');
});

it('limits the number of alerts per user', function () {
    $user = User::factory()->create();
    Alert::factory()->count(Alert::MAX_PER_USER)->for($user)->create();

    $this->actingAs($user)
        ->post(route('alertas.store'), ['palavra_chave' => 'trator'])
        ->assertForbidden();
});

it('requires a verified e-mail', function () {
    $user = User::factory()->unverified()->create();

    $this->actingAs($user)
        ->post(route('alertas.store'), ['palavra_chave' => 'trator'])
        ->assertRedirect(route('verification.notice'));
});

it('lists only the user alerts', function () {
    $user = User::factory()->create();
    Alert::factory()->for($user)->create(['palavra_chave' => 'minha']);
    Alert::factory()->create(['palavra_chave' => 'de outro']);

    $this->actingAs($user)
        ->get(route('alertas.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('alertas/index')
            ->has('alerts', 1)
            ->where('alerts.0.palavra_chave', 'minha')
            ->where('limite', Alert::MAX_PER_USER));
});

it('pauses and edits an alert', function () {
    $alert = Alert::factory()->create(['palavra_chave' => 'trator']);

    $this->actingAs($alert->user)
        ->put(route('alertas.update', $alert), ['palavra_chave' => 'trator', 'uf' => 'SP', 'somente_abertas' => false, 'ativo' => false])
        ->assertRedirect();

    expect($alert->fresh())
        ->ativo->toBeFalse()
        ->uf->toBe(Uf::SP);
});

it('deletes an alert', function () {
    $alert = Alert::factory()->create();

    $this->actingAs($alert->user)->delete(route('alertas.destroy', $alert))->assertRedirect();

    $this->assertModelMissing($alert);
});

it('forbids changing another user alert', function () {
    $alert = Alert::factory()->create();
    $intruder = User::factory()->create();

    $this->actingAs($intruder)
        ->put(route('alertas.update', $alert), ['palavra_chave' => 'hack', 'somente_abertas' => false])
        ->assertForbidden();
    $this->actingAs($intruder)->delete(route('alertas.destroy', $alert))->assertForbidden();

    $this->assertModelExists($alert);
});
