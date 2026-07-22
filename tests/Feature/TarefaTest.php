<?php

declare(strict_types=1);

use App\Enums\Prioridade;
use App\Models\Projeto;
use App\Models\Tag;
use App\Models\Tarefa;
use App\Models\User;

test('cria uma tarefa para quem está logado', function () {
    $usuario = User::factory()->create();

    $this->actingAs($usuario)
        ->post('/tarefas', ['titulo' => 'Comprar pão', 'prioridade' => Prioridade::Alta->value])
        ->assertRedirect();

    $this->assertDatabaseHas('tarefas', [
        'titulo' => 'Comprar pão',
        'user_id' => $usuario->id,
        'prioridade' => Prioridade::Alta->value,
    ]);
});

test('a tarefa nasce do dono logado, não do projeto de outra pessoa', function () {
    $usuario = User::factory()->create();
    $projetoAlheio = Projeto::factory()->de(User::factory()->create())->create();

    $resposta = $this->actingAs($usuario)->post('/tarefas', [
        'titulo' => 'X',
        'prioridade' => 2,
        'projeto_id' => $projetoAlheio->id,
    ]);

    // Apontar para projeto alheio é recusado na validação, não gravado.
    $resposta->assertSessionHasErrors('projeto_id');
    $this->assertDatabaseMissing('tarefas', ['titulo' => 'X']);
});

test('associa tags do próprio usuário', function () {
    $usuario = User::factory()->create();
    $tag = Tag::factory()->de($usuario)->create();

    $this->actingAs($usuario)->post('/tarefas', [
        'titulo' => 'Com tag',
        'prioridade' => 2,
        'tags' => [$tag->id],
    ]);

    $tarefa = Tarefa::query()->where('titulo', 'Com tag')->firstOrFail();
    expect($tarefa->tags)->toHaveCount(1)->and($tarefa->tags->first()->id)->toBe($tag->id);
});

test('editar tarefa de outra pessoa devolve 404', function () {
    $usuario = User::factory()->create();
    $alheia = Tarefa::factory()->de(User::factory()->create())->create();

    $this->actingAs($usuario)
        ->put("/tarefas/{$alheia->id}", ['titulo' => 'Sequestrada', 'prioridade' => 1])
        ->assertNotFound();
});

test('a visão "atrasadas" mostra só o que venceu e está pendente', function () {
    $usuario = User::factory()->create();
    Tarefa::factory()->de($usuario)->create(['titulo' => 'Venceu', 'vence_em' => now()->subDay()]);
    Tarefa::factory()->de($usuario)->create(['titulo' => 'Futura', 'vence_em' => now()->addDay()]);
    Tarefa::factory()->de($usuario)->concluida()->create([
        'titulo' => 'Venceu mas feita',
        'vence_em' => now()->subDay(),
    ]);

    $this->actingAs($usuario)
        ->get('/tarefas?visao=atrasadas')
        ->assertInertia(
            fn ($p) => $p->component('Tarefas/Index')
                ->has('tarefas', 1)
                ->where('tarefas.0.titulo', 'Venceu')
        );
});

test('a busca filtra pelo título', function () {
    $usuario = User::factory()->create();
    Tarefa::factory()->de($usuario)->create(['titulo' => 'Ligar para o dentista']);
    Tarefa::factory()->de($usuario)->create(['titulo' => 'Pagar a conta']);

    $this->actingAs($usuario)
        ->get('/tarefas?busca=dentista')
        ->assertInertia(fn ($p) => $p->has('tarefas', 1)->where('tarefas.0.titulo', 'Ligar para o dentista'));
});
