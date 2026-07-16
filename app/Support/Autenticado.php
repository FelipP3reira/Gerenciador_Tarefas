<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;
use RuntimeException;

final class Autenticado
{
    /**
     * O usuário da requisição, em rota protegida pelo middleware `auth`.
     *
     * O middleware já garante que existe alguém logado, mas o tipo de
     * `$request->user()` é nulável e o analisador não tem como saber disso.
     * Se vier nulo, a rota foi montada sem o middleware: falhar alto é melhor
     * que seguir com um usuário fantasma e gravar dado no dono errado.
     */
    public static function de(Request $request): User
    {
        $usuario = $request->user();

        if (! $usuario instanceof User) {
            throw new RuntimeException(
                'Não há usuário autenticado na requisição. A rota está sem o middleware auth?'
            );
        }

        return $usuario;
    }
}
