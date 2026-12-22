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
        public ?string $criterioJulgamentoNome,
        public ?string $tipoBeneficioNome,
        public ?string $materialOuServicoNome,
        public bool $orcamentoSigiloso,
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
            criterioJulgamentoNome: self::optionalString($payload, 'criterioJulgamentoNome'),
            tipoBeneficioNome: self::optionalString($payload, 'tipoBeneficioNome'),
            materialOuServicoNome: self::optionalString($payload, 'materialOuServicoNome'),
            orcamentoSigiloso: ($payload['orcamentoSigiloso'] ?? false) === true,
        );
    }

    public function temBeneficioMeEpp(): bool
    {
        if ($this->tipoBeneficioNome === null) {
            return false;
        }

        $mencionaMeEpp = preg_match('/ME\s*\/\s*EPP/i', $this->tipoBeneficioNome) === 1;
        $negaBeneficio = preg_match('/\b(n[ãa]o|sem)\b/iu', $this->tipoBeneficioNome) === 1;

        return $mencionaMeEpp && ! $negaBeneficio;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function optionalString(array $payload, string $key): ?string
    {
        $value = $payload[$key] ?? null;

        if (! is_scalar($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
