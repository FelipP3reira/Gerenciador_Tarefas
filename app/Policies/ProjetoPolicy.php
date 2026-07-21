<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Projeto;
use App\Models\User;

/**
 * Segunda camada do isolamento.
 *
 * O escopo global já esconde o que é dos outros, então na prática a policy
 * raramente reprova. Ela existe para o dia em que alguém consultar sem o
 * escopo: uma trava só é trava enquanto ninguém puder contorná-la por
 * esquecimento.
 */
final class ProjetoPolicy
{
    public function view(User $usuario, Projeto $projeto): bool
    {
        return $this->eDono($usuario, $projeto);
    }

    public function update(User $usuario, Projeto $projeto): bool
    {
        return $this->eDono($usuario, $projeto);
    }

    public function delete(User $usuario, Projeto $projeto): bool
    {
        return $this->eDono($usuario, $projeto);
    }

    private function eDono(User $usuario, Projeto $projeto): bool
    {
        return $usuario->id === $projeto->user_id;
    }
}
