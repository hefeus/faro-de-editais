<?php

namespace App\Integrations\Pncp\Data;

final readonly class ContratacaoPage
{
    /**
     * @param  list<Contratacao>  $contratacoes
     */
    public function __construct(
        public array $contratacoes,
        public int $skipped,
        public int $totalPaginas,
    ) {}

    public static function empty(): self
    {
        return new self([], 0, 0);
    }
}
