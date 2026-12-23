<?php

use App\Enums\SyncRunStatus;
use App\Models\Licitacao;
use App\Models\SyncRun;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

it('shows the licitações page to guests', function () {
    Licitacao::factory()->count(2)->create();

    $this->get('/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('licitacoes/index')
            ->has('licitacoes.data', 2)
            ->where('filters.periodo', '7d')
            ->where('filters.ordenacao', 'recentes')
            ->has('ufs', 27));
});

it('sends the countdown of each card', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-22 12:00:00', 'America/Sao_Paulo'));
    Licitacao::factory()->create(['encerramento_em' => CarbonImmutable::parse('2026-12-27 15:00:00', 'America/Sao_Paulo')->utc()]);

    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page
            ->where('licitacoes.data.0.dias_para_encerramento', 5)
            ->where('licitacoes.data.0.aberta', true));
});

it('finds licitações by keyword ignoring accents and plural forms', function () {
    Licitacao::factory()->create(['objeto' => 'Pavimentação asfáltica de vias urbanas']);
    Licitacao::factory()->create(['objeto' => 'Aquisição de tratores agrícolas']);
    Licitacao::factory()->create(['objeto' => 'Material de escritório']);

    $this->get('/?palavra_chave=pavimentacao')
        ->assertInertia(fn (Assert $page) => $page
            ->has('licitacoes.data', 1)
            ->where('licitacoes.data.0.objeto', 'Pavimentação asfáltica de vias urbanas'));

    $this->get('/?palavra_chave=trator')
        ->assertInertia(fn (Assert $page) => $page
            ->has('licitacoes.data', 1)
            ->where('licitacoes.data.0.objeto', 'Aquisição de tratores agrícolas'));
});

it('matches the keyword against the órgão and the city', function () {
    Licitacao::factory()->create(['orgao_nome' => 'MUNICIPIO DE CAMPO REDONDO', 'municipio' => 'Campo Redondo']);
    Licitacao::factory()->create(['orgao_nome' => 'MUNICIPIO DE NATAL', 'municipio' => 'Natal']);

    $this->get('/?palavra_chave=redondo')
        ->assertInertia(fn (Assert $page) => $page->has('licitacoes.data', 1));
});

it('filters by UF', function () {
    Licitacao::factory()->create(['uf' => 'RN']);
    Licitacao::factory()->create(['uf' => 'SP']);

    $this->get('/?uf=RN')
        ->assertInertia(fn (Assert $page) => $page
            ->has('licitacoes.data', 1)
            ->where('licitacoes.data.0.uf', 'RN')
            ->where('filters.uf', 'RN'));
});

it('shows only open licitações when requested', function () {
    Licitacao::factory()->create(['objeto' => 'Aberta']);
    Licitacao::factory()->encerrada()->create(['objeto' => 'Encerrada']);

    $this->get('/?somente_abertas=1')
        ->assertInertia(fn (Assert $page) => $page
            ->has('licitacoes.data', 1)
            ->where('licitacoes.data.0.aberta', true));
});

it('limits the results to the publication period', function () {
    Licitacao::factory()->create(['publicada_em' => now()->subDays(2)]);
    Licitacao::factory()->create(['publicada_em' => now()->subDays(20)]);

    $this->get('/?periodo=7d')->assertInertia(fn (Assert $page) => $page->has('licitacoes.data', 1));
    $this->get('/?periodo=30d')->assertInertia(fn (Assert $page) => $page->has('licitacoes.data', 2));
});

it('sorts by the highest estimated value', function () {
    Licitacao::factory()->create(['valor_estimado' => 1000]);
    Licitacao::factory()->create(['valor_estimado' => null]);
    Licitacao::factory()->create(['valor_estimado' => 50000]);

    $this->get('/?ordenacao=maior_valor')
        ->assertInertia(fn (Assert $page) => $page
            ->where('licitacoes.data.0.valor_estimado', 50000)
            ->where('licitacoes.data.1.valor_estimado', 1000)
            ->where('licitacoes.data.2.valor_estimado', null));
});

it('sorts open licitações by the nearest closing date and puts closed ones last', function () {
    Licitacao::factory()->create(['objeto' => 'Encerrada há um ano', 'encerramento_em' => now()->subYear()]);
    Licitacao::factory()->create(['objeto' => 'Encerra em 10 dias', 'encerramento_em' => now()->addDays(10)]);
    Licitacao::factory()->create(['objeto' => 'Sem data', 'encerramento_em' => null]);
    Licitacao::factory()->create(['objeto' => 'Encerrada ontem', 'encerramento_em' => now()->subDay()]);
    Licitacao::factory()->create(['objeto' => 'Encerra amanhã', 'encerramento_em' => now()->addDay()]);

    $this->get('/?ordenacao=encerramento')
        ->assertInertia(fn (Assert $page) => $page
            ->where('licitacoes.data.0.objeto', 'Encerra amanhã')
            ->where('licitacoes.data.1.objeto', 'Encerra em 10 dias')
            ->where('licitacoes.data.2.objeto', 'Sem data')
            ->where('licitacoes.data.3.objeto', 'Encerrada ontem')
            ->where('licitacoes.data.4.objeto', 'Encerrada há um ano'));
});

it('paginates 20 licitações per page', function () {
    Licitacao::factory()->count(25)->create();

    $this->get('/?page=2')
        ->assertInertia(fn (Assert $page) => $page
            ->has('licitacoes.data', 5)
            ->where('licitacoes.meta.total', 25));
});

it('rejects invalid filters', function (string $query) {
    $this->get("/?{$query}")->assertRedirect();
})->with(['uf=XX', 'periodo=1ano', 'ordenacao=aleatoria']);

it('shares the time of the last successful sync', function () {
    SyncRun::create([
        'status' => SyncRunStatus::Succeeded,
        'window_start' => '2026-12-21',
        'window_end' => '2026-12-22',
        'started_at' => '2026-12-22 01:50:00',
        'finished_at' => '2026-12-22 01:56:00',
    ]);
    SyncRun::create([
        'status' => SyncRunStatus::Failed,
        'window_start' => '2026-12-21',
        'window_end' => '2026-12-22',
        'started_at' => '2026-12-22 02:20:00',
        'finished_at' => '2026-12-22 02:21:00',
    ]);

    $this->get('/')
        ->assertInertia(fn (Assert $page) => $page->where('ultimaSincronizacao', '2026-12-22T01:56:00+00:00'));
});
