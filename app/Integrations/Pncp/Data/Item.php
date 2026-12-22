<?php

namespace App\Integrations\Pncp\Data;

final readonly class Item
{
    public function __construct(
        public int $numero,
        public string $descricao,
        public float $quantidade,
        public string $unidadeMedida,
        public ?float $valorUnitarioEstimado,
        public ?float $valorTotal,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            numero: (int) ($payload['numeroItem'] ?? 0),
            descricao: trim((string) ($payload['descricao'] ?? '')),
            quantidade: (float) ($payload['quantidade'] ?? 0),
            unidadeMedida: trim((string) ($payload['unidadeMedida'] ?? '')),
            valorUnitarioEstimado: is_numeric($payload['valorUnitarioEstimado'] ?? null) ? (float) $payload['valorUnitarioEstimado'] : null,
            valorTotal: is_numeric($payload['valorTotal'] ?? null) ? (float) $payload['valorTotal'] : null,
        );
    }
}
