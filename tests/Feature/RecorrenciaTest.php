<?php

declare(strict_types=1);

use App\Enums\Frequencia;
use App\Models\Tag;
use App\Models\Tarefa;
use App\Models\User;
use App\Services\ServicoDeConclusao;

test('concluir tarefa diária gera a próxima ocorrência um dia depois', function () {
    $usuario = User::factory()->create();
    $tarefa = Tarefa::factory()->de($usuario)->create([
        'titulo' => 'Tomar remédio',
        'vence_em' => now()->setTime(9, 0),
        'recorrencia_frequencia' => Frequencia::Diaria,
        'recorrencia_intervalo' => 1,
    ]);

    $proxima = app(ServicoDeConclusao::class)->concluir($tarefa);

    expect($proxima)->not->toBeNull()
        ->and($proxima->titulo)->toBe('Tomar remédio')
        ->and($proxima->concluida_em)->toBeNull()
        ->and($proxima->vence_em->toDateString())
        ->toBe($tarefa->vence_em->addDay()->toDateString());
});

test('a ocorrência anterior fica no histórico como concluída', function () {
    $usuario = User::factory()->create();
    $this->actingAs($usuario);
    $tarefa = Tarefa::factory()->de($usuario)->create([
        'vence_em' => now(),
        'recorrencia_frequencia' => Frequencia::Semanal,
    ]);

    app(ServicoDeConclusao::class)->concluir($tarefa);

    // A original continua lá, concluída; a próxima é uma linha nova. Duas ao todo.
    expect(Tarefa::query()->count())->toBe(2)
        ->and($tarefa->refresh()->concluida_em)->not->toBeNull();
});

test('a recorrência semanal soma o intervalo em semanas', function () {
    $usuario = User::factory()->create();
    $tarefa = Tarefa::factory()->de($usuario)->create([
        'vence_em' => now(),
        'recorrencia_frequencia' => Frequencia::Semanal,
        'recorrencia_intervalo' => 2,
    ]);

    $proxima = app(ServicoDeConclusao::class)->concluir($tarefa);

    expect($proxima->vence_em->toDateString())->toBe($tarefa->vence_em->addWeeks(2)->toDateString());
});

test('a próxima ocorrência herda as tags', function () {
    $usuario = User::factory()->create();
    $this->actingAs($usuario);
    $tag = Tag::factory()->de($usuario)->create();
    $tarefa = Tarefa::factory()->de($usuario)->create([
        'vence_em' => now(),
        'recorrencia_frequencia' => Frequencia::Diaria,
    ]);
    $tarefa->tags()->sync([$tag->id]);

    $proxima = app(ServicoDeConclusao::class)->concluir($tarefa);

    expect($proxima->tags)->toHaveCount(1)->and($proxima->tags->first()->id)->toBe($tag->id);
});

test('tarefa não recorrente não gera ocorrência', function () {
    $usuario = User::factory()->create();
    $this->actingAs($usuario);
    $tarefa = Tarefa::factory()->de($usuario)->create(['vence_em' => now()]);

    $proxima = app(ServicoDeConclusao::class)->concluir($tarefa);

    expect($proxima)->toBeNull()->and(Tarefa::query()->count())->toBe(1);
});
