<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tarefa;
use RuntimeException;

/**
 * Guarda o grafo de dependências.
 *
 * Uma dependência não é só uma FK: é uma aresta de um grafo que precisa ficar
 * acíclico. Se A depende de B e B de A, nenhuma das duas conclui nunca — o
 * deadlock fica gravado no banco. Por isso o ciclo é barrado na criação, não só
 * na conclusão.
 */
class ServicoDeDependencias
{
    public function adicionar(Tarefa $tarefa, Tarefa $dependeDe): void
    {
        if ($tarefa->id === $dependeDe->id) {
            throw new RuntimeException('Uma tarefa não pode depender de si mesma.');
        }

        // Só faz sentido depender de tarefa da mesma pessoa. O escopo global já
        // esconde as alheias, então buscar aqui já respeita o dono.
        if ($this->criariaCiclo($tarefa, $dependeDe)) {
            throw new RuntimeException(
                'Essa dependência criaria um ciclo: a outra tarefa já depende desta, '
                .'direta ou indiretamente.'
            );
        }

        // syncWithoutDetaching não recria a aresta se ela já existe.
        $tarefa->dependeDe()->syncWithoutDetaching([$dependeDe->id]);
    }

    public function remover(Tarefa $tarefa, Tarefa $dependeDe): void
    {
        $tarefa->dependeDe()->detach($dependeDe->id);
    }

    /**
     * A nova aresta é `tarefa -> dependeDe`. Ela fecha um ciclo se `tarefa` já
     * é alcançável a partir de `dependeDe` — ou seja, se `dependeDe` já depende
     * de `tarefa` por algum caminho. Faço uma busca em profundidade partindo de
     * `dependeDe` e vejo se chego em `tarefa`.
     */
    private function criariaCiclo(Tarefa $tarefa, Tarefa $dependeDe): bool
    {
        $visitados = [];
        $pilha = [$dependeDe->id];

        while ($pilha !== []) {
            $atual = array_pop($pilha);

            if ($atual === $tarefa->id) {
                return true;
            }

            if (isset($visitados[$atual])) {
                continue;
            }
            $visitados[$atual] = true;

            // Vizinhos = de quem o nó atual depende. Sem o escopo de dono: o
            // grafo já é todo do mesmo usuário (garantido ao adicionar), e o
            // serviço roda fora de requisição, onde o escopo esconderia tudo.
            $vizinhos = Tarefa::withoutGlobalScopes()
                ->join('dependencias', 'tarefas.id', '=', 'dependencias.depende_de_id')
                ->where('dependencias.tarefa_id', $atual)
                ->pluck('tarefas.id');

            foreach ($vizinhos as $vizinho) {
                // pluck devolve mixed; is_numeric estreita antes do cast.
                if (is_numeric($vizinho)) {
                    $pilha[] = (int) $vizinho;
                }
            }
        }

        return false;
    }
}
