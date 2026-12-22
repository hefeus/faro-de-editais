<?php

namespace App\Integrations\Pncp\Data;

use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;

final readonly class Documento
{
    public function __construct(
        public string $titulo,
        public string $tipo,
        public string $url,
        public ?string $dataPublicacaoPncp,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            titulo: urldecode((string) ($payload['titulo'] ?? 'Documento')),
            tipo: (string) ($payload['tipoDocumentoNome'] ?? 'Documento'),
            url: (string) ($payload['url'] ?? ''),
            dataPublicacaoPncp: self::isoDate($payload['dataPublicacaoPncp'] ?? null),
        );
    }

    private static function isoDate(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, config()->string('pncp.timezone'))->toIso8601String();
        } catch (InvalidFormatException) {
            return null;
        }
    }
}
