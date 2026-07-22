<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarefas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Projeto e tarefa-pai são opcionais. nullOnDelete (não cascade):
            // apagar um projeto solta as tarefas dele, não as apaga junto.
            $table->foreignId('projeto_id')->nullable()->constrained('projetos')->nullOnDelete();
            $table->foreignId('tarefa_pai_id')->nullable()->constrained('tarefas')->cascadeOnDelete();

            $table->string('titulo', 200);
            $table->text('notas')->nullable();
            // Menor número = mais urgente, para ordenar por prioridade asc.
            $table->unsignedTinyInteger('prioridade')->default(2);
            $table->timestampTz('vence_em')->nullable();
            // Momento da conclusão. Nulo = pendente; é o que separa as visões.
            $table->timestampTz('concluida_em')->nullable();

            // Recorrência mora na própria tarefa: ao concluir uma recorrente,
            // nasce a próxima ocorrência. Nulo = não se repete.
            $table->string('recorrencia_frequencia', 10)->nullable();
            $table->unsignedSmallInteger('recorrencia_intervalo')->default(1);

            $table->timestamps();

            // As visões filtram por dono + pendência e ordenam por prazo.
            $table->index(['user_id', 'concluida_em', 'vence_em']);
            $table->index(['user_id', 'projeto_id']);
            $table->index('tarefa_pai_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarefas');
    }
};
