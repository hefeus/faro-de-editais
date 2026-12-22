<?php

namespace App\Data;

use App\Enums\Uf;

final readonly class LicitacaoFilters
{
    public function __construct(
        public ?string $palavraChave = null,
        public ?Uf $uf = null,
        public bool $somenteAbertas = false,
    ) {}

    /**
     * @return array{palavra_chave: string|null, uf: string|null, somente_abertas: bool}
     */
    public function toArray(): array
    {
        return [
            'palavra_chave' => $this->palavraChave,
            'uf' => $this->uf?->value,
            'somente_abertas' => $this->somenteAbertas,
        ];
    }
}
