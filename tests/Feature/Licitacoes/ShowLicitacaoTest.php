<?php

use App\Models\Licitacao;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->licitacao = Licitacao::factory()->create([
        'orgao_cnpj' => '08358723000179',
        'ano_compra' => 2026,
        'sequencial_compra' => 65,
    ]);
});

function fakePncpDetalhes(): void
{
    Http::fake([
        'pncp.gov.br/api/pncp/v1/orgaos/08358723000179/compras/2026/65/arquivos' => Http::response(pncpFixture('arquivos')),
        'pncp.gov.br/api/pncp/v1/orgaos/08358723000179/compras/2026/65/itens*' => Http::response(pncpFixture('itens')),
    ]);
}

it('shows the licitação and defers the PNCP details', function () {
    fakePncpDetalhes();

    $this->get(route('licitacoes.show', $this->licitacao))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('licitacoes/show')
            ->where('licitacao.id', $this->licitacao->id)
            ->where('licitacao.pncp_url', 'https://pncp.gov.br/app/editais/08358723000179/2026/65')
            ->missing('detalhes')
            ->loadDeferredProps(fn (Assert $reload) => $reload
                ->where('detalhes.disponivel', true)
                ->has('detalhes.documentos', 2)
                ->where('detalhes.documentos.0.tipo', 'Edital')
                ->where('detalhes.documentos.1.titulo', 'Termo de Referência')
                ->where('detalhes.documentos.0.dataPublicacaoPncp', '2026-12-20T13:40:11-03:00')
                ->has('detalhes.itens', 1)
                ->where('detalhes.itens.0.numero', 1)
                ->where('detalhes.itens.0.quantidade', 2673)
                ->where('detalhes.itens.0.criterioJulgamentoNome', 'Menor preço')
                ->where('detalhes.itens.0.tipoBeneficioNome', 'Não se aplica')
                ->where('detalhes.itens.0.materialOuServicoNome', 'Serviço')
                ->where('detalhes.itens.0.orcamentoSigiloso', false)
                ->where('detalhes.itensNoLimite', false)
                ->where('detalhes.beneficiosMeEpp', [])));
});

it('exposes the edital data of the licitação', function () {
    $this->licitacao->update([
        'orgao_cnpj' => '12261228000114',
        'numero_compra' => '10.021',
        'processo' => '014.008.070826',
        'modo_disputa_nome' => 'Aberto-Fechado',
        'amparo_legal_nome' => 'Lei 14.133/2021, Art. 28, I',
        'amparo_legal_descricao' => 'pregão: modalidade de licitação obrigatória',
        'instrumento_convocatorio_nome' => 'Edital',
        'link_sistema_origem' => 'https://bnccompras.com/Process/ProcessView?param1=[gkz]abc=',
        'plataforma_nome' => 'BNC',
    ]);

    $this->get(route('licitacoes.show', $this->licitacao))
        ->assertInertia(fn (Assert $page) => $page
            ->where('licitacao.orgao_cnpj', '12261228000114')
            ->where('licitacao.numero_compra', '10.021')
            ->where('licitacao.ano_compra', 2026)
            ->where('licitacao.processo', '014.008.070826')
            ->where('licitacao.modo_disputa_nome', 'Aberto-Fechado')
            ->where('licitacao.amparo_legal_nome', 'Lei 14.133/2021, Art. 28, I')
            ->where('licitacao.amparo_legal_descricao', 'pregão: modalidade de licitação obrigatória')
            ->where('licitacao.instrumento_convocatorio_nome', 'Edital')
            ->where('licitacao.link_sistema_origem', 'https://bnccompras.com/Process/ProcessView?param1=[gkz]abc=')
            ->where('licitacao.plataforma_nome', 'BNC'));
});

it('exposes null for edital data that PNCP did not send or the sync did not store', function () {
    $this->licitacao->update([
        'numero_compra' => null,
        'processo' => null,
        'modo_disputa_nome' => null,
        'amparo_legal_nome' => null,
        'amparo_legal_descricao' => null,
        'instrumento_convocatorio_nome' => null,
        'link_sistema_origem' => null,
        'plataforma_nome' => null,
        'encerramento_em' => null,
    ]);

    $this->get(route('licitacoes.show', $this->licitacao))
        ->assertInertia(fn (Assert $page) => $page
            ->where('licitacao.numero_compra', null)
            ->where('licitacao.processo', null)
            ->where('licitacao.modo_disputa_nome', null)
            ->where('licitacao.amparo_legal_nome', null)
            ->where('licitacao.amparo_legal_descricao', null)
            ->where('licitacao.instrumento_convocatorio_nome', null)
            ->where('licitacao.link_sistema_origem', null)
            ->where('licitacao.plataforma_nome', null)
            ->where('licitacao.encerramento_em', null)
            ->where('licitacao.dias_para_encerramento', null));
});

it('exposes only http and https links of the sistema de origem', function (string $link, ?string $expected) {
    $this->licitacao->update(['link_sistema_origem' => $link]);

    $this->get(route('licitacoes.show', $this->licitacao))
        ->assertInertia(fn (Assert $page) => $page->where('licitacao.link_sistema_origem', $expected));
})->with([
    'https' => ['https://bnccompras.com/process/1', 'https://bnccompras.com/process/1'],
    'http' => ['http://compras.example.gov.br', 'http://compras.example.gov.br'],
    'uppercase scheme' => ['HTTPS://compras.example.gov.br', 'HTTPS://compras.example.gov.br'],
    'javascript' => ['javascript:alert(1)', null],
    'data' => ['data:text/html,<script>alert(1)</script>', null],
    'ftp' => ['ftp://compras.example.gov.br', null],
    'no scheme' => ['www.compras.example.gov.br', null],
    'no host' => ['https://', null],
]);

it('counts the days to the end of the proposals in Brasília calendar days', function (string $encerramentoEmBrasilia, int $dias, bool $aberta) {
    $this->travelTo(CarbonImmutable::parse('2026-12-22 12:00:00', 'America/Sao_Paulo'));
    $this->licitacao->update(['encerramento_em' => CarbonImmutable::parse($encerramentoEmBrasilia, 'America/Sao_Paulo')->utc()]);

    $this->get(route('licitacoes.show', $this->licitacao))
        ->assertInertia(fn (Assert $page) => $page
            ->where('licitacao.dias_para_encerramento', $dias)
            ->where('licitacao.aberta', $aberta));
})->with([
    'in 5 days and 3 hours' => ['2026-12-27 15:00:00', 5, true],
    'later today' => ['2026-12-22 15:00:00', 0, true],
    'tonight, already tomorrow in UTC' => ['2026-12-22 23:30:00', 0, true],
    'tomorrow, less than 24 hours away' => ['2026-12-23 09:00:00', 1, true],
    'earlier today' => ['2026-12-22 09:00:00', 0, false],
    'two days ago' => ['2026-12-20 10:00:00', -2, false],
]);

it('flags the items list when it reaches the PNCP client cap', function () {
    $item = pncpFixture('itens')[0];
    $page = array_map(fn (int $numero): array => [...$item, 'numeroItem' => $numero], range(1, 50));

    Http::fake([
        'pncp.gov.br/*/arquivos' => Http::response(pncpFixture('arquivos')),
        'pncp.gov.br/*/itens*' => Http::response($page),
    ]);

    $this->get(route('licitacoes.show', $this->licitacao))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->has('detalhes.itens', 500)
            ->where('detalhes.itensNoLimite', true)));

    Http::assertSentCount(11);
});

it('caches the PNCP details', function () {
    fakePncpDetalhes();
    config(['cache.default' => 'array']);

    foreach ([1, 2] as $visit) {
        $this->get(route('licitacoes.show', $this->licitacao))
            ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload->where('detalhes.disponivel', true)));
    }

    Http::assertSentCount(2);
});

it('still renders when PNCP is down', function () {
    Http::fake(['pncp.gov.br/*' => Http::response(status: 503)]);

    $this->get(route('licitacoes.show', $this->licitacao))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload
            ->where('detalhes.disponivel', false)
            ->has('detalhes.documentos', 0)));
});

it('does not cache a PNCP failure', function () {
    config(['cache.default' => 'array']);
    Http::fake([
        'pncp.gov.br/*/arquivos' => Http::sequence()->push(status: 503)->push(status: 503)->push(pncpFixture('arquivos')),
        'pncp.gov.br/*/itens*' => Http::response(pncpFixture('itens')),
    ]);

    $this->get(route('licitacoes.show', $this->licitacao))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload->where('detalhes.disponivel', false)));

    $this->get(route('licitacoes.show', $this->licitacao))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload->where('detalhes.disponivel', true)));
});

it('fails fast on PNCP rate limits during a page visit', function () {
    Http::fake(['pncp.gov.br/*' => Http::response(status: 429)]);

    $this->get(route('licitacoes.show', $this->licitacao))
        ->assertInertia(fn (Assert $page) => $page->loadDeferredProps(fn (Assert $reload) => $reload->where('detalhes.disponivel', false)));

    Http::assertSentCount(1);
});

it('returns 404 for an unknown licitação', function () {
    $this->get('/licitacoes/999999')->assertNotFound();
});
