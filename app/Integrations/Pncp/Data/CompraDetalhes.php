<?php

namespace App\Integrations\Pncp\Data;

final readonly class CompraDetalhes
{
    /**
     * @param  list<Documento>  $documentos
     * @param  list<Item>  $itens
     */
    public function __construct(
        public array $documentos,
        public array $itens,
    ) {}
}
