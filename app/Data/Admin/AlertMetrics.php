<?php

namespace App\Data\Admin;

final readonly class AlertMetrics
{
    public function __construct(
        public int $ativos,
        public int $digestsEnfileirados24h,
        public int $emailsComFalha24h,
    ) {}
}
