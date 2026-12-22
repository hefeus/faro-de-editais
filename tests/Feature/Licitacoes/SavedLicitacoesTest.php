<?php

use App\Models\Licitacao;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

it('saves a licitação for the user', function () {
    $user = User::factory()->create();
    $licitacao = Licitacao::factory()->create();

    $this->actingAs($user)
        ->from('/')
        ->post(route('salvas.store', $licitacao))
        ->assertRedirect('/');

    expect($user->licitacoesSalvas()->whereKey($licitacao->id)->exists())->toBeTrue();
});

it('saving twice keeps a single record', function () {
    $user = User::factory()->create();
    $licitacao = Licitacao::factory()->create();

    $this->actingAs($user)->post(route('salvas.store', $licitacao));
    $this->actingAs($user)->post(route('salvas.store', $licitacao));

    expect($user->licitacoesSalvas()->count())->toBe(1);
});

it('removes a saved licitação', function () {
    $user = User::factory()->create();
    $licitacao = Licitacao::factory()->create();
    $user->licitacoesSalvas()->attach($licitacao);

    $this->actingAs($user)->delete(route('salvas.destroy', $licitacao))->assertRedirect();

    expect($user->licitacoesSalvas()->count())->toBe(0);
});

it('sends guests to the login page', function () {
    $licitacao = Licitacao::factory()->create();

    $this->post(route('salvas.store', $licitacao))->assertRedirect(route('login'));
    $this->get(route('salvas.index'))->assertRedirect(route('login'));
});

it('lists only the licitações saved by the user, newest first', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    [$first, $second, $notSaved] = Licitacao::factory()->count(3)->create();

    $user->licitacoesSalvas()->attach($first, ['created_at' => now()->subDay(), 'updated_at' => now()->subDay()]);
    $user->licitacoesSalvas()->attach($second);
    $other->licitacoesSalvas()->attach($notSaved);

    $this->actingAs($user)
        ->get(route('salvas.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('salvas/index')
            ->has('licitacoes.data', 2)
            ->where('licitacoes.data.0.id', $second->id)
            ->where('licitacoes.data.0.salva', true)
            ->where('licitacoes.data.1.id', $first->id));
});

it('marks saved licitações in the panel', function () {
    $user = User::factory()->create();
    $saved = Licitacao::factory()->create(['publicada_em' => now()->subHour()]);
    Licitacao::factory()->create(['publicada_em' => now()->subHours(2)]);
    $user->licitacoesSalvas()->attach($saved);

    $this->actingAs($user)
        ->get('/')
        ->assertInertia(fn (Assert $page) => $page
            ->where('licitacoes.data.0.salva', true)
            ->where('licitacoes.data.1.salva', false));
});

it('marks a saved licitação on its detail page', function () {
    Http::fake(['pncp.gov.br/*' => Http::response(status: 204)]);
    $user = User::factory()->create();
    $licitacao = Licitacao::factory()->create();
    $user->licitacoesSalvas()->attach($licitacao);

    $this->actingAs($user)
        ->get(route('licitacoes.show', $licitacao))
        ->assertInertia(fn (Assert $page) => $page->where('licitacao.salva', true));
});
