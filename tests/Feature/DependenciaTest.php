<?php

declare(strict_types=1);

use App\Models\Tarefa;
use App\Models\User;
use App\Services\ServicoDeConclusao;
use App\Services\ServicoDeDependencias;

test('não conclui B enquanto A, de quem B depende, está pendente', function () {
    $usuario = User::factory()->create();
    $a = Tarefa::factory()->de($usuario)->create(['titulo' => 'A']);
    $b = Tarefa::factory()->de($usuario)->create(['titulo' => 'B']);
    app(ServicoDeDependencias::class)->adicionar($b, $a);

    $this->actingAs($usuario)
        ->post("/tarefas/{$b->id}/conclusao")
        ->assertSessionHasErrors('tarefa', null, 'conclusao');

    expect($b->refresh()->concluida_em)->toBeNull();
});

test('conclui B depois que A é concluída', function () {
    $usuario = User::factory()->create();
    $a = Tarefa::factory()->de($usuario)->create();
    $b = Tarefa::factory()->de($usuario)->create();
    app(ServicoDeDependencias::class)->adicionar($b, $a);

    app(ServicoDeConclusao::class)->concluir($a);
    $this->actingAs($usuario)->post("/tarefas/{$b->id}/conclusao")->assertRedirect();

    expect($b->refresh()->concluida_em)->not->toBeNull();
});

test('concluir tarefa sem dependência é direto', function () {
    $usuario = User::factory()->create();
    $tarefa = Tarefa::factory()->de($usuario)->create();

    $this->actingAs($usuario)->post("/tarefas/{$tarefa->id}/conclusao")->assertRedirect();

    expect($tarefa->refresh()->concluida_em)->not->toBeNull();
});

test('uma dependência que fecharia ciclo é barrada', function () {
    $usuario = User::factory()->create();
    $a = Tarefa::factory()->de($usuario)->create();
    $b = Tarefa::factory()->de($usuario)->create();
    $servico = app(ServicoDeDependencias::class);

    // A depende de B; agora B depender de A fecharia o ciclo A->B->A.
    $servico->adicionar($a, $b);

    expect(fn () => $servico->adicionar($b, $a))
        ->toThrow(RuntimeException::class, 'ciclo');
});

test('o ciclo indireto A->B->C->A também é barrado', function () {
    $usuario = User::factory()->create();
    [$a, $b, $c] = Tarefa::factory()->de($usuario)->count(3)->create();
    $servico = app(ServicoDeDependencias::class);

    $servico->adicionar($a, $b);
    $servico->adicionar($b, $c);

    // C depender de A fecharia A->B->C->A.
    expect(fn () => $servico->adicionar($c, $a))->toThrow(RuntimeException::class);
});

test('tarefa não pode depender de si mesma', function () {
    $usuario = User::factory()->create();
    $tarefa = Tarefa::factory()->de($usuario)->create();

    expect(fn () => app(ServicoDeDependencias::class)->adicionar($tarefa, $tarefa))
        ->toThrow(RuntimeException::class);
});

test('concluir tarefa já concluída não gera nada nem explode', function () {
    $usuario = User::factory()->create();
    $tarefa = Tarefa::factory()->de($usuario)->concluida()->create();

    $resultado = app(ServicoDeConclusao::class)->concluir($tarefa);

    expect($resultado)->toBeNull();
});
