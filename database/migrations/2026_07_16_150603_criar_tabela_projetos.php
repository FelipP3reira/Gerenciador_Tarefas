<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projetos', function (Blueprint $table) {
            $table->id();
            // Apagar a conta leva junto os projetos: dado órfão de usuário
            // deletado não serve a ninguém.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nome', 120);
            $table->string('cor', 7)->default('#64748b');
            $table->timestamps();

            // Toda listagem filtra por dono e ordena por nome.
            $table->index(['user_id', 'nome']);
            // Dois projetos com o mesmo nome para a mesma pessoa viram confusão;
            // para pessoas diferentes, não é problema de ninguém.
            $table->unique(['user_id', 'nome']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projetos');
    }
};
