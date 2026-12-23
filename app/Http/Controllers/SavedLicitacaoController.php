<?php

namespace App\Http\Controllers;

use App\Http\Resources\LicitacaoResource;
use App\Models\Licitacao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SavedLicitacaoController extends Controller
{
    public function index(Request $request): Response
    {
        $licitacoes = $request->user()
            ->licitacoesSalvas()
            ->orderByPivot('created_at', 'desc')
            ->paginate(20)
            ->through(function (Licitacao $licitacao): Licitacao {
                $licitacao->salva = true;

                return $licitacao;
            });

        return Inertia::render('salvas/index', [
            'licitacoes' => LicitacaoResource::collection($licitacoes),
        ]);
    }

    public function store(Request $request, Licitacao $licitacao): RedirectResponse
    {
        $request->user()->licitacoesSalvas()->syncWithoutDetaching([$licitacao->getKey()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Tender saved.')]);

        return back();
    }

    public function destroy(Request $request, Licitacao $licitacao): RedirectResponse
    {
        $request->user()->licitacoesSalvas()->detach($licitacao->getKey());

        Inertia::flash('toast', ['type' => 'info', 'message' => __('Tender removed from saved.')]);

        return back();
    }
}
