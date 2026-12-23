<?php

namespace App\Data\Admin;

final readonly class UserMetrics
{
    /**
     * @param  list<array{data: string, total: int}>  $cadastrosPorDia
     */
    public function __construct(
        public int $total,
        public int $novos7d,
        public int $verificados,
        public int $suspensos,
        public int $ativos7d,
        public int $ativos30d,
        public array $cadastrosPorDia,
    ) {}
}
