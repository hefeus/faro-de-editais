<?php

namespace App\Actions\Licitacoes;

use App\Data\AuthShowcase;
use App\Data\ShowcaseLicitacao;
use App\Models\Licitacao;
use Illuminate\Support\Facades\Cache;

final class GetAuthShowcase
{
    private const int RECENTES = 3;

    private const int CACHE_SECONDS = 600;

    public function __invoke(): AuthShowcase
    {
        return Cache::remember('auth-showcase', self::CACHE_SECONDS, fn (): AuthShowcase => new AuthShowcase(
            abertas: Licitacao::query()->abertas()->count(),
            recentes: array_values(Licitacao::query()
                ->abertas()
                ->latest('publicada_em')
                ->limit(self::RECENTES)
                ->get()
                ->map(ShowcaseLicitacao::fromModel(...))
                ->all()),
        ));
    }
}
