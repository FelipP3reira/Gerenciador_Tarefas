<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dependencias', function (Blueprint $table) {
            // "tarefa depende de depende_de": a de cima não conclui antes da de baixo.
            $table->foreignId('tarefa_id')->constrained('tarefas')->cascadeOnDelete();
            $table->foreignId('depende_de_id')->constrained('tarefas')->cascadeOnDelete();
            // Uma dependência é uma aresta única do grafo.
            $table->primary(['tarefa_id', 'depende_de_id']);
        });

        // O auto-ciclo (A depende de A) é barrado no banco; o ciclo maior
        // (A->B->A) é detectado em PHP antes de gravar. Cada camada pega o que
        // a outra não vê barato.
        DB::statement(
            'ALTER TABLE dependencias ADD CONSTRAINT dependencia_sem_autociclo '
            .'CHECK (tarefa_id <> depende_de_id)'
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('dependencias');
    }
};
