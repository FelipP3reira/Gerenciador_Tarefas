<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\GravarTarefaRequest;
use App\Models\Tarefa;
use App\Support\Autenticado;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class TarefaController extends Controller
{
    public function store(GravarTarefaRequest $request): RedirectResponse
    {
        // O dono vem de quem está logado, nunca do formulário.
        $tarefa = Autenticado::de($request)->tarefas()->create($this->camposDaTarefa($request));
        $tarefa->tags()->sync($this->idsDeTags($request));

        return back();
    }

    public function update(GravarTarefaRequest $request, Tarefa $tarefa): RedirectResponse
    {
        $this->authorize('update', $tarefa);

        $tarefa->update($this->camposDaTarefa($request));
        $tarefa->tags()->sync($this->idsDeTags($request));

        return back();
    }

    public function destroy(Request $request, Tarefa $tarefa): RedirectResponse
    {
        $this->authorize('delete', $tarefa);

        $tarefa->delete();

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function camposDaTarefa(GravarTarefaRequest $request): array
    {
        return Arr::except($request->validated(), ['tags']);
    }

    /**
     * @return list<int>
     */
    private function idsDeTags(GravarTarefaRequest $request): array
    {
        $tags = $request->validated('tags', []);
        if (! is_array($tags)) {
            return [];
        }

        $ids = [];
        foreach ($tags as $tag) {
            if (is_numeric($tag)) {
                $ids[] = (int) $tag;
            }
        }

        return $ids;
    }
}
