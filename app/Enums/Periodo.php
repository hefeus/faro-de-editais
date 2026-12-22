<?php

namespace App\Enums;

use Carbon\CarbonImmutable;

enum Periodo: string
{
    case Hoje = 'hoje';
    case SeteDias = '7d';
    case QuinzeDias = '15d';
    case TrintaDias = '30d';

    public function inicio(): CarbonImmutable
    {
        $hoje = CarbonImmutable::now(config()->string('pncp.timezone'))->startOfDay();

        return match ($this) {
            self::Hoje => $hoje,
            self::SeteDias => $hoje->subDays(6),
            self::QuinzeDias => $hoje->subDays(14),
            self::TrintaDias => $hoje->subDays(29),
        };
    }
}
