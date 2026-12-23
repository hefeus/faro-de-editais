<?php

namespace App\Data;

final readonly class AuthShowcase
{
    /**
     * @param  list<ShowcaseLicitacao>  $recentes
     */
    public function __construct(
        public int $abertas,
        public array $recentes,
    ) {}
}
