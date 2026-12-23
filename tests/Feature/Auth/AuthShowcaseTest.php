<?php

use App\Actions\Licitacoes\GetAuthShowcase;
use App\Data\AuthShowcase;
use App\Data\ShowcaseLicitacao;
use App\Models\Licitacao;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the open licitações count and the latest open ones on the login page', function () {
    Licitacao::factory()->count(4)->create(['publicada_em' => now()->subDays(2)]);
    $maisRecente = Licitacao::factory()->create([
        'objeto' => 'Pavimentação asfáltica',
        'publicada_em' => now()->subHour(),
    ]);
    Licitacao::factory()->encerrada()->create(['publicada_em' => now()]);

    $this->get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('vitrine.abertas', 5)
            ->has('vitrine.recentes', 3)
            ->where('vitrine.recentes.0.id', $maisRecente->id)
            ->where('vitrine.recentes.0.objeto', 'Pavimentação asfáltica'));
});

it('shows the showcase on the register page', function () {
    Licitacao::factory()->create();

    $this->get(route('register'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/register')
            ->where('vitrine.abertas', 1)
            ->has('vitrine.recentes', 1));
});

it('keeps the showcase out of the other auth pages', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->missing('vitrine'));
});

it('reads the showcase back from a serializing cache', function () {
    config(['cache.stores.array.serialize' => true]);
    Cache::purge('array');
    Licitacao::factory()->create();

    app(GetAuthShowcase::class)();
    $doCache = app(GetAuthShowcase::class)();

    expect($doCache)->toBeInstanceOf(AuthShowcase::class)
        ->and($doCache->recentes[0])->toBeInstanceOf(ShowcaseLicitacao::class);
});
