<?php

namespace App\Http\Controllers;

use App\Enums\Uf;
use App\Http\Requests\ListLicitacoesRequest;
use App\Http\Resources\LicitacaoResource;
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
}
