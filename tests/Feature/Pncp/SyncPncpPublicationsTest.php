<?php

use App\Actions\Pncp\SyncPncpPublications;
use App\Enums\SyncRunStatus;
use App\Models\Licitacao;
use App\Models\SyncRun;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

const PUBLICACAO_URL = 'pncp.gov.br/api/consulta/v1/contratacoes/publicacao*';

beforeEach(function () {
    config(['pncp.modalidades' => [6]]);
});

function syncWindow(): SyncRun
{
    return app(SyncPncpPublications::class)(
        CarbonImmutable::parse('2026-12-18'),
        CarbonImmutable::parse('2026-12-18'),
    );
}

it('imports every contratação of the window', function () {
    Http::fake([PUBLICACAO_URL => Http::response(pncpFixture('publicacoes'))]);

    $run = syncWindow();

    expect($run->status)->toBe(SyncRunStatus::Succeeded)
        ->and($run->fetched)->toBe(3)
        ->and(Licitacao::count())->toBe(3);

    $licitacao = Licitacao::where('numero_controle_pncp', '12261228000114-1-000072/2026')->sole();

    expect($licitacao->uf)->toBe('AL')
        ->and($licitacao->orgao_cnpj)->toBe('12261228000114')
        ->and($licitacao->modalidade_id)->toBe(6);
});

it('stores the edital details of each contratação', function () {
    Http::fake([PUBLICACAO_URL => Http::response(pncpFixture('publicacoes'))]);

    syncWindow();

    $licitacao = Licitacao::where('numero_controle_pncp', '12261228000114-1-000072/2026')->sole();

    expect($licitacao->processo)->toBe('014.008.070826')
        ->and($licitacao->modo_disputa_nome)->toBe('Aberto-Fechado')
        ->and($licitacao->amparo_legal_nome)->toBe('Lei 14.133/2021, Art. 28, I')
        ->and($licitacao->amparo_legal_descricao)->toBe('pregão: modalidade de licitação obrigatória para aquisição de bens e serviços comuns')
        ->and($licitacao->instrumento_convocatorio_nome)->toBe('Edital')
        ->and($licitacao->plataforma_nome)->toBe('BNC')
        ->and(Licitacao::where('numero_controle_pncp', '12261228000114-1-000073/2026')->value('processo'))->toBe('001.002.210726');
});

it('stores null edital details when PNCP omits them', function () {
    $payload = pncpFixture('publicacoes');
    $payload['data'][0]['amparoLegal'] = null;
    unset($payload['data'][0]['processo'], $payload['data'][0]['modoDisputaNome'], $payload['data'][0]['tipoInstrumentoConvocatorioNome'], $payload['data'][0]['usuarioNome']);
    Http::fake([PUBLICACAO_URL => Http::response($payload)]);

    syncWindow();

    $licitacao = Licitacao::where('numero_controle_pncp', $payload['data'][0]['numeroControlePNCP'])->sole();

    expect($licitacao->processo)->toBeNull()
        ->and($licitacao->modo_disputa_nome)->toBeNull()
        ->and($licitacao->amparo_legal_nome)->toBeNull()
        ->and($licitacao->amparo_legal_descricao)->toBeNull()
        ->and($licitacao->instrumento_convocatorio_nome)->toBeNull()
        ->and($licitacao->plataforma_nome)->toBeNull();
});

it('fills the edital details of a licitação synced before they existed', function () {
    $payload = pncpFixture('publicacoes');
    Licitacao::factory()->create([
        'numero_controle_pncp' => $payload['data'][0]['numeroControlePNCP'],
        'processo' => null,
        'modo_disputa_nome' => null,
        'amparo_legal_nome' => null,
        'amparo_legal_descricao' => null,
        'instrumento_convocatorio_nome' => null,
    ]);
    Http::fake([PUBLICACAO_URL => Http::response($payload)]);

    syncWindow();

    $licitacao = Licitacao::where('numero_controle_pncp', $payload['data'][0]['numeroControlePNCP'])->sole();

    expect(Licitacao::count())->toBe(3)
        ->and($licitacao->processo)->toBe('014.008.070826')
        ->and($licitacao->modo_disputa_nome)->toBe('Aberto-Fechado')
        ->and($licitacao->amparo_legal_nome)->toBe('Lei 14.133/2021, Art. 28, I')
        ->and($licitacao->instrumento_convocatorio_nome)->toBe('Edital');
});

it('stores PNCP local times as UTC', function () {
    $payload = pncpFixture('publicacoes');
    $payload['data'][0]['dataPublicacaoPncp'] = '2026-12-18T10:00:00';
    Http::fake([PUBLICACAO_URL => Http::response($payload)]);

    syncWindow();

    $licitacao = Licitacao::where('numero_controle_pncp', $payload['data'][0]['numeroControlePNCP'])->sole();

    expect($licitacao->publicada_em->utc()->toDateTimeString())->toBe('2026-12-18 13:00:00');
});

it('updates an existing licitação instead of duplicating it', function () {
    $payload = pncpFixture('publicacoes');
    $changed = $payload;
    $changed['data'][0]['situacaoCompraNome'] = 'Suspensa';
    Http::fake([PUBLICACAO_URL => Http::sequence()->push($payload)->push($changed)]);

    syncWindow();
    syncWindow();

    expect(Licitacao::count())->toBe(3)
        ->and(Licitacao::where('numero_controle_pncp', $payload['data'][0]['numeroControlePNCP'])->value('situacao_nome'))
        ->toBe('Suspensa');
});

it('walks through every page reported by the API', function () {
    $payload = pncpFixture('publicacoes');
    $first = ['data' => [$payload['data'][0]], 'totalPaginas' => 2];
    $second = ['data' => [$payload['data'][1]], 'totalPaginas' => 2];

    Http::fake([PUBLICACAO_URL => Http::sequence()->push($first)->push($second)]);

    syncWindow();

    expect(Licitacao::count())->toBe(2);
    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => $request['pagina'] === 2 && $request['tamanhoPagina'] === 50);
});

it('treats an empty day (HTTP 204) as success', function () {
    Http::fake([PUBLICACAO_URL => Http::response(status: 204)]);

    $run = syncWindow();

    expect($run->status)->toBe(SyncRunStatus::Succeeded)
        ->and($run->fetched)->toBe(0);
});

it('skips invalid records and keeps the valid ones', function () {
    $payload = pncpFixture('publicacoes');
    unset($payload['data'][1]['objetoCompra']);
    Http::fake([PUBLICACAO_URL => Http::response($payload)]);

    $run = syncWindow();

    expect($run->status)->toBe(SyncRunStatus::Succeeded)
        ->and($run->fetched)->toBe(2)
        ->and($run->skipped)->toBe(1);
});

it('retries transient errors and then records the failure', function () {
    Http::fake([PUBLICACAO_URL => Http::response(status: 503)]);
    Sleep::fake();

    $run = syncWindow();

    expect($run->status)->toBe(SyncRunStatus::Failed)
        ->and($run->error)->not->toBeNull()
        ->and($run->finished_at)->not->toBeNull()
        ->and(Licitacao::count())->toBe(0);
    Http::assertSentCount(5);
});

it('waits longer when PNCP rate limits the requests', function () {
    Sleep::fake();
    Http::fake([PUBLICACAO_URL => Http::sequence()
        ->push(status: 429)
        ->push(status: 429)
        ->push(pncpFixture('publicacoes'))]);

    $run = syncWindow();

    expect($run->status)->toBe(SyncRunStatus::Succeeded);
    Sleep::assertSequence([
        Sleep::for(20_000)->milliseconds(),
        Sleep::for(40_000)->milliseconds(),
    ]);
});

it('spaces out consecutive requests', function () {
    config(['pncp.min_request_interval_ms' => 3000]);
    Sleep::fake();
    $payload = pncpFixture('publicacoes');
    Http::fake([PUBLICACAO_URL => Http::sequence()
        ->push(['data' => [$payload['data'][0]], 'totalPaginas' => 2])
        ->push(['data' => [$payload['data'][1]], 'totalPaginas' => 2])]);

    syncWindow();

    Sleep::assertSleptTimes(1);
});

it('does not retry client errors', function () {
    Http::fake([PUBLICACAO_URL => Http::response(['message' => 'Tamanho de página inválido'], 400)]);

    $run = syncWindow();

    expect($run->status)->toBe(SyncRunStatus::Failed);
    Http::assertSentCount(1);
});

it('syncs yesterday and today in Brasília by default', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-22 01:30:00', 'UTC'));
    Http::fake([PUBLICACAO_URL => Http::response(status: 204)]);

    $this->artisan('pncp:sync')->assertSuccessful();

    Http::assertSent(fn (Request $request): bool => $request['dataInicial'] === '20261220' && $request['dataFinal'] === '20261221');
});

it('exits with failure when the sync fails', function () {
    Http::fake([PUBLICACAO_URL => Http::response(status: 400)]);

    $this->artisan('pncp:sync')->assertFailed();
});
