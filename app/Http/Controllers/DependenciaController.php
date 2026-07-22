<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Tarefa;
use App\Services\ServicoDeDependencias;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class DependenciaController extends Controller
{
    public function __construct(private readonly ServicoDeDependencias $servico) {}

    public function store(Request $request, Tarefa $tarefa): RedirectResponse
    {
        $this->authorize('update', $tarefa);

        $dados = $request->validate([
            'depende_de_id' => ['required', 'integer', 'different:tarefa'],
        ]);

        // findOrFail passa pelo escopo global: id de tarefa alheia dá 404. O
        // findOrFail(int) devolve um Tarefa (não Collection): o int garante isso.
        $dependeDe = Tarefa::query()->findOrFail((int) $dados['depende_de_id']);

        try {
            $this->servico->adicionar($tarefa, $dependeDe);
        } catch (RuntimeException $erro) {
            return back()->withErrors(['depende_de_id' => $erro->getMessage()]);
        }

        return back();
    }

    public function destroy(Tarefa $tarefa, Tarefa $dependeDe): RedirectResponse
    {
        $this->authorize('update', $tarefa);

        $this->servico->remover($tarefa, $dependeDe);

        return back();
    }
}
