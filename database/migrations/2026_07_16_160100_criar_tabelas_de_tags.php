<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nome', 50);
            $table->timestamps();

            // Tag é por dono: duas pessoas podem ter "urgente" sem colidir.
            $table->unique(['user_id', 'nome']);
        });

        Schema::create('tarefa_tag', function (Blueprint $table) {
            $table->foreignId('tarefa_id')->constrained('tarefas')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
            // A mesma tag não entra duas vezes na mesma tarefa.
            $table->primary(['tarefa_id', 'tag_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarefa_tag');
        Schema::dropIfExists('tags');
    }
};
