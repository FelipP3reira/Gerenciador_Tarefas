<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Tarefa;
use App\Services\DependenciaPendente;
use App\Services\ServicoDeConclusao;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ConclusaoController extends Controller
{
    public function __construct(private readonly ServicoDeConclusao $servico) {}

    public function store(Request $request, Tarefa $tarefa): RedirectResponse
    {
        $this->authorize('update', $tarefa);

        try {
            $this->servico->concluir($tarefa);
        } catch (DependenciaPendente $erro) {
            // 422: o pedido é válido, mas a regra de negócio barra. O front usa
            // isso para reverter a atualização otimista.
            return back()->withErrors(['tarefa' => $erro->getMessage()], 'conclusao');
        }

        return back();
    }

    public function destroy(Request $request, Tarefa $tarefa): RedirectResponse
    {
        $this->authorize('update', $tarefa);

        $this->servico->reabrir($tarefa);

        return back();
    }
}
