<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Projeto;
use App\Models\Tag;
use App\Models\Tarefa;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TarefaViewController extends Controller
{
    public function index(Request $request): Response
    {
        $visao = $request->string('visao', 'todas')->toString();
        $busca = $request->string('busca')->toString();
        $projetoId = $request->integer('projeto') ?: null;

        $consulta = Tarefa::query()
            // with() explícito: sem isso, montar a lista dispararia uma query
            // por tarefa para tags e projeto (o clássico N+1).
            ->with(['tags:id,nome', 'projeto:id,nome,cor'])
            ->withCount(['dependeDe as dependencias_pendentes' => function (Builder $q): void {
                $q->whereNull('concluida_em');
            }])
            // Só as tarefas de topo: subtarefa aparece aninhada na sua pai.
            ->whereNull('tarefa_pai_id')
            ->orderBy('prioridade')
            ->orderByRaw('vence_em is null, vence_em');

        $this->aplicarVisao($consulta, $visao);

        if ($busca !== '') {
            $consulta->where('titulo', 'ilike', '%'.$busca.'%');
        }
        if ($projetoId !== null) {
            $consulta->where('projeto_id', $projetoId);
        }

        return Inertia::render('Tarefas/Index', [
            'tarefas' => $consulta->get(),
            'projetos' => Projeto::query()->orderBy('nome')->get(['id', 'nome', 'cor']),
            'tags' => Tag::query()->orderBy('nome')->get(['id', 'nome']),
            'filtros' => ['visao' => $visao, 'busca' => $busca, 'projeto' => $projetoId],
        ]);
    }

    /**
     * @param  Builder<Tarefa>  $consulta
     */
    private function aplicarVisao(Builder $consulta, string $visao): void
    {
        $agora = CarbonImmutable::now();

        match ($visao) {
            // Hoje: pendentes que vencem até o fim do dia (inclui atrasadas).
            'hoje' => $consulta->whereNull('concluida_em')
                ->whereNotNull('vence_em')
                ->where('vence_em', '<=', $agora->endOfDay()),
            // Atrasadas: pendentes cujo prazo já passou.
            'atrasadas' => $consulta->whereNull('concluida_em')
                ->whereNotNull('vence_em')
                ->where('vence_em', '<', $agora),
            'concluidas' => $consulta->whereNotNull('concluida_em'),
            'pendentes' => $consulta->whereNull('concluida_em'),
            default => null,
        };
    }
}
