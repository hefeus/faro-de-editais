<?php

namespace App\Data;

use App\Models\Licitacao;

final readonly class ShowcaseLicitacao
{
    public function __construct(
        public int $id,
        public string $objeto,
        public string $orgaoNome,
        public string $modalidadeNome,
        public ?string $municipio,
        public string $uf,
        public ?float $valorEstimado,
        public ?string $encerramentoEm,
    ) {}

    public static function fromModel(Licitacao $licitacao): self
    {
        return new self(
            id: $licitacao->id,
            objeto: $licitacao->objeto,
            orgaoNome: $licitacao->orgao_nome,
            modalidadeNome: $licitacao->modalidade_nome,
            municipio: $licitacao->municipio,
            uf: $licitacao->uf,
            valorEstimado: $licitacao->valor_estimado === null ? null : (float) $licitacao->valor_estimado,
            encerramentoEm: $licitacao->encerramento_em?->toIso8601String(),
        );
    }
}
