<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Tarefa;
use App\Models\User;

final class TarefaPolicy
{
    public function view(User $usuario, Tarefa $tarefa): bool
    {
        return $this->eDono($usuario, $tarefa);
    }

    public function update(User $usuario, Tarefa $tarefa): bool
    {
        return $this->eDono($usuario, $tarefa);
    }

    public function delete(User $usuario, Tarefa $tarefa): bool
    {
        return $this->eDono($usuario, $tarefa);
    }

    private function eDono(User $usuario, Tarefa $tarefa): bool
    {
        return $usuario->id === $tarefa->user_id;
    }
}
