<?php

declare(strict_types=1);

namespace App\Enums;

use Carbon\CarbonImmutable;

enum Frequencia: string
{
    case Diaria = 'diaria';
    case Semanal = 'semanal';
    // "Custom": repete a cada N dias, onde N é o intervalo da tarefa.
    case Custom = 'custom';

    /**
     * Empurra a data para a próxima ocorrência, respeitando o intervalo.
     */
    public function proxima(CarbonImmutable $base, int $intervalo): CarbonImmutable
    {
        return match ($this) {
            self::Diaria => $base->addDays($intervalo),
            self::Semanal => $base->addWeeks($intervalo),
            self::Custom => $base->addDays($intervalo),
        };
    }
}
