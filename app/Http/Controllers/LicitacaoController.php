<?php

namespace App\Http\Controllers;

use App\Actions\Pncp\FetchCompraDetalhes;
use App\Enums\Uf;
use App\Http\Requests\ListLicitacoesRequest;
use App\Http\Resources\LicitacaoResource;
use App\Integrations\Pncp\Data\Documento;
use App\Integrations\Pncp\Data\Item;
use App\Models\Licitacao;
use Inertia\Inertia;
use Inertia\Response;

class LicitacaoController extends Controller
{
    public function index(ListLicitacoesRequest $request): Response
    {
        $licitacoes = Licitacao::query()
            ->matching($request->filters())
            ->publicadasDesde($request->periodo()->inicio())
            ->ordenadasPor($request->ordenacao())
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('licitacoes/index', [
            'licitacoes' => LicitacaoResource::collection($licitacoes),
            'filters' => [
                ...$request->filters()->toArray(),
                'periodo' => $request->periodo()->value,
                'ordenacao' => $request->ordenacao()->value,
            ],
            'ufs' => Uf::values(),
        ]);
    }

    public function show(Licitacao $licitacao, FetchCompraDetalhes $fetchDetalhes): Response
    {
        return Inertia::render('licitacoes/show', [
            'licitacao' => LicitacaoResource::make($licitacao)->resolve(),
            'informacaoComplementar' => $licitacao->informacao_complementar,
            'detalhes' => Inertia::defer(function () use ($licitacao, $fetchDetalhes): array {
                $detalhes = $fetchDetalhes($licitacao);

                return [
                    'disponivel' => $detalhes !== null,
                    'documentos' => array_map(fn (Documento $documento): array => (array) $documento, $detalhes->documentos ?? []),
                    'itens' => array_map(fn (Item $item): array => (array) $item, $detalhes->itens ?? []),
                ];
            }),
        ]);
    }
}
