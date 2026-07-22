<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\GravarProjetoRequest;
use App\Models\Projeto;
use App\Support\Autenticado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProjetoController extends Controller
{
    public function index(): Response
    {
        // Sem where('user_id', ...): o escopo global do model já prendeu a
        // consulta ao dono.
        return Inertia::render('Projetos/Index', [
            'projetos' => Projeto::query()->orderBy('nome')->get(['id', 'nome', 'cor']),
        ]);
    }

    public function store(GravarProjetoRequest $request): RedirectResponse
    {
        // O dono vem de quem está logado. Se viesse do formulário, bastaria
        // trocar um campo para criar projeto na conta alheia.
        Autenticado::de($request)->projetos()->create($request->validated());

        return redirect()->route('projetos.index');
    }

    public function update(GravarProjetoRequest $request, Projeto $projeto): RedirectResponse
    {
        $this->authorize('update', $projeto);

        $projeto->update($request->validated());

        return redirect()->route('projetos.index');
    }

    public function destroy(Request $request, Projeto $projeto): RedirectResponse
    {
        $this->authorize('delete', $projeto);

        $projeto->delete();

        return redirect()->route('projetos.index');
    }
}
