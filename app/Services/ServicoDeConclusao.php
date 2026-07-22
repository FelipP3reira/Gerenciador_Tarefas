<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Tarefa;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DependenciaPendente extends RuntimeException {}

class ServicoDeConclusao
{
    /**
     * Conclui a tarefa se todas as dependências já estiverem concluídas, e
     * gera a próxima ocorrência quando ela é recorrente.
     *
     * Tudo dentro de uma transação com lock na linha: sem o lock, duas
     * requisições simultâneas poderiam ler "ainda pendente" ao mesmo tempo e
     * concluir A e B que dependem uma da outra, furando a regra.
     *
     * @return Tarefa|null a próxima ocorrência criada, se houver
     */
    public function concluir(Tarefa $tarefa): ?Tarefa
    {
        return DB::transaction(function () use ($tarefa) {
            // Sem o escopo de dono: o controller já autorizou a tarefa, e o
            // serviço também roda fora de requisição (fila, console, teste),
            // onde não há usuário logado e o escopo esconderia tudo. O lock
            // aqui é sobre concorrência, não sobre autorização.
            $tarefa = Tarefa::withoutGlobalScopes()->lockForUpdate()->findOrFail($tarefa->id);

            if ($tarefa->estaConcluida()) {
                // Concluir de novo é inócuo, mas não deve gerar outra ocorrência.
                return null;
            }

            $pendentes = $tarefa->dependeDe()->withoutGlobalScopes()->whereNull('concluida_em')->count();
            if ($pendentes > 0) {
                throw new DependenciaPendente(
                    'Esta tarefa depende de outra que ainda não foi concluída.'
                );
            }

            $tarefa->concluida_em = CarbonImmutable::now();
            $tarefa->save();

            return $tarefa->eRecorrente() ? $this->gerarProximaOcorrencia($tarefa) : null;
        });
    }

    public function reabrir(Tarefa $tarefa): void
    {
        $tarefa->concluida_em = null;
        $tarefa->save();
    }

    /**
     * A próxima ocorrência é uma linha nova, não uma mutação da anterior: o
     * histórico do que já foi feito precisa sobreviver. O prazo desloca a partir
     * do prazo anterior (ou de agora, se a tarefa não tinha prazo).
     */
    private function gerarProximaOcorrencia(Tarefa $concluida): Tarefa
    {
        $frequencia = $concluida->recorrencia_frequencia;
        // eRecorrente() já garantiu que não é nulo; o if satisfaz o analisador.
        if ($frequencia === null) {
            throw new RuntimeException('Tarefa marcada como recorrente sem frequência.');
        }

        $base = $concluida->vence_em ?? CarbonImmutable::now();
        $proximoPrazo = $frequencia->proxima($base, $concluida->recorrencia_intervalo);

        $proxima = $concluida->replicate(['concluida_em']);
        $proxima->vence_em = $proximoPrazo;
        $proxima->save();

        // A nova ocorrência herda as tags, mas não as dependências: aquelas eram
        // do ciclo que acabou de fechar. Sem o escopo de dono para o caso de
        // rodar fora de requisição.
        $proxima->tags()->sync($concluida->tags()->withoutGlobalScopes()->pluck('tags.id'));

        return $proxima;
    }
}
