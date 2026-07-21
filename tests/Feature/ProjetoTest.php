<?php

declare(strict_types=1);

use App\Models\Projeto;
use App\Models\User;

test('cria um projeto para quem está logado', function () {
    $usuario = User::factory()->create();

    $resposta = $this->actingAs($usuario)->post('/projetos', [
        'nome' => 'Casa',
        'cor' => '#ff0000',
    ]);

    $resposta->assertRedirect('/projetos');
    $this->assertDatabaseHas('projetos', [
        'nome' => 'Casa',
        'user_id' => $usuario->id,
    ]);
});

test('o dono vem de quem está logado, não do formulário', function () {
    $usuario = User::factory()->create();
    $outro = User::factory()->create();

    // Mesmo mandando user_id do outro, o projeto tem que nascer de quem enviou.
    $this->actingAs($usuario)->post('/projetos', [
        'nome' => 'Casa',
        'cor' => '#ff0000',
        'user_id' => $outro->id,
    ]);

    $this->assertDatabaseHas('projetos', ['nome' => 'Casa', 'user_id' => $usuario->id]);
    $this->assertDatabaseMissing('projetos', ['nome' => 'Casa', 'user_id' => $outro->id]);
});

test('a listagem mostra só os projetos do dono', function () {
    $usuario = User::factory()->create();
    $outro = User::factory()->create();
    Projeto::factory()->de($usuario)->create(['nome' => 'Meu']);
    Projeto::factory()->de($outro)->create(['nome' => 'Alheio']);

    $resposta = $this->actingAs($usuario)->get('/projetos');

    $resposta->assertInertia(
        fn ($pagina) => $pagina
            ->component('Projetos/Index')
            ->has('projetos', 1)
            ->where('projetos.0.nome', 'Meu')
    );
});

test('editar projeto de outra pessoa devolve 404, não 403', function () {
    $usuario = User::factory()->create();
    $alheio = Projeto::factory()->de(User::factory()->create())->create();

    $resposta = $this->actingAs($usuario)->put("/projetos/{$alheio->id}", [
        'nome' => 'Sequestrado',
        'cor' => '#000000',
    ]);

    // 403 confirmaria que o id existe; 404 não conta nada a quem tentou.
    $resposta->assertNotFound();
    $this->assertDatabaseHas('projetos', ['id' => $alheio->id, 'nome' => $alheio->nome]);
});

test('apagar projeto de outra pessoa devolve 404 e não apaga', function () {
    $usuario = User::factory()->create();
    $alheio = Projeto::factory()->de(User::factory()->create())->create();

    $resposta = $this->actingAs($usuario)->delete("/projetos/{$alheio->id}");

    $resposta->assertNotFound();
    $this->assertDatabaseHas('projetos', ['id' => $alheio->id]);
});

test('o dono edita o próprio projeto', function () {
    $usuario = User::factory()->create();
    $projeto = Projeto::factory()->de($usuario)->create(['nome' => 'Antigo']);

    $resposta = $this->actingAs($usuario)->put("/projetos/{$projeto->id}", [
        'nome' => 'Novo',
        'cor' => '#00ff00',
    ]);

    $resposta->assertRedirect('/projetos');
    $this->assertDatabaseHas('projetos', ['id' => $projeto->id, 'nome' => 'Novo']);
});

test('visitante não chega nos projetos', function () {
    $this->get('/projetos')->assertRedirect('/login');
});

test('nome repetido para o mesmo dono é recusado', function () {
    $usuario = User::factory()->create();
    Projeto::factory()->de($usuario)->create(['nome' => 'Casa']);

    $resposta = $this->actingAs($usuario)->post('/projetos', [
        'nome' => 'Casa',
        'cor' => '#ff0000',
    ]);

    $resposta->assertSessionHasErrors('nome');
});

test('o mesmo nome em contas diferentes é permitido', function () {
    $usuario = User::factory()->create();
    Projeto::factory()->de(User::factory()->create())->create(['nome' => 'Casa']);

    $resposta = $this->actingAs($usuario)->post('/projetos', [
        'nome' => 'Casa',
        'cor' => '#ff0000',
    ]);

    $resposta->assertSessionHasNoErrors();
    $this->assertDatabaseHas('projetos', ['nome' => 'Casa', 'user_id' => $usuario->id]);
});

test('nome vazio e cor fora do formato são recusados', function () {
    $usuario = User::factory()->create();

    $resposta = $this->actingAs($usuario)->post('/projetos', ['nome' => '', 'cor' => 'vermelho']);

    $resposta->assertSessionHasErrors(['nome', 'cor']);
});

test('sem ninguém logado, a consulta não devolve nada', function () {
    Projeto::factory()->count(3)->create();

    // Falha fechada: fora de uma requisição autenticada, o escopo não tem dono
    // para filtrar e prefere não devolver nada a devolver tudo.
    expect(Projeto::query()->count())->toBe(0);
});

test('sem o escopo, os projetos continuam alcançáveis para uso interno', function () {
    Projeto::factory()->count(3)->create();

    $total = Projeto::query()->withoutGlobalScopes()->count();

    expect($total)->toBe(3);
});
