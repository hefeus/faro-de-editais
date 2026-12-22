<?php

namespace App\Actions\Pncp;

use App\Integrations\Pncp\Data\CompraDetalhes;
use App\Integrations\Pncp\PncpClient;
use App\Models\Licitacao;
use Illuminate\Support\Facades\Cache;
use Throwable;

final readonly class FetchCompraDetalhes
{
    public function __construct(private PncpClient $pncp) {}

    /**
     * Returns null when PNCP is unavailable. Failures are not cached, so the next visit tries again.
     */
    public function __invoke(Licitacao $licitacao): ?CompraDetalhes
    {
        $key = "pncp:compra:v2:{$licitacao->numero_controle_pncp}";

        try {
            return Cache::remember($key, config()->integer('pncp.details_cache_ttl'), fn (): CompraDetalhes => new CompraDetalhes(
                documentos: $this->pncp->documentos($licitacao->orgao_cnpj, $licitacao->ano_compra, $licitacao->sequencial_compra),
                itens: $this->pncp->itens($licitacao->orgao_cnpj, $licitacao->ano_compra, $licitacao->sequencial_compra),
            ));
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }
}
