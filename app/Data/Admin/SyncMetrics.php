<?php

namespace App\Data\Admin;

final readonly class SyncMetrics
{
    public function __construct(
        public ?string $ultimoStatus,
        public ?string $ultimoInicio,
        public ?string $ultimoErro,
        public ?string $ultimoSucesso,
        public int $importadas24h,
        public int $falhas7d,
        public ?int $duracaoMediaSegundos,
    ) {}
}
