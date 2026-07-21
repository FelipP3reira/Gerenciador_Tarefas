<?php

declare(strict_types=1);

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Prende toda consulta ao usuário logado.
 *
 * A policy autoriza registro a registro; este escopo age antes, na consulta:
 * o registro dos outros nem chega a ser encontrado. É o que faz um `find()` de
 * id alheio devolver 404 em vez de 403 — 403 já confirmaria que o id existe.
 *
 * @implements Scope<Model>
 */
final class EscopoDoDono implements Scope
{
    /**
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $id = Auth::id();

        if ($id === null) {
            // Sem ninguém logado, não há dono: não devolve nada.
            //
            // Falhar fechado é deliberado. Se um comando de console ou uma fila
            // precisar enxergar tudo, que diga isso em voz alta com
            // `withoutGlobalScope(EscopoDoDono::class)`. O contrário — devolver
            // tudo por falta de contexto — vazaria dado sem ninguém perceber.
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder->where($model->qualifyColumn('user_id'), $id);
    }
}
