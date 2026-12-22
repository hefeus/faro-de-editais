<?php

use App\Models\Licitacao;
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
                ->has('detalhes.itens', 1)
                ->where('detalhes.itens.0.numero', 1)
                ->where('detalhes.itens.0.quantidade', 2673)));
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
