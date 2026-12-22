<?php

namespace App\Enums;

enum Ordenacao: string
{
    case Recentes = 'recentes';
    case Encerramento = 'encerramento';
    case MaiorValor = 'maior_valor';
}
