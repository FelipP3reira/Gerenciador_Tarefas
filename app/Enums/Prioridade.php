<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Menor valor = mais urgente, para `orderBy('prioridade')` colocar o urgente
 * primeiro sem inverter a ordenação.
 */
enum Prioridade: int
{
    case Alta = 1;
    case Media = 2;
    case Baixa = 3;

    public function rotulo(): string
    {
        return match ($this) {
            self::Alta => 'Alta',
            self::Media => 'Média',
            self::Baixa => 'Baixa',
        };
    }
}
