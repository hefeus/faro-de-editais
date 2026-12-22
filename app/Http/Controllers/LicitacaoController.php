<?php

namespace App\Http\Controllers;

use App\Actions\Pncp\FetchCompraDetalhes;
use App\Enums\Uf;
use App\Http\Requests\ListLicitacoesRequest;
use App\Http\Resources\LicitacaoResource;
use App\Integrations\Pncp\Data\Documento;
use App\Integrations\Pncp\Data\Item;
use App\Integrations\Pncp\PncpClient;
use App\Models\Licitacao;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LicitacaoController extends Controller
{
    public function index(ListLicitacoesRequest $request): Response
    {
        $licitacoes = Licitacao::query()
            ->withSalvaPor($request->user())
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

    public function show(Request $request, Licitacao $licitacao, FetchCompraDetalhes $fetchDetalhes): Response
    {
        $licitacao->salva = $request->user()?->licitacoesSalvas()->whereKey($licitacao->getKey())->exists() ?? false;

        return Inertia::render('licitacoes/show', [
            'licitacao' => LicitacaoResource::make($licitacao)->resolve(),
            'informacaoComplementar' => $licitacao->informacao_complementar,
            'detalhes' => Inertia::defer(function () use ($licitacao, $fetchDetalhes): array {
                $detalhes = $fetchDetalhes($licitacao);
                $itens = $detalhes->itens ?? [];

                return [
                    'disponivel' => $detalhes !== null,
                    'documentos' => array_map(fn (Documento $documento): array => (array) $documento, $detalhes->documentos ?? []),
                    'itens' => array_map(fn (Item $item): array => (array) $item, $itens),
                    'itensNoLimite' => count($itens) >= PncpClient::maxItems(),
                    'beneficiosMeEpp' => collect($itens)
                        ->filter(fn (Item $item): bool => $item->temBeneficioMeEpp())
                        ->map(fn (Item $item): ?string => $item->tipoBeneficioNome)
                        ->unique()
                        ->values()
                        ->all(),
                ];
            }),
        ]);
    }
}
