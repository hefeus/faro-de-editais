<?php

namespace App\Integrations\Pncp\Data;

final readonly class Documento
{
    public function __construct(
        public string $titulo,
        public string $tipo,
        public string $url,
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
        );
    }
}
